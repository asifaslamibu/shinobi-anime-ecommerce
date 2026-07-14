<?php
/**
 * Product card — the atom of every grid and rail on the site.
 * Expects $p (a product row). Include it; never copy-paste the markup.
 */
$off = discount($p);
?>
<a class="pcard" href="product.php?slug=<?= e($p['slug']) ?>">
  <div class="pcard__img">
    <img src="<?= e($p['image']) ?>" alt="<?= e($p['name']) ?>"
         loading="lazy" decoding="async" />
    <?php if ($off): ?>
      <span class="pcard__tag">−<?= $off ?>%</span>
    <?php endif; ?>
    <?php if (isset($p['in_stock']) && !$p['in_stock']): ?>
      <span class="pcard__tag pcard__tag--out">Sold out</span>
    <?php endif; ?>
  </div>
  <div class="pcard__b">
    <h3 class="pcard__t"><?= e($p['name']) ?></h3>
    <div class="pcard__p">
      <strong><?= money((float) $p['price']) ?></strong>
      <?php if ($off): ?>
        <s><?= money((float) $p['regular_price']) ?></s>
      <?php endif; ?>
    </div>
  </div>
</a>
