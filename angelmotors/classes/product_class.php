<?php
/*
 * AI Declaration
 * AI Usage: 30%
 * Reason: I understood the core concepts from the labs. AI was used to
 * help implement them correctly and efficiently.
 */
/**
 * Products: catalogue search with filters and vehicle fitment, product detail, stock.
 */

declare(strict_types=1);

final class Product extends Model
{
    /** Columns needed to draw a product card. */
    private const CARD_SELECT = "
        SELECT p.id, p.sku, p.name, p.slug, p.short_description, p.price, p.compare_at_price,
               p.stock_qty, p.low_stock_threshold, p.is_genuine, p.is_universal, p.is_featured,
               p.warranty_months, p.category_id, p.brand_id, p.created_at,
               b.name AS brand_name, c.name AS category_name, c.slug AS category_slug, c.icon AS category_icon,
               (SELECT i.path FROM am_product_images i WHERE i.product_id = p.id
                 ORDER BY i.is_primary DESC, i.sort_order, i.id LIMIT 1) AS image_path,
               (SELECT GROUP_CONCAT(i.path ORDER BY i.is_primary DESC, i.sort_order, i.id SEPARATOR '|') FROM am_product_images i
                 WHERE i.product_id = p.id) AS image_paths,
               (SELECT ROUND(AVG(r.rating), 1) FROM am_reviews r WHERE r.product_id = p.id AND r.is_approved = 1) AS avg_rating,
               (SELECT COUNT(*) FROM am_reviews r WHERE r.product_id = p.id AND r.is_approved = 1) AS review_count
          FROM am_products p
          JOIN am_categories c ON c.id = p.category_id
          LEFT JOIN am_brands b ON b.id = p.brand_id";

    public const SORTS = [
        'featured'   => 'Featured',
        'price_asc'  => 'Price: low to high',
        'price_desc' => 'Price: high to low',
        'newest'     => 'Newest',
        'rating'     => 'Top rated',
        'name'       => 'Name A–Z',
    ];

    private const ORDER_BY = [
        'featured'   => 'p.is_featured DESC, (p.stock_qty > 0) DESC, p.id',
        'price_asc'  => 'p.price ASC, p.id',
        'price_desc' => 'p.price DESC, p.id',
        'newest'     => 'p.created_at DESC, p.id DESC',
        'rating'     => 'avg_rating IS NULL, avg_rating DESC, review_count DESC, p.id',
        'name'       => 'p.name ASC',
    ];

    /**
     * Filtered, sorted, paginated catalogue search.
     *
     * $f keys (all optional): q, category_ids[], brand_ids[], min_price, max_price,
     * in_stock (bool), genuine (bool), vehicle (['make_id','model_id','year']), sort.
     *
     * @return array{items: array, total: int, page: int, pages: int}
     */
    public function search(array $f, int $page = 1, int $perPage = 12): array
    {
        [$where, $params] = $this->buildWhere($f);
        $whereSql = 'WHERE ' . implode(' AND ', $where);

        $total = (int) $this->run(
            "SELECT COUNT(*) FROM am_products p
               JOIN am_categories c ON c.id = p.category_id
               LEFT JOIN am_brands b ON b.id = p.brand_id
             {$whereSql}",
            $params
        )->fetchColumn();

        $perPage = max(1, $perPage);
        $pages = max(1, (int) ceil($total / $perPage));
        $page = min(max(1, $page), $pages);
        $offset = ($page - 1) * $perPage;
        $orderBy = self::ORDER_BY[$f['sort'] ?? 'featured'] ?? self::ORDER_BY['featured'];

        // LIMIT/OFFSET are integers we computed, so they are safe to inline.
        $items = $this->fetchAll(
            self::CARD_SELECT . " {$whereSql} ORDER BY {$orderBy} LIMIT {$perPage} OFFSET {$offset}",
            $params
        );

        return ['items' => $items, 'total' => $total, 'page' => $page, 'pages' => $pages];
    }

