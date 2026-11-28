<?php
require_once __DIR__ . '/settings/core.php';

$token = input_str($_GET, 'token');
$reset = (new PasswordReset())->findValid($token);

view('auth/reset', [
    'title'  => 'Choose a new password',
    'token'  => $token,
    'reset'  => $reset,
    'errors' => take_errors(),
]);
