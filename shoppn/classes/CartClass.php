<?php
require_once __DIR__ . '/../core/db_class.php';

class CartClass extends Database {

    public function isInCart($product_id, $ip) {
        $row = $this->fetchOne("SELECT 1 AS found FROM cart WHERE p_id = ? AND ip_add = ? LIMIT 1", [$product_id, $ip]);
        return !empty($row);
    }

    public function addToCart($product_id, $qty, $ip, $customer_id = null, $size = null) {
        return $this->execute(
            "INSERT INTO cart (p_id, ip_add, c_id, qty, size) VALUES (?, ?, ?, ?, ?)",
            [$product_id, $ip, $customer_id, $qty, $size]
        );
    }

    public function getCartItems($ip) {
        return $this->fetchAll(
            "SELECT cart.*, products.product_title, products.product_price, products.product_image
             FROM cart JOIN products ON cart.p_id = products.product_id
             WHERE cart.ip_add = ?",
            [$ip]
        );
    }

    public function getCartCount($ip) {
        $row = $this->fetchOne("SELECT COUNT(*) AS cnt FROM cart WHERE ip_add = ?", [$ip]);
        return (int)($row['cnt'] ?? 0);
    }

    public function getCartTotal($ip) {
        $total = 0.0;
        foreach ($this->getCartItems($ip) as $item) {
            $total += $item['qty'] * $item['product_price'];
        }
        return (float)$total;
    }

    public function removeFromCart($product_id, $ip) {
        return $this->execute("DELETE FROM cart WHERE p_id = ? AND ip_add = ?", [$product_id, $ip]);
    }

    public function updateQty($product_id, $new_qty, $ip) {
        if ($new_qty < 1) return false;
        return $this->execute("UPDATE cart SET qty = ? WHERE p_id = ? AND ip_add = ?", [$new_qty, $product_id, $ip]);
    }

        public function processPayment($customer_id, $ip, $reference, $amount) {
        $conn = $this->getConnection();
        try {
            $conn->beginTransaction();

            $invoice =  mt_rand(100000, 999999);

            if (!$this->execute(
                "INSERT INTO orders (customer_id, invoice_no, order_date, order_status)
                 VALUES (?, ?, CURDATE(), 'paid')",
                [$customer_id, $invoice]
            )) throw new Exception('Order insert failed');
            $order_id = (int)$conn->lastInsertId();

            if (!$this->execute(
                "INSERT INTO orderdetails (order_id, product_id, qty)
                 SELECT ?, p_id, qty FROM cart WHERE ip_add = ?",
                [$order_id, $ip]
            )) throw new Exception('Order details insert failed');

            if (!$this->execute("DELETE FROM cart WHERE ip_add = ?", [$ip]))
                throw new Exception('Cart clear failed');

            $conn->commit();
            return $order_id;
        } catch (Exception $e) {
            if ($conn->inTransaction()) $conn->rollBack();
             return false;
        }
    }

    public function getOrderById($order_id) {
        return $this->fetchAll(
            "SELECT o.order_id, o.invoice_no, o.order_date, o.order_status, o.customer_id,
                    od.qty, p.product_title, p.product_price
             FROM orders o
             JOIN orderdetails od ON od.order_id = o.order_id
             JOIN products p ON p.product_id = od.product_id
             WHERE o.order_id = ?",
            [$order_id]
        );
    }
}