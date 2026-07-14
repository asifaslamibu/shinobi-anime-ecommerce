<?php
require __DIR__ . '/app/catalog.php';
require __DIR__ . '/app/auth.php';

boot_session();

$no    = trim((string) ($_GET['no'] ?? ''));
$order = $no !== '' ? q1('SELECT * FROM orders WHERE order_no = ?', [$no]) : null;

if (!$order) {
    http_response_code(404);
    $pageTitle = 'Order not found — SHINOBI';
    require __DIR__ . '/app/partials/header.php';
    echo '<div class="container empty-state" style="margin-top:160px">
            <h1 class="display">Order not found</h1>
            <a class="btn btn--primary magnetic" href="shop.php">Back to shop</a>
          </div>';
    require __DIR__ . '/app/partials/footer.php';
    exit;
}

/**
 * Who may see this order?
 *  - the admin
 *  - the customer it belongs to
 *  - the guest who just placed it (their session id is stamped below)
 * Otherwise an order number would be enough to read a stranger's address.
 */
$user  = current_user();
$owner = ($user && (int) $order['user_id'] === (int) $user['id'])
      || is_admin()
      || (($_SESSION['just_ordered'] ?? '') === $order['order_no']);

if (!$owner && $order['user_id'] !== null) {
    http_response_code(403);
    exit('403 — that order is not yours.');
}
$_SESSION['just_ordered'] = $order['order_no'];

$items = q('SELECT * FROM order_items WHERE order_id = ?', [$order['id']]);

$pageTitle = 'Order ' . $order['order_no'] . ' — SHINOBI';
$current   = 'Account';
require __DIR__ . '/app/partials/header.php';
?>

<div class="container order-done">
  <div class="order-done__hd">
    <span class="tick" aria-hidden="true">
      <svg viewBox="0 0 24 24"><path d="m5 13 4.5 4.5L19 7"/></svg>
    </span>
    <span class="eyebrow">Order confirmed</span>
    <h1 class="display display--lg">Thank <span class="accent">You</span></h1>
    <p>Your order <strong><?= e($order['order_no']) ?></strong> is in.
       We’ve sent a confirmation to <?= e($order['email']) ?>.</p>
  </div>

  <div class="order-card">
    <div class="order-card__meta">
      <div><span>Order</span><strong><?= e($order['order_no']) ?></strong></div>
      <div><span>Date</span><strong><?= date('d M Y', strtotime($order['created_at'])) ?></strong></div>
      <div><span>Payment</span><strong><?= $order['payment'] === 'cod' ? 'Cash on delivery' : 'Card' ?></strong></div>
      <div><span>Status</span><strong class="st st--<?= e($order['status']) ?>"><?= e(ucfirst($order['status'])) ?></strong></div>
    </div>

    <ul class="summary__items">
      <?php foreach ($items as $i): ?>
        <li>
          <img src="<?= e($i['image']) ?>" alt="" loading="lazy" />
          <span class="summary__n"><?= e($i['name']) ?><em>× <?= (int) $i['qty'] ?></em></span>
          <strong><?= money((float) $i['line_total']) ?></strong>
        </li>
      <?php endforeach; ?>
    </ul>

    <div class="summary__row"><span>Subtotal</span><strong><?= money((float) $order['subtotal']) ?></strong></div>
    <div class="summary__row">
      <span>Shipping</span>
      <strong><?= (float) $order['shipping'] > 0 ? money((float) $order['shipping']) : 'Free' ?></strong>
    </div>
    <div class="summary__row summary__row--total">
      <span>Total</span><strong><?= money((float) $order['total']) ?></strong>
    </div>

    <div class="order-card__addr">
      <span class="eyebrow">Shipping to</span>
      <p>
        <?= e($order['full_name']) ?><br>
        <?= e($order['address']) ?><br>
        <?= e($order['city']) ?><?= $order['postcode'] ? ', ' . e($order['postcode']) : '' ?><br>
        <?= e($order['country']) ?>
        <?= $order['phone'] ? '<br>' . e($order['phone']) : '' ?>
      </p>
    </div>
  </div>

  <div class="order-done__acts">
    <a class="btn btn--primary magnetic" href="shop.php">Keep shopping</a>
    <?php if (is_logged_in()): ?>
      <a class="btn btn--ghost magnetic" href="account.php">My orders</a>
    <?php else: ?>
      <a class="btn btn--ghost magnetic" href="register.php">Create an account</a>
    <?php endif; ?>
  </div>
</div>

<?php require __DIR__ . '/app/partials/footer.php'; ?>
