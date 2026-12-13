<?php
require_once __DIR__ . '/../settings/core.php';
require_post();
csrf_verify();

$token = input_str($_POST, 'token');
[$ok, $errors] = (new PasswordResetController())->reset($_POST);

if (!$ok) {
    set_errors($errors);
    redirect('views/reset_password.php?token=' . rawurlencode($token));
}

// If someone was logged in on this browser, sign them out so they log in with the new password.
if (Auth::check()) {
    Auth::logout();
}
flash('success', 'Your password has been changed. Please log in with your new password.');
redirect('views/login.php');
