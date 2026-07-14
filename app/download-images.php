<?php
/**
 * IMAGE DOWNLOADER — pull every remote product image local, then repoint the
 * database at the local copies.
 *
 *   php app/download-images.php
 *
 * Why: the CSV ships images as URLs on astrozon.us. If that host goes down,
 * moves, or blocks hotlinking, every product on this shop loses its picture.
 *
 * Safe to re-run: files already on disk are skipped, so a second pass is
 * nearly instant. Run it again after any re-import (the importer rewrites
 * product_images from the CSV, which restores the remote URLs).
 *
 * The original URL is kept in product_images.src_url, so nothing is lost and
 * the mapping survives a re-run.
 */

require __DIR__ . '/db.php';

if (PHP_SAPI !== 'cli') {
    header('Content-Type: text/plain; charset=utf-8');
}

const DEST        = __DIR__ . '/../assets/products';
// The host rate-limits: 12 concurrent earned a wall of HTTP 429s after ~560
// files. Stay gentle and back off automatically when it pushes back.
const CONCURRENCY = 4;
const TIMEOUT     = 25;
const BASE_DELAY  = 350000;      // µs between batches
const MAX_DELAY   = 8000000;     // cap the backoff at 8s
const MAX_ATTEMPT = 4;           // retries for a throttled URL

function say(string $s): void
{
    echo $s . "\n";
    if (PHP_SAPI !== 'cli') { @ob_flush(); @flush(); }
}

if (!is_dir(DEST) && !mkdir(DEST, 0775, true) && !is_dir(DEST)) {
    say('ERROR: cannot create ' . DEST);
    exit(1);
}

/* ---------------------------------------------------------------------------
   1. Remember where each image originally came from
   --------------------------------------------------------------------------- */
try {
    db()->exec('ALTER TABLE product_images ADD COLUMN src_url VARCHAR(500) NULL');
    say('added product_images.src_url');
} catch (Throwable $e) {
    // already there — fine
}
db()->exec("UPDATE product_images SET src_url = url WHERE src_url IS NULL AND url LIKE 'http%'");

/* ---------------------------------------------------------------------------
   2. What still needs downloading?
   --------------------------------------------------------------------------- */
$rows = q("SELECT DISTINCT src_url FROM product_images WHERE url LIKE 'http%' AND src_url IS NOT NULL");
$urls = array_column($rows, 'src_url');

if (!$urls) {
    say('nothing to do — every image is already local.');
    exit(0);
}
say(count($urls) . ' remote images to fetch');

/** Deterministic local filename: readable name + a hash so two files that
 *  share a basename can never overwrite each other. */
function localName(string $url): string
{
    $path = parse_url($url, PHP_URL_PATH) ?? '';
    $base = pathinfo($path, PATHINFO_FILENAME);
    $ext  = strtolower(pathinfo($path, PATHINFO_EXTENSION) ?: 'jpg');

    if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif', 'avif'], true)) {
        $ext = 'jpg';
    }
    $slug = strtolower(preg_replace('/[^a-z0-9]+/i', '-', $base));
    $slug = trim(substr($slug, 0, 60), '-') ?: 'image';

    return $slug . '-' . substr(md5($url), 0, 8) . '.' . $ext;
}

/* ---------------------------------------------------------------------------
   3. Download, CONCURRENCY at a time
   --------------------------------------------------------------------------- */
$map    = [];   // src_url => local relative path
$ok     = 0;
$skip   = 0;
$fail   = 0;
$failed = [];

$queue   = $urls;
$attempt = [];              // url => how many times we've tried it
$delay   = BASE_DELAY;
$t0      = microtime(true);

