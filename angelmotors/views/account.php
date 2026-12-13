<?php
// The account area is split into My orders, My garage and Service bookings.
require_once __DIR__ . '/../settings/core.php';
Auth::requireLogin();
redirect('views/my_orders.php');
