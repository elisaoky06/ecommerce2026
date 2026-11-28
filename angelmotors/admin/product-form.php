<?php
require_once __DIR__ . '/../settings/core.php';
Auth::requireAdmin();

$products = new Product();
$id = input_int($_GET, 'id');
$product = $id ? $products->findById($id) : null;

if ($id && !$product) {
    flash('error', 'That product no longer exists.');
    redirect('admin/products.php');
}

view('admin/product-form', [
    'title'      => $product ? 'Edit product' : 'Add product',
    'section'    => 'products',
    'product'    => $product,
    'errors'     => take_errors(),
    'categories' => (new Category())->options(),
    'brands'     => (new Brand())->options(),
    'icons'      => AdminCatalogController::CATEGORY_ICONS,
    // Coming from Vehicles -> Edit model -> "Create a new part": link the new part to that model.
    'fitModel'   => !$product && input_int($_GET, 'fit_model') ? (new VehicleCatalog())->findModelRow(input_int($_GET, 'fit_model')) : null,
    'images'     => $product ? $products->imagesWithIds($id) : [],
    'fitment'    => $product ? $products->fitmentWithIds($id) : [],
    'finder'     => (new VehicleCatalog())->finderData(),
    'hasOrders'  => $product ? $products->hasOrders($id) : false,
]);
