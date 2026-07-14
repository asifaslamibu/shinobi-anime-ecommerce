<?php
/**
 * CSV IMPORTER — WooCommerce product export -> MySQL
 *
 * Run from the browser:  http://localhost/astro-dark/app/import.php
 * Or from the CLI:       php app/import.php
 *
 * Safe to run repeatedly: products upsert on SKU, so re-importing updates
 * rows instead of duplicating them.
 */

require __DIR__ . '/db.php';

$cli = PHP_SAPI === 'cli';
if (!$cli) {
    header('Content-Type: text/plain; charset=utf-8');
}

function say(string $msg): void
{
    echo $msg . "\n";
    if (PHP_SAPI !== 'cli') {
        @ob_flush();
        @flush();
    }
}

$t0 = microtime(true);

/* ---------------------------------------------------------------------------
   1. Create the database and tables
   --------------------------------------------------------------------------- */
$cfg  = config('db');
$name = $cfg['name'];

db(false)->exec(
    "CREATE DATABASE IF NOT EXISTS `$name`
     CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
);
say("database `$name` ready");

$schema = file_get_contents(__DIR__ . '/schema.sql');

// Strip comment LINES before splitting. Splitting first and then skipping
// chunks that begin with "--" throws away the statement the comment is
// attached to — which silently dropped CREATE TABLE categories and made the
// foreign keys that point at it fail.
$schema = preg_replace('/^\s*--.*$/m', '', $schema);

foreach (array_filter(array_map('trim', explode(';', $schema))) as $stmt) {
    if ($stmt === '') {
        continue;
    }
    db()->exec($stmt);
}
say('tables ready');

/* ---------------------------------------------------------------------------
   2. Open the CSV
   --------------------------------------------------------------------------- */
$path = config('csv');
if (!is_file($path)) {
    say("ERROR: CSV not found at $path");
    exit(1);
}

$fh = fopen($path, 'r');
if (!$fh) {
    say("ERROR: could not open $path");
    exit(1);
}

$header = fgetcsv($fh);

// The file is written with a UTF-8 BOM, which glues itself to the first column
// name — without this, $row['ID'] silently misses and every lookup on the first
// column returns null.
$header[0] = preg_replace('/^\xEF\xBB\xBF/', '', $header[0]);

/* ---------------------------------------------------------------------------
   3. Category helper — "Manga > Josei > Drama Romance" becomes three linked
      rows, and the product is attached to the deepest one.
   --------------------------------------------------------------------------- */
$catCache = [];

/**
 * "Manga > Josei > Drama Romance" -> three linked category rows.
 *
 * Returns EVERY id in the path, not just the leaf. A product filed under
 * "Manga > Josei > Drama Romance" belongs to Manga and to Josei as well —
 * linking only the leaf leaves most products alone in a category of one,
 * which makes "related products" come back empty.
 *
 * @return int[]
 */
function categoryPathIds(string $path): array
{
    global $catCache;

    $parts = array_filter(array_map('trim', explode('>', $path)), 'strlen');
    if (!$parts) {
        return [];
    }

    $parentId = null;
    $trail    = '';
    $ids      = [];

    foreach (array_values($parts) as $depth => $name) {
        $trail = $trail === '' ? $name : "$trail-$name";
        $slug  = slugify($trail);          // slug carries the full path, so
                                           // "Manga > Drama" and "Books > Drama"
                                           // stay distinct categories
        if (isset($catCache[$slug])) {
            $id = $catCache[$slug];
        } else {
            $existing = q1('SELECT id FROM categories WHERE slug = ?', [$slug]);
            if ($existing) {
                $id = (int) $existing['id'];
            } else {
                $st = db()->prepare(
                    'INSERT INTO categories (name, slug, parent_id, depth) VALUES (?, ?, ?, ?)'
                );
                $st->execute([$name, $slug, $parentId, $depth]);
                $id = (int) db()->lastInsertId();
            }
            $catCache[$slug] = $id;
        }

        $ids[]    = $id;
        $parentId = $id;
    }

    return $ids;
}

/** Turn a price like "111.992" into 111.99. Blank stays NULL. */
function price(?string $v): ?float
{
    $v = trim((string) $v);
    return $v === '' ? null : round((float) $v, 2);
}

/* ---------------------------------------------------------------------------
   4. Import
   --------------------------------------------------------------------------- */
