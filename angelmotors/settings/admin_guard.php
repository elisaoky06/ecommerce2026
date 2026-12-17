<?php
/*
 * AI Declaration
 * AI Usage: 30%
 * Reason: I understood the core concepts from the labs. AI was used to
 * help implement them correctly and efficiently.
 */
/**
 * Shared guard for every admin action: POST only, valid CSRF token, admin role.
 * Each action then switches on $op.
 */
require_once __DIR__ . '/core.php';

require_post();
csrf_verify();
if (!Auth::isAdmin()) {
    http_response_code(403);
    exit('This action is for administrators only.');
}

$op = input_str($_POST, 'op');

/** Where to send the admin back to after the action. */
function admin_back(string $default): string
{
    return safe_relative_path(input_str($_POST, 'return'), $default);
}
