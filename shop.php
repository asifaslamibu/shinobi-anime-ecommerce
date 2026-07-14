<?php
/**
 * SHOP — product listing.
 * Filter by category, search by name, sort, paginate.
 * Every user-supplied value reaches SQL as a bound parameter, never a string.
 */

require __DIR__ . '/app/db.php';

$perPage = (int) config('per_page');
$page    = max(1, (int) ($_GET['page'] ?? 1));
$q       = trim((string) ($_GET['q'] ?? ''));
$catSlug = trim((string) ($_GET['cat'] ?? ''));

/* sort — whitelisted. The user picks a KEY; they never supply SQL. */
$sorts = [
    'new'        => ['label' => 'Newest',      'sql' => 'p.id DESC'],
    'price_asc'  => ['label' => 'Price: Low',  'sql' => 'p.price IS NULL, p.price ASC'],
    'price_desc' => ['label' => 'Price: High', 'sql' => 'p.price IS NULL, p.price DESC'],
    'name'       => ['label' => 'A–Z',         'sql' => 'p.name ASC'],
];
$sort    = array_key_exists($_GET['sort'] ?? '', $sorts) ? $_GET['sort'] : 'new';
$orderBy = $sorts[$sort]['sql'];

/* ---------- build the WHERE clause ---------- */
$where  = ['p.published = 1'];
$params = [];
$joins  = '';

if ($catSlug !== '') {
    // match the category AND everything nested under it, so /shop.php?cat=manga
    // returns products filed under "Manga > Josei > Drama Romance" too
    $cat = q1('SELECT id, name FROM categories WHERE slug = ?', [$catSlug]);
    if ($cat) {
        $ids  = [(int) $cat['id']];
        $edge = $ids;
        while ($edge) {
            $in    = implode(',', array_fill(0, count($edge), '?'));
            $kids  = q("SELECT id FROM categories WHERE parent_id IN ($in)", $edge);
            $edge  = array_map(fn($r) => (int) $r['id'], $kids);
            $ids   = array_merge($ids, $edge);
        }
        $in      = implode(',', array_fill(0, count($ids), '?'));
        $joins  .= ' JOIN product_categories pc ON pc.product_id = p.id ';
        $where[] = "pc.category_id IN ($in)";
        $params  = array_merge($params, $ids);
    } else {
        $where[] = '1 = 0';   // unknown category -> no results, not all results
    }
}

if ($q !== '') {
    $where[]  = '(p.name LIKE ? OR p.sku LIKE ?)';
    $params[] = '%' . $q . '%';
    $params[] = '%' . $q . '%';
}

$whereSql = implode(' AND ', $where);

/* ---------- count, then fetch the page ---------- */
$total = (int) q1(
    "SELECT COUNT(DISTINCT p.id) c FROM products p $joins WHERE $whereSql",
    $params
)['c'];

$pages  = max(1, (int) ceil($total / $perPage));
$page   = min($page, $pages);
$offset = ($page - 1) * $perPage;

$products = q(
    "SELECT DISTINCT p.id, p.slug, p.name, p.sku, p.image,
            p.price, p.regular_price, p.sale_price, p.in_stock
       FROM products p
       $joins
      WHERE $whereSql
   ORDER BY $orderBy
      LIMIT $perPage OFFSET $offset",     // both are ints derived above, never user text
    $params
);

/* ---------- sidebar: top-level categories with live counts ---------- */
$topCats = q(
    "SELECT c.id, c.name, c.slug, COUNT(DISTINCT pc.product_id) AS n
       FROM categories c
       LEFT JOIN product_categories pc ON pc.category_id = c.id
      WHERE c.parent_id IS NULL
   GROUP BY c.id, c.name, c.slug
   ORDER BY n DESC"
);

/** Rebuild the current URL with one param changed — keeps filters sticky. */
function url(array $overrides = []): string
{
    $p = array_merge($_GET, $overrides);
    $p = array_filter($p, fn($v) => $v !== '' && $v !== null);
    return 'shop.php' . ($p ? '?' . http_build_query($p) : '');
}

$activeCat = $catSlug !== '' ? q1('SELECT name FROM categories WHERE slug = ?', [$catSlug]) : null;

$pageTitle = $activeCat ? $activeCat['name'] . ' — SHINOBI' : 'Shop — SHINOBI';
$current   = 'Shop';
require __DIR__ . '/app/partials/header.php';
?>

<section class="shop-head">
  <div class="container">
    <span class="eyebrow">
      <?= $q !== '' ? 'Search results' : ($activeCat ? 'Collection' : 'All Products') ?>
    </span>
    <h1 class="display display--lg">
      <?php if ($q !== ''): ?>
        <span class="accent"><?= e($q) ?></span>
      <?php elseif ($activeCat): ?>
        <?= e($activeCat['name']) ?>
      <?php else: ?>
        The <span class="accent">Collection</span>
      <?php endif; ?>
    </h1>
    <p class="shop-count"><strong><?= number_format($total) ?></strong> products</p>
  </div>
