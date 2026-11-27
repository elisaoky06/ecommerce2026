<?php

ob_start();

define('BASE_URL', '/~elisa.okyere/ECommerce2026/shoppn/');

// The school server hosts many sites on one address, and by default they all share
// one "PHPSESSID" cookie for the whole server - so another site can wipe our login.
// Give SHOPPN its own cookie, limited to the shop's folder.
if (session_status() === PHP_SESSION_NONE) {
    $onServerPath = strpos($_SERVER['REQUEST_URI'] ?? '', BASE_URL) === 0;
    session_name('SHOPPNSESSID');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => $onServerPath ? BASE_URL : '/',   // '/' when running locally in XAMPP
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

function is_logged_in()
{
    return isset($_SESSION['customer_id']);
}

// True if the logged-in customer's role is 1 (admin).
function is_admin()
{
    return isset($_SESSION['user_role']) && (int)$_SESSION['user_role'] === 1;
}

function require_login()
{
    if (!is_logged_in()) {
        header('Location: ' . BASE_URL . 'views/login.php');
        exit;
    }
}

function require_admin()
{
    if (!is_admin()) {
        header('Location: ' . BASE_URL . 'index.php');
        exit;
    }
}

if (!function_exists('get_ip')) {
    function get_ip() {
        return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    }
}