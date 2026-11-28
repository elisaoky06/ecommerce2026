<?php
require_once __DIR__ . '/../settings/core.php';
require_post();
csrf_verify();

[$user, $errors] = (new AuthController())->login($_POST);

if ($errors) {
    remember_input(['email' => input_str($_POST, 'email')]);
    set_errors($errors);
    redirect('login.php');
}

clear_old_input();
flash('success', 'Welcome back, ' . $user['first_name'] . '.');
redirect(Auth::pullIntended($user['role'] === 'admin' ? 'admin/' : 'index.php'));
