<?php
require_once __DIR__ . '/../settings/core.php';
require_post();
csrf_verify();

[$user, $errors] = (new AuthController())->register($_POST);

if ($errors) {
    remember_input($_POST);
    set_errors($errors);
    redirect('views/register.php');
}

// Send new customers to the login page with their email filled in.
// Any page they were heading to (checkout, booking) is kept for after login.
clear_old_input();
remember_input(['email' => $user['email']]);
flash('success', 'Welcome, ' . $user['first_name'] . '! Your account has been created. Please log in to continue.');
redirect('views/login.php');
