<?php
/*
 * AI Declaration
 * AI Usage: 30%
 * Reason: I understood the core concepts from the labs. AI was used to
 * help implement them correctly and efficiently.
 */
/** Save (or update) the logged-in customer's review of a part they bought. */
require_once __DIR__ . '/../settings/core.php';
require_post();
csrf_verify();
Auth::requireLogin();

$product = (new Product())->findById(input_int($_POST, 'product_id'));
if (!$product) {
    flash('error', 'Product not found.');
    redirect('views/shop.php');
}
$back = 'views/product.php?slug=' . rawurlencode($product['slug']) . '#reviews';

$reviews = new Review();
$userId = (int) Auth::id();
if (!$reviews->hasBought($userId, (int) $product['id'])) {
    flash('error', 'Only customers who have received this part can review it.');
    redirect($back);
}

$v = new Validator($_POST);
$v->required('body', 'Review')->length('body', 'Review', 10, 1500)->length('title', 'Title', 0, 120);
$rating = input_int($_POST, 'rating');
if ($rating < 1 || $rating > 5) {
    $v->add('rating', 'Choose a star rating.');
}
if ($v->fails()) {
    remember_input($_POST);
    set_errors($v->errors());
    flash('error', 'Please check your review.');
    redirect($back);
}

$existing = $reviews->findByUser($userId, (int) $product['id']);
$reviews->save($userId, (int) $product['id'], $rating, $v->value('title') ?: null, $v->value('body'));
clear_old_input();
flash('success', $existing ? 'Your review has been updated.' : 'Thank you! Your review is now on the page.');
redirect($back);
