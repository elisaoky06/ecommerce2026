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

    // Creates order + payment + order details and clears the cart in one transaction.
    // $delivery = ['name'=>..., 'email'=>..., 'phone'=>..., 'address'=>...]
    public function processPayment($customer_id, $ip, $reference, $amount, $delivery = []) {
        $conn = $this->getConnection();
        try {
            $conn->beginTransaction();

            $invoice =  mt_rand(100000, 999999);

            if (!$this->execute(
                "INSERT INTO orders (customer_id, invoice_no, order_date, order_status,
                                     delivery_name, delivery_email, delivery_phone, delivery_address)
                 VALUES (?, ?, CURDATE(), 'paid', ?, ?, ?, ?)",
                [$customer_id, $invoice,
                 $delivery['name'] ?? null, $delivery['email'] ?? null,
                 $delivery['phone'] ?? null, $delivery['address'] ?? null]
            )) throw new Exception('Order insert failed');
            $order_id = (int)$conn->lastInsertId();

            // payment.reference is UNIQUE: if the browser callback and the webhook race,
            // the second one fails here and its whole transaction is rolled back.
            if (!$this->execute(
                "INSERT INTO payment (amt, customer_id, order_id, currency, payment_date, reference)
                 VALUES (?, ?, ?, 'GHS', CURDATE(), ?)",
                [$amount, $customer_id, $order_id, $reference]
            )) throw new Exception('Payment insert failed (reference may already exist)');

            if (!$this->execute(
                "INSERT INTO orderdetails (order_id, product_id, qty)
                 SELECT ?, p_id, qty FROM cart WHERE ip_add = ?",
                [$order_id, $ip]
            )) throw new Exception('Order details insert failed');

            // Reduce stock by the quantity bought; GREATEST stops it going below zero.
            if (!$this->execute(
                "UPDATE products p JOIN cart c ON c.p_id = p.product_id
                 SET p.product_qty = GREATEST(p.product_qty - c.qty, 0)
                 WHERE c.ip_add = ?",
                [$ip]
            )) throw new Exception('Stock update failed');

            if (!$this->execute("DELETE FROM cart WHERE ip_add = ?", [$ip]))
                throw new Exception('Cart clear failed');

            $conn->commit();
            return $order_id;
        } catch (Exception $e) {
            if ($conn->inTransaction()) $conn->rollBack();
            error_log('processPayment (' . $reference . '): ' . $e->getMessage());
            return false;
        }
    }

    // order_id already linked to this Paystack reference, or 0 if none.
    public function getOrderIdByReference($reference) {
        $row = $this->fetchOne("SELECT order_id FROM payment WHERE reference = ? LIMIT 1", [$reference]);
        return $row ? (int)$row['order_id'] : 0;
    }

    // One row per item; order, customer, delivery and payment columns repeat on each row.
    public function getOrderById($order_id) {
        return $this->fetchAll(
            "SELECT o.order_id, o.invoice_no, o.order_date, o.order_status, o.customer_id,
                    o.delivery_name, o.delivery_email, o.delivery_phone, o.delivery_address,
                    c.customer_name, c.customer_email,
                    pay.reference, pay.amt AS amount_paid, pay.payment_date,
                    od.product_id, od.qty, p.product_title, p.product_price
             FROM orders o
             JOIN orderdetails od ON od.order_id = o.order_id
             JOIN products p ON p.product_id = od.product_id
             JOIN customer c ON c.customer_id = o.customer_id
             LEFT JOIN payment pay ON pay.order_id = o.order_id
             WHERE o.order_id = ?",
            [$order_id]
        );
    }

    // Order total = amount actually paid, or the item total for unpaid orders.
    private $orderTotalSql = "COALESCE(
            (SELECT pay.amt FROM payment pay WHERE pay.order_id = o.order_id LIMIT 1),
            (SELECT SUM(od.qty * p.product_price) FROM orderdetails od
               JOIN products p ON p.product_id = od.product_id WHERE od.order_id = o.order_id),
            0)";

    public function getOrdersByCustomer($customer_id) {
        return $this->fetchAll(
            "SELECT o.order_id, o.invoice_no, o.order_date, o.order_status, {$this->orderTotalSql} AS total
             FROM orders o WHERE o.customer_id = ? ORDER BY o.order_id DESC",
            [$customer_id]
        );
    }

    public function getAllOrders() {
        return $this->fetchAll(
            "SELECT o.order_id, o.invoice_no, o.order_date, o.order_status,
                    c.customer_name, c.customer_email, {$this->orderTotalSql} AS total
             FROM orders o JOIN customer c ON c.customer_id = o.customer_id
             ORDER BY o.order_id DESC"
        );
    }

    public function updateOrderStatus($order_id, $status) {
        return $this->execute("UPDATE orders SET order_status = ? WHERE order_id = ?", [$status, $order_id]);
    }
}