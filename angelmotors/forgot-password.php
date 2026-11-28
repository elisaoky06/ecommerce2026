<?php
require_once __DIR__ . '/settings/core.php';

if (Auth::check()) {
    redirect('index.php');
}

$devLink = $_SESSION['_dev_reset_link'] ?? null;
unset($_SESSION['_dev_reset_link']);

view('auth/forgot', [
    'title'   => 'Forgot password',
    'errors'  => take_errors(),
    'sent'    => !empty($_GET['sent']),
    'devLink' => $devLink,
]);
