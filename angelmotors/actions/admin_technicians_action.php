<?php
/*
 * AI Declaration
 * AI Usage: 30%
 * Reason: I understood the core concepts from the labs. AI was used to
 * help implement them correctly and efficiently.
 */
/**
 * op: add (turn a customer account into a technician, by email) | remove (back to customer)
 */
require_once __DIR__ . '/../settings/admin_guard.php';

$users = new User();
$back = 'views/admin/admin_technicians.php';

if ($op === 'add') {
    $email = strtolower(input_str($_POST, 'email'));
    $user = $email !== '' ? $users->findByEmail($email) : null;
    if (!$user) {
        flash('error', 'No account uses that email. Ask the technician to register on the site first.');
    } elseif ($user['role'] === 'technician') {
        flash('info', $user['first_name'] . ' is already a technician.');
    } elseif ($user['role'] !== 'customer') {
        flash('error', 'Admin accounts cannot be made technicians here.');
    } elseif ($users->setTechnician((int) $user['id'], true)) {
        flash('success', $user['first_name'] . ' ' . $user['last_name'] . ' is now a technician. They will see My jobs when they log in.');
    }
    redirect($back);
}

if ($op === 'remove') {
    $id = input_int($_POST, 'id');
    $user = $id ? $users->findById($id) : null;
    if ($user && $users->setTechnician($id, false)) {
        // Jobs requested for them but not yet accepted go back to the open list.
        Database::connection()->prepare("UPDATE am_bookings SET technician_id = NULL WHERE technician_id = ? AND status = 'pending'")->execute([$id]);
        flash('success', $user['first_name'] . ' ' . $user['last_name'] . ' is no longer a technician.');
    } else {
        flash('error', 'Technician not found.');
    }
    redirect($back);
}

http_response_code(400);
exit('Unknown action.');
