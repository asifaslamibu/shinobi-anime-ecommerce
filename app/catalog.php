<?php
/**
 * CATALOG — every read the site does against the product tables lives here.
 * Pages call these; pages never write SQL of their own.
 */

require_once __DIR__ . '/db.php';

/** Site-wide counters for the hero. Real numbers, not decoration. */
function stats(): array
{
    static $s;
    return $s ??= [
        'products'   => (int) q1('SELECT COUNT(*) c FROM products WHERE published = 1')['c'],
        'categories' => (int) q1('SELECT COUNT(*) c FROM categories')['c'],
        'in_stock'   => (int) q1('SELECT COUNT(*) c FROM products WHERE published = 1 AND in_stock = 1')['c'],
    ];
}

/** Top-level categories with a live product count and a cover image. */
function topCategories(int $limit = 3): array
{
    $cats = q(
        "SELECT c.id, c.name, c.slug, COUNT(DISTINCT pc.product_id) AS n
           FROM categories c
           JOIN product_categories pc ON pc.category_id = c.id
          WHERE c.parent_id IS NULL
       GROUP BY c.id, c.name, c.slug
       ORDER BY n DESC
          LIMIT $limit"
    );

    // three covers per category for the card art
    foreach ($cats as &$c) {
        $c['covers'] = array_column(
            q(
                'SELECT p.image
                   FROM products p
                   JOIN product_categories pc ON pc.product_id = p.id
                  WHERE pc.category_id = ? AND p.published = 1 AND p.image IS NOT NULL
               ORDER BY p.id DESC
                  LIMIT 3',
                [$c['id']]
            ),
            'image'
        );
    }
    return $cats;
}

/**
 * Products inside a category (and everything nested under it), newest first.
 * Passing 'manga' also returns things filed under "Manga > Shonen > ...".
 */
function productsInCategory(string $slug, int $limit = 3): array
{
    $cat = q1('SELECT id FROM categories WHERE slug = ?', [$slug]);
    if (!$cat) {
        return [];
    }

    // walk down the tree so a top-level slug picks up its children too
    $ids  = [(int) $cat['id']];
    $edge = $ids;
    while ($edge) {
        $in   = implode(',', array_fill(0, count($edge), '?'));
        $kids = q("SELECT id FROM categories WHERE parent_id IN ($in)", $edge);
        $edge = array_map(fn($r) => (int) $r['id'], $kids);
        $ids  = array_merge($ids, $edge);
    }

    $in    = implode(',', array_fill(0, count($ids), '?'));
    $limit = max(1, min(24, $limit));   // an int we control, never user text

    return q(
        "SELECT DISTINCT p.id, p.slug, p.name, p.image,
                p.price, p.regular_price, p.sale_price, p.in_stock
           FROM products p
           JOIN product_categories pc ON pc.product_id = p.id
          WHERE pc.category_id IN ($in)
            AND p.published = 1
            AND p.image IS NOT NULL
       ORDER BY p.id DESC
          LIMIT $limit",
        $ids
    );
}

/** Newest arrivals. */
function newArrivals(int $limit = 8): array
{
    return q(
        "SELECT id, slug, name, image, price, regular_price, sale_price, in_stock
           FROM products
          WHERE published = 1
       ORDER BY id DESC
          LIMIT $limit"
    );
}

/** Biggest discounts — the deals rail. Ordered by how much you actually save. */
function bestDeals(int $limit = 8): array
{
    return q(
        "SELECT id, slug, name, image, price, regular_price, sale_price, in_stock,
                (regular_price - sale_price) AS saving,
                ROUND((1 - sale_price / regular_price) * 100) AS pct
           FROM products
          WHERE published = 1
            AND sale_price IS NOT NULL
            AND regular_price > 0
            AND sale_price < regular_price
       ORDER BY pct DESC, saving DESC
          LIMIT $limit"
    );
}

/** One product to headline the hero — the deepest discount in stock. */
function heroProduct(): ?array
{
    return q1(
        'SELECT id, slug, name, image, price, regular_price, sale_price
           FROM products
          WHERE published = 1 AND in_stock = 1
            AND sale_price IS NOT NULL AND regular_price > 0
       ORDER BY (regular_price - sale_price) DESC
          LIMIT 1'
    );
}

/** Discount % for a product row, or 0. */
function discount(array $p): int
{
    if (empty($p['sale_price']) || empty($p['regular_price'])) {
        return 0;
    }
    if ((float) $p['sale_price'] >= (float) $p['regular_price']) {
        return 0;
    }
    return (int) round((1 - $p['sale_price'] / $p['regular_price']) * 100);
}
