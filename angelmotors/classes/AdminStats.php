<?php
/**
 * Figures for the admin dashboard. "Sales" = value of orders that were not cancelled.
 */

declare(strict_types=1);

final class AdminStats extends Model
{
    /** [sales, orders] between two dates (inclusive). */
    public function salesBetween(string $from, string $to): array
    {
        $r = $this->fetchOne(
            "SELECT COALESCE(SUM(total), 0) AS sales, COUNT(*) AS orders FROM orders
              WHERE status <> 'cancelled' AND DATE(created_at) BETWEEN ? AND ?",
            [$from, $to]
        );
        return [(float) $r['sales'], (int) $r['orders']];
    }

    /** Sales per day for the last $days days, oldest first: ['2026-11-01' => 0.0, ...] */
    public function dailySales(int $days): array
    {
        $from = date('Y-m-d', strtotime('-' . ($days - 1) . ' days'));
        $rows = $this->fetchAll(
            "SELECT DATE(created_at) AS d, SUM(total) AS s FROM orders
              WHERE status <> 'cancelled' AND DATE(created_at) >= ? GROUP BY DATE(created_at)",
            [$from]
        );
        $by = array_column($rows, 's', 'd');
        $out = [];
        for ($i = $days - 1; $i >= 0; $i--) {
            $d = date('Y-m-d', strtotime("-{$i} days"));
            $out[$d] = (float) ($by[$d] ?? 0);
        }
        return $out;
    }

    /** Sales per month for the last $months months: ['Jun' => 0.0, ...] */
    public function monthlySales(int $months): array
    {
        $from = date('Y-m-01', strtotime('-' . ($months - 1) . ' months'));
        $rows = $this->fetchAll(
            "SELECT DATE_FORMAT(created_at, '%Y-%m') AS m, SUM(total) AS s, COUNT(*) AS n FROM orders
              WHERE status <> 'cancelled' AND created_at >= ? GROUP BY m",
            [$from]
        );
        $by = [];
        foreach ($rows as $r) {
            $by[$r['m']] = ['sales' => (float) $r['s'], 'orders' => (int) $r['n']];
        }
        $out = [];
        for ($i = $months - 1; $i >= 0; $i--) {
            $key = date('Y-m', strtotime(date('Y-m-01') . " -{$i} months"));
            $out[$key] = $by[$key] ?? ['sales' => 0.0, 'orders' => 0];
        }
        return $out;
    }

    public function newCustomersBetween(string $from, string $to): int
    {
        return (int) $this->run(
            "SELECT COUNT(*) FROM users WHERE role = 'customer' AND DATE(created_at) BETWEEN ? AND ?",
            [$from, $to]
        )->fetchColumn();
    }

    public function bookingsBetween(string $from, string $to): int
    {
        return (int) $this->run(
            "SELECT COUNT(*) FROM bookings WHERE status <> 'cancelled' AND booking_date BETWEEN ? AND ?",
            [$from, $to]
        )->fetchColumn();
    }

    /** Low-stock products with their main photo. */
    public function lowStock(int $limit): array
    {
        $limit = max(1, $limit);
        return $this->fetchAll(
            "SELECT p.id, p.sku, p.name, p.stock_qty, p.low_stock_threshold, c.icon AS category_icon,
                    (SELECT i.path FROM product_images i WHERE i.product_id = p.id ORDER BY i.is_primary DESC, i.sort_order, i.id LIMIT 1) AS image_path
               FROM products p JOIN categories c ON c.id = p.category_id
              WHERE p.is_active = 1 AND p.stock_qty <= p.low_stock_threshold
              ORDER BY p.stock_qty, p.name LIMIT {$limit}"
        );
    }

    /** Orders, newest first, optionally filtered by status. */
    public function recentOrders(string $status, int $limit): array
    {
        $limit = max(1, $limit);
        $where = in_array($status, Order::STATUSES, true) ? 'WHERE o.status = ?' : '';
        return $this->fetchAll(
            "SELECT o.id, o.order_number, o.status, o.payment_status, o.fulfilment, o.total, o.created_at, o.contact_name
               FROM orders o {$where} ORDER BY o.created_at DESC LIMIT {$limit}",
            $where ? [$status] : []
        );
    }

    /** Latest things that happened, across orders, bookings, messages and sign-ups. */
    public function activity(int $limit): array
    {
        $limit = max(1, $limit);
        $rows = $this->fetchAll(
            "(SELECT 'order' AS kind, o.created_at AS at, o.order_number AS ref, o.contact_name AS who, o.total AS amount, NULL AS extra, o.id AS id
                FROM orders o ORDER BY o.created_at DESC LIMIT {$limit})
             UNION ALL
             (SELECT 'booking', h.created_at, b.booking_ref, CONCAT(u.first_name, ' ', u.last_name), NULL, h.status, b.id
                FROM booking_status_history h JOIN bookings b ON b.id = h.booking_id JOIN users u ON u.id = b.user_id
                ORDER BY h.created_at DESC LIMIT {$limit})
             UNION ALL
             (SELECT 'message', m.created_at, NULL, m.name, NULL, LEFT(m.message, 60), m.id
                FROM contact_messages m ORDER BY m.created_at DESC LIMIT {$limit})
             UNION ALL
             (SELECT 'customer', u.created_at, NULL, CONCAT(u.first_name, ' ', u.last_name), NULL, NULL, u.id
                FROM users u WHERE u.role = 'customer' ORDER BY u.created_at DESC LIMIT {$limit})
             ORDER BY at DESC LIMIT {$limit}"
        );
        return $rows;
    }
}
