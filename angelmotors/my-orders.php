<?php
require_once __DIR__ . '/settings/core.php';
Auth::requireLogin();

view('account/orders', [
    'title'  => 'My orders',
    'orders' => (new Order())->forUser((int) Auth::id(), 200),
]);
