<?php
/*
 * AI Declaration
 * AI Usage: 30%
 * Reason: I understood the core concepts from the labs. AI was used to
 * help implement them correctly and efficiently.
 */
/**
 * AngelMotors configuration TEMPLATE.
 *
 * Copy this file to settings/config.php and fill in real values.
 * config.php is git-ignored. Never commit real credentials or live keys.
 */

return [

    // 'development' shows errors on screen; 'production' logs them instead.
    'env' => 'development',

    'app' => [
        'name'     => 'AngelMotors',
        // Leave empty to auto-detect from the folder the app is served from
        // (e.g. "/angelmotors" on XAMPP, "" at a domain root).
        // Set it only if auto-detection is wrong, e.g. 'https://angelmotors.example.com'
        'base_url' => '',
        'timezone' => 'Africa/Accra',
        'currency' => 'GHS',
        // true: visitors must log in or create an account before seeing the site.
        // false: anyone can browse; login is only needed for checkout and bookings.
        'require_login' => true,
    ],

    'db' => [
        'host'     => '127.0.0.1',
        'port'     => 3306,
        'name'     => 'angelmotors',
        'user'     => 'root',
        'pass'     => '',
        'charset'  => 'utf8mb4',
    ],

    // Paystack: get test keys from dashboard.paystack.com -> Settings -> API Keys
    'paystack' => [
        'public_key' => 'pk_test_xxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx',
        'secret_key' => 'sk_test_xxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx',
    ],

    // Business details used in the top bar, footer, and emails.
    'business' => [
        'phone'    => '+233509475154',
        'email'    => 'info@angelmotors.com',
        'address'  => '7 Halogen St, Madina, Greater Accra, Ghana',
        'whatsapp' => '233509475154',
        'socials'  => [
            'facebook'  => '',
            'instagram' => '',
            'tiktok'    => '',
        ],
        // Shop location for the Contact page map and directions.
        // Find it in Google Maps: right-click your shop -> click the coordinates to copy them.
        'map'      => ['lat' => 5.6772, 'lng' => -0.1713, 'zoom' => 16],
        // Homepage stats row. Leave empty to use the placeholder figures; replace with real numbers.
        'stats'    => [
            // ['value' => '2,500+', 'label' => 'Clients served'],
            // ['value' => '4,000+', 'label' => 'Vehicles repaired'],
            // ['value' => '10+',    'label' => 'Years of experience'],
        ],
    ],

    // Servicing schedule rules.
    'booking' => [
        'open_time'     => '08:00',
        'close_time'    => '17:00',
        'slot_minutes'  => 60,
        'bays'          => 3,          // max bookings per time slot
        'closed_days'   => [7],        // ISO weekday numbers: 1 = Mon ... 7 = Sun
        'max_days_ahead'=> 30,
    ],

    // Email (password resets, invoices, delivery and booking updates), sent with PHPMailer.
    // On XAMPP keep 'log': emails are saved to storage/mail/ instead of being sent.
    // Live: use 'smtp'. Create a mailbox in cPanel > Email Accounts (e.g. no-reply@yourdomain),
    // then put its address and password below. cPanel shows the server under "Connect Devices"
    // (usually mail.yourdomain, port 465, SSL). Gmail also works: smtp.gmail.com, 587, 'tls',
    // with a Google "app password". 'from' should be the same address as 'username'.
    'mail' => [
        'driver'    => 'log',          // log | smtp | mail
        'from'      => 'no-reply@angelmotors.example',
        'from_name' => 'AngelMotors',
        'smtp'      => [
            'host'       => 'mail.angelmotors.example',
            'port'       => 465,
            'encryption' => 'ssl',     // ssl (port 465) | tls (port 587) | none
            'username'   => 'no-reply@angelmotors.example',
            'password'   => '',
        ],
    ],

    // Text messages (order updates). On XAMPP keep 'log': messages are saved to storage/sms/.
    // Live: sign up at arkesel.com, register a sender name (max 11 characters), then use
    // 'driver' => 'arkesel' and paste your API key.
    'sms' => [
        'driver'  => 'log',
        'api_key' => '',
        'sender'  => 'AngelMotors',
    ],

    // Automatic order flow: a paid order is marked "out for delivery" (or "ready for pickup")
    // at the first dispatch time at least prep_minutes after payment. Days: 1 = Mon ... 7 = Sun.
    'orders' => [
        'auto_dispatch'  => true,
        'dispatch_times' => ['10:00', '15:00'],
        'dispatch_days'  => [1, 2, 3, 4, 5, 6],
        'prep_minutes'   => 60,
    ],

    // Return policy terms shown on returns.php (match your real policy).
    'returns' => ['days' => 7, 'refund_days' => 5, 'restocking_fee' => 0],

    'shop' => [
        // Delivery fee comes from the distance between the shop (business.map above) and the
        // customer's map pin: base_fee covers the first base_km, then per_km for each extra km.
        // Straight-line distance x road_factor approximates road distance. max_km: 0 = no limit.
        'delivery' => ['base_fee' => 20.00, 'base_km' => 3, 'per_km' => 4.00, 'road_factor' => 1.3, 'max_km' => 0],
        'per_page'      => 12,
    ],
];
