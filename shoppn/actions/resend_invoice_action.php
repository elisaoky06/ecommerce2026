<?php
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/CartController.php';

require_login();

$orderId = (int)($_POST['order_id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $orderId > 0) {
    $cart = new CartController();
    $rows = $cart->getOrderById($orderId);

    if (!$rows || (int)$rows[0]['customer_id'] !== (int)$_SESSION['customer_id']) {
        $_SESSION['error'] = 'Order not found.';
    } elseif (!CartController::isPaidStatus($rows[0]['order_status'])) {
        $_SESSION['error'] = 'An invoice is only available for paid orders.';
    } elseif ($cart->sendInvoice($orderId)) {
        $_SESSION['success'] = 'Invoice sent to ' . ($rows[0]['delivery_email'] ?: $rows[0]['customer_email']) . '.';
    } else {
        $_SESSION['error'] = 'We could not send the invoice right now. Please try again later.';
    }
}

header('Location: ../views/order_details.php?order_id=' . $orderId);
exit;
