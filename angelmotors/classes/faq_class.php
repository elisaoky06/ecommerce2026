<?php
/*
 * AI Declaration
 * AI Usage: 30%
 * Reason: I understood the core concepts from the labs. AI was used to
 * help implement them correctly and efficiently.
 */
/**
 * Frequently asked questions (FAQ page, managed in Admin -> FAQ).
 * Answers may contain tokens that are filled from settings/config.php.
 */

declare(strict_types=1);

final class Faq extends Model
{
    public const CATEGORIES = ['Orders & delivery', 'Payments', 'Parts & fitment', 'Servicing & bookings', 'Returns & warranty', 'Your account'];

    /** Active FAQs grouped by category, in the order of CATEGORIES then any custom ones. */
    public function grouped(): array
    {
        $rows = $this->fetchAll('SELECT id, category, question, answer FROM am_faqs WHERE is_active = 1 ORDER BY sort_order, id');
        $groups = array_fill_keys(self::CATEGORIES, []);
        foreach ($rows as $r) {
            $r['answer'] = self::fill($r['answer']);
            $groups[$r['category']][] = $r;
        }
        return array_filter($groups);
    }

    public function all(): array
    {
        return $this->fetchAll('SELECT * FROM am_faqs ORDER BY category, sort_order, id');
    }

    public function find(int $id): ?array
    {
        return $this->fetchOne('SELECT * FROM am_faqs WHERE id = ?', [$id]);
    }

    public function save(?int $id, string $category, string $question, string $answer, int $sort, bool $active): void
    {
        $params = [$category, $question, $answer, $sort, $active ? 1 : 0];
        if ($id) {
            $this->run('UPDATE am_faqs SET category = ?, question = ?, answer = ?, sort_order = ?, is_active = ? WHERE id = ?', [...$params, $id]);
        } else {
            $this->run('INSERT INTO am_faqs (category, question, answer, sort_order, is_active) VALUES (?, ?, ?, ?, ?)', $params);
        }
    }

    public function delete(int $id): void
    {
        $this->run('DELETE FROM am_faqs WHERE id = ?', [$id]);
    }

    /** Replace {delivery_fee} {phone} {email} {address} with values from config. */
    public static function fill(string $text): string
    {
        return strtr($text, [
            '{delivery_fee}' => delivery_rates_text(),
            '{phone}'        => (string) config('business.phone', ''),
            '{email}'        => (string) config('business.email', ''),
            '{address}'      => (string) config('business.address', ''),
        ]);
    }
}
