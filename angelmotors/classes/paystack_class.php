<?php
/*
 * AI Declaration
 * AI Usage: 30%
 * Reason: I understood the core concepts from the labs. AI was used to
 * help implement them correctly and efficiently.
 */
/**
 * Minimal Paystack client (https://paystack.com/docs/api/).
 *
 * Uses Paystack's hosted payment page: the customer pays (Mobile Money or card)
 * on Paystack's site, so card details never touch AngelMotors. Only the secret
 * key is needed, and it is only ever used on the server.
 */

declare(strict_types=1);

final class Paystack
{
    /** True when a real secret key is configured (test sk_test_... or live sk_live_...). */
    public static function enabled(): bool
    {
        $key = (string) config('paystack.secret_key', '');
        return (bool) preg_match('/^sk_(test|live)_[A-Za-z0-9]{20,}$/', $key) && !str_contains($key, 'xxxx');
    }

    /** True when using test keys (no real money moves). */
    public static function testMode(): bool
    {
        return str_starts_with((string) config('paystack.secret_key', ''), 'sk_test_');
    }

    /**
     * Start a payment. Returns the Paystack page to send the customer to.
     * @throws RuntimeException with a message safe to show the customer
     */
    public function initialize(string $email, int $amountPesewas, string $reference, string $callbackUrl, array $metadata = []): string
    {
        $res = $this->request('POST', '/transaction/initialize', [
            'email'        => $email,
            'amount'       => $amountPesewas,
            'currency'     => 'GHS',
            'reference'    => $reference,
            'callback_url' => $callbackUrl,
            'channels'     => ['mobile_money', 'card'],
            'metadata'     => $metadata,
        ]);
        $url = $res['data']['authorization_url'] ?? '';
        if (!is_string($url) || !str_starts_with($url, 'https://')) {
            throw new RuntimeException('We could not start the payment. Please try again in a moment.');
        }
        return $url;
    }

    /**
     * Ask Paystack for the real result of a payment (never trust the browser).
     * @return array Paystack's "data" object (status, amount, currency, channel, ...)
     * @throws RuntimeException
     */
    public function verify(string $reference): array
    {
        $res = $this->request('GET', '/transaction/verify/' . rawurlencode($reference));
        if (!is_array($res['data'] ?? null)) {
            throw new RuntimeException('We could not confirm the payment yet.');
        }
        return $res['data'];
    }

    /** Webhook check: Paystack signs the raw body with HMAC-SHA512 using the secret key. */
    public static function validSignature(string $rawBody, string $signature): bool
    {
        $key = (string) config('paystack.secret_key', '');
        return $key !== '' && $signature !== '' && hash_equals(hash_hmac('sha512', $rawBody, $key), $signature);
    }

    private function request(string $method, string $path, ?array $body = null): array
    {
        if (!self::enabled()) {
            throw new RuntimeException('Online payment is not set up yet. Please choose pay on collection.');
        }
        $base = rtrim((string) config('paystack.api_base', 'https://api.paystack.co'), '/');
        $ch = curl_init($base . $path);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CUSTOMREQUEST  => $method,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_TIMEOUT        => 25,
            CURLOPT_HTTPHEADER     => [
                'Authorization: Bearer ' . config('paystack.secret_key'),
                'Content-Type: application/json',
                'Accept: application/json',
            ],
        ]);
        if ($body !== null) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body));
        }
        $raw = curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        $err = curl_error($ch);
        curl_close($ch);

        if ($raw === false) {
            error_log('Paystack connection error: ' . $err);
            throw new RuntimeException('We could not reach the payment service. Check your connection and try again.');
        }
        $json = json_decode((string) $raw, true);
        if (!is_array($json) || $code >= 400 || empty($json['status'])) {
            error_log('Paystack error ' . $code . ': ' . substr((string) $raw, 0, 500));
            throw new RuntimeException('The payment service returned an error. Please try again.');
        }
        return $json;
    }
}
