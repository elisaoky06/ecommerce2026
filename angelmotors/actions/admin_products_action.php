<?php
/*
 * AI Declaration
 * AI Usage: 30%
 * Reason: I understood the core concepts from the labs. AI was used to
 * help implement them correctly and efficiently.
 */
require_once __DIR__ . '/../settings/admin_guard.php';

$products   = new Product();
$controller = new AdminProductController();
$id         = input_int($_POST, 'id');
$product    = $id ? $products->findById($id) : null;
$editUrl    = fn (int $pid) => 'views/admin/admin_product_form.php?id=' . $pid;

if ($op !== 'save' && !$product) {
    flash('error', 'That product no longer exists.');
    redirect('views/admin/admin_products.php');
}

switch ($op) {
    case 'save':
        if ($id && !$product) {
            flash('error', 'That product no longer exists.');
            redirect('views/admin/admin_products.php');
        }
        [$savedId, $errors] = $controller->save($_POST, $id ?: null);
        if ($errors) {
            remember_input($_POST);
            set_errors($errors);
            flash('error', 'Please fix the highlighted fields.');
            redirect($id ? $editUrl($id) : 'views/admin/admin_product_form.php' . (input_int($_POST, 'fit_model') ? '?fit_model=' . input_int($_POST, 'fit_model') : ''));
        }
        clear_old_input();
        // Created from Vehicles -> Edit model: link it to that model for the model's full year range.
        $fitModel = !$id && input_int($_POST, 'fit_model') ? (new VehicleCatalog())->findModelRow(input_int($_POST, 'fit_model')) : null;
        if ($fitModel) {
            $products->addFitment($savedId, (int) $fitModel['id'], (int) $fitModel['year_start'], (int) ($fitModel['year_end'] ?? date('Y')), null);
            flash('success', 'Part created and linked to ' . $fitModel['name'] . '. Add photos below.');
            redirect('views/admin/admin_vehicles.php?model=' . (int) $fitModel['id'] . '#parts');
        }
        flash('success', $id ? 'Product saved.' : 'Product created. Now add photos and vehicle fitment below.');
        redirect($editUrl($savedId));

    case 'archive':
    case 'restore':
        $products->setActive($id, $op === 'restore');
        flash('success', $op === 'restore' ? 'Product is visible in the shop again.' : 'Product archived. It is hidden from the shop but kept for order history.');
        redirect(admin_back('views/admin/admin_products.php'));

    case 'delete':
        if ($products->hasOrders($id)) {
            flash('error', 'This product appears in past orders, so it can only be archived, not deleted.');
            redirect($editUrl($id));
        }
        foreach ($products->delete($id) as $path) {
            ImageUpload::delete($path);
        }
        flash('success', 'Product "' . $product['name'] . '" deleted.');
        redirect('views/admin/admin_products.php');

    case 'stock':
        $value = filter_var($_POST['value'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => -100000, 'max_range' => 100000]]);
        if ($value === false) {
            flash('error', 'Enter a whole number for stock.');
        } elseif (input_str($_POST, 'mode') === 'set') {
            $products->setStock($id, $value);
            flash('success', "Stock for {$product['sku']} set to " . max(0, $value) . '.');
        } else {
            $products->adjustStock($id, $value);
            flash('success', "Stock for {$product['sku']} " . ($value >= 0 ? 'increased' : 'reduced') . ' by ' . abs($value) . '.');
        }
        redirect(admin_back('views/admin/admin_products.php'));

    case 'spin_add':
        // Frames are added in file-name order (phone cameras number photos in sequence).
        $files = ImageUpload::normalise($_FILES['frames'] ?? []);
        usort($files, fn ($a, $b) => strnatcasecmp((string) $a['name'], (string) $b['name']));
        $paths = $products->spinFrames($id);
        $added = 0;
        foreach ($files as $file) {
            if (count($paths) >= 72) {
                flash('error', 'A spin can have at most 72 photos.');
                break;
            }
            try {
                $paths[] = ImageUpload::store($file, 'uploads/spin');
                $added++;
            } catch (RuntimeException $e) {
                flash('error', ($file['name'] ?? 'Photo') . ': ' . $e->getMessage());
            }
        }
        $products->replaceSpinFrames($id, $paths);
        flash($added ? 'success' : 'error', $added ? $added . ' photo(s) added to the 360° spin (' . count($paths) . ' in total).' : 'Choose the photos to add.');
        redirect($editUrl($id) . '#model3d');

    case 'spin_clear':
        foreach ($products->replaceSpinFrames($id, []) as $old) {
            ImageUpload::delete($old);
        }
        flash('success', '360° spin removed.');
        redirect($editUrl($id) . '#model3d');

    case 'model_upload':
        try {
            $path = PartModel::store($_FILES['model'] ?? []);
            if ($old = $products->setModel($id, $path)) {
                ImageUpload::delete($old);
            }
            flash('success', '3D model uploaded. Customers can now rotate the real part.');
        } catch (RuntimeException $e) {
            flash('error', $e->getMessage());
        }
        redirect($editUrl($id) . '#model3d');

    case 'model_delete':
        if ($old = $products->setModel($id, null)) {
            ImageUpload::delete($old);
        }
        flash('success', '3D model removed. The illustrative model is shown instead.');
        redirect($editUrl($id) . '#model3d');

    case 'image_upload':
        [$saved, $errors] = $controller->uploadImages($id, $_FILES['images'] ?? [], $product['name']);
        if ($saved) {
            flash('success', $saved . ' image' . ($saved === 1 ? '' : 's') . ' uploaded.');
        }
        foreach ($errors as $msg) {
            flash('error', $msg);
        }
        if (!$saved && !$errors) {
            flash('error', 'Choose at least one image to upload.');
        }
        redirect($editUrl($id) . '#images');

    case 'image_delete':
        $path = $products->deleteImage($id, input_int($_POST, 'image_id'));
        if ($path) {
            ImageUpload::delete($path);
            flash('success', 'Image removed.');
        }
        redirect($editUrl($id) . '#images');

    case 'image_primary':
        $products->setPrimaryImage($id, input_int($_POST, 'image_id'));
        flash('success', 'Main image updated.');
        redirect($editUrl($id) . '#images');

    case 'fitment_add':
        $error = $controller->addFitment($id, $_POST);
        flash($error ? 'error' : 'success', $error ?? 'Vehicle added to fitment.');
        redirect($editUrl($id) . '#fitment');

    case 'fitment_delete':
        $products->deleteFitment($id, input_int($_POST, 'fitment_id'));
        flash('success', 'Fitment row removed.');
        redirect($editUrl($id) . '#fitment');

    default:
        http_response_code(400);
        exit('Unknown action.');
}
