<?php
require_once __DIR__ . '/../settings/core.php';
Auth::requireAdmin();

$orders = new Order();
$id = input_int($_GET, 'id');
$order = $id ? $orders->find($id) : null;
if (!$order) {
    flash('error', 'Order not found.');
    redirect('admin/orders.php');
}

view('admin/order', [
    'title'    => 'Order ' . $order['order_number'],
    'section'  => 'orders',
    'order'    => $order,
    'maps'     => $order['delivery_lat'] !== null,
    'items'    => $orders->items($id),
    'payments' => $orders->payments($id),
]);
