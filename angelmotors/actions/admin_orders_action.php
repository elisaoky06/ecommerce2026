<?php
/*
 * AI Declaration
 * AI Usage: 30%
 * Reason: I understood the core concepts from the labs. AI was used to
 * help implement them correctly and efficiently.
 */
/**
 * op: update (order status + payment status)
 */
require_once __DIR__ . '/../settings/admin_guard.php';

$orders = new Order();
$id = input_int($_POST, 'id');
$order = $id ? $orders->find($id) : null;

if ($op !== 'update' || !$order) {
    flash('error', 'Order not found.');
    redirect('views/admin/admin_orders.php');
}

$status = input_str($_POST, 'status');
$payment = input_str($_POST, 'payment_status');
if (!in_array($status, Order::STATUSES, true) || !in_array($payment, Order::PAYMENT_STATUSES, true)) {
    flash('error', 'Choose a valid status.');
    redirect('views/admin/admin_order.php?id=' . $id);
}

$orders->updateStatus($id, $status, $payment);
// Same customer emails/SMS as the automatic flow (each is sent only once).
OrderAutomation::afterStaffUpdate($id, $order, $status, $payment);
flash('success', "Order {$order['order_number']} updated.");
redirect(admin_back('views/admin/admin_order.php?id=' . $id));
