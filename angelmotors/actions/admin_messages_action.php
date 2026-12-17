<?php
/*
 * AI Declaration
 * AI Usage: 30%
 * Reason: I understood the core concepts from the labs. AI was used to
 * help implement them correctly and efficiently.
 */
/**
 * op: unread | delete
 */
require_once __DIR__ . '/../settings/admin_guard.php';

$messages = new ContactMessage();
$id = input_int($_POST, 'id');
if (!$id || !$messages->find($id)) {
    flash('error', 'Message not found.');
    redirect('views/admin/admin_messages.php');
}

if ($op === 'unread') {
    $messages->setRead($id, false);
    flash('success', 'Marked as unread.');
} elseif ($op === 'delete') {
    $messages->delete($id);
    flash('success', 'Message deleted.');
}
redirect('views/admin/admin_messages.php');
