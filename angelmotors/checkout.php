<?php
require_once __DIR__ . '/settings/core.php';
Auth::requireLogin();

$summary = (new Cart())->summary();
if (!$summary['items']) {
    flash('info', 'Your cart is empty.');
    redirect('cart.php');
}
if ($summary['has_problems']) {
    flash('error', 'Some items in your cart are out of stock or over the available quantity. Please update your cart.');
    redirect('cart.php');
}

$user = Auth::user();

view('checkout', [
    'title'       => 'Checkout',
    'maps'        => true,
    'summary'     => $summary,
    'user'        => $user,
    'errors'      => take_errors(),
    'deliveryFee' => (float) config('shop.delivery_fee', 0),
    'regions'     => CheckoutController::REGIONS,
    'shop'        => shop_location(),
    'garage'      => (new VehicleCatalog())->forUser((int) $user['id']),
]);
