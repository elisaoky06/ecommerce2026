<?php
require_once __DIR__ . '/settings/core.php';

// Coming from the cart: return to checkout after login or registration.
if (input_str($_GET, 'next') === 'checkout') {
    $_SESSION['_intended'] = 'checkout.php';
}

if (Auth::check()) {
    redirect(Auth::isAdmin() ? 'admin/' : 'index.php');
}

view('auth/login', ['title' => 'Log in', 'errors' => take_errors()]);
