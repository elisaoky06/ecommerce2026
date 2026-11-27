<?php
// Paystack webhook: Paystack POSTs events here (Dashboard > Settings > API Keys & Webhooks).
// Only charge.success is handled. Creates the order exactly like the browser
// callback does (CartController::completePaidOrder), so whichever arrives first wins
// and the other one is a no-op.

require_once __DIR__ . '/../core/app_config.php';
require_once __DIR__ . '/../controllers/CartController.php';

$payload   = file_get_contents('php://input');
$signature = $_SERVER['HTTP_X_PAYSTACK_SIGNATURE'] ?? '';

if ($_SERVER['REQUEST_METHOD'] !== 'POST'
    || $signature === ''
    || !hash_equals(hash_hmac('sha512', $payload, PAYSTACK_SECRET_KEY), $signature)) {
    http_response_code(401);
    exit;
}

// Acknowledge immediately so Paystack doesn't time out, then keep working.
ignore_user_abort(true);
set_time_limit(60);
http_response_code(200);
while (ob_get_level()) ob_end_clean();
if (function_exists('fastcgi_finish_request')) {
    echo 'OK';
    fastcgi_finish_request();
} else {
    header('Connection: close');
    header('Content-Length: 2');
    echo 'OK';
    flush();
}

$event = json_decode($payload, true);
if (($event['event'] ?? '') !== 'charge.success') exit;

$data      = $event['data'] ?? [];
$reference = $data['reference'] ?? '';
if ($reference === '' || ($data['status'] ?? '') !== 'success') exit;

$cart = new CartController();

// Already recorded (e.g. by process_payment_action.php): nothing to do.
if ($cart->getOrderIdByReference($reference)) exit;

$meta = $data['metadata'] ?? [];
if (is_string($meta)) $meta = json_decode($meta, true) ?: [];

$customerId = (int)($meta['customer_id'] ?? 0);
$ip         = $meta['ip'] ?? '';
$delivery   = is_array($meta['delivery'] ?? null) ? $meta['delivery'] : [];

if ($customerId < 1 || $ip === '') {
    shoppn_log("Webhook $reference: missing customer_id/ip in metadata");
    exit;
}

$outcome = $cart->completePaidOrder(
    $customerId,
    $ip,
    $reference,
    (int)($data['amount'] ?? 0),
    $data['currency'] ?? '',
    $delivery
);

if (!$outcome) {
    shoppn_log("Webhook $reference: could not create order");
}
