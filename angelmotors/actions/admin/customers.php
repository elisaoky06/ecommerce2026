<?php
/**
 * op: toggle (enable/disable a customer account; disabled accounts cannot log in)
 */
require_once __DIR__ . '/_init.php';

$id = input_int($_POST, 'id');
if ($op !== 'toggle' || !$id) {
    flash('error', 'Customer not found.');
    redirect('admin/customers.php');
}

$active = !empty($_POST['active']);
(new User())->setActive($id, $active);
flash('success', $active ? 'Account enabled.' : 'Account disabled. The customer can no longer log in.');
redirect(admin_back('admin/customers.php'));
