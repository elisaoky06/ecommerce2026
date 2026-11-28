<?php
require_once __DIR__ . '/settings/core.php';
Auth::requireLogin();

view('account/bookings', [
    'title'    => 'Service bookings',
    'bookings' => (new Booking())->forUser((int) Auth::id(), 200),
]);