while ($queue) {
    $batch = array_splice($queue, 0, CONCURRENCY);
    $multi = curl_multi_init();
    $hands = [];
    $throttled = false;

    foreach ($batch as $url) {
        $file = localName($url);
        $dest = DEST . '/' . $file;

        if (is_file($dest) && filesize($dest) > 0) {   // already have it
            $map[$url] = 'assets/products/' . $file;
            $skip++;
            continue;
        }

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS      => 3,
            CURLOPT_TIMEOUT        => TIMEOUT,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_SSL_VERIFYPEER => false,   // XAMPP often ships no CA bundle
            CURLOPT_USERAGENT      => 'Mozilla/5.0 (compatible; ShinobiImporter/1.0)',
        ]);
        curl_multi_add_handle($multi, $ch);
        $hands[(int) $ch] = ['ch' => $ch, 'url' => $url, 'dest' => $dest, 'file' => $file];
    }

    if ($hands) {
        do {
            curl_multi_exec($multi, $running);
            curl_multi_select($multi, 0.5);
        } while ($running > 0);

        foreach ($hands as $h) {
            $body = curl_multi_getcontent($h['ch']);
            $code = (int) curl_getinfo($h['ch'], CURLINFO_RESPONSE_CODE);
            $type = (string) curl_getinfo($h['ch'], CURLINFO_CONTENT_TYPE);

            // Only accept a real image. An HTML 404 page written to disk as
            // .jpg would render as a broken image and look like a CSS bug.
            if ($code === 200 && $body !== '' && str_starts_with($type, 'image/')) {
                file_put_contents($h['dest'], $body);
                $map[$h['url']] = 'assets/products/' . $h['file'];
                $ok++;
            } elseif ($code === 429 || $code === 503 || $code === 0) {
                // Throttled or dropped — not a dead image. Slow down and retry
                // rather than writing it off.
                $throttled = true;
                $n = ($attempt[$h['url']] = ($attempt[$h['url']] ?? 0) + 1);
                if ($n <= MAX_ATTEMPT) {
                    $queue[] = $h['url'];
                } else {
                    $fail++;
                    $failed[] = $h['url'] . " (HTTP $code after " . MAX_ATTEMPT . ' tries)';
                }
            } else {
                $fail++;
                $failed[] = $h['url'] . " (HTTP $code, $type)";
            }

            curl_multi_remove_handle($multi, $h['ch']);
            curl_close($h['ch']);
        }
    }

    curl_multi_close($multi);

    // adaptive pacing: back off hard when pushed back, ease off when it's fine
    if ($throttled) {
        $delay = (int) min($delay * 2, MAX_DELAY);
    } else {
        $delay = (int) max(BASE_DELAY, $delay * 0.7);
    }
    usleep($delay);

    $done = $ok + $skip + $fail;
    if ($done > 0 && $done % 100 < CONCURRENCY) {
        $left = count($queue);
        say("  done $done  (ok $ok, cached $skip, failed $fail) · queued $left · delay "
            . round($delay / 1000) . 'ms');
    }
}

/* ---------------------------------------------------------------------------
   4. Repoint the database at the local files
   --------------------------------------------------------------------------- */
$upd = db()->prepare('UPDATE product_images SET url = ? WHERE src_url = ?');
db()->beginTransaction();
foreach ($map as $src => $local) {
    $upd->execute([$local, $src]);
}
db()->commit();

// products.image is the denormalised primary image — keep it in step
db()->exec(
    'UPDATE products p
       JOIN product_images pi
         ON pi.product_id = p.id AND pi.position = 0
        SET p.image = pi.url'
);

/* ---------------------------------------------------------------------------
   5. Report
   --------------------------------------------------------------------------- */
$secs   = round(microtime(true) - $t0);
$remote = (int) q1("SELECT COUNT(*) c FROM product_images WHERE url LIKE 'http%'")['c'];
$bytes  = 0;
foreach (glob(DEST . '/*') as $f) {
    $bytes += filesize($f);
}

say('');
say('downloaded : ' . $ok);
say('cached     : ' . $skip);
say('failed     : ' . $fail);
say('still remote: ' . $remote);
say('on disk    : ' . count(glob(DEST . '/*')) . ' files, ' . round($bytes / 1048576, 1) . ' MB');
say('took       : ' . $secs . 's');

if ($failed) {
    say('');
    say('FAILED (left pointing at the original URL so nothing breaks):');
    foreach (array_slice($failed, 0, 15) as $f) {
        say('  ' . $f);
    }
    if (count($failed) > 15) {
        say('  ... and ' . (count($failed) - 15) . ' more');
    }
}
