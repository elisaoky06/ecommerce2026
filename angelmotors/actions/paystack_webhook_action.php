<?php
/*
 * AI Declaration
 * AI Usage: 30%
 * Reason: I understood the core concepts from the labs. AI was used to
 * help implement them correctly and efficiently.
 */
/**
 * Paystack webhook: Paystack's server tells us about payments even if the
 * customer closes the browser before returning. Set this URL in the Paystack
 * dashboard (Settings -> API Keys & Webhooks): https://YOUR-SITE/actions/paystack_webhook_action.php
 */
require_once __DIR__ . '/../settings/core.php';

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    http_response_code(405);
    exit;
}
$raw = (string) file_get_contents('php://input');
if (!Paystack::validSignature($raw, (string) ($_SERVER['HTTP_X_PAYSTACK_SIGNATURE'] ?? ''))) {
    http_response_code(401);
    exit;
}
$event = json_decode($raw, true);
$reference = (string) ($event['data']['reference'] ?? '');
if (($event['event'] ?? '') === 'charge.success' && preg_match('/^[A-Za-z0-9-]{6,64}$/', $reference)) {
    // Re-check with Paystack rather than trusting the webhook body.
    (new PaymentController())->confirm($reference);
}
http_response_code(200);
echo 'ok';
