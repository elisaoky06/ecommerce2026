<?php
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
        'phone'    => '+233 24 000 0000',
        'email'    => 'info@angelmotors.example',
        'address'  => '7 Halogen St, Madina, Greater Accra, Ghana',
        'whatsapp' => '233240000000',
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

    // Email (password reset links). On XAMPP keep 'log': emails are saved to storage/mail/.
    // On your hosting use 'mail' (PHP mail) and set app.base_url to your full https:// address.
    'mail' => [
        'driver'    => 'log',
        'from'      => 'no-reply@angelmotors.example',
        'from_name' => 'AngelMotors',
    ],

    // Return policy terms shown on returns.php (match your real policy).
    'returns' => ['days' => 7, 'refund_days' => 5, 'restocking_fee' => 0],

    'shop' => [
        'delivery_fee'  => 40.00,      // flat fee in GHS for delivery orders
        'per_page'      => 12,
    ],
];
