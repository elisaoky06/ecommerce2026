<?php
/*
 * AI Declaration
 * AI Usage: 30%
 * Reason: I understood the core concepts from the labs. AI was used to
 * help implement them correctly and efficiently.
 */
/**
 * Product categories (two levels: top-level and sub-categories).
 */

declare(strict_types=1);

final class Category extends Model
{
    private static ?array $topLevelCache = null;

    /** Top-level categories with a count of active products, including sub-categories. */
    public function topLevel(): array
    {
        return self::$topLevelCache ??= $this->fetchAll(
            'SELECT c.id, c.name, c.slug, c.icon, c.description,
                    (SELECT COUNT(*) FROM am_products p JOIN am_categories pc ON pc.id = p.category_id
                      WHERE p.is_active = 1 AND (pc.id = c.id OR pc.parent_id = c.id)) AS product_count
               FROM am_categories c
              WHERE c.parent_id IS NULL AND c.is_active = 1
              ORDER BY c.sort_order, c.name'
        );
    }

    public function children(int $parentId): array
    {
        return $this->fetchAll(
            'SELECT c.id, c.name, c.slug,
                    (SELECT COUNT(*) FROM am_products p WHERE p.category_id = c.id AND p.is_active = 1) AS product_count
               FROM am_categories c WHERE c.parent_id = ? AND c.is_active = 1 ORDER BY c.sort_order, c.name',
            [$parentId]
        );
    }

    public function findBySlug(string $slug): ?array
    {
        return $this->fetchOne('SELECT * FROM am_categories WHERE slug = ? AND is_active = 1', [$slug]);
    }

    public function find(int $id): ?array
    {
        return $this->fetchOne('SELECT * FROM am_categories WHERE id = ?', [$id]);
    }

    // ---------------- Admin ----------------

    /** Every category (active or not), parents first then children, with product counts. */
    public function allForAdmin(): array
    {
        $rows = $this->fetchAll(
            'SELECT c.*, p.name AS parent_name,
                    (SELECT COUNT(*) FROM am_products x WHERE x.category_id = c.id) AS product_count,
                    (SELECT COUNT(*) FROM am_categories k WHERE k.parent_id = c.id) AS child_count
               FROM am_categories c LEFT JOIN am_categories p ON p.id = c.parent_id
              ORDER BY COALESCE(p.sort_order, c.sort_order), COALESCE(p.name, c.name), c.parent_id IS NOT NULL, c.sort_order, c.name'
        );
        return $rows;
    }

    /** Options for <select>: top-level categories with their children indented. */
    public function options(): array
    {
        $out = [];
        foreach ($this->allForAdmin() as $c) {
            $out[] = ['id' => (int) $c['id'], 'label' => ($c['parent_id'] ? '— ' : '') . $c['name'], 'parent_id' => $c['parent_id']];
        }
        return $out;
    }

    public function childCount(int $id): int
    {
        return (int) $this->run('SELECT COUNT(*) FROM am_categories WHERE parent_id = ?', [$id])->fetchColumn();
    }

    public function slugTaken(string $slug, int $exceptId = 0): bool
    {
        return (bool) $this->fetchOne('SELECT 1 FROM am_categories WHERE slug = ? AND id <> ?', [$slug, $exceptId]);
    }

    public function save(?int $id, array $d): int
    {
        $params = [$d['parent_id'], $d['name'], $d['slug'], $d['description'], $d['icon'], $d['sort_order'], $d['is_active']];
        if ($id) {
            $this->run('UPDATE am_categories SET parent_id = ?, name = ?, slug = ?, description = ?, icon = ?, sort_order = ?, is_active = ? WHERE id = ?', [...$params, $id]);
            return $id;
        }
        $this->run('INSERT INTO am_categories (parent_id, name, slug, description, icon, sort_order, is_active) VALUES (?, ?, ?, ?, ?, ?, ?)', $params);
        return $this->lastId();
    }

    /** Returns null on success, or the reason it can't be deleted. */
    public function delete(int $id): ?string
    {
        $c = $this->fetchOne(
            'SELECT (SELECT COUNT(*) FROM am_products WHERE category_id = ?) AS products,
                    (SELECT COUNT(*) FROM am_categories WHERE parent_id = ?) AS children',
            [$id, $id]
        );
        if ((int) $c['products'] > 0) {
            return 'Move or delete its ' . $c['products'] . ' product(s) first, or hide the category instead.';
        }
        if ((int) $c['children'] > 0) {
            return 'Delete or move its sub-categories first.';
        }
        $this->run('DELETE FROM am_categories WHERE id = ?', [$id]);
        return null;
    }

    /** The category id plus its sub-category ids (for "Brakes" include "Brake Pads"). */
    public function idsWithChildren(int $id): array
    {
        $ids = $this->run('SELECT id FROM am_categories WHERE parent_id = ? AND is_active = 1', [$id])->fetchAll(PDO::FETCH_COLUMN);
        return array_map('intval', array_merge([$id], $ids));
    }
}
