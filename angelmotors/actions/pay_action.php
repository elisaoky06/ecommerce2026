<?php
/*
 * AI Declaration
 * AI Usage: 30%
 * Reason: I understood the core concepts from the labs. AI was used to
 * help implement them correctly and efficiently.
 */
/** Start (or retry) online payment for one of the customer's orders. */
require_once __DIR__ . '/../settings/core.php';
require_post();
csrf_verify();
Auth::requireLogin();

$order = (new Order())->findForCustomer(input_str($_POST, 'n'), (int) Auth::id());
if (!$order) {
    flash('error', 'Order not found.');
    redirect('views/my_orders.php');
}
try {
    $payUrl = (new PaymentController())->start($order);
} catch (RuntimeException $e) {
    flash('error', $e->getMessage());
    redirect('views/order.php?n=' . rawurlencode($order['order_number']));
}
header('Location: ' . $payUrl, true, 303);
exit;