$insertProduct = db()->prepare(
    'INSERT INTO products
        (sku, slug, name, short_description, description,
         regular_price, sale_price, price, in_stock, stock,
         featured, published, image)
     VALUES (:sku, :slug, :name, :short, :desc,
             :regular, :sale, :price, :in_stock, :stock,
             :featured, :published, :image)
     ON DUPLICATE KEY UPDATE
        slug              = VALUES(slug),
        name              = VALUES(name),
        short_description = VALUES(short_description),
        description       = VALUES(description),
        regular_price     = VALUES(regular_price),
        sale_price        = VALUES(sale_price),
        price             = VALUES(price),
        in_stock          = VALUES(in_stock),
        stock             = VALUES(stock),
        featured          = VALUES(featured),
        published         = VALUES(published),
        image             = VALUES(image)'
);

$imported = 0;
$skipped  = 0;
$seenSlug = [];

db()->beginTransaction();

while (($r = fgetcsv($fh)) !== false) {
    if (count($r) !== count($header)) {
        $skipped++;
        continue;
    }
    $row = array_combine($header, $r);

    $sku  = trim($row['SKU'] ?? '');
    $name = trim($row['Name'] ?? '');
    if ($name === '') {
        $skipped++;
        continue;
    }
    if ($sku === '') {
        $sku = 'AUTO-' . substr(md5($name), 0, 12);   // the schema needs a key to upsert on
    }

    $regular = price($row['Regular price'] ?? '');
    $sale    = price($row['Sale price'] ?? '');
    // effective price: the sale price when there is one, else the regular
    $effective = $sale ?? $regular;

    // slugs must be unique for clean URLs; collide -> suffix the SKU
    $slug = slugify($name);
    if (isset($seenSlug[$slug])) {
        $slug .= '-' . slugify($sku);
    }
    $seenSlug[$slug] = true;

    $images = array_values(array_filter(array_map(
        'trim',
        explode(',', $row['Images'] ?? '')
    ), 'strlen'));

    $insertProduct->execute([
        ':sku'       => $sku,
        ':slug'      => $slug,
        ':name'      => $name,
        ':short'     => trim($row['Short description'] ?? '') ?: null,
        ':desc'      => trim($row['Description'] ?? '') ?: null,
        ':regular'   => $regular,
        ':sale'      => $sale,
        ':price'     => $effective,
        ':in_stock'  => trim($row['In stock?'] ?? '1') === '1' ? 1 : 0,
        ':stock'     => trim($row['Stock'] ?? '') === '' ? null : (int) $row['Stock'],
        ':featured'  => trim($row['Is featured?'] ?? '0') === '1' ? 1 : 0,
        ':published' => trim($row['Published'] ?? '1') === '1' ? 1 : 0,
        ':image'     => $images[0] ?? null,
    ]);

    $pid = (int) (q1('SELECT id FROM products WHERE sku = ?', [$sku])['id'] ?? 0);
    if (!$pid) {
        $skipped++;
        continue;
    }

    // Re-link images and categories from scratch so a re-run never accumulates
    // stale rows from a previous version of the CSV.
    db()->prepare('DELETE FROM product_images WHERE product_id = ?')->execute([$pid]);
    $imgSt = db()->prepare(
        'INSERT INTO product_images (product_id, url, position) VALUES (?, ?, ?)'
    );
    foreach ($images as $i => $url) {
        $imgSt->execute([$pid, $url, $i]);
    }

    db()->prepare('DELETE FROM product_categories WHERE product_id = ?')->execute([$pid]);
    $catSt = db()->prepare(
        'INSERT IGNORE INTO product_categories (product_id, category_id) VALUES (?, ?)'
    );
    foreach (explode(',', $row['Categories'] ?? '') as $path) {
        $path = trim($path);
        if ($path === '') {
            continue;
        }
        foreach (categoryPathIds($path) as $cid) {
            $catSt->execute([$pid, $cid]);
        }
    }

    $imported++;
}

db()->commit();
fclose($fh);

/* ---------------------------------------------------------------------------
   5. Report
   --------------------------------------------------------------------------- */
$ms   = round((microtime(true) - $t0) * 1000);
$cats = q1('SELECT COUNT(*) c FROM categories')['c'];
$imgs = q1('SELECT COUNT(*) c FROM product_images')['c'];

say('');
say("imported   : $imported products");
say("skipped    : $skipped rows");
say("categories : $cats");
say("images     : $imgs");
say("took       : {$ms}ms");
say('');
say('Done. Open  http://localhost/astro-dark/shop.php');
