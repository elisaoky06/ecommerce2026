<?php
require_once __DIR__ . '/../core/db_class.php';

class ReviewClass extends Database {

    // True if $order_id belongs to the customer, is paid, and contains $product_id.
    public function canReview($customer_id, $order_id, $product_id) {
        $row = $this->fetchOne(
            "SELECT 1 AS ok
             FROM orders o JOIN orderdetails od ON od.order_id = o.order_id
             WHERE o.order_id = ? AND o.customer_id = ? AND od.product_id = ?
               AND o.order_status IN ('paid', 'processing', 'shipped', 'delivered')
             LIMIT 1",
            [$order_id, $customer_id, $product_id]
        );
        return !empty($row);
    }

    public function addReview($product_id, $customer_id, $order_id, $rating, $comment) {
        return $this->execute(
            "INSERT INTO reviews (product_id, customer_id, order_id, rating, comment) VALUES (?, ?, ?, ?, ?)",
            [$product_id, $customer_id, $order_id, $rating, $comment]
        );
    }

    // product_id => review row, for the items of one order.
    public function getReviewsForOrder($order_id) {
        $out = [];
        foreach ($this->fetchAll("SELECT * FROM reviews WHERE order_id = ?", [$order_id]) as $r) {
            $out[(int)$r['product_id']] = $r;
        }
        return $out;
    }

    public function getReviewsForProduct($product_id) {
        return $this->fetchAll(
            "SELECT r.*, c.customer_name
             FROM reviews r JOIN customer c ON c.customer_id = r.customer_id
             WHERE r.product_id = ? ORDER BY r.created_at DESC",
            [$product_id]
        );
    }

    // ['avg' => float, 'count' => int]
    public function getRatingSummary($product_id) {
        $row = $this->fetchOne(
            "SELECT AVG(rating) AS avg_rating, COUNT(*) AS cnt FROM reviews WHERE product_id = ?",
            [$product_id]
        );
        return ['avg' => (float)($row['avg_rating'] ?? 0), 'count' => (int)($row['cnt'] ?? 0)];
    }

    public function getAllReviews($product_id = 0) {
        $sql = "SELECT r.*, p.product_title, c.customer_name, c.customer_email
                FROM reviews r
                JOIN products p ON p.product_id = r.product_id
                JOIN customer c ON c.customer_id = r.customer_id";
        $params = [];
        if ($product_id > 0) { $sql .= " WHERE r.product_id = ?"; $params[] = $product_id; }
        $sql .= " ORDER BY r.created_at DESC";
        return $this->fetchAll($sql, $params);
    }

    // Average rating and review count per reviewed product.
    public function getProductRatingStats() {
        return $this->fetchAll(
            "SELECT p.product_id, p.product_title, AVG(r.rating) AS avg_rating, COUNT(*) AS review_count
             FROM reviews r JOIN products p ON p.product_id = r.product_id
             GROUP BY p.product_id, p.product_title
             ORDER BY p.product_title ASC"
        );
    }

    public function deleteReview($review_id) {
        return $this->execute("DELETE FROM reviews WHERE review_id = ?", [$review_id]);
    }
}
