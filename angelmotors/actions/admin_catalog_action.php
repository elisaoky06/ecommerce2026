<?php
/*
 * AI Declaration
 * AI Usage: 30%
 * Reason: I understood the core concepts from the labs. AI was used to
 * help implement them correctly and efficiently.
 */
/**
 * Categories, brands, vehicle makes and models.
 * op: category_save | category_delete | brand_save | brand_delete | make_save | model_save
 */
require_once __DIR__ . '/../settings/admin_guard.php';

$controller = new AdminCatalogController();
$id = input_int($_POST, 'id') ?: null;

$finish = function (array $errors, string $page, string $okMessage, ?int $id, string $editKey) {
    if ($errors) {
        remember_input($_POST);
        set_errors($errors);
        flash('error', 'Please fix the highlighted fields.');
        redirect($page . ($id ? "?{$editKey}={$id}" : '?new=' . $editKey) . '#form');
    }
    clear_old_input();
    flash('success', $okMessage);
    redirect($page);
};

switch ($op) {
    case 'category_save':
        $finish($controller->saveCategory($_POST, $id), 'views/admin/admin_categories.php', $id ? 'Category saved.' : 'Category added.', $id, 'edit');

    case 'category_delete':
        $reason = $id ? (new Category())->delete($id) : 'Category not found.';
        flash($reason ? 'error' : 'success', $reason ?? 'Category deleted.');
        redirect('views/admin/admin_categories.php');

    case 'brand_save':
        $finish($controller->saveBrand($_POST, $id), 'views/admin/admin_brands.php', $id ? 'Brand saved.' : 'Brand added.', $id, 'edit');

    case 'brand_delete':
        $reason = $id ? (new Brand())->delete($id) : 'Brand not found.';
        flash($reason ? 'error' : 'success', $reason ?? 'Brand deleted.');
        redirect('views/admin/admin_brands.php');

    case 'make_save':
        $finish($controller->saveMake($_POST, $id), 'views/admin/admin_vehicles.php', $id ? 'Make saved.' : 'Make added.', $id, 'make');

    case 'model_save':
        $finish($controller->saveModel($_POST, $id), 'views/admin/admin_vehicles.php', $id ? 'Model saved.' : 'Model added.', $id, 'model');

    case 'model_part_add':
    case 'model_part_remove':
        $catalog = new VehicleCatalog();
        $model = $id ? $catalog->findModelRow($id) : null;
        if (!$model) {
            flash('error', 'Model not found.');
            redirect('views/admin/admin_vehicles.php');
        }
        $back = 'views/admin/admin_vehicles.php?model=' . $id . '#parts';
        $products = new Product();

        if ($op === 'model_part_remove') {
            $products->deleteFitmentById(input_int($_POST, 'fitment_id'));
            flash('success', 'Part unlinked from ' . $model['name'] . '.');
            redirect($back);
        }

        // The picker sends "SKU — Name"; the SKU identifies the part.
        $sku = (string) strtok(input_str($_POST, 'part'), " 	");
        $part = $sku !== '' ? $products->findBySku($sku) : null;
        $from = input_int($_POST, 'year_from');
        $to = input_int($_POST, 'year_to');
        $maxYear = (int) date('Y') + 1;
        $addStock = filter_var($_POST['add_stock'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 100000]]);
        if (!$part) {
            set_errors(['part' => 'Choose a part from the list (start typing its name or SKU).']);
        } elseif ($from < 1950 || $to < $from || $to > $maxYear) {
            set_errors(['part' => 'Check the years: "to" must be the same as or after "from", up to ' . $maxYear . '.']);
        } elseif (input_str($_POST, 'add_stock') !== '' && $addStock === false) {
            set_errors(['part' => 'Stock to add must be a whole number (0 or more).']);
        } else {
            $notes = mb_substr(input_str($_POST, 'notes'), 0, 160);
            $products->addFitment((int) $part['id'], $id, $from, $to, $notes !== '' ? $notes : null);
            if ($addStock) {
                $products->adjustStock((int) $part['id'], $addStock);
            }
            flash('success', $part['name'] . ' now fits ' . $model['name'] . ' (' . $from . '–' . $to . ')' . ($addStock ? ', and ' . $addStock . ' added to stock.' : '.'));
        }
        redirect($back);

    default:
        http_response_code(400);
        exit('Unknown action.');
}