    private function buildWhere(array $f): array
    {
        $where = ['p.is_active = 1', 'c.is_active = 1'];
        $params = [];

        // Keyword search: every word must match the name, SKU, description, brand or category.
        $q = trim((string) ($f['q'] ?? ''));
        if ($q !== '') {
            $terms = array_slice(preg_split('/\s+/', mb_substr($q, 0, 100)) ?: [], 0, 6);
            foreach ($terms as $term) {
                $like = '%' . addcslashes($term, '%_\\') . '%';
                $where[] = '(p.name LIKE ? OR p.sku LIKE ? OR p.short_description LIKE ? OR b.name LIKE ? OR c.name LIKE ?)';
                array_push($params, $like, $like, $like, $like, $like);
            }
        }

        if (!empty($f['category_ids'])) {
            $where[] = 'p.category_id IN (' . $this->placeholders($f['category_ids']) . ')';
            array_push($params, ...$f['category_ids']);
        }
        if (!empty($f['brand_ids'])) {
            $where[] = 'p.brand_id IN (' . $this->placeholders($f['brand_ids']) . ')';
            array_push($params, ...$f['brand_ids']);
        }
        if (!empty($f['min_price'])) {
            $where[] = 'p.price >= ?';
            $params[] = (float) $f['min_price'];
        }
        if (!empty($f['max_price'])) {
            $where[] = 'p.price <= ?';
            $params[] = (float) $f['max_price'];
        }
        if (!empty($f['in_stock'])) {
            $where[] = 'p.stock_qty > 0';
        }
        if (!empty($f['genuine'])) {
            $where[] = 'p.is_genuine = 1';
        }

        // Vehicle fitment: universal parts always fit.
        $vehicle = $f['vehicle'] ?? null;
        if ($vehicle) {
            [$fitSql, $fitParams] = $this->fitmentCondition($vehicle);
            $where[] = "(p.is_universal = 1 OR {$fitSql})";
            array_push($params, ...$fitParams);
        }

        return [$where, $params];
    }

