<?php
/*
 * AI Declaration
 * AI Usage: 30%
 * Reason: I understood the core concepts from the labs. AI was used to
 * help implement them correctly and efficiently.
 */
/**
 * op: toggle (enable/disable a customer account; disabled accounts cannot log in)
 */
require_once __DIR__ . '/../settings/admin_guard.php';

$id = input_int($_POST, 'id');
if ($op !== 'toggle' || !$id) {
    flash('error', 'Customer not found.');
    redirect('views/admin/admin_customers.php');
}

$active = !empty($_POST['active']);
(new User())->setActive($id, $active);
flash('success', $active ? 'Account enabled.' : 'Account disabled. The customer can no longer log in.');
redirect(admin_back('views/admin/admin_customers.php'));
