<?php
/** PRODUCT DETAIL — one product, its gallery, and related items from its own category. */

require __DIR__ . '/app/catalog.php';
require __DIR__ . '/app/auth.php';

$slug = trim((string) ($_GET['slug'] ?? ''));
$p    = $slug !== '' ? q1('SELECT * FROM products WHERE slug = ? AND published = 1', [$slug]) : null;

if (!$p) {
    http_response_code(404);
    $pageTitle = 'Not found — SHINOBI';
    require __DIR__ . '/app/partials/header.php';
    echo '<div class="container empty-state" style="margin-top:160px">
            <h1 class="display">Product not found</h1>
            <p>That product does not exist or is no longer published.</p>
            <a class="btn btn--primary magnetic" href="shop.php">Back to shop</a>
          </div>';
    require __DIR__ . '/app/partials/footer.php';
    exit;
}

$pid    = (int) $p['id'];
$images = q('SELECT url FROM product_images WHERE product_id = ? ORDER BY position', [$pid]);
if (!$images && $p['image']) {
    $images = [['url' => $p['image']]];
}

$cats = q(
    'SELECT c.id, c.name, c.slug
       FROM categories c
       JOIN product_categories pc ON pc.category_id = c.id
      WHERE pc.product_id = ?
   ORDER BY c.depth',
    [$pid]
);

/* related — same category, excluding this product */
$related = [];
if ($cats) {
    $catIds = array_map(fn($c) => (int) $c['id'], $cats);
    $in     = implode(',', array_fill(0, count($catIds), '?'));
    $related = q(
        "SELECT DISTINCT p.id, p.slug, p.name, p.image, p.price, p.regular_price, p.sale_price
           FROM products p
           JOIN product_categories pc ON pc.product_id = p.id
          WHERE pc.category_id IN ($in) AND p.id <> ? AND p.published = 1
          ORDER BY RAND()
          LIMIT 6",
        array_merge($catIds, [$pid])
    );
}

$onSale = $p['sale_price'] !== null
       && $p['regular_price'] !== null
       && (float) $p['sale_price'] < (float) $p['regular_price'];
$off = $onSale ? round((1 - $p['sale_price'] / $p['regular_price']) * 100) : 0;

$pageTitle = $p['name'] . ' — SHINOBI';
$pageDesc  = mb_substr(strip_tags((string) ($p['short_description'] ?: $p['description'])), 0, 150);
$current   = 'Shop';
require __DIR__ . '/app/partials/header.php';
?>

<div class="container pdp">
  <nav class="crumbs" aria-label="Breadcrumb">
    <a href="shop.php">Shop</a>
    <?php foreach ($cats as $c): ?>
      <span>/</span><a href="shop.php?cat=<?= e($c['slug']) ?>"><?= e($c['name']) ?></a>
    <?php endforeach; ?>
  </nav>

  <div class="pdp__grid">
    <!-- GALLERY -->
    <div class="gallery">
      <div class="gallery__main">
        <img id="gmain" src="<?= e($images[0]['url'] ?? '') ?>" alt="<?= e($p['name']) ?>" />
        <?php if ($onSale): ?><span class="pcard__tag">−<?= $off ?>%</span><?php endif; ?>
      </div>

      <?php if (count($images) > 1): ?>
        <div class="gallery__thumbs">
          <?php foreach (array_slice($images, 0, 8) as $i => $img): ?>
            <button class="thumb <?= $i === 0 ? 'on' : '' ?>"
                    data-src="<?= e($img['url']) ?>"
                    aria-label="View image <?= $i + 1 ?>">
              <img src="<?= e($img['url']) ?>" alt="" loading="lazy" />
            </button>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>

    <!-- BUY BOX -->
    <div class="pdp__b">
      <span class="eyebrow">SKU <?= e($p['sku']) ?></span>
      <h1 class="display"><?= e($p['name']) ?></h1>

      <div class="pdp__price">
        <strong><?= money((float) $p['price']) ?></strong>
        <?php if ($onSale): ?>
          <s><?= money((float) $p['regular_price']) ?></s>
          <span class="save">Save <?= money((float) $p['regular_price'] - (float) $p['price']) ?></span>
        <?php endif; ?>
      </div>

      <p class="stock <?= $p['in_stock'] ? 'in' : 'out' ?>">
        <?= $p['in_stock'] ? 'In stock — ships within 24 hours' : 'Currently sold out' ?>
      </p>

      <?php if ($p['short_description']): ?>
        <p class="pdp__short"><?= e(strip_tags($p['short_description'])) ?></p>
      <?php endif; ?>

      <form class="pdp__acts" method="post" action="cart.php">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="add" />
        <input type="hidden" name="product_id" value="<?= (int) $p['id'] ?>" />

        <?php if ($p['in_stock']): ?>
          <input class="qty__in" type="number" name="qty" value="1" min="1" max="99" aria-label="Quantity" />
          <button class="btn btn--primary btn--lg magnetic" type="submit">Add to Cart</button>
        <?php else: ?>
          <button class="btn btn--primary btn--lg" type="button" disabled>Sold Out</button>
        <?php endif; ?>

        <a class="btn btn--ghost magnetic" href="shop.php">Keep browsing</a>
      </form>

      <ul class="pdp__specs">
        <li><span>SKU</span><span><?= e($p['sku']) ?></span></li>
        <?php if ($cats): ?>
          <li><span>Category</span><span><?= e(end($cats)['name']) ?></span></li>
        <?php endif; ?>
        <?php if ($p['stock'] !== null): ?>
          <li><span>Stock</span><span><?= (int) $p['stock'] ?> units</span></li>
        <?php endif; ?>
        <li><span>Authenticity</span><span>100% Original</span></li>
      </ul>
    </div>
  </div>

  <?php if ($p['description']): ?>
    <section class="pdp__desc">
      <h2 class="display display--sm">Description</h2>
      <div class="prose"><?= strip_tags((string) $p['description'], '<p><br><ul><ol><li><strong><em><b><i>') ?></div>
    </section>
  <?php endif; ?>

  <?php if ($related): ?>
    <section class="pdp__rel">
      <h2 class="display display--sm">You Might Also <span class="accent">Like</span></h2>
      <div class="product-grid product-grid--rel">
        <?php foreach ($related as $r): ?>
          <a class="pcard" href="product.php?slug=<?= e($r['slug']) ?>">
            <div class="pcard__img">
              <img src="<?= e($r['image']) ?>" alt="<?= e($r['name']) ?>" loading="lazy" />
            </div>
            <div class="pcard__b">
              <h3 class="pcard__t"><?= e($r['name']) ?></h3>
              <div class="pcard__p"><strong><?= money((float) $r['price']) ?></strong></div>
            </div>
          </a>
        <?php endforeach; ?>
      </div>
    </section>
  <?php endif; ?>
</div>

<script>
/* gallery — swap the main image, keep the active thumb marked */
document.querySelectorAll('.thumb').forEach((t) => {
  t.addEventListener('click', () => {
    document.getElementById('gmain').src = t.dataset.src;
    document.querySelectorAll('.thumb').forEach((x) => x.classList.remove('on'));
    t.classList.add('on');
  });
});
</script>

<?php require __DIR__ . '/app/partials/footer.php'; ?>
