<?php
/*
 * AI Declaration
 * AI Usage: 30%
 * Reason: I understood the core concepts from the labs. AI was used to
 * help implement them correctly and efficiently.
 */
/**
 * Shop listing: reads and validates the query string, keeps the shopper's
 * chosen vehicle in the session, runs the product search, and prepares
 * everything the shop view needs (filters, chips, pagination).
 */

declare(strict_types=1);

final class ShopController
{
    public function index(array $query): array
    {
        $categories = new Category();
        $catalog    = new VehicleCatalog();

        $vehicle = $this->currentVehicle($query, $catalog);

        // Category (a top-level category includes its sub-categories)
        $category = null;
        $categoryIds = [];
        $slug = input_str($query, 'category');
        if ($slug !== '') {
            $category = $categories->findBySlug($slug);
            if ($category) {
                $categoryIds = $categories->idsWithChildren((int) $category['id']);
            }
        }
        $parentId = $category ? ((int) ($category['parent_id'] ?? 0) ?: (int) $category['id']) : 0;

        $sort = input_str($query, 'sort');
        $sort = isset(Product::SORTS[$sort]) ? $sort : 'featured';

        $min = $this->price($query, 'min');
        $max = $this->price($query, 'max');
        if ($min && $max && $min > $max) {
            [$min, $max] = [$max, $min];
        }

        $q        = mb_substr(input_str($query, 'q'), 0, 100);
        $brandIds = input_int_list($query, 'brand');
        $inStock  = !empty($query['in_stock']);
        $genuine  = !empty($query['genuine']);

        $result = (new Product())->search([
            'q'            => $q,
            'category_ids' => $categoryIds,
            'brand_ids'    => $brandIds,
            'min_price'    => $min,
            'max_price'    => $max,
            'in_stock'     => $inStock,
            'genuine'      => $genuine,
            'vehicle'      => $vehicle,
            'sort'         => $sort,
        ], input_int($query, 'page') ?: 1, (int) config('shop.per_page', 12));

        // Current filter state, used to build links (pagination, sort, chip removal).
        $state = [
            'q'        => $q,
            'category' => $category ? $category['slug'] : '',
            'brand'    => $brandIds,
            'min'      => $min ?: '',
            'max'      => $max ?: '',
            'in_stock' => $inStock ? 1 : '',
            'genuine'  => $genuine ? 1 : '',
            'sort'     => $sort === 'featured' ? '' : $sort,
        ];

        $brands = (new Brand())->withProducts();

        return [
            'title'         => $this->title($q, $category),
            'products'      => $result['items'],
            'total'         => $result['total'],
            'page'          => $result['page'],
            'pages'         => $result['pages'],
            'state'         => $state,
            'sort'          => $sort,
            'category'      => $category,
            'categories'    => $categories->topLevel(),
            'subcategories' => $parentId ? $categories->children($parentId) : [],
            'parentId'      => $parentId,
            'brands'        => $brands,
            'vehicle'       => $vehicle,
            'finder'        => $catalog->finderData(),
            'garage'        => Auth::check() ? $catalog->forUser((int) Auth::id()) : [],
            'chips'         => $this->chips($state, $category, $brands),
        ];
    }

    /**
     * The vehicle the shopper is buying for. Chosen via the finder
     * (?make=&model=&year=) or a saved vehicle (?garage=), then remembered
     * in the session so it carries across pages. ?clear_vehicle=1 forgets it.
     */
    private function currentVehicle(array $query, VehicleCatalog $catalog): ?array
    {
        if (!empty($query['clear_vehicle'])) {
            unset($_SESSION['vehicle']);
            return null;
        }

        $garageId = input_int($query, 'garage');
        if ($garageId && Auth::check()) {
            $saved = $catalog->findForUser($garageId, (int) Auth::id());
            if ($saved && ($v = $catalog->resolve((int) $saved['make_id'], (int) $saved['model_id'], (int) $saved['year']))) {
                return $_SESSION['vehicle'] = $v;
            }
        }

        $make  = input_int($query, 'make');
        $model = input_int($query, 'model');
        if ($make || $model) {
            $v = $catalog->resolve($make, $model, input_int($query, 'year'));
            if ($v) {
                return $_SESSION['vehicle'] = $v;
            }
        }

        return $_SESSION['vehicle'] ?? null;
    }

    private function price(array $query, string $key): float
    {
        $value = filter_var($query[$key] ?? null, FILTER_VALIDATE_FLOAT);
        return ($value !== false && $value > 0 && $value < 1_000_000) ? round($value, 2) : 0.0;
    }

    private function title(string $q, ?array $category): string
    {
        if ($q !== '') {
            return 'Results for "' . $q . '"';
        }
        return $category ? $category['name'] : 'Shop car parts';
    }

    /** Active filters as removable chips: [['label' => ..., 'url' => ...]] */
    private function chips(array $state, ?array $category, array $brands): array
    {
        $chips = [];
        $without = fn (array $changes) => query_url('views/shop.php', array_merge($state, $changes));

        if ($state['q'] !== '') {
            $chips[] = ['label' => '"' . $state['q'] . '"', 'url' => $without(['q' => ''])];
        }
        if ($category) {
            $chips[] = ['label' => $category['name'], 'url' => $without(['category' => ''])];
        }
        $brandNames = array_column($brands, 'name', 'id');
        foreach ($state['brand'] as $id) {
            if (isset($brandNames[$id])) {
                $chips[] = [
                    'label' => $brandNames[$id],
                    'url'   => $without(['brand' => array_values(array_diff($state['brand'], [$id]))]),
                ];
            }
        }
        if ($state['min'] !== '' || $state['max'] !== '') {
            $label = ($state['min'] !== '' ? money($state['min']) : 'Any') . ' – ' . ($state['max'] !== '' ? money($state['max']) : 'Any');
            $chips[] = ['label' => $label, 'url' => $without(['min' => '', 'max' => ''])];
        }
        if ($state['in_stock']) {
            $chips[] = ['label' => 'In stock', 'url' => $without(['in_stock' => ''])];
        }
        if ($state['genuine']) {
            $chips[] = ['label' => 'Genuine parts', 'url' => $without(['genuine' => ''])];
        }
        return $chips;
    }
}
