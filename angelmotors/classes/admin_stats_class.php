<?php
/*
 * AI Declaration
 * AI Usage: 30%
 * Reason: I understood the core concepts from the labs. AI was used to
 * help implement them correctly and efficiently.
 */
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
            "SELECT COALESCE(SUM(total), 0) AS sales, COUNT(*) AS orders FROM am_orders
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
            "SELECT DATE(created_at) AS d, SUM(total) AS s FROM am_orders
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
            "SELECT DATE_FORMAT(created_at, '%Y-%m') AS m, SUM(total) AS s, COUNT(*) AS n FROM am_orders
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

    /**
     * A reporting period from the query string: ?range=7d|30d|90d|12m, or ?from=YYYY-MM-DD&to=YYYY-MM-DD.
     * Also returns the equally long period just before it, for comparisons.
     */
    public static function period(array $q, string $default = '30d'): array
    {
        $ranges = ['7d' => 'Last 7 days', '30d' => 'Last 30 days', '90d' => 'Last 90 days', '12m' => 'Last 12 months'];
        $isDate = fn ($d) => is_string($d) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $d) && strtotime($d) !== false;
        $range = (string) ($q['range'] ?? '');
        if ($range === '' && $isDate($q['from'] ?? null) && $isDate($q['to'] ?? null)) {
            [$from, $to] = [$q['from'], $q['to']];
            if ($from > $to) {
                [$from, $to] = [$to, $from];
            }
            $label = format_date($from, 'j M Y') . ' – ' . format_date($to, 'j M Y');
            $range = 'custom';
        } else {
            $range = isset($ranges[$range]) ? $range : $default;
            $to = date('Y-m-d');
            $from = $range === '12m' ? date('Y-m-d', strtotime('-1 year +1 day')) : date('Y-m-d', strtotime('-' . ((int) $range - 1) . ' days'));
            $label = $ranges[$range];
        }
        $days = (int) round((strtotime($to) - strtotime($from)) / 86400) + 1;
        return [
            'range' => $range, 'label' => $label, 'from' => $from, 'to' => $to, 'days' => $days,
            'prev_from' => date('Y-m-d', strtotime($from . ' -' . $days . ' days')),
            'prev_to'   => date('Y-m-d', strtotime($from . ' -1 day')),
            'ranges'    => $ranges,
        ];
    }

    /** Totals for a period: sales, orders, items sold, delivery fees, average order, cancelled orders. */
    public function summary(string $from, string $to): array
    {
        $r = $this->fetchOne(
            "SELECT COALESCE(SUM(CASE WHEN o.status <> 'cancelled' THEN o.total END), 0) AS sales,
                    COUNT(CASE WHEN o.status <> 'cancelled' THEN 1 END) AS orders,
                    COUNT(CASE WHEN o.status = 'cancelled' THEN 1 END) AS cancelled,
                    COALESCE(SUM(CASE WHEN o.status <> 'cancelled' THEN o.delivery_fee END), 0) AS delivery_fees,
                    COALESCE(SUM(CASE WHEN o.status <> 'cancelled' AND o.payment_status = 'paid' THEN o.total END), 0) AS paid
               FROM am_orders o WHERE DATE(o.created_at) BETWEEN ? AND ?",
            [$from, $to]
        );
        $items = (int) $this->run(
            "SELECT COALESCE(SUM(i.quantity), 0) FROM am_order_items i JOIN am_orders o ON o.id = i.order_id
              WHERE o.status <> 'cancelled' AND DATE(o.created_at) BETWEEN ? AND ?",
            [$from, $to]
        )->fetchColumn();
        $orders = (int) $r['orders'];
        return [
            'sales'         => (float) $r['sales'],
            'orders'        => $orders,
            'cancelled'     => (int) $r['cancelled'],
            'delivery_fees' => (float) $r['delivery_fees'],
            'paid'          => (float) $r['paid'],
            'items'         => $items,
            'avg'           => $orders ? (float) $r['sales'] / $orders : 0.0,
        ];
    }

    /**
     * Sales over a period, grouped by day (up to 62 days), week (up to 26 weeks) or month.
     * Returns ['labels' => [...], 'tips' => [...], 'values' => [...]], oldest first.
     */
    public function salesSeries(string $from, string $to): array
    {
        $days = (int) round((strtotime($to) - strtotime($from)) / 86400) + 1;
        $unit = $days <= 62 ? 'day' : ($days <= 182 ? 'week' : 'month');
        $rows = $this->fetchAll(
            "SELECT DATE(created_at) AS d, SUM(total) AS s, COUNT(*) AS n FROM am_orders
              WHERE status <> 'cancelled' AND DATE(created_at) BETWEEN ? AND ? GROUP BY DATE(created_at)",
            [$from, $to]
        );
        $buckets = [];
        $order = [];
        $start = strtotime($from);
        for ($t = $start, $end = strtotime($to); $t <= $end; $t = strtotime('+1 day', $t)) {
            $key = $unit === 'day' ? date('Y-m-d', $t) : ($unit === 'week' ? (string) intdiv((int) round(($t - $start) / 86400), 7) : date('Y-m', $t));
            if (!isset($buckets[$key])) {
                $buckets[$key] = ['s' => 0.0, 'n' => 0, 'first' => $t, 'last' => $t];
                $order[] = $key;
            }
            $buckets[$key]['last'] = $t;
        }
        foreach ($rows as $r) {
            $t = strtotime($r['d']);
            $key = $unit === 'day' ? $r['d'] : ($unit === 'week' ? (string) intdiv((int) round(($t - $start) / 86400), 7) : date('Y-m', $t));
            if (isset($buckets[$key])) {
                $buckets[$key]['s'] += (float) $r['s'];
                $buckets[$key]['n'] += (int) $r['n'];
            }
        }
        $out = ['unit' => $unit, 'labels' => [], 'tips' => [], 'values' => [], 'orders' => []];
        foreach ($order as $key) {
            $b = $buckets[$key];
            $out['labels'][] = $unit === 'day' ? date('j M', $b['first']) : ($unit === 'week' ? date('j M', $b['first']) : date('M', $b['first']));
            $out['tips'][] = $unit === 'day' ? date('D j M Y', $b['first'])
                : ($unit === 'week' ? date('j M', $b['first']) . ' – ' . date('j M Y', $b['last']) : date('F Y', $b['first']));
            $out['values'][] = round($b['s'], 2);
            $out['orders'][] = $b['n'];
        }
        return $out;
    }

    /** Best-selling products in a period, by revenue. */
    public function topProducts(string $from, string $to, int $limit = 10): array
    {
        $limit = max(1, $limit);
        return $this->fetchAll(
            "SELECT i.product_id, MAX(i.product_name) AS name, MAX(i.sku) AS sku, SUM(i.quantity) AS qty,
                    SUM(i.line_total) AS revenue, COUNT(DISTINCT i.order_id) AS orders, MAX(o.created_at) AS last_sold,
                    MAX(i.unit_price) AS unit_price, p.stock_qty, p.low_stock_threshold, c.icon AS category_icon,
                    (SELECT pi.path FROM am_product_images pi WHERE pi.product_id = i.product_id ORDER BY pi.is_primary DESC, pi.sort_order, pi.id LIMIT 1) AS image_path
               FROM am_order_items i
               JOIN am_orders o ON o.id = i.order_id
               LEFT JOIN am_products p ON p.id = i.product_id
               LEFT JOIN am_categories c ON c.id = p.category_id
              WHERE o.status <> 'cancelled' AND DATE(o.created_at) BETWEEN ? AND ?
              GROUP BY i.product_id, p.stock_qty, p.low_stock_threshold, c.icon
              ORDER BY revenue DESC LIMIT {$limit}",
            [$from, $to]
        );
    }

    /** Sales by product category in a period. */
    public function salesByCategory(string $from, string $to): array
    {
        return $this->fetchAll(
            "SELECT COALESCE(c.name, 'Removed products') AS label, SUM(i.line_total) AS sales, SUM(i.quantity) AS qty
               FROM am_order_items i
               JOIN am_orders o ON o.id = i.order_id
               LEFT JOIN am_products p ON p.id = i.product_id
               LEFT JOIN am_categories c ON c.id = p.category_id
              WHERE o.status <> 'cancelled' AND DATE(o.created_at) BETWEEN ? AND ?
              GROUP BY label ORDER BY sales DESC",
            [$from, $to]
        );
    }

    /** Orders by where they went: each delivery region, plus in-store pickup. */
    public function salesByRegion(string $from, string $to): array
    {
        return $this->fetchAll(
            "SELECT CASE WHEN fulfilment = 'pickup' THEN 'In-store pickup' ELSE COALESCE(NULLIF(delivery_region, ''), 'Delivery, region not given') END AS label,
                    COUNT(*) AS orders, SUM(total) AS sales
               FROM am_orders WHERE status <> 'cancelled' AND DATE(created_at) BETWEEN ? AND ?
              GROUP BY label ORDER BY orders DESC, sales DESC",
            [$from, $to]
        );
    }

    /** [label => [orders, sales]] split by a column with fixed values (fulfilment or payment_status). */
    public function splitBy(string $column, string $from, string $to): array
    {
        $allowed = ['fulfilment' => ['pickup', 'delivery'], 'payment_status' => ['paid', 'unpaid', 'failed', 'refunded']];
        if (!isset($allowed[$column])) {
            return [];
        }
        $rows = $this->fetchAll(
            "SELECT {$column} AS k, COUNT(*) AS n, SUM(total) AS s FROM am_orders
              WHERE status <> 'cancelled' AND DATE(created_at) BETWEEN ? AND ? GROUP BY {$column}",
            [$from, $to]
        );
        $by = array_column($rows, null, 'k');
        $out = [];
        foreach ($allowed[$column] as $k) {
            $out[$k] = ['orders' => (int) ($by[$k]['n'] ?? 0), 'sales' => (float) ($by[$k]['s'] ?? 0)];
        }
        return $out;
    }

    /** Orders placed in a period, newest first. */
    public function ordersBetween(string $from, string $to, int $limit = 20): array
    {
        $limit = max(1, $limit);
        return $this->fetchAll(
            "SELECT o.id, o.order_number, o.status, o.payment_status, o.fulfilment, o.total, o.created_at, o.contact_name,
                    (SELECT SUM(i.quantity) FROM am_order_items i WHERE i.order_id = o.id) AS items
               FROM am_orders o WHERE DATE(o.created_at) BETWEEN ? AND ? ORDER BY o.created_at DESC LIMIT {$limit}",
            [$from, $to]
        );
    }

    /** Number of (non-cancelled) bookings per day in a month: ['2026-11-03' => 2, ...] */
    public function bookingDays(string $month): array
    {
        $rows = $this->fetchAll(
            "SELECT booking_date AS d, COUNT(*) AS n FROM am_bookings
              WHERE status <> 'cancelled' AND DATE_FORMAT(booking_date, '%Y-%m') = ? GROUP BY booking_date",
            [$month]
        );
        return array_map('intval', array_column($rows, 'n', 'd'));
    }

    public function newCustomersBetween(string $from, string $to): int
    {
        return (int) $this->run(
            "SELECT COUNT(*) FROM am_users WHERE role = 'customer' AND DATE(created_at) BETWEEN ? AND ?",
            [$from, $to]
        )->fetchColumn();
    }

    public function bookingsBetween(string $from, string $to): int
    {
        return (int) $this->run(
            "SELECT COUNT(*) FROM am_bookings WHERE status <> 'cancelled' AND booking_date BETWEEN ? AND ?",
            [$from, $to]
        )->fetchColumn();
    }

    /** Low-stock products with their main photo. */
    public function lowStock(int $limit): array
    {
        $limit = max(1, $limit);
        return $this->fetchAll(
            "SELECT p.id, p.sku, p.name, p.stock_qty, p.low_stock_threshold, c.icon AS category_icon,
                    (SELECT i.path FROM am_product_images i WHERE i.product_id = p.id ORDER BY i.is_primary DESC, i.sort_order, i.id LIMIT 1) AS image_path
               FROM am_products p JOIN am_categories c ON c.id = p.category_id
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
               FROM am_orders o {$where} ORDER BY o.created_at DESC LIMIT {$limit}",
            $where ? [$status] : []
        );
    }

    /** Latest things that happened, across orders, bookings, messages and sign-ups. */
    public function activity(int $limit): array
    {
        $limit = max(1, $limit);
        $rows = $this->fetchAll(
            "(SELECT 'order' AS kind, o.created_at AS at, o.order_number AS ref, o.contact_name AS who, o.total AS amount, NULL AS extra, o.id AS id
                FROM am_orders o ORDER BY o.created_at DESC LIMIT {$limit})
             UNION ALL
             (SELECT 'booking', h.created_at, b.booking_ref, CONCAT(u.first_name, ' ', u.last_name), NULL, h.status, b.id
                FROM am_booking_status_history h JOIN am_bookings b ON b.id = h.booking_id JOIN am_users u ON u.id = b.user_id
                ORDER BY h.created_at DESC LIMIT {$limit})
             UNION ALL
             (SELECT 'message', m.created_at, NULL, m.name, NULL, LEFT(m.message, 60), m.id
                FROM am_contact_messages m ORDER BY m.created_at DESC LIMIT {$limit})
             UNION ALL
             (SELECT 'customer', u.created_at, NULL, CONCAT(u.first_name, ' ', u.last_name), NULL, NULL, u.id
                FROM am_users u WHERE u.role = 'customer' ORDER BY u.created_at DESC LIMIT {$limit})
             ORDER BY at DESC LIMIT {$limit}"
        );
        return $rows;
    }
}
