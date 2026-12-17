<?php
/*
 * AI Declaration
 * AI Usage: 30%
 * Reason: I understood the core concepts from the labs. AI was used to
 * help implement them correctly and efficiently.
 */
require_once __DIR__ . '/../settings/core.php';
require_post();
csrf_verify();

[$user, $errors] = (new AuthController())->login($_POST);

if ($errors) {
    remember_input(['email' => input_str($_POST, 'email')]);
    set_errors($errors);
    redirect('views/login.php');
}

clear_old_input();
flash('success', 'Welcome back, ' . $user['first_name'] . '.');
redirect(Auth::pullIntended(Auth::homeFor($user)));
