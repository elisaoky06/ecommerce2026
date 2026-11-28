<?php
require_once __DIR__ . '/../settings/core.php';
Auth::requireAdmin();

$catalog = new VehicleCatalog();
$makeId = input_int($_GET, 'make');
$modelId = input_int($_GET, 'model');
$editModel = $modelId ? $catalog->findModelRow($modelId) : null;
$products = new Product();

view('admin/vehicles', [
    'modelParts'   => $editModel ? $products->forModel($modelId) : [],
    'pickerList'   => $editModel ? $products->pickerList() : [],
    'title'        => 'Vehicles & fitment',
    'section'      => 'vehicles',
    'makes'        => $catalog->makesWithModels(),
    'editMake'     => $makeId ? $catalog->findMake($makeId) : null,
    'editModel'    => $editModel,
    'newFor'       => input_str($_GET, 'new'),
    'presetMake'   => input_int($_GET, 'for_make'),
    'errors'       => take_errors(),
]);
