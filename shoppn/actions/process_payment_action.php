<?php
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../core/app_config.php';
require_once __DIR__ . '/../controllers/CartController.php';

if (session_status() === PHP_SESSION_NONE) session_start();

$reference = $_GET['ref'] ?? '';
if (!$reference || !isset($_SESSION['customer_id'])) {
    header('Location: ../views/payment_failed.php?error=' . urlencode('Invalid request'));
    exit;
}

$cart = new CartController();
$ip   = get_ip();

// The webhook may already have created this order.
if ($order_id = $cart->getOrderIdByReference($reference)) {
    unset($_SESSION['checkout']);
    header('Location: ../views/payment_success.php?order_id=' . $order_id);
    exit;
}

$ch = curl_init('https://api.paystack.co/transaction/verify/' . rawurlencode($reference));
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . PAYSTACK_SECRET_KEY],
]);
$response = curl_exec($ch);
curl_close($ch);
$result = json_decode($response, true);

$paid = $result && $result['status'] === true
        && $result['data']['status'] === 'success';

if (!$paid) {
    header('Location: ../views/payment_failed.php?error=' . urlencode('Payment not verified'));
    exit;
}

$outcome = $cart->completePaidOrder(
    $_SESSION['customer_id'],
    $ip,
    $reference,
    (int)$result['data']['amount'],
    $result['data']['currency'] ?? '',
    $_SESSION['checkout'] ?? []
);

if (!$outcome) {
    header('Location: ../views/payment_failed.php?error=' . urlencode('Could not record order'));
    exit;
}

unset($_SESSION['checkout']);
header('Location: ../views/payment_success.php?order_id=' . $outcome['order_id']);