    /** SQL EXISTS clause: the product has a fitment row matching the vehicle. */
    private function fitmentCondition(array $vehicle): array
    {
        if (!empty($vehicle['model_id'])) {
            $sql = 'EXISTS (SELECT 1 FROM am_product_fitment f WHERE f.product_id = p.id AND f.model_id = ?';
            $params = [(int) $vehicle['model_id']];
            if (!empty($vehicle['year'])) {
                $sql .= ' AND ? BETWEEN f.year_from AND f.year_to';
                $params[] = (int) $vehicle['year'];
            }
            return [$sql . ')', $params];
        }
        return [
            'EXISTS (SELECT 1 FROM am_product_fitment f JOIN am_vehicle_models m ON m.id = f.model_id
                      WHERE f.product_id = p.id AND m.make_id = ?)',
            [(int) $vehicle['make_id']],
        ];
    }

    /** 'universal' | 'fits' | 'no' */
    public function fitStatus(array $product, array $vehicle): string
    {
        if ((int) $product['is_universal'] === 1) {
            return 'universal';
        }
        [$fitSql, $fitParams] = $this->fitmentCondition($vehicle);
        $found = $this->fetchOne("SELECT 1 FROM am_products p WHERE p.id = ? AND {$fitSql}", [(int) $product['id'], ...$fitParams]);
        return $found ? 'fits' : 'no';
    }

    public function findBySlug(string $slug): ?array
    {
        $detailColumns = 'p.description, p.model_path, b.slug AS brand_slug, b.is_oem, c.parent_id AS category_parent_id, ';
        return $this->fetchOne(
            preg_replace('/^\s*SELECT /', 'SELECT ' . $detailColumns, self::CARD_SELECT)
            . ' WHERE p.slug = ? AND p.is_active = 1 AND c.is_active = 1',
            [$slug]
        );
    }

    public function images(int $productId): array
    {
        return $this->fetchAll(
            'SELECT path, alt_text FROM am_product_images WHERE product_id = ? ORDER BY is_primary DESC, sort_order, id',
            [$productId]
        );
    }

    public function fitment(int $productId): array
    {
        return $this->fetchAll(
            'SELECT mk.name AS make_name, m.name AS model_name, f.year_from, f.year_to, f.notes
               FROM am_product_fitment f
               JOIN am_vehicle_models m ON m.id = f.model_id
               JOIN am_vehicle_makes mk ON mk.id = m.make_id
              WHERE f.product_id = ?
              ORDER BY mk.sort_order, mk.name, m.name, f.year_from',
            [$productId]
        );
    }

    public function featured(int $limit = 8): array
    {
        $limit = max(1, $limit);
        return $this->fetchAll(
            self::CARD_SELECT . " WHERE p.is_active = 1 AND c.is_active = 1
             ORDER BY p.is_featured DESC, (p.stock_qty > 0) DESC, p.id LIMIT {$limit}"
        );
    }

    /** Same category first, then same parent category. */
    public function related(array $product, int $limit = 4): array
    {
        $limit = max(1, $limit);
        $parentId = (int) ($product['category_parent_id'] ?? 0) ?: (int) $product['category_id'];
        return $this->fetchAll(
            self::CARD_SELECT . " WHERE p.is_active = 1 AND p.id <> ?
               AND (p.category_id = ? OR c.parent_id = ? OR c.id = ?)
             ORDER BY (p.category_id = ?) DESC, p.is_featured DESC, p.id LIMIT {$limit}",
            [(int) $product['id'], (int) $product['category_id'], $parentId, $parentId, (int) $product['category_id']]
        );
    }

    public function countActive(): int
    {
        return (int) $this->run('SELECT COUNT(*) FROM am_products WHERE is_active = 1')->fetchColumn();
    }

    public function countLowStock(): int
    {
        return (int) $this->run('SELECT COUNT(*) FROM am_products WHERE is_active = 1 AND stock_qty <= low_stock_threshold')->fetchColumn();
    }

    public function lowStock(int $limit = 10): array
    {
        $limit = max(1, $limit);
        return $this->fetchAll(
            "SELECT id, sku, name, stock_qty, low_stock_threshold FROM am_products
              WHERE is_active = 1 AND stock_qty <= low_stock_threshold
              ORDER BY stock_qty, name LIMIT {$limit}"
        );
    }

    // ==================================================================
    // Admin
    // ==================================================================

    /**
     * Admin product list. $f: q, category_id, brand_id, stock ('low'|'out'|''), status ('active'|'archived'|'').
     * @return array{items: array, total: int, page: int, pages: int}
     */
    public function adminSearch(array $f, int $page = 1, int $perPage = 20): array
    {
        $where = ['1 = 1'];
        $params = [];
        if (($f['q'] ?? '') !== '') {
            $like = '%' . addcslashes($f['q'], '%_\\') . '%';
            $where[] = '(p.name LIKE ? OR p.sku LIKE ?)';
            array_push($params, $like, $like);
        }
        if (!empty($f['category_id'])) {
            $where[] = '(p.category_id = ? OR c.parent_id = ?)';
            array_push($params, (int) $f['category_id'], (int) $f['category_id']);
        }
        if (!empty($f['brand_id'])) {
            $where[] = 'p.brand_id = ?';
            $params[] = (int) $f['brand_id'];
        }
        if (($f['stock'] ?? '') === 'low') {
            $where[] = 'p.stock_qty > 0 AND p.stock_qty <= p.low_stock_threshold';
        } elseif (($f['stock'] ?? '') === 'out') {
            $where[] = 'p.stock_qty = 0';
        }
        if (($f['status'] ?? '') === 'active') {
            $where[] = 'p.is_active = 1';
        } elseif (($f['status'] ?? '') === 'archived') {
            $where[] = 'p.is_active = 0';
        }
        $whereSql = 'WHERE ' . implode(' AND ', $where);
        $from = 'FROM am_products p JOIN am_categories c ON c.id = p.category_id LEFT JOIN am_brands b ON b.id = p.brand_id';

        $total = (int) $this->run("SELECT COUNT(*) {$from} {$whereSql}", $params)->fetchColumn();
        $pages = max(1, (int) ceil($total / $perPage));
        $page = min(max(1, $page), $pages);
        $offset = ($page - 1) * $perPage;

        $items = $this->fetchAll(
            "SELECT p.id, p.sku, p.name, p.slug, p.price, p.stock_qty, p.low_stock_threshold, p.is_active,
                    p.is_genuine, p.is_featured, c.name AS category_name, c.icon AS category_icon, b.name AS brand_name,
                    (SELECT i.path FROM am_product_images i WHERE i.product_id = p.id
                      ORDER BY i.is_primary DESC, i.sort_order, i.id LIMIT 1) AS image_path,
               (SELECT GROUP_CONCAT(i.path ORDER BY i.is_primary DESC, i.sort_order, i.id SEPARATOR '|') FROM am_product_images i
                 WHERE i.product_id = p.id) AS image_paths,
                    (SELECT COUNT(*) FROM am_product_fitment f WHERE f.product_id = p.id) AS fitment_count
             {$from} {$whereSql}
             ORDER BY p.is_active DESC, p.name LIMIT {$perPage} OFFSET {$offset}",
            $params
        );
        return ['items' => $items, 'total' => $total, 'page' => $page, 'pages' => $pages];
    }

    public function findById(int $id): ?array
    {
        return $this->fetchOne('SELECT * FROM am_products WHERE id = ?', [$id]);
    }

    public function skuTaken(string $sku, int $exceptId = 0): bool
    {
        return (bool) $this->fetchOne('SELECT 1 FROM am_products WHERE sku = ? AND id <> ?', [$sku, $exceptId]);
    }

    /** A slug that no other product uses: "brake-pads", "brake-pads-2", ... */
    public function uniqueSlug(string $base, int $exceptId = 0): string
    {
        $base = slugify($base) ?: 'product';
        $slug = $base;
        for ($n = 2; $this->fetchOne('SELECT 1 FROM am_products WHERE slug = ? AND id <> ?', [$slug, $exceptId]); $n++) {
            $slug = $base . '-' . $n;
        }
        return $slug;
    }

    private const EDITABLE = [
        'category_id', 'brand_id', 'sku', 'name', 'slug', 'short_description', 'description', 'price',
        'compare_at_price', 'stock_qty', 'low_stock_threshold', 'is_genuine', 'is_universal',
        'warranty_months', 'is_featured', 'is_active',
    ];

    public function create(array $data): int
    {
        $cols = array_values(array_intersect(self::EDITABLE, array_keys($data)));
        $this->run(
            'INSERT INTO am_products (' . implode(', ', $cols) . ') VALUES (' . $this->placeholders($cols) . ')',
            array_map(fn ($c) => $data[$c], $cols)
        );
        return $this->lastId();
    }

    public function update(int $id, array $data): void
    {
        $cols = array_values(array_intersect(self::EDITABLE, array_keys($data)));
        $set = implode(', ', array_map(fn ($c) => "{$c} = ?", $cols));
        $this->run("UPDATE am_products SET {$set} WHERE id = ?", [...array_map(fn ($c) => $data[$c], $cols), $id]);
    }

    /** 360-degree spin photos, in order. */
    public function spinFrames(int $productId): array
    {
        return $this->run('SELECT path FROM am_product_spin_frames WHERE product_id = ? ORDER BY sort_order, id', [$productId])->fetchAll(PDO::FETCH_COLUMN);
    }

    /** Replace the spin set; returns the old file paths so they can be deleted. */
    public function replaceSpinFrames(int $productId, array $paths): array
    {
        $old = $this->spinFrames($productId);
        $this->run('DELETE FROM am_product_spin_frames WHERE product_id = ?', [$productId]);
        foreach (array_values($paths) as $i => $p) {
            $this->run('INSERT INTO am_product_spin_frames (product_id, path, sort_order) VALUES (?, ?, ?)', [$productId, $p, $i]);
        }
        return $old;
    }

    /** Set or clear the uploaded 3D model; returns the previous path so the file can be deleted. */
    public function setModel(int $id, ?string $path): ?string
    {
        $old = $this->fetchOne('SELECT model_path FROM am_products WHERE id = ?', [$id])['model_path'] ?? null;
        $this->run('UPDATE am_products SET model_path = ? WHERE id = ?', [$path, $id]);
        return $old;
    }

    public function setActive(int $id, bool $active): void
    {
        $this->run('UPDATE am_products SET is_active = ? WHERE id = ?', [$active ? 1 : 0, $id]);
    }

    public function hasOrders(int $id): bool
    {
        return (bool) $this->fetchOne('SELECT 1 FROM am_order_items WHERE product_id = ? LIMIT 1', [$id]);
    }

    /** Permanently delete. Returns the image paths so the caller can remove the files. */
    public function delete(int $id): array
    {
        $paths = $this->run('SELECT path FROM am_product_images WHERE product_id = ?', [$id])->fetchAll(PDO::FETCH_COLUMN);
        $this->run('DELETE FROM am_products WHERE id = ?', [$id]);
        return $paths;
    }

    /** Add (or subtract, with a negative number) stock. Never goes below zero. */
    public function adjustStock(int $id, int $delta): void
    {
        $this->run('UPDATE am_products SET stock_qty = GREATEST(0, stock_qty + ?) WHERE id = ?', [$delta, $id]);
    }

    public function setStock(int $id, int $qty): void
    {
        $this->run('UPDATE am_products SET stock_qty = ? WHERE id = ?', [max(0, $qty), $id]);
    }

    // ---- Images ----
    public function imagesWithIds(int $productId): array
    {
        return $this->fetchAll(
            'SELECT id, path, alt_text, is_primary FROM am_product_images WHERE product_id = ? ORDER BY is_primary DESC, sort_order, id',
            [$productId]
        );
    }

    public function addImage(int $productId, string $path, string $alt): void
    {
        $hasPrimary = (bool) $this->fetchOne('SELECT 1 FROM am_product_images WHERE product_id = ? AND is_primary = 1', [$productId]);
        $sort = (int) $this->run('SELECT COALESCE(MAX(sort_order), 0) + 1 FROM am_product_images WHERE product_id = ?', [$productId])->fetchColumn();
        $this->run(
            'INSERT INTO am_product_images (product_id, path, alt_text, sort_order, is_primary) VALUES (?, ?, ?, ?, ?)',
            [$productId, $path, $alt, $sort, $hasPrimary ? 0 : 1]
        );
    }

    /** Returns the deleted file's path (or null). Promotes another image to primary if needed. */
    public function deleteImage(int $productId, int $imageId): ?string
    {
        $img = $this->fetchOne('SELECT path, is_primary FROM am_product_images WHERE id = ? AND product_id = ?', [$imageId, $productId]);
        if (!$img) {
            return null;
        }
        $this->run('DELETE FROM am_product_images WHERE id = ?', [$imageId]);
        if ((int) $img['is_primary'] === 1) {
            $this->run('UPDATE am_product_images SET is_primary = 1 WHERE product_id = ? ORDER BY sort_order, id LIMIT 1', [$productId]);
        }
        return $img['path'];
    }

    public function setPrimaryImage(int $productId, int $imageId): void
    {
        $this->run('UPDATE am_product_images SET is_primary = (id = ?) WHERE product_id = ?', [$imageId, $productId]);
    }

    // ---- Fitment ----
    public function fitmentWithIds(int $productId): array
    {
        return $this->fetchAll(
            'SELECT f.id, mk.name AS make_name, m.name AS model_name, f.year_from, f.year_to, f.notes
               FROM am_product_fitment f
               JOIN am_vehicle_models m ON m.id = f.model_id
               JOIN am_vehicle_makes mk ON mk.id = m.make_id
              WHERE f.product_id = ?
              ORDER BY mk.name, m.name, f.year_from',
            [$productId]
        );
    }

    public function addFitment(int $productId, int $modelId, int $from, int $to, ?string $notes): void
    {
        $this->run(
            'INSERT INTO am_product_fitment (product_id, model_id, year_from, year_to, notes) VALUES (?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE notes = VALUES(notes)',
            [$productId, $modelId, $from, $to, $notes]
        );
    }

    public function findBySku(string $sku): ?array
    {
        return $this->fetchOne('SELECT * FROM am_products WHERE sku = ?', [strtoupper(trim($sku))]);
    }

    /** Parts fitted to one vehicle model (admin "Parts for this model"). */
    public function forModel(int $modelId): array
    {
        return $this->fetchAll(
            'SELECT f.id AS fitment_id, f.year_from, f.year_to, f.notes,
                    p.id, p.name, p.sku, p.price, p.stock_qty, p.low_stock_threshold, p.is_active, c.icon AS category_icon,
                    (SELECT i.path FROM am_product_images i WHERE i.product_id = p.id ORDER BY i.is_primary DESC, i.sort_order, i.id LIMIT 1) AS image_path
               FROM am_product_fitment f
               JOIN am_products p ON p.id = f.product_id
               JOIN am_categories c ON c.id = p.category_id
              WHERE f.model_id = ?
              ORDER BY p.name, f.year_from',
            [$modelId]
        );
    }

    /** All products for a picker: id, name, sku, stock (archived ones marked). */
    public function pickerList(): array
    {
        return $this->fetchAll('SELECT id, name, sku, stock_qty, is_active FROM am_products ORDER BY is_active DESC, name');
    }

    /** Remove one fitment row by id (any product). */
    public function deleteFitmentById(int $fitmentId): void
    {
        $this->run('DELETE FROM am_product_fitment WHERE id = ?', [$fitmentId]);
    }

    public function deleteFitment(int $productId, int $fitmentId): void
    {
        $this->run('DELETE FROM am_product_fitment WHERE id = ? AND product_id = ?', [$fitmentId, $productId]);
    }

    private function placeholders(array $values): string
    {
        return implode(',', array_fill(0, count($values), '?'));
    }
}
