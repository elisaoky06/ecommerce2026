<?php
/**
 * The customer's invoice, in the same design as the invoice email.
 * Shown right after a successful payment, and from the order page ("View invoice").
 * Only the customer who placed the order (or an admin) can open it, and only once it is paid.
 */
require_once __DIR__ . '/../settings/core.php';
Auth::requireLogin();

$orders = new Order();
$number = input_str($_GET, 'n');
$order = $orders->findForCustomer($number, (int) Auth::id());
if (!$order && Auth::isAdmin() && ($id = input_int($_GET, 'id'))) {
    $order = $orders->find($id);
}
if (!$order) {
    http_response_code(404);
    view('errors/404', ['message' => "We couldn't find that invoice"]);
    exit;
}
if ($order['payment_status'] !== 'paid') {
    flash('info', 'The invoice is ready once the order is paid.');
    redirect('views/order.php?n=' . rawurlencode($order['order_number']));
}

header('Content-Type: text/html; charset=utf-8');
echo Invoice::forOrder($order, true);
