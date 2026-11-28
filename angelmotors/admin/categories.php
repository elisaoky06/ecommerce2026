<?php
require_once __DIR__ . '/../settings/core.php';
Auth::requireAdmin();

$categories = new Category();
$editId = input_int($_GET, 'edit');
$editing = $editId ? $categories->find($editId) : null;

view('admin/categories', [
    'title'      => 'Categories',
    'section'    => 'categories',
    'rows'       => $categories->allForAdmin(),
    'editing'    => $editing,
    'showForm'   => $editing || isset($_GET['new']),
    'errors'     => take_errors(),
    'parents'    => array_filter($categories->allForAdmin(), fn ($c) => $c['parent_id'] === null && (int) $c['id'] !== $editId),
    'icons'      => AdminCatalogController::CATEGORY_ICONS,
]);
