<?php
require_once __DIR__ . '/settings/core.php';

$cart = new Cart();
$summary = $cart->summary();

view('cart', [
    'title'           => 'Your cart',
    'summary'         => $summary,
    'recommendations' => $cart->recommendations($summary['items'], 4),
]);
