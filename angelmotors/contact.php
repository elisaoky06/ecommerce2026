<?php
require_once __DIR__ . '/settings/core.php';

view('contact', [
    'title'           => 'Contact us',
    'nav'             => 'contact',
    'maps'            => true,
    'metaDescription' => 'Visit, call or message AngelMotors. Find our workshop on the map and get directions.',
    'errors'          => take_errors(),
    'user'            => Auth::user(),
    'shop'            => shop_location(),
]);
