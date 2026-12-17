<?php
/*
 * AI Declaration
 * AI Usage: 30%
 * Reason: I understood the core concepts from the labs. AI was used to
 * help implement them correctly and efficiently.
 */
/**
 * Part brands (OEM/genuine and aftermarket).
 */

declare(strict_types=1);

final class Brand extends Model
{
    /** Active brands that have at least one active product. */
    public function withProducts(): array
    {
        return $this->fetchAll(
            'SELECT b.id, b.name, b.slug, b.is_oem, COUNT(p.id) AS product_count
               FROM am_brands b JOIN am_products p ON p.brand_id = b.id AND p.is_active = 1
              WHERE b.is_active = 1
              GROUP BY b.id, b.name, b.slug, b.is_oem
              ORDER BY b.is_oem DESC, b.name'
        );
    }

    // ---------------- Admin ----------------

    public function allForAdmin(): array
    {
        return $this->fetchAll(
            'SELECT b.*, (SELECT COUNT(*) FROM am_products p WHERE p.brand_id = b.id) AS product_count
               FROM am_brands b ORDER BY b.is_oem DESC, b.name'
        );
    }

    public function find(int $id): ?array
    {
        return $this->fetchOne('SELECT * FROM am_brands WHERE id = ?', [$id]);
    }

    public function taken(string $column, string $value, int $exceptId = 0): bool
    {
        $column = $column === 'slug' ? 'slug' : 'name';
        return (bool) $this->fetchOne("SELECT 1 FROM am_brands WHERE {$column} = ? AND id <> ?", [$value, $exceptId]);
    }

    public function save(?int $id, array $d): int
    {
        $params = [$d['name'], $d['slug'], $d['country'], $d['is_oem'], $d['is_active']];
        if ($id) {
            $this->run('UPDATE am_brands SET name = ?, slug = ?, country = ?, is_oem = ?, is_active = ? WHERE id = ?', [...$params, $id]);
            return $id;
        }
        $this->run('INSERT INTO am_brands (name, slug, country, is_oem, is_active) VALUES (?, ?, ?, ?, ?)', $params);
        return $this->lastId();
    }

    /** Products keep existing (brand_id becomes NULL via the foreign key), so only allow it when unused. */
    public function delete(int $id): ?string
    {
        $n = (int) $this->run('SELECT COUNT(*) FROM am_products WHERE brand_id = ?', [$id])->fetchColumn();
        if ($n > 0) {
            return "This brand is used by {$n} product(s). Hide it instead, or change those products first.";
        }
        $this->run('DELETE FROM am_brands WHERE id = ?', [$id]);
        return null;
    }

    public function options(): array
    {
        return $this->fetchAll('SELECT id, name, is_active FROM am_brands ORDER BY name');
    }
}
