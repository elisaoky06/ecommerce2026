<?php
require_once __DIR__ . "/../core/core.php";
require_once __DIR__ . "/../controllers/CartController.php";

require_admin();

$back = BASE_URL . "views/admin/orders.php";

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: $back");
    exit;
}

$id     = (int)($_POST['order_id'] ?? 0);
$status = strtolower(trim($_POST['order_status'] ?? ''));
$cart   = new CartController();

$rows      = $id > 0 ? $cart->getOrderById($id) : [];
$oldStatus = $rows ? strtolower($rows[0]['order_status']) : '';

if (!$cart->updateOrderStatus($id, $status)) {
    $_SESSION['error'] = 'Could not update order status.';
    header("Location: $back");
    exit;
}

// Email the customer only when the order newly becomes shipped or delivered.
$notify = in_array($status, ['shipped', 'delivered'], true) && $status !== $oldStatus;

$_SESSION['success'] = 'Order #' . $id . ' is now ' . ucfirst($status) . '.'
    . ($notify ? ' The customer is being emailed.' : '');

if (!$notify) {
    header("Location: $back");
    exit;
}

// Redirect the admin straight away, then send the email.
session_write_close();
header("Location: $back");
send_response_now('');
$cart->sendStatusEmail($id, $status);
exit;
