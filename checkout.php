<?php
require __DIR__ . '/app/catalog.php';
require __DIR__ . '/app/cart.php';

boot_session();

$items  = cart_items();
$totals = cart_totals();

// nothing to check out — don't render an empty form
if (!$items) {
    header('Location: cart.php');
    exit;
}

$user = current_user();
$err  = '';

$f = [
    'full_name' => $user['name']  ?? '',
    'email'     => $user['email'] ?? '',
    'phone'     => '',
    'address'   => '',
    'city'      => '',
    'postcode'  => '',
    'country'   => 'United States',
    'note'      => '',
    'payment'   => 'cod',
];

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    csrf_check();

    foreach ($f as $k => $_) {
        $f[$k] = trim((string) ($_POST[$k] ?? ''));
    }
    $f['payment'] = in_array($f['payment'], ['cod', 'card'], true) ? $f['payment'] : 'cod';

    if ($f['full_name'] === '' || $f['address'] === '' || $f['city'] === '') {
        $err = 'Fill in your name, address and city.';
    } elseif (!filter_var($f['email'], FILTER_VALIDATE_EMAIL)) {
        $err = 'Enter a valid email address.';
    } else {
        [$ok, $res] = place_order($f);
        if ($ok) {
            header('Location: order.php?no=' . urlencode($res));
            exit;
        }
        $err = $res;
    }
}

$pageTitle = 'Checkout — SHINOBI';
$current   = 'Cart';
require __DIR__ . '/app/partials/header.php';
?>

<section class="shop-head">
  <div class="container">
    <span class="eyebrow">Almost there</span>
    <h1 class="display display--lg"><span class="accent">Checkout</span></h1>
  </div>
</section>

<div class="container cart-wrap">
  <?php if ($err): ?><p class="alert alert--err"><?= e($err) ?></p><?php endif; ?>

  <?php if (!$user): ?>
    <p class="alert alert--info">
      Checking out as a guest. <a href="login.php?next=checkout.php">Sign in</a>
      to save this order to your account.
    </p>
  <?php endif; ?>

  <form method="post" class="cart-grid">
    <?= csrf_field() ?>

    <!-- DETAILS -->
    <div class="checkout-form">
      <h2 class="summary__t">Delivery Details</h2>

      <div class="form form--2">
        <label>
          <span>Full name *</span>
          <input type="text" name="full_name" required value="<?= e($f['full_name']) ?>" />
        </label>
        <label>
          <span>Email *</span>
          <input type="email" name="email" required value="<?= e($f['email']) ?>" />
        </label>
        <label>
          <span>Phone</span>
          <input type="text" name="phone" value="<?= e($f['phone']) ?>" />
        </label>
        <label>
          <span>Postcode</span>
          <input type="text" name="postcode" value="<?= e($f['postcode']) ?>" />
        </label>
        <label class="span2">
          <span>Address *</span>
          <input type="text" name="address" required value="<?= e($f['address']) ?>" />
        </label>
        <label>
          <span>City *</span>
          <input type="text" name="city" required value="<?= e($f['city']) ?>" />
        </label>
        <label>
          <span>Country</span>
          <input type="text" name="country" value="<?= e($f['country']) ?>" />
        </label>
        <label class="span2">
          <span>Order note</span>
          <input type="text" name="note" placeholder="Anything we should know?" value="<?= e($f['note']) ?>" />
        </label>
      </div>

      <h2 class="summary__t" style="margin-top:var(--s8)">Payment</h2>
      <div class="pay">
        <label class="pay__opt">
          <input type="radio" name="payment" value="cod" <?= $f['payment'] === 'cod' ? 'checked' : '' ?> />
          <span><strong>Cash on Delivery</strong><em>Pay when it arrives</em></span>
        </label>
        <label class="pay__opt">
          <input type="radio" name="payment" value="card" <?= $f['payment'] === 'card' ? 'checked' : '' ?> />
          <span><strong>Card (demo)</strong><em>No real gateway connected yet</em></span>
        </label>
      </div>
    </div>

    <!-- SUMMARY -->
    <aside class="summary">
      <h2 class="summary__t">Your Order</h2>

      <ul class="summary__items">
        <?php foreach ($items as $i): ?>
          <li>
            <img src="<?= e($i['image']) ?>" alt="" loading="lazy" />
            <span class="summary__n"><?= e($i['name']) ?><em>× <?= (int) $i['qty'] ?></em></span>
            <strong><?= money($i['line_total']) ?></strong>
          </li>
        <?php endforeach; ?>
      </ul>

      <div class="summary__row"><span>Subtotal</span><strong><?= money($totals['subtotal']) ?></strong></div>
      <div class="summary__row">
        <span>Shipping</span>
        <strong><?= $totals['shipping'] > 0 ? money($totals['shipping']) : 'Free' ?></strong>
      </div>
      <div class="summary__row summary__row--total">
        <span>Total</span><strong><?= money($totals['total']) ?></strong>
      </div>

      <button class="btn btn--primary btn--lg magnetic" type="submit">Place order</button>
      <a class="btn btn--ghost magnetic" href="cart.php">Back to cart</a>
    </aside>
  </form>
</div>

<?php require __DIR__ . '/app/partials/footer.php'; ?>
