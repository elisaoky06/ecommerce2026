<?php
require_once __DIR__ . '/settings/core.php';
Auth::requireLogin();

$orders = new Order();
$order = $orders->findForCustomer(input_str($_GET, 'n'), (int) Auth::id());
if (!$order) {
    http_response_code(404);
    view('errors/404', ['message' => "We couldn't find that order"]);
    exit;
}

view('order', [
    'title'  => 'Order ' . $order['order_number'],
    'maps'   => $order['delivery_lat'] !== null,
    'order'  => $order,
    'items'  => $orders->items((int) $order['id']),
    'placed' => !empty($_GET['placed']),
]);
