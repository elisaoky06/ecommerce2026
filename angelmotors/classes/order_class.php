<?php
/*
 * AI Declaration
 * AI Usage: 30%
 * Reason: I understood the core concepts from the labs. AI was used to
 * help implement them correctly and efficiently.
 */
/**
 * Customer orders. Checkout (creating orders) arrives in step 5.
 */

declare(strict_types=1);

final class Order extends Model
{
    public const STATUSES = ['pending', 'processing', 'ready_for_pickup', 'out_for_delivery', 'completed', 'cancelled'];
    public const PAYMENT_STATUSES = ['unpaid', 'paid', 'failed', 'refunded'];

    public function forUser(int $userId, int $limit = 10): array
    {
        $limit = max(1, $limit);
        return $this->fetchAll(
            "SELECT o.id, o.order_number, o.status, o.payment_status, o.fulfilment, o.total, o.created_at,
                    (SELECT COALESCE(SUM(quantity), 0) FROM am_order_items i WHERE i.order_id = o.id) AS item_count
               FROM am_orders o
              WHERE o.user_id = ?
              ORDER BY o.created_at DESC
              LIMIT {$limit}",
            [$userId]
        );
    }

    public function countByStatus(string $status): int
    {
        return (int) $this->run('SELECT COUNT(*) FROM am_orders WHERE status = ?', [$status])->fetchColumn();
    }

    public function revenueThisMonth(): float
    {
        return (float) $this->run(
            "SELECT COALESCE(SUM(total), 0) FROM am_orders
              WHERE payment_status = 'paid' AND created_at >= DATE_FORMAT(CURDATE(), '%Y-%m-01')"
        )->fetchColumn();
    }

    public function recent(int $limit = 5): array
    {
        $limit = max(1, $limit);
        return $this->fetchAll(
            "SELECT o.id, o.order_number, o.status, o.payment_status, o.total, o.created_at, o.contact_name
               FROM am_orders o ORDER BY o.created_at DESC LIMIT {$limit}"
        );
    }

    // ---------------- Admin ----------------

    /** $f: q (order number, name, phone, email), status, payment */
    public function adminSearch(array $f, int $page = 1, int $perPage = 20): array
    {
        $where = ['1 = 1'];
        $params = [];
        if (($f['q'] ?? '') !== '') {
            $like = '%' . addcslashes($f['q'], '%_\\') . '%';
            $where[] = '(o.order_number LIKE ? OR o.contact_name LIKE ? OR o.contact_phone LIKE ? OR o.contact_email LIKE ?)';
            array_push($params, $like, $like, $like, $like);
        }
        if (in_array($f['status'] ?? '', self::STATUSES, true)) {
            $where[] = 'o.status = ?';
            $params[] = $f['status'];
        }
        if (in_array($f['payment'] ?? '', self::PAYMENT_STATUSES, true)) {
            $where[] = 'o.payment_status = ?';
            $params[] = $f['payment'];
        }
        $whereSql = 'WHERE ' . implode(' AND ', $where);

        $total = (int) $this->run("SELECT COUNT(*) FROM am_orders o {$whereSql}", $params)->fetchColumn();
        $pages = max(1, (int) ceil($total / $perPage));
        $page = min(max(1, $page), $pages);
        $offset = ($page - 1) * $perPage;

        $items = $this->fetchAll(
            "SELECT o.id, o.order_number, o.status, o.payment_status, o.fulfilment, o.total, o.created_at,
                    o.contact_name, o.contact_phone,
                    (SELECT COALESCE(SUM(quantity), 0) FROM am_order_items i WHERE i.order_id = o.id) AS item_count
               FROM am_orders o {$whereSql}
              ORDER BY o.created_at DESC LIMIT {$perPage} OFFSET {$offset}",
            $params
        );
        return ['items' => $items, 'total' => $total, 'page' => $page, 'pages' => $pages];
    }

    public function find(int $id): ?array
    {
        return $this->fetchOne(
            "SELECT o.*, CONCAT(u.first_name, ' ', u.last_name) AS account_name, u.email AS account_email
               FROM am_orders o JOIN am_users u ON u.id = o.user_id WHERE o.id = ?",
            [$id]
        );
    }

    public function items(int $orderId): array
    {
        return $this->fetchAll(
            'SELECT i.*, p.slug FROM am_order_items i LEFT JOIN am_products p ON p.id = i.product_id WHERE i.order_id = ? ORDER BY i.id',
            [$orderId]
        );
    }

    public function payments(int $orderId): array
    {
        return $this->fetchAll('SELECT * FROM am_payments WHERE order_id = ? ORDER BY created_at DESC', [$orderId]);
    }

