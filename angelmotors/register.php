<?php
require_once __DIR__ . '/settings/core.php';

if (Auth::check()) {
    redirect('index.php');
}

view('auth/register', ['title' => 'Create an account', 'errors' => take_errors()]);
