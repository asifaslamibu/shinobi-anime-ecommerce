<?php
require __DIR__ . '/app/catalog.php';
require __DIR__ . '/app/auth.php';

require_login();
$user = current_user();

$orders = q(
    'SELECT o.*, COUNT(oi.id) AS n_items
       FROM orders o
       LEFT JOIN order_items oi ON oi.order_id = o.id
      WHERE o.user_id = ?
   GROUP BY o.id
   ORDER BY o.id DESC',
    [$user['id']]
);

$spent = array_sum(array_map(fn($o) => (float) $o['total'], $orders));

$pageTitle = 'My Account — SHINOBI';
$current   = 'Account';
require __DIR__ . '/app/partials/header.php';
?>

<section class="shop-head">
  <div class="container">
    <span class="eyebrow">My Account</span>
    <h1 class="display display--lg">Hey, <span class="accent"><?= e($user['name']) ?></span></h1>
    <p class="shop-count">
      <strong><?= count($orders) ?></strong> <?= count($orders) === 1 ? 'order' : 'orders' ?>
      · <strong><?= money($spent) ?></strong> spent
    </p>
  </div>
</section>

<div class="container acct">
  <aside class="acct__side">
    <div class="acct__me">
      <strong><?= e($user['name']) ?></strong>
      <span><?= e($user['email']) ?></span>
      <?php if (is_admin()): ?>
        <span class="role">Admin</span>
      <?php endif; ?>
    </div>
    <?php if (is_admin()): ?>
      <a class="btn btn--ghost btn--sm" href="admin/index.php">Admin panel</a>
    <?php endif; ?>
    <a class="btn btn--ghost btn--sm" href="logout.php">Sign out</a>
  </aside>

  <section class="acct__main">
    <h2 class="summary__t">Order History</h2>

    <?php if (!$orders): ?>
      <div class="empty-state">
        <h3 class="display display--sm">No orders yet</h3>
        <p>When you buy something, it shows up here.</p>
        <a class="btn btn--primary magnetic" href="shop.php">Start shopping</a>
      </div>
    <?php else: ?>
      <div class="orders">
        <?php foreach ($orders as $o): ?>
          <a class="orow" href="order.php?no=<?= e($o['order_no']) ?>">
            <div>
              <strong><?= e($o['order_no']) ?></strong>
              <span><?= date('d M Y', strtotime($o['created_at'])) ?> · <?= (int) $o['n_items'] ?> items</span>
            </div>
            <span class="st st--<?= e($o['status']) ?>"><?= e(ucfirst($o['status'])) ?></span>
            <strong class="orow__t"><?= money((float) $o['total']) ?></strong>
          </a>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </section>
</div>

<?php require __DIR__ . '/app/partials/footer.php'; ?>