</section>

<div class="container shop-layout">

  <!-- FILTERS -->
  <aside class="filters">
    <h2 class="filters__t">Categories</h2>
    <ul class="filters__list">
      <li>
        <a href="<?= e(url(['cat' => null, 'page' => null])) ?>"
           class="<?= $catSlug === '' ? 'on' : '' ?>">
          All <span><?= number_format((int) q1('SELECT COUNT(*) c FROM products WHERE published = 1')['c']) ?></span>
        </a>
      </li>
      <?php foreach ($topCats as $c): ?>
        <li>
          <a href="<?= e(url(['cat' => $c['slug'], 'page' => null])) ?>"
             class="<?= $catSlug === $c['slug'] ? 'on' : '' ?>">
            <?= e($c['name']) ?> <span><?= number_format((int) $c['n']) ?></span>
          </a>
        </li>
      <?php endforeach; ?>
    </ul>

    <?php if ($q !== '' || $catSlug !== ''): ?>
      <a class="btn btn--ghost btn--sm" href="shop.php">Clear filters</a>
    <?php endif; ?>
  </aside>

  <!-- RESULTS -->
  <section class="results">
    <div class="results__bar">
      <span class="small">
        Showing <?= $total ? number_format($offset + 1) : 0 ?>–<?= number_format(min($offset + $perPage, $total)) ?>
        of <?= number_format($total) ?>
      </span>
      <div class="sorts">
        <?php foreach ($sorts as $key => $s): ?>
          <a href="<?= e(url(['sort' => $key, 'page' => null])) ?>"
             class="<?= $sort === $key ? 'on' : '' ?>"><?= e($s['label']) ?></a>
        <?php endforeach; ?>
      </div>
    </div>

    <?php if (!$products): ?>
      <div class="empty-state">
        <h3 class="display display--sm">Nothing found</h3>
        <p>No products match<?= $q !== '' ? ' “' . e($q) . '”' : ' that filter' ?>.</p>
        <a class="btn btn--primary magnetic" href="shop.php">Browse everything</a>
      </div>
    <?php else: ?>
      <div class="product-grid">
        <?php foreach ($products as $p):
          $onSale = $p['sale_price'] !== null
                 && $p['regular_price'] !== null
                 && (float) $p['sale_price'] < (float) $p['regular_price'];
          $off = $onSale
               ? round((1 - $p['sale_price'] / $p['regular_price']) * 100)
               : 0;
        ?>
          <a class="pcard reveal" href="product.php?slug=<?= e($p['slug']) ?>">
            <div class="pcard__img">
              <img src="<?= e($p['image']) ?>" alt="<?= e($p['name']) ?>"
                   loading="lazy" decoding="async" width="300" height="400" />
              <?php if ($onSale): ?>
                <span class="pcard__tag">−<?= $off ?>%</span>
              <?php endif; ?>
              <?php if (!$p['in_stock']): ?>
                <span class="pcard__tag pcard__tag--out">Sold out</span>
              <?php endif; ?>
            </div>
            <div class="pcard__b">
              <h3 class="pcard__t"><?= e($p['name']) ?></h3>
              <div class="pcard__p">
                <strong><?= money((float) $p['price']) ?></strong>
                <?php if ($onSale): ?>
                  <s><?= money((float) $p['regular_price']) ?></s>
                <?php endif; ?>
              </div>
            </div>
          </a>
        <?php endforeach; ?>
      </div>

      <?php if ($pages > 1): ?>
        <nav class="pager" aria-label="Pagination">
          <?php if ($page > 1): ?>
            <a class="pager__b" href="<?= e(url(['page' => $page - 1])) ?>">← Prev</a>
          <?php endif; ?>

          <?php
          // a compact window around the current page rather than 14 numbers
          $from = max(1, $page - 2);
          $to   = min($pages, $page + 2);
          for ($i = $from; $i <= $to; $i++): ?>
            <a class="pager__b <?= $i === $page ? 'on' : '' ?>"
               href="<?= e(url(['page' => $i])) ?>"><?= $i ?></a>
          <?php endfor; ?>

          <?php if ($page < $pages): ?>
            <a class="pager__b" href="<?= e(url(['page' => $page + 1])) ?>">Next →</a>
          <?php endif; ?>
        </nav>
      <?php endif; ?>
    <?php endif; ?>
  </section>
</div>

<?php require __DIR__ . '/app/partials/footer.php'; ?>
