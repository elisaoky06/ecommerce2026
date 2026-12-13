<?php
/**
 * op: create (new technician account from scratch)
 *     add    (turn an existing customer account into a technician, by email)
 *     remove (back to customer)
 */
require_once __DIR__ . '/../settings/admin_guard.php';

$users = new User();
$back = 'views/admin/admin_technicians.php';

if ($op === 'create') {
    $v = new Validator($_POST);
    $v->required('first_name', 'First name')->length('first_name', 'First name', 2, 60)->name('first_name', 'First name')
      ->required('last_name', 'Last name')->length('last_name', 'Last name', 2, 60)->name('last_name', 'Last name')
      ->required('email', 'Email')->email('email')
      ->required('phone', 'Phone')->ghanaPhone('phone')
      ->required('password', 'Password')->password('password')
      ->required('password_confirm', 'Password confirmation')
      ->matches('password_confirm', 'password', 'Passwords do not match.');
    if (!isset($v->errors()['email']) && $users->emailExists($v->value('email'))) {
        $v->add('email', 'An account already uses this email. Use "Already has an account?" below to make it a technician.');
    }
    if ($v->fails()) {
        remember_input($_POST);
        set_errors($v->errors());
        redirect($back);
    }
    clear_old_input();

    $first = $v->value('first_name');
    $email = strtolower($v->value('email'));
    $users->createTechnician($first, $v->value('last_name'), $email, Validator::normalisePhone($v->value('phone')), $v->value('password'));

    // Welcome email with the login link. The password is never emailed: the admin gives it to them.
    WelcomeMail::send($email, $first, 'technician');

    flash('success', "{$first} " . $v->value('last_name') . " is set up as a technician. Give them their password; they log in at the normal login page.");
    redirect($back);
}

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
