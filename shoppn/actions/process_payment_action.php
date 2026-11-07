<?php
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/CartController.php';

if (session_status() === PHP_SESSION_NONE) session_start();

$reference = $_GET['ref'] ?? '';
if (!$reference || !isset($_SESSION['customer_id'])) {
    header('Location: ../views/payment_failed.php?error=' . urlencode('Invalid request'));
    exit;
}

$cart = new CartController();
$ip   = get_ip();

$ch = curl_init('https://api.paystack.co/transaction/verify/' . rawurlencode($reference));
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_HTTPHEADER => ['Authorization: Bearer sk_test_7cceccb82dd98c990c3b109e266a1a5b06814dfc'],
]);
$response = curl_exec($ch);
curl_close($ch);
$result = json_decode($response, true);


$paid = $result && $result['status'] === true
        && $result['data']['status'] === 'success';

$expected = (int) round($cart->getCartTotal($ip) * 100);

if ($paid && (int)$result['data']['amount'] !== $expected) {
    $paid = false;
}

if (!$paid) {
    header('Location: ../views/payment_failed.php?error=' . urlencode('Payment not verified'));
    exit;
}

$order_id = $cart->processPayment($_SESSION['customer_id'], $ip, $reference, $expected / 100);

if (!$order_id) {
    header('Location: ../views/payment_failed.php?error=' . urlencode('Could not record order'));
    exit;
}

$to = $_SESSION['checkout']['email'] ?? '';
if ($to) {
    @mail($to, 'Your SHOPPN order', "Thank you! Your order #$order_id has been received.",
          "From: no-reply@shoppn.com");
}

unset($_SESSION['checkout']);
header('Location: ../views/payment_success.php?order_id=' . $order_id);
exit;