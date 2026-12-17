<?php
/*
 * AI Declaration
 * AI Usage: 30%
 * Reason: I understood the core concepts from the labs. AI was used to
 * help implement them correctly and efficiently.
 */
/**
 * Product reviews. Only customers who received a part (completed order) can review it,
 * once per part; they can edit their review later. Staff can hide or delete reviews.
 */

declare(strict_types=1);

final class Review extends Model
{
    public function forProduct(int $productId, int $limit = 20): array
    {
        $limit = max(1, $limit);
        return $this->fetchAll(
            "SELECT r.rating, r.title, r.body, r.is_verified_purchase, r.created_at,
                    CONCAT(u.first_name, ' ', LEFT(u.last_name, 1), '.') AS author
               FROM am_reviews r JOIN am_users u ON u.id = r.user_id
              WHERE r.product_id = ? AND r.is_approved = 1
              ORDER BY r.created_at DESC LIMIT {$limit}",
            [$productId]
        );
    }

    /** Recent approved 4–5 star reviews with a written body, for the homepage. */
    public function highlights(int $limit = 3): array
    {
        $limit = max(1, $limit);
        return $this->fetchAll(
            "SELECT r.rating, r.title, r.body, r.is_verified_purchase, r.created_at,
                    CONCAT(u.first_name, ' ', LEFT(u.last_name, 1), '.') AS author,
                    p.name AS product_name, p.slug AS product_slug
               FROM am_reviews r
               JOIN am_users u ON u.id = r.user_id
               JOIN am_products p ON p.id = r.product_id AND p.is_active = 1
              WHERE r.is_approved = 1 AND r.rating >= 4 AND r.body IS NOT NULL AND r.body <> ''
              ORDER BY r.created_at DESC LIMIT {$limit}"
        );
    }

    /** ['average' => 4.5, 'count' => 2, 'bars' => [5 => 1, 4 => 1, 3 => 0, 2 => 0, 1 => 0]] */
    public function summary(int $productId): array
    {
        $rows = $this->fetchAll(
            'SELECT rating, COUNT(*) AS n FROM am_reviews WHERE product_id = ? AND is_approved = 1 GROUP BY rating',
            [$productId]
        );
        $bars = [5 => 0, 4 => 0, 3 => 0, 2 => 0, 1 => 0];
        $sum = 0;
        $count = 0;
        foreach ($rows as $r) {
            $bars[(int) $r['rating']] = (int) $r['n'];
            $sum += (int) $r['rating'] * (int) $r['n'];
            $count += (int) $r['n'];
        }
        return ['average' => $count ? round($sum / $count, 1) : 0.0, 'count' => $count, 'bars' => $bars];
    }

    /** Has this customer received this part in a completed order? */
    public function hasBought(int $userId, int $productId): bool
    {
        return (bool) $this->fetchOne(
            "SELECT 1 FROM am_orders o JOIN am_order_items i ON i.order_id = o.id
              WHERE o.user_id = ? AND i.product_id = ? AND o.status = 'completed' LIMIT 1",
            [$userId, $productId]
        );
    }

    public function findByUser(int $userId, int $productId): ?array
    {
        return $this->fetchOne('SELECT * FROM am_reviews WHERE user_id = ? AND product_id = ?', [$userId, $productId]);
    }

    /** Create or update the customer's review of a part (published straight away; staff can hide it). */
    public function save(int $userId, int $productId, int $rating, ?string $title, string $body): void
    {
        $this->run(
            'INSERT INTO am_reviews (product_id, user_id, rating, title, body, is_verified_purchase, is_approved)
             VALUES (?, ?, ?, ?, ?, 1, 1)
             ON DUPLICATE KEY UPDATE rating = VALUES(rating), title = VALUES(title), body = VALUES(body), created_at = NOW()',
            [$productId, $userId, $rating, $title, $body]
        );
    }

    /** Admin list, newest first. $filter: '' | 'visible' | 'hidden' */
    public function adminList(string $filter = ''): array
    {
        $where = $filter === 'visible' ? 'WHERE r.is_approved = 1' : ($filter === 'hidden' ? 'WHERE r.is_approved = 0' : '');
        return $this->fetchAll(
            "SELECT r.*, p.name AS product_name, p.slug AS product_slug,
                    CONCAT(u.first_name, ' ', u.last_name) AS customer, u.email
               FROM am_reviews r JOIN am_products p ON p.id = r.product_id JOIN am_users u ON u.id = r.user_id
               {$where} ORDER BY r.created_at DESC LIMIT 300"
        );
    }

    public function setApproved(int $id, bool $approved): void
    {
        $this->run('UPDATE am_reviews SET is_approved = ? WHERE id = ?', [$approved ? 1 : 0, $id]);
    }

    public function delete(int $id): void
    {
        $this->run('DELETE FROM am_reviews WHERE id = ?', [$id]);
    }
}
