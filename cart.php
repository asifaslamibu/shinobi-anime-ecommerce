<?php
require __DIR__ . '/app/catalog.php';
require __DIR__ . '/app/cart.php';

boot_session();
$flash = '';

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    csrf_check();
    $action = (string) ($_POST['action'] ?? '');
    $pid    = (int) ($_POST['product_id'] ?? 0);

    switch ($action) {
        case 'add':
            $flash = cart_add($pid, (int) ($_POST['qty'] ?? 1))
                ? 'Added to cart.'
                : 'That product is unavailable.';
            break;

        case 'update':
            cart_set($pid, (int) ($_POST['qty'] ?? 1));
            $flash = 'Cart updated.';
            break;

        case 'remove':
            cart_remove($pid);
            $flash = 'Item removed.';
            break;

        case 'clear':
            cart_clear();
            $flash = 'Cart cleared.';
            break;
    }

    // POST -> redirect -> GET, so a refresh doesn't re-add the item
    $_SESSION['flash'] = $flash;
    header('Location: cart.php');
    exit;
}

$flash = $_SESSION['flash'] ?? '';
unset($_SESSION['flash']);

$items  = cart_items();
$totals = cart_totals();

$pageTitle = 'Cart — SHINOBI';
$current   = 'Cart';
require __DIR__ . '/app/partials/header.php';
?>

<section class="shop-head">
  <div class="container">
    <span class="eyebrow">Your Cart</span>
    <h1 class="display display--lg">Shopping <span class="accent">Cart</span></h1>
    <p class="shop-count"><strong><?= count($items) ?></strong> <?= count($items) === 1 ? 'item' : 'items' ?></p>
  </div>
</section>

<div class="container cart-wrap">
  <?php if ($flash): ?><p class="alert alert--ok"><?= e($flash) ?></p><?php endif; ?>

  <?php if (!$items): ?>
    <div class="empty-state">
      <h2 class="display display--sm">Your cart is empty</h2>
      <p>Nothing here yet. Go find something worth collecting.</p>
      <a class="btn btn--primary magnetic" href="shop.php">Browse the shop</a>
    </div>
  <?php else: ?>

    <div class="cart-grid">
      <!-- LINES -->
      <div class="cart-lines">
        <?php foreach ($items as $i): ?>
          <div class="cline">
            <a class="cline__img" href="product.php?slug=<?= e($i['slug']) ?>">
              <img src="<?= e($i['image']) ?>" alt="<?= e($i['name']) ?>" loading="lazy" />
            </a>

            <div class="cline__b">
              <a class="cline__t" href="product.php?slug=<?= e($i['slug']) ?>"><?= e($i['name']) ?></a>
              <span class="cline__u"><?= money($i['unit_price']) ?> each</span>

              <form method="post" class="qty">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="update" />
                <input type="hidden" name="product_id" value="<?= (int) $i['id'] ?>" />
                <input type="number" name="qty" value="<?= (int) $i['qty'] ?>" min="1" max="99"
                       aria-label="Quantity" onchange="this.form.submit()" />
                <button class="qty__save" type="submit">Update</button>
              </form>
            </div>

            <div class="cline__r">
              <strong><?= money($i['line_total']) ?></strong>
              <form method="post">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="remove" />
                <input type="hidden" name="product_id" value="<?= (int) $i['id'] ?>" />
                <button class="cline__x" type="submit" aria-label="Remove">Remove</button>
              </form>
            </div>
          </div>
        <?php endforeach; ?>

        <form method="post" class="cart-clear">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="clear" />
          <button class="btn btn--ghost btn--sm" type="submit">Clear cart</button>
        </form>
      </div>

      <!-- SUMMARY -->
      <aside class="summary">
        <h2 class="summary__t">Order Summary</h2>

        <div class="summary__row">
          <span>Subtotal</span><strong><?= money($totals['subtotal']) ?></strong>
        </div>
        <div class="summary__row">
          <span>Shipping</span>
          <strong><?= $totals['shipping'] > 0 ? money($totals['shipping']) : 'Free' ?></strong>
        </div>

        <?php if ($totals['to_free_ship'] > 0): ?>
          <p class="summary__note">
            Spend <strong><?= money($totals['to_free_ship']) ?></strong> more for free shipping.
          </p>
        <?php endif; ?>

        <div class="summary__row summary__row--total">
          <span>Total</span><strong><?= money($totals['total']) ?></strong>
        </div>

        <a class="btn btn--primary btn--lg magnetic" href="checkout.php">Checkout</a>
        <a class="btn btn--ghost magnetic" href="shop.php">Keep shopping</a>
      </aside>
    </div>
  <?php endif; ?>
</div>

<?php require __DIR__ . '/app/partials/footer.php'; ?>
