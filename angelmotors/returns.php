<?php
require_once __DIR__ . '/settings/core.php';

// Policy terms come from config so the business can set its own numbers:
// 'returns' => ['days' => 7, 'refund_days' => 5, 'restocking_fee' => 0]
$terms = [
    'days'           => (int) config('returns.days', 7),
    'refund_days'    => (int) config('returns.refund_days', 5),
    'restocking_fee' => (float) config('returns.restocking_fee', 0),
];

view('returns', [
    'title'           => 'Return policy',
    'metaDescription' => 'How returns, exchanges, refunds and warranty claims work at AngelMotors.',
    'terms'           => $terms,
    'phone'           => (string) config('business.phone', ''),
    'email'           => (string) config('business.email', ''),
    'address'         => (string) config('business.address', ''),
]);
