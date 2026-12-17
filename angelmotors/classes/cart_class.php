<?php
/*
 * AI Declaration
 * AI Usage: 30%
 * Reason: I understood the core concepts from the labs. AI was used to
 * help implement them correctly and efficiently.
 */
/**
 * Shopping cart. Rows belong to a logged-in user (user_id) or, for guests,
 * to a random key kept in the session (session_key). When a guest logs in
 * or registers, their guest cart is merged into their account cart.
 *
 * Quantities are always capped at the product's current stock.
 */

declare(strict_types=1);

final class Cart extends Model
{
    public const MAX_QTY = 20;

    /** [column, value] identifying the current cart owner. */
    private function owner(): array
    {
        if (Auth::check()) {
            return ['user_id', (int) Auth::id()];
        }
        return ['session_key', self::guestKey()];
    }

    public static function guestKey(): string
    {
        if (empty($_SESSION['cart_key']) || !is_string($_SESSION['cart_key'])) {
            $_SESSION['cart_key'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['cart_key'];
    }

    /** Cart lines with live product data. Inactive products are skipped. */
    public function items(): array
    {
        [$col, $val] = $this->owner();
        $rows = $this->fetchAll(
            "SELECT ct.product_id, ct.quantity,
                    p.name, p.slug, p.sku, p.price, p.compare_at_price, p.stock_qty, p.low_stock_threshold,
                    p.is_genuine, b.name AS brand_name, c.icon AS category_icon,
                    (SELECT i.path FROM am_product_images i WHERE i.product_id = p.id
                      ORDER BY i.is_primary DESC, i.sort_order, i.id LIMIT 1) AS image_path
               FROM am_cart ct
               JOIN am_products p ON p.id = ct.product_id AND p.is_active = 1
               JOIN am_categories c ON c.id = p.category_id
               LEFT JOIN am_brands b ON b.id = p.brand_id
              WHERE ct.{$col} = ?
              ORDER BY ct.added_at, ct.id",
            [$val]
        );
        foreach ($rows as &$r) {
            $r['line_total'] = round((float) $r['price'] * (int) $r['quantity'], 2);
            $r['problem'] = (int) $r['stock_qty'] <= 0 ? 'out'
                : ((int) $r['quantity'] > (int) $r['stock_qty'] ? 'short' : null);
        }
        return $rows;
    }

    /** ['items' => [...], 'count' => n, 'subtotal' => x, 'has_problems' => bool] */
    public function summary(): array
    {
        $items = $this->items();
        return [
            'items'        => $items,
            'count'        => array_sum(array_column($items, 'quantity')),
            'subtotal'     => round(array_sum(array_column($items, 'line_total')), 2),
            'has_problems' => (bool) array_filter(array_column($items, 'problem')),
        ];
    }

    /** A few in-stock featured parts that aren't already in the cart ("Complete your car care"). */
    public function recommendations(array $items, int $limit = 4): array
    {
        $inCart = array_map(fn ($i) => (int) $i['product_id'], $items);
        $picks = array_filter(
            (new Product())->featured(16),
            fn ($p) => !in_array((int) $p['id'], $inCart, true) && (int) $p['stock_qty'] > 0
        );
        return array_slice(array_values($picks), 0, $limit);
    }

    /** Number of items, for the header badge. */
    public function count(): int
    {
        [$col, $val] = $this->owner();
        return (int) $this->run(
            "SELECT COALESCE(SUM(ct.quantity), 0) FROM am_cart ct JOIN am_products p ON p.id = ct.product_id AND p.is_active = 1 WHERE ct.{$col} = ?",
            [$val]
        )->fetchColumn();
    }

    /**
     * Add to cart. Returns [ok, message].
     */
    public function add(int $productId, int $qty): array
    {
        $p = $this->fetchOne('SELECT id, name, stock_qty FROM am_products WHERE id = ? AND is_active = 1', [$productId]);
        if (!$p) {
            return [false, 'That part is no longer available.'];
        }
        if ((int) $p['stock_qty'] <= 0) {
            return [false, $p['name'] . ' is out of stock.'];
        }
        $max = min(self::MAX_QTY, (int) $p['stock_qty']);
        $qty = max(1, min($qty, $max));

        [$col, $val] = $this->owner();
        $current = (int) ($this->fetchOne("SELECT quantity FROM am_cart WHERE {$col} = ? AND product_id = ?", [$val, $productId])['quantity'] ?? 0);
        $newQty = min($current + $qty, $max);

        if ($current > 0) {
            $this->run("UPDATE am_cart SET quantity = ? WHERE {$col} = ? AND product_id = ?", [$newQty, $val, $productId]);
        } else {
            $this->run("INSERT INTO am_cart ({$col}, product_id, quantity) VALUES (?, ?, ?)", [$val, $productId, $newQty]);
        }

        if ($current + $qty > $max) {
            return [true, "Only {$max} available. Your cart now has {$newQty} × {$p['name']}."];
        }
        return [true, $p['name'] . ' added to your cart.'];
    }

    /** Set an exact quantity (0 removes). Capped at stock. */
    public function update(int $productId, int $qty): void
    {
        if ($qty <= 0) {
            $this->remove($productId);
            return;
        }
        $stock = (int) ($this->fetchOne('SELECT stock_qty FROM am_products WHERE id = ?', [$productId])['stock_qty'] ?? 0);
        [$col, $val] = $this->owner();
        $this->run(
            "UPDATE am_cart SET quantity = ? WHERE {$col} = ? AND product_id = ?",
            [max(1, min($qty, self::MAX_QTY, max(1, $stock))), $val, $productId]
        );
    }

    public function remove(int $productId): void
    {
        [$col, $val] = $this->owner();
        $this->run("DELETE FROM am_cart WHERE {$col} = ? AND product_id = ?", [$val, $productId]);
    }

    public function clear(): void
    {
        [$col, $val] = $this->owner();
        $this->run("DELETE FROM am_cart WHERE {$col} = ?", [$val]);
    }

    /** Move a guest cart into a user's cart after login/registration. */
    public function mergeGuestInto(int $userId, string $guestKey): void
    {
        $guestRows = $this->fetchAll('SELECT product_id, quantity FROM am_cart WHERE session_key = ?', [$guestKey]);
        foreach ($guestRows as $r) {
            $this->run(
                'INSERT INTO am_cart (user_id, product_id, quantity) VALUES (?, ?, ?)
                 ON DUPLICATE KEY UPDATE quantity = LEAST(quantity + VALUES(quantity), ?)',
                [$userId, (int) $r['product_id'], (int) $r['quantity'], self::MAX_QTY]
            );
        }
        $this->run('DELETE FROM am_cart WHERE session_key = ?', [$guestKey]);
    }
}
