<?php
require_once __DIR__ . '/../settings/core.php';
require_post();
csrf_verify();

[$errors, $devLink] = (new PasswordResetController())->request($_POST);

if ($errors) {
    remember_input(['email' => input_str($_POST, 'email')]);
    set_errors($errors);
    redirect('views/forgot_password.php');
}

// Same result whether or not the email has an account (no account enumeration).
if ($devLink) {
    $_SESSION['_dev_reset_link'] = $devLink;
}
remember_input(['email' => input_str($_POST, 'email')]);
redirect('views/forgot_password.php?sent=1');
