<?php
/**
 * Returns just the cart panel HTML for the slide-in drawer (loaded by app.js).
 */
require_once __DIR__ . '/../settings/core.php';

$cart = new Cart();
$summary = $cart->summary();
header('Content-Type: text/html; charset=utf-8');
header('Cache-Control: no-store');
view('layout/cart_panel', [
    'summary'         => $summary,
    'recommendations' => $cart->recommendations($summary['items'], 4),
    'variant'         => 'drawer',
]);
