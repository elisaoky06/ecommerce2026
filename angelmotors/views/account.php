<?php
/*
 * AI Declaration
 * AI Usage: 30%
 * Reason: I understood the core concepts from the labs. AI was used to
 * help implement them correctly and efficiently.
 */
// The account area is split into My orders, My garage and Service bookings.
require_once __DIR__ . '/../settings/core.php';
Auth::requireLogin();
redirect('views/my_orders.php');
