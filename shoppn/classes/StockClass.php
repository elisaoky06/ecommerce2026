<?php
require_once __DIR__ . '/../core/db_class.php';

// Stock levels, back-in-stock alerts and revenue reports.
// A product is out of stock when product_qty <= stock_threshold;
// customers can buy at most (product_qty - stock_threshold) units.
class StockClass extends Database
{
    // Order statuses that count as money received.
    const PAID_SQL = "('paid', 'processing', 'shipped', 'delivered')";

    /* ---------- Stock ---------- */

    public function getStockList()
    {
        return $this->fetchAll("
            SELECT p.product_id, p.product_title, p.product_image, p.product_price,
                   COALESCE(p.product_qty, 0) AS product_qty, p.stock_threshold,
                   c.cat_name, b.brand_name,
                   (SELECT COUNT(*) FROM stock_alerts a
                     WHERE a.product_id = p.product_id AND a.notified_at IS NULL) AS waiting
            FROM products p
            JOIN categories c ON c.cat_id = p.product_cat
            JOIN brands b ON b.brand_id = p.product_brand
            ORDER BY (COALESCE(p.product_qty, 0) - p.stock_threshold) ASC, p.product_title ASC
        ");
    }

    public function getStock($product_id)
    {
        return $this->fetchOne(
            "SELECT product_id, product_title, product_price, product_image,
                    COALESCE(product_qty, 0) AS product_qty, stock_threshold
             FROM products WHERE product_id = ?",
            [$product_id]
        );
    }

    public function setStock($product_id, $qty, $threshold)
    {
        return $this->execute(
            "UPDATE products SET product_qty = ?, stock_threshold = ? WHERE product_id = ?",
            [$qty, $threshold, $product_id]
        );
    }

    // Units a customer can still buy (0 = out of stock).
    public function getAvailable($product_id)
    {
        $row = $this->fetchOne(
            "SELECT GREATEST(COALESCE(product_qty, 0) - stock_threshold, 0) AS available
             FROM products WHERE product_id = ?",
            [$product_id]
        );
        return $row ? (int)$row['available'] : 0;
    }

    // Cart rows whose quantity is more than what is available.
    public function getCartStockProblems($ip)
    {
        return $this->fetchAll(
            "SELECT c.p_id, c.qty, p.product_title,
                    GREATEST(COALESCE(p.product_qty, 0) - p.stock_threshold, 0) AS available
             FROM cart c JOIN products p ON p.product_id = c.p_id
             WHERE c.ip_add = ?
               AND c.qty > GREATEST(COALESCE(p.product_qty, 0) - p.stock_threshold, 0)",
            [$ip]
        );
    }

    /* ---------- Back-in-stock alerts ---------- */

    public function addAlert($product_id, $email, $customer_id = null)
    {
        // Re-subscribing after an earlier email resets it to pending.
        return $this->execute(
            "INSERT INTO stock_alerts (product_id, customer_id, email) VALUES (?, ?, ?)
             ON DUPLICATE KEY UPDATE notified_at = NULL, created_at = NOW(),
                                     customer_id = COALESCE(VALUES(customer_id), customer_id)",
            [$product_id, $customer_id, $email]
        );
    }

    public function hasPendingAlert($product_id, $email)
    {
        return (bool)$this->fetchOne(
            "SELECT 1 AS ok FROM stock_alerts WHERE product_id = ? AND email = ? AND notified_at IS NULL",
            [$product_id, $email]
        );
    }

    public function getPendingAlerts($product_id)
    {
        return $this->fetchAll(
            "SELECT a.alert_id, a.email, cu.customer_name
             FROM stock_alerts a
             LEFT JOIN customer cu ON cu.customer_id = a.customer_id
             WHERE a.product_id = ? AND a.notified_at IS NULL",
            [$product_id]
        );
    }

    public function markAlertNotified($alert_id)
    {
        return $this->execute("UPDATE stock_alerts SET notified_at = NOW() WHERE alert_id = ?", [$alert_id]);
    }

    // Admin accounts (user_role = 1) that receive low-stock emails.
    public function getAdmins()
    {
        return $this->fetchAll("SELECT customer_name, customer_email FROM customer WHERE user_role = 1");
    }

    /* ---------- Revenue ---------- */

    // $from / $to are 'Y-m-d' strings (inclusive) or null for no limit.
    private function dateFilter($from, $to, &$params)
    {
        $sql = '';
        if ($from) { $sql .= " AND o.order_date >= ?"; $params[] = $from; }
        if ($to)   { $sql .= " AND o.order_date <= ?"; $params[] = $to; }
        return $sql;
    }

    public function getRevenueSummary($from = null, $to = null)
    {
        $params = [];
        $where  = $this->dateFilter($from, $to, $params);
        $row = $this->fetchOne("
            SELECT COUNT(DISTINCT o.order_id) AS orders,
                   COALESCE(SUM(pay.amt), 0) AS revenue
            FROM orders o JOIN payment pay ON pay.order_id = o.order_id
            WHERE o.order_status IN " . self::PAID_SQL . $where, $params);

        $params = [];
        $where  = $this->dateFilter($from, $to, $params);
        $units = $this->fetchOne("
            SELECT COALESCE(SUM(od.qty), 0) AS units
            FROM orders o JOIN orderdetails od ON od.order_id = o.order_id
            WHERE o.order_status IN " . self::PAID_SQL . $where, $params);

        $orders  = (int)($row['orders'] ?? 0);
        $revenue = (float)($row['revenue'] ?? 0);
        return [
            'orders'  => $orders,
            'revenue' => $revenue,
            'units'   => (int)($units['units'] ?? 0),
            'average' => $orders ? $revenue / $orders : 0,
        ];
    }

    // One row per month that had sales: ym ('2026-11'), revenue, orders.
    public function getMonthlyRevenue($from = null, $to = null)
    {
        $params = [];
        $where  = $this->dateFilter($from, $to, $params);
        return $this->fetchAll("
            SELECT DATE_FORMAT(o.order_date, '%Y-%m') AS ym,
                   SUM(pay.amt) AS revenue, COUNT(DISTINCT o.order_id) AS orders
            FROM orders o JOIN payment pay ON pay.order_id = o.order_id
            WHERE o.order_status IN " . self::PAID_SQL . $where . "
            GROUP BY ym ORDER BY ym ASC", $params);
    }

    // Sales per product. Uses the product's current price (order lines don't store a price).
    public function getRevenueByProduct($from = null, $to = null, $limit = 10)
    {
        $params = [];
        $where  = $this->dateFilter($from, $to, $params);
        return $this->fetchAll("
            SELECT p.product_id, p.product_title, SUM(od.qty) AS units,
                   SUM(od.qty * p.product_price) AS revenue
            FROM orders o
            JOIN orderdetails od ON od.order_id = o.order_id
            JOIN products p ON p.product_id = od.product_id
            WHERE o.order_status IN " . self::PAID_SQL . $where . "
            GROUP BY p.product_id, p.product_title
            ORDER BY revenue DESC
            LIMIT " . (int)$limit, $params);
    }

    public function getInventoryValue()
    {
        $row = $this->fetchOne("SELECT COALESCE(SUM(COALESCE(product_qty, 0) * product_price), 0) AS v FROM products");
        return (float)($row['v'] ?? 0);
    }
}
