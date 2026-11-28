<?php
require_once __DIR__ . '/../settings/core.php';
Auth::requireAdmin();

$brands = new Brand();
$editId = input_int($_GET, 'edit');
$editing = $editId ? $brands->find($editId) : null;

view('admin/brands', [
    'title'    => 'Brands',
    'section'  => 'brands',
    'rows'     => $brands->allForAdmin(),
    'editing'  => $editing,
    'showForm' => $editing || isset($_GET['new']),
    'errors'   => take_errors(),
]);
