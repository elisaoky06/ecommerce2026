<?php
/*
 * AI Declaration
 * AI Usage: 30%
 * Reason: I understood the core concepts from the labs. AI was used to
 * help implement them correctly and efficiently.
 */
/**
 * op: save | delete
 */
require_once __DIR__ . '/../settings/admin_guard.php';

$faqs = new Faq();
$id = input_int($_POST, 'id') ?: null;
if ($id && !$faqs->find($id)) {
    flash('error', 'Question not found.');
    redirect('views/admin/admin_faqs.php');
}

if ($op === 'delete' && $id) {
    $faqs->delete($id);
    flash('success', 'Question deleted.');
    redirect('views/admin/admin_faqs.php');
}

if ($op !== 'save') {
    http_response_code(400);
    exit('Unknown action.');
}

$v = new Validator($_POST);
$v->required('question', 'Question')->length('question', 'Question', 5, 255)
  ->required('answer', 'Answer')->length('answer', 'Answer', 5, 3000);
if (!in_array(input_str($_POST, 'category'), Faq::CATEGORIES, true)) {
    $v->add('category', 'Choose a topic.');
}
if ($v->fails()) {
    remember_input($_POST);
    set_errors($v->errors());
    flash('error', 'Please fix the highlighted fields.');
    redirect('views/admin/admin_faqs.php?' . ($id ? 'edit=' . $id : 'new=1') . '#form');
}

$faqs->save($id, input_str($_POST, 'category'), $v->value('question'), $v->value('answer'), max(0, min(999, input_int($_POST, 'sort_order'))), !empty($_POST['is_active']));
clear_old_input();
flash('success', $id ? 'Question saved.' : 'Question added.');
redirect('views/admin/admin_faqs.php');
