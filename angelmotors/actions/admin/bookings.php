<?php
/**
 * op: update (booking status, note for the customer timeline, internal notes, quoted price)
 */
require_once __DIR__ . '/_init.php';

$bookings = new Booking();
$id = input_int($_POST, 'id');
$booking = $id ? $bookings->find($id) : null;

if ($op !== 'update' || !$booking) {
    flash('error', 'Booking not found.');
    redirect('admin/bookings.php');
}

$back = admin_back('admin/bookings.php?date=' . $booking['booking_date']);
$status = input_str($_POST, 'status');
if (!in_array($status, Booking::STATUSES, true)) {
    flash('error', 'Choose a valid status.');
    redirect($back);
}

$quoteRaw = str_replace([',', ' '], '', input_str($_POST, 'quoted_price'));
if ($quoteRaw !== '' && !preg_match('/^\d{1,8}(\.\d{1,2})?$/', $quoteRaw)) {
    flash('error', 'Quoted price must be an amount like 350 or 350.00.');
    redirect($back);
}

$note = mb_substr(input_str($_POST, 'note'), 0, 255);
$adminNotes = mb_substr(input_str($_POST, 'admin_notes'), 0, 500);

$bookings->updateStatus(
    $id,
    $status,
    $note !== '' ? $note : null,
    $adminNotes !== '' ? $adminNotes : null,
    $quoteRaw !== '' ? (float) $quoteRaw : null,
    (int) Auth::id()
);
flash('success', "Booking {$booking['booking_ref']} updated to " . str_replace('_', ' ', $status) . '.');
redirect($back);
