<?php
/**
 * CART — lives in the session, so a guest can shop before signing in.
 *
 * The session stores ONLY product_id => qty. Prices, names and stock are
 * always re-read from the database. Never trust a price that came back from
 * the browser — that's how you get a $2,000 statue bought for a penny.
 */

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/auth.php';

function cart_raw(): array
{
    boot_session();
    return $_SESSION['cart'] ?? [];
}

function cart_save(array $c): void
{
    boot_session();
    $_SESSION['cart'] = $c;
}

function cart_add(int $productId, int $qty = 1): bool
{
    $p = q1('SELECT id, in_stock FROM products WHERE id = ? AND published = 1', [$productId]);
    if (!$p || !$p['in_stock']) {
        return false;
    }
    $c = cart_raw();
    $c[$productId] = min(99, ($c[$productId] ?? 0) + max(1, $qty));
    cart_save($c);
    return true;
}

function cart_set(int $productId, int $qty): void
{
    $c = cart_raw();
    if ($qty <= 0) {
        unset($c[$productId]);
    } else {
        $c[$productId] = min(99, $qty);
    }
    cart_save($c);
}

function cart_remove(int $productId): void
{
    $c = cart_raw();
    unset($c[$productId]);
    cart_save($c);
}

function cart_clear(): void
{
    boot_session();
    unset($_SESSION['cart']);
}

/** Total item count — what the nav badge shows. */
function cart_count(): int
{
    return array_sum(cart_raw());
}

/** Hydrate the cart: join the session quantities against live product rows. */
function cart_items(): array
{
    $c = cart_raw();
    if (!$c) {
        return [];
    }

    $ids = array_map('intval', array_keys($c));
    $in  = implode(',', array_fill(0, count($ids), '?'));

    $rows = q(
        "SELECT id, slug, name, image, price, regular_price, sale_price, in_stock
           FROM products
          WHERE id IN ($in) AND published = 1",
        $ids
    );

    $items = [];
    foreach ($rows as $r) {
        $qty  = (int) $c[$r['id']];
        $unit = (float) $r['price'];
        $items[] = $r + [
            'qty'        => $qty,
            'unit_price' => $unit,
            'line_total' => round($unit * $qty, 2),
        ];
    }
    return $items;
}

/** Money summary. Free shipping is a real rule, not a badge. */
function cart_totals(): array
{
    $subtotal = 0.0;
    foreach (cart_items() as $i) {
        $subtotal += $i['line_total'];
    }
    $shipping = ($subtotal > 0 && $subtotal < 50) ? 4.99 : 0.0;

    return [
        'subtotal'       => round($subtotal, 2),
        'shipping'       => $shipping,
        'total'          => round($subtotal + $shipping, 2),
        'free_ship_at'   => 50.0,
        'to_free_ship'   => max(0, round(50 - $subtotal, 2)),
    ];
}

/**
 * Turn the cart into a real order. Wrapped in a transaction: an order with
 * no items, or items with no order, is worse than a failed checkout.
 *
 * @return array{0:bool,1:string} [ok, order_no or error]
 */
function place_order(array $f): array
{
    $items = cart_items();
    if (!$items) {
        return [false, 'Your cart is empty.'];
    }

    $t    = cart_totals();
    $user = current_user();

    try {
        db()->beginTransaction();

        $st = db()->prepare(
            'INSERT INTO orders
                (order_no, user_id, email, full_name, phone, address, city,
                 postcode, country, note, payment, status, subtotal, shipping, total)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $st->execute([
            'TMP',                       // real number needs the id; set below
            $user['id'] ?? null,
            $f['email'],
            $f['full_name'],
            $f['phone']    ?: null,
            $f['address'],
            $f['city'],
            $f['postcode'] ?: null,
            $f['country'],
            $f['note']     ?: null,
            $f['payment'],
            $f['payment'] === 'card' ? 'paid' : 'pending',
            $t['subtotal'],
            $t['shipping'],
            $t['total'],
        ]);

        $orderId = (int) db()->lastInsertId();
        $orderNo = 'SHB-' . str_pad((string) $orderId, 6, '0', STR_PAD_LEFT);
        db()->prepare('UPDATE orders SET order_no = ? WHERE id = ?')
            ->execute([$orderNo, $orderId]);

        $ist = db()->prepare(
            'INSERT INTO order_items
                (order_id, product_id, name, image, unit_price, qty, line_total)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        );
        foreach ($items as $i) {
            $ist->execute([
                $orderId,
                $i['id'],
                $i['name'],       // snapshotted — a later price change must not
                $i['image'],      // rewrite what this customer actually paid
                $i['unit_price'],
                $i['qty'],
                $i['line_total'],
            ]);
        }

        db()->commit();
        cart_clear();
        return [true, $orderNo];
    } catch (Throwable $ex) {
        if (db()->inTransaction()) {
            db()->rollBack();
        }
        return [false, 'Could not place the order. Please try again.'];
    }
}
