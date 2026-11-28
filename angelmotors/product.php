<?php
require_once __DIR__ . '/settings/core.php';

$products = new Product();
$slug     = input_str($_GET, 'slug');
$product  = $slug !== '' ? $products->findBySlug($slug) : null;

if (!$product) {
    http_response_code(404);
    view('errors/404', ['message' => "We couldn't find that part"]);
    exit;
}

$id      = (int) $product['id'];
$vehicle = $_SESSION['vehicle'] ?? null;
$parent  = $product['category_parent_id'] ? (new Category())->find((int) $product['category_parent_id']) : null;
$reviews = new Review();

view('shop/product', [
    'title'    => $product['name'],
    'nav'      => 'shop',
    'product'  => $product,
    'parent'   => $parent,
    'images'   => $products->images($id),
    'fitment'  => $products->fitment($id),
    'vehicle'  => $vehicle,
    'fit'      => $vehicle ? $products->fitStatus($product, $vehicle) : null,
    'reviews'  => $reviews->forProduct($id),
    'summary'  => $reviews->summary($id),
    'related'  => $products->related($product, 4),
    'finder'   => (new VehicleCatalog())->finderData(),
]);
