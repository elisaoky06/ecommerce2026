<?php
require_once __DIR__ . '/../settings/core.php';
Auth::requireAdmin();

$filters = [
    'q'           => mb_substr(input_str($_GET, 'q'), 0, 100),
    'category_id' => input_int($_GET, 'category_id'),
    'brand_id'    => input_int($_GET, 'brand_id'),
    'stock'       => in_array(input_str($_GET, 'stock'), ['low', 'out'], true) ? input_str($_GET, 'stock') : '',
    'status'      => in_array(input_str($_GET, 'status'), ['active', 'archived'], true) ? input_str($_GET, 'status') : '',
];
$result = (new Product())->adminSearch($filters, input_int($_GET, 'page') ?: 1);

view('admin/products', [
    'title'      => 'Products & stock',
    'section'    => 'products',
    'filters'    => $filters,
    'result'     => $result,
    'categories' => (new Category())->options(),
    'brands'     => (new Brand())->options(),
]);
