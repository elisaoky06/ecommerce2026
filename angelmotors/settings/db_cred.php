<?php
/*
 * AI Declaration
 * AI Usage: 30%
 * Reason: I understood the core concepts from the labs. AI was used to
 * help implement them correctly and efficiently.
 */
// Database login. Picks the right database automatically:
// the Ashesi school server, or XAMPP on this PC (same idea as Akuafo).
// On the school server AngelMotors shares the database with other projects;
// every AngelMotors table starts with am_ so nothing clashes.
// This file holds a password: it is git-ignored, never commit it.

$onServer = ($_SERVER['HTTP_HOST'] ?? '') === '169.239.251.102:442';

define('DB_HOST', 'localhost');
define('DB_NAME', $onServer ? 'ecommerce_2026A_elisa_okyere' : 'angelmotors');
define('DB_USER', $onServer ? 'elisa.okyere' : 'root');
define('DB_PASS', $onServer ? 'MaamesLushLyfe' : '');
unset($onServer);
