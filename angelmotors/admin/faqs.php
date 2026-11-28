<?php
require_once __DIR__ . '/../settings/core.php';
Auth::requireAdmin();

$faqs = new Faq();
$editId = input_int($_GET, 'edit');
$editing = $editId ? $faqs->find($editId) : null;

// Group for display in the fixed category order, then any custom categories.
$grouped = array_fill_keys(Faq::CATEGORIES, []);
foreach ($faqs->all() as $f) {
    $grouped[$f['category']][] = $f;
}

view('admin/faqs', [
    'title'    => 'FAQ',
    'section'  => 'faqs',
    'grouped'  => array_filter($grouped),
    'editing'  => $editing,
    'showForm' => $editing || isset($_GET['new']),
    'errors'   => take_errors(),
]);