    /**
     * Change status. Cancelling returns the items to stock; un-cancelling takes them out again.
     */
    public function updateStatus(int $id, string $status, string $paymentStatus): void
    {
        $this->db->beginTransaction();
        try {
            $old = $this->fetchOne('SELECT status FROM am_orders WHERE id = ? FOR UPDATE', [$id])['status'] ?? null;
            $this->run('UPDATE am_orders SET status = ?, payment_status = ? WHERE id = ?', [$status, $paymentStatus, $id]);
            if ($old !== null && ($old === 'cancelled') !== ($status === 'cancelled')) {
                $sign = $status === 'cancelled' ? '+' : '-';
                $this->run(
                    "UPDATE am_products p JOIN am_order_items i ON i.product_id = p.id
                        SET p.stock_qty = GREATEST(0, p.stock_qty {$sign} i.quantity)
                      WHERE i.order_id = ?",
                    [$id]
                );
            }
            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    // ---------------- Checkout ----------------

    /**
     * Turn the user's cart into an order, atomically:
     * lock the products, re-check stock and prices from the database,
     * write the order and its line snapshots, reduce stock, empty the cart.
     *
     * $d: contact_name, contact_phone, contact_email, fulfilment, delivery_address,
     *     delivery_city, delivery_region, delivery_lat, delivery_lng, delivery_landmark, customer_notes, payment_method
     *
     * @return array{0: ?string, 1: ?string} [order number, error message]
     */
    public function placeFromCart(int $userId, array $d, float $deliveryFee): array
    {
        $this->db->beginTransaction();
        try {
            $lines = $this->fetchAll(
                'SELECT ct.product_id, ct.quantity, p.name, p.sku, p.price, p.stock_qty, p.is_active
                   FROM am_cart ct JOIN am_products p ON p.id = ct.product_id
                  WHERE ct.user_id = ?
                  ORDER BY ct.id
                    FOR UPDATE',
                [$userId]
            );
            if (!$lines) {
                $this->db->rollBack();
                return [null, 'Your cart is empty.'];
            }
            foreach ($lines as $l) {
                if ((int) $l['is_active'] !== 1) {
                    $this->db->rollBack();
                    return [null, "{$l['name']} is no longer available. Please remove it from your cart."];
                }
                if ((int) $l['stock_qty'] < (int) $l['quantity']) {
                    $this->db->rollBack();
                    return [null, (int) $l['stock_qty'] > 0
                        ? "Only {$l['stock_qty']} × {$l['name']} left. Please update your cart."
                        : "{$l['name']} just sold out. Please remove it from your cart."];
                }
            }

            $subtotal = round(array_sum(array_map(fn ($l) => (float) $l['price'] * (int) $l['quantity'], $lines)), 2);
            $fee = $d['fulfilment'] === 'delivery' ? round($deliveryFee, 2) : 0.0;
            $number = $this->newOrderNumber();

            $this->run(
                'INSERT INTO am_orders (order_number, user_id, status, payment_status, payment_method, fulfilment, subtotal, delivery_fee, total, currency,
                                     contact_name, contact_phone, contact_email, delivery_address, delivery_city, delivery_region,
                                     delivery_lat, delivery_lng, delivery_landmark, customer_notes)
                 VALUES (?, ?, \'pending\', \'unpaid\', ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                [
                    $number, $userId, $d['payment_method'] ?? 'on_collection', $d['fulfilment'], $subtotal, $fee, $subtotal + $fee, config('app.currency', 'GHS'),
                    $d['contact_name'], $d['contact_phone'], $d['contact_email'], $d['delivery_address'], $d['delivery_city'],
                    $d['delivery_region'], $d['delivery_lat'], $d['delivery_lng'], $d['delivery_landmark'], $d['customer_notes'],
                ]
            );
            $orderId = $this->lastId();

            foreach ($lines as $l) {
                $qty = (int) $l['quantity'];
                $this->run(
                    'INSERT INTO am_order_items (order_id, product_id, product_name, sku, unit_price, quantity, line_total) VALUES (?, ?, ?, ?, ?, ?, ?)',
                    [$orderId, (int) $l['product_id'], $l['name'], $l['sku'], $l['price'], $qty, round((float) $l['price'] * $qty, 2)]
                );
                $this->run('UPDATE am_products SET stock_qty = stock_qty - ? WHERE id = ?', [$qty, (int) $l['product_id']]);
            }
            $this->run('DELETE FROM am_cart WHERE user_id = ?', [$userId]);

            $this->db->commit();
            return [$number, null];
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    /** e.g. AM-261127-4F2A, retried until unique. */
    private function newOrderNumber(): string
    {
        do {
            $number = 'AM-' . date('ymd') . '-' . strtoupper(bin2hex(random_bytes(2)));
        } while ($this->fetchOne('SELECT 1 FROM am_orders WHERE order_number = ?', [$number]));
        return $number;
    }

    /** An order, only if it belongs to this customer. */
    public function findForCustomer(string $number, int $userId): ?array
    {
        return $this->fetchOne('SELECT * FROM am_orders WHERE order_number = ? AND user_id = ?', [$number, $userId]);
    }
}
