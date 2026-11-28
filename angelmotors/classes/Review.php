<?php
/**
 * Product reviews (read side). Writing reviews arrives in step 7.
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
               FROM reviews r JOIN users u ON u.id = r.user_id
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
               FROM reviews r
               JOIN users u ON u.id = r.user_id
               JOIN products p ON p.id = r.product_id AND p.is_active = 1
              WHERE r.is_approved = 1 AND r.rating >= 4 AND r.body IS NOT NULL AND r.body <> ''
              ORDER BY r.created_at DESC LIMIT {$limit}"
        );
    }

    /** ['average' => 4.5, 'count' => 2, 'bars' => [5 => 1, 4 => 1, 3 => 0, 2 => 0, 1 => 0]] */
    public function summary(int $productId): array
    {
        $rows = $this->fetchAll(
            'SELECT rating, COUNT(*) AS n FROM reviews WHERE product_id = ? AND is_approved = 1 GROUP BY rating',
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
}
