<?php
/*
 * AI Declaration
 * AI Usage: 30%
 * Reason: I understood the core concepts from the labs. AI was used to
 * help implement them correctly and efficiently.
 */
/**
 * Admin product create/edit: validation and saving.
 */

declare(strict_types=1);

final class AdminProductController
{
    private Product $products;

    public function __construct()
    {
        $this->products = new Product();
    }

    /**
     * Validate and save. $id = null creates a product.
     * @return array{0: ?int, 1: array} [product id, errors]
     */
    public function save(array $in, ?int $id): array
    {
        $v = new Validator($in);
        $v->required('name', 'Name')->length('name', 'Name', 3, 160)
          ->required('sku', 'SKU')->length('sku', 'SKU', 2, 40)
          ->length('short_description', 'Short description', 0, 255);

        $sku = strtoupper($v->value('sku'));
        if ($sku !== '' && !preg_match('/^[A-Z0-9][A-Z0-9._-]*$/', $sku)) {
            $v->add('sku', 'SKU can only use letters, numbers, dots, dashes and underscores.');
        } elseif ($sku !== '' && $this->products->skuTaken($sku, (int) $id)) {
            $v->add('sku', 'Another product already uses this SKU.');
        }

        $categoryId = input_int($in, 'category_id');
        if (!$categoryId || !(new Category())->find($categoryId)) {
            $v->add('category_id', 'Choose a category.');
        }
        $brandId = input_int($in, 'brand_id') ?: null;
        if ($brandId && !(new Brand())->find($brandId)) {
            $v->add('brand_id', 'Choose a valid brand.');
        }

        $price = $this->decimal($in, 'price');
        if ($price === null) {
            $v->add('price', 'Enter a price, e.g. 450 or 450.00.');
        }
        $compare = input_str($in, 'compare_at_price') === '' ? null : $this->decimal($in, 'compare_at_price');
        if (input_str($in, 'compare_at_price') !== '' && $compare === null) {
            $v->add('compare_at_price', 'Enter a valid amount or leave it empty.');
        } elseif ($compare !== null && $price !== null && $compare <= $price) {
            $v->add('compare_at_price', 'The "was" price must be higher than the price, or leave it empty.');
        }

        $stock = $this->wholeNumber($in, 'stock_qty', 0, 1_000_000);
        $threshold = $this->wholeNumber($in, 'low_stock_threshold', 0, 100_000);
        $warranty = $this->wholeNumber($in, 'warranty_months', 0, 120);
        foreach (['stock_qty' => $stock, 'low_stock_threshold' => $threshold, 'warranty_months' => $warranty] as $k => $val) {
            if ($val === null) {
                $v->add($k, 'Enter a whole number (0 or more).');
            }
        }

        if ($v->fails()) {
            return [null, $v->errors()];
        }

        $slugInput = input_str($in, 'slug');
        $data = [
            'category_id'         => $categoryId,
            'brand_id'            => $brandId,
            'sku'                 => $sku,
            'name'                => $v->value('name'),
            'slug'                => $this->products->uniqueSlug($slugInput !== '' ? $slugInput : $v->value('name'), (int) $id),
            'short_description'   => $v->value('short_description') ?: null,
            'description'         => mb_substr(input_str($in, 'description'), 0, 10000) ?: null,
            'price'               => $price,
            'compare_at_price'    => $compare,
            'stock_qty'           => $stock,
            'low_stock_threshold' => $threshold,
            'warranty_months'     => $warranty,
            'is_genuine'          => empty($in['is_genuine']) ? 0 : 1,
            'is_universal'        => empty($in['is_universal']) ? 0 : 1,
            'is_featured'         => empty($in['is_featured']) ? 0 : 1,
            'is_active'           => empty($in['is_active']) ? 0 : 1,
        ];

        if ($id) {
            $this->products->update($id, $data);
            return [$id, []];
        }
        return [$this->products->create($data), []];
    }

    /** Upload each image; returns [count saved, list of error messages]. */
    public function uploadImages(int $productId, array $files, string $alt): array
    {
        $saved = 0;
        $errors = [];
        foreach (array_slice(ImageUpload::normalise($files), 0, 10) as $file) {
            try {
                $this->products->addImage($productId, ImageUpload::store($file), mb_substr($alt, 0, 160));
                $saved++;
            } catch (RuntimeException $e) {
                $errors[] = ($file['name'] ?? 'Image') . ': ' . $e->getMessage();
            }
        }
        return [$saved, $errors];
    }

    /** Add a fitment row after checking the model and year range. Returns an error or null. */
    public function addFitment(int $productId, array $in): ?string
    {
        $model = (new VehicleCatalog())->findModelRow(input_int($in, 'model_id'));
        if (!$model) {
            return 'Choose a make and model.';
        }
        $from = input_int($in, 'year_from');
        $to = input_int($in, 'year_to');
        $maxYear = (int) date('Y') + 1;
        if ($from < 1950 || $to < 1950 || $from > $maxYear || $to > $maxYear) {
            return 'Enter years between 1950 and ' . $maxYear . '.';
        }
        if ($to < $from) {
            return '"Year to" must be the same as or after "Year from".';
        }
        $notes = mb_substr(input_str($in, 'notes'), 0, 160);
        $this->products->addFitment($productId, (int) $model['id'], $from, $to, $notes !== '' ? $notes : null);
        return null;
    }

    private function decimal(array $in, string $key): ?float
    {
        $raw = str_replace([',', ' '], '', input_str($in, $key));
        if (!preg_match('/^\d{1,8}(\.\d{1,2})?$/', $raw)) {
            return null;
        }
        return (float) $raw;
    }

    private function wholeNumber(array $in, string $key, int $min, int $max): ?int
    {
        $raw = input_str($in, $key);
        if ($raw === '') {
            return $min;
        }
        $n = filter_var($raw, FILTER_VALIDATE_INT, ['options' => ['min_range' => $min, 'max_range' => $max]]);
        return $n === false ? null : $n;
    }
}
