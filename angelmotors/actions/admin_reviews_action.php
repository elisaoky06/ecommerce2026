<?php
/*
 * AI Declaration
 * AI Usage: 30%
 * Reason: I understood the core concepts from the labs. AI was used to
 * help implement them correctly and efficiently.
 */
/**
 * op: hide | show | delete
 */
require_once __DIR__ . '/../settings/admin_guard.php';

$reviews = new Review();
$id = input_int($_POST, 'id');
$back = admin_back('views/admin/admin_reviews.php');

if ($op === 'hide' || $op === 'show') {
    $reviews->setApproved($id, $op === 'show');
    flash('success', $op === 'show' ? 'Review is visible on the product page again.' : 'Review hidden from the product page.');
} elseif ($op === 'delete') {
    $reviews->delete($id);
    flash('success', 'Review deleted.');
}
redirect($back);
