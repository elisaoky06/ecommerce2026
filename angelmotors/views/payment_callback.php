<?php
/** Paystack sends the customer back here after paying (?reference=...). */
require_once __DIR__ . '/../settings/core.php';
Auth::requireLogin();

$reference = input_str($_GET, 'reference') ?: input_str($_GET, 'trxref');
$result = preg_match('/^[A-Za-z0-9-]{6,64}$/', $reference)
    ? (new PaymentController())->confirm($reference)
    : ['status' => 'unknown', 'order_number' => null, 'message' => 'Missing payment reference.'];

// Only show the customer their own order.
$order = $result['order_number'] ? (new Order())->findForCustomer($result['order_number'], (int) Auth::id()) : null;
if (!$order) {
    flash('error', $result['message']);
    redirect('views/my_orders.php');
}
// Paid: show the customer their invoice straight away (it has a "Track my order" button).
if ($result['status'] === 'paid') {
    redirect('views/invoice.php?n=' . rawurlencode($order['order_number']) . '&paid=1');
}
flash(['pending' => 'info'][$result['status']] ?? 'error', $result['message']);
redirect('views/order.php?n=' . rawurlencode($order['order_number']));
