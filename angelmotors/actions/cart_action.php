<?php
/*
 * AI Declaration
 * AI Usage: 30%
 * Reason: I understood the core concepts from the labs. AI was used to
 * help implement them correctly and efficiently.
 */
/**
 * Cart actions. op: add | update | remove | clear
 * Works as a normal form POST (redirects back with a message) or via fetch()
 * with "Accept: application/json" (returns JSON, used by app.js for
 * add-to-cart without a page reload).
 */
require_once __DIR__ . '/../settings/core.php';
require_post();
csrf_verify();

$cart = new Cart();
$op = input_str($_POST, 'op');
$productId = input_int($_POST, 'product_id');
$wantsJson = str_contains((string) ($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json');

$respond = function (bool $ok, string $message, string $back) use ($cart, $wantsJson, $productId): void {
    if ($wantsJson) {
        // Details for the mini-cart drawer: the item just added and the cart totals.
        $summary = $cart->summary();
        $item = null;
        foreach ($summary['items'] as $it) {
            if ((int) $it['product_id'] === $productId) {
                $item = [
                    'name'  => $it['name'],
                    'brand' => $it['brand_name'],
                    'qty'   => (int) $it['quantity'],
                    'price' => money($it['price']),
                    'image' => $it['image_path'] ? url($it['image_path']) : null,
                ];
            }
        }
        header('Content-Type: application/json');
        echo json_encode([
            'ok'       => $ok,
            'message'  => $message,
            'count'    => $summary['count'],
            'subtotal' => money($summary['subtotal']),
            'item'     => $ok ? $item : null,
            'cart_url' => url('views/cart.php'),
            'checkout_url' => url(Auth::check() ? 'views/checkout.php' : 'views/login.php?next=checkout'),
        ]);
        exit;
    }
    flash($ok ? 'success' : 'error', $message);
    redirect($back);
};

switch ($op) {
    case 'add':
        $qty = input_int($_POST, 'quantity') ?: 1;
        [$ok, $message] = $productId ? $cart->add($productId, $qty) : [false, 'Choose a product.'];
        $respond($ok, $message, safe_relative_path(input_str($_POST, 'return'), 'views/cart.php'));

    case 'update':
        $qty = filter_var($_POST['quantity'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 999]]);
        if ($productId && $qty !== false) {
            $cart->update($productId, $qty);
        }
        $respond(true, $qty === 0 ? 'Item removed.' : 'Cart updated.', 'views/cart.php');

    case 'remove':
        if ($productId) {
            $cart->remove($productId);
        }
        $respond(true, 'Item removed from your cart.', 'views/cart.php');

    case 'clear':
        $cart->clear();
        $respond(true, 'Your cart is empty.', 'views/cart.php');

    default:
        http_response_code(400);
        exit('Unknown action.');
}
