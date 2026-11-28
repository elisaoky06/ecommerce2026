<?php
require_once __DIR__ . '/../settings/core.php';
require_post();
csrf_verify();

if (!Auth::check()) {
    flash('info', 'Please log in to complete your order.');
    $_SESSION['_intended'] = 'checkout.php';
    redirect('login.php');
}

[$number, $errors] = (new CheckoutController())->place($_POST, (int) Auth::id());

if ($errors) {
    remember_input($_POST);
    set_errors($errors);
    if (!isset($errors['_cart'])) {
        flash('error', 'Please check the highlighted fields.');
    }
    redirect('checkout.php');
}

clear_old_input();
redirect('order.php?n=' . rawurlencode($number) . '&placed=1');
