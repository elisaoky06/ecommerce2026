<?php
/**
 * op: update (order status + payment status)
 */
require_once __DIR__ . '/_init.php';

$orders = new Order();
$id = input_int($_POST, 'id');
$order = $id ? $orders->find($id) : null;

if ($op !== 'update' || !$order) {
    flash('error', 'Order not found.');
    redirect('admin/orders.php');
}

$status = input_str($_POST, 'status');
$payment = input_str($_POST, 'payment_status');
if (!in_array($status, Order::STATUSES, true) || !in_array($payment, Order::PAYMENT_STATUSES, true)) {
    flash('error', 'Choose a valid status.');
    redirect('admin/order.php?id=' . $id);
}

$orders->updateStatus($id, $status, $payment);
flash('success', "Order {$order['order_number']} updated.");
redirect(admin_back('admin/order.php?id=' . $id));
