<?php
/** ADMIN — orders dashboard. Gated by role, not by an unguessable URL. */

require __DIR__ . '/../app/catalog.php';
require __DIR__ . '/../app/auth.php';

require_admin();

/* update an order's status */
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    csrf_check();
    $id     = (int) ($_POST['order_id'] ?? 0);
    $status = (string) ($_POST['status'] ?? '');
    $allowed = ['pending', 'paid', 'shipped', 'delivered', 'cancelled'];

    if ($id && in_array($status, $allowed, true)) {   // whitelist — never trust the POST
        db()->prepare('UPDATE orders SET status = ? WHERE id = ?')->execute([$status, $id]);
    }
    header('Location: index.php');
    exit;
}

$filter  = (string) ($_GET['status'] ?? '');
$allowed = ['pending', 'paid', 'shipped', 'delivered', 'cancelled'];

$where  = '';
$params = [];
if (in_array($filter, $allowed, true)) {
    $where  = 'WHERE o.status = ?';
    $params = [$filter];
}

$orders = q(
    "SELECT o.*, COUNT(oi.id) AS n_items
       FROM orders o
       LEFT JOIN order_items oi ON oi.order_id = o.id
       $where
   GROUP BY o.id
   ORDER BY o.id DESC
      LIMIT 100",
    $params
);

$kpi = [
    'orders'   => (int) q1('SELECT COUNT(*) c FROM orders')['c'],
    'revenue'  => (float) (q1("SELECT SUM(total) s FROM orders WHERE status <> 'cancelled'")['s'] ?? 0),
    'pending'  => (int) q1("SELECT COUNT(*) c FROM orders WHERE status = 'pending'")['c'],
    'customers'=> (int) q1("SELECT COUNT(*) c FROM users WHERE role = 'customer'")['c'],
    'products' => (int) q1('SELECT COUNT(*) c FROM products')['c'],
    'subs'     => (int) q1('SELECT COUNT(*) c FROM subscribers')['c'],
];

$pageTitle = 'Admin — SHINOBI';
$current   = 'Admin';
$assets    = '../';                       // admin sits one level down
require __DIR__ . '/../app/partials/header.php';
?>

<section class="shop-head">
  <div class="container">
    <span class="eyebrow">Admin</span>
    <h1 class="display display--lg">Order <span class="accent">Dashboard</span></h1>
  </div>
</section>

<div class="container" style="padding-bottom:var(--s12)">

  <div class="kpis">
    <div class="kpi"><span>Revenue</span><strong><?= money($kpi['revenue']) ?></strong></div>
    <div class="kpi"><span>Orders</span><strong><?= number_format($kpi['orders']) ?></strong></div>
    <div class="kpi"><span>Pending</span><strong><?= number_format($kpi['pending']) ?></strong></div>
    <div class="kpi"><span>Customers</span><strong><?= number_format($kpi['customers']) ?></strong></div>
    <div class="kpi"><span>Products</span><strong><?= number_format($kpi['products']) ?></strong></div>
    <div class="kpi"><span>Subscribers</span><strong><?= number_format($kpi['subs']) ?></strong></div>
  </div>

  <div class="sorts" style="margin:var(--s8) 0">
    <a href="index.php" class="<?= $filter === '' ? 'on' : '' ?>">All</a>
    <?php foreach ($allowed as $s): ?>
      <a href="?status=<?= e($s) ?>" class="<?= $filter === $s ? 'on' : '' ?>"><?= e(ucfirst($s)) ?></a>
    <?php endforeach; ?>
  </div>

  <?php if (!$orders): ?>
    <div class="empty-state">
      <h3 class="display display--sm">No orders</h3>
      <p>Nothing matches that filter yet.</p>
    </div>
  <?php else: ?>
    <div class="table-wrap">
      <table class="atable">
        <thead>
          <tr>
            <th>Order</th><th>Customer</th><th>Items</th><th>Total</th>
            <th>Placed</th><th>Status</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($orders as $o): ?>
            <tr>
              <td><a href="../order.php?no=<?= e($o['order_no']) ?>"><?= e($o['order_no']) ?></a></td>
              <td>
                <?= e($o['full_name']) ?><br>
                <span class="dim"><?= e($o['email']) ?></span>
              </td>
              <td><?= (int) $o['n_items'] ?></td>
              <td><strong><?= money((float) $o['total']) ?></strong></td>
              <td class="dim"><?= date('d M Y', strtotime($o['created_at'])) ?></td>
              <td>
                <form method="post" class="stform">
                  <?= csrf_field() ?>
                  <input type="hidden" name="order_id" value="<?= (int) $o['id'] ?>" />
                  <select name="status" onchange="this.form.submit()">
                    <?php foreach ($allowed as $s): ?>
                      <option value="<?= e($s) ?>" <?= $o['status'] === $s ? 'selected' : '' ?>>
                        <?= e(ucfirst($s)) ?>
                      </option>
                    <?php endforeach; ?>
                  </select>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>

<?php require __DIR__ . '/../app/partials/footer.php'; ?>
