<?php
/*
 * AI Declaration
 * AI Usage: 30%
 * Reason: I understood the core concepts from the labs. AI was used to
 * help implement them correctly and efficiently.
 */
/**
 * Technician job actions. op: accept | decline | start | complete
 * POST only, CSRF checked, technician role only, and only on their own (or open) jobs.
 */
require_once __DIR__ . '/../settings/core.php';
require_post();
csrf_verify();
if (!Auth::isTechnician()) {
    http_response_code(403);
    exit('This action is for technicians only.');
}

$op = input_str($_POST, 'op');
$id = input_int($_POST, 'id');
$me = Auth::user();
$techId = (int) $me['id'];
$bookings = new Booking();
$back = 'views/technician/tech_dashboard.php';
$booking = $id ? $bookings->find($id) : null;
if (!$booking) {
    flash('error', 'Job not found.');
    redirect($back);
}
$ref = $booking['booking_ref'];

switch ($op) {
    case 'accept':
        $error = $bookings->accept($id, $techId, $me['first_name'] . ' ' . $me['last_name']);
        if (!$error) {
            BookingNotifier::send($id, 'confirmed');
            flash('success', "You accepted {$ref}. The customer has been told by email and SMS.");
        }
        break;

    case 'decline':
        $error = $bookings->decline($id, $techId);
        if (!$error) {
            flash('info', "{$ref} is back in the open jobs for another technician.");
        }
        break;

    case 'start':
        $error = $bookings->start($id, $techId);
        if (!$error) {
            flash('success', "{$ref} is now in progress.");
        }
        break;

    case 'complete':
        $amountRaw = str_replace([',', ' '], '', input_str($_POST, 'amount_paid'));
        $method = input_str($_POST, 'payment_method');
        if (!preg_match('/^\d{1,8}(\.\d{1,2})?$/', $amountRaw) || (float) $amountRaw <= 0) {
            $error = 'Enter the amount the customer paid, e.g. 350 or 350.00.';
        } elseif (!in_array($method, ['cash', 'mobile_money', 'card'], true)) {
            $error = 'Choose how the customer paid.';
        } else {
            $note = mb_substr(input_str($_POST, 'note'), 0, 200);
            $error = $bookings->complete($id, $techId, (float) $amountRaw, $method, $note !== '' ? $note : null);
            if (!$error) {
                BookingNotifier::send($id, 'completed');
                flash('success', "{$ref} marked done and paid (" . money($amountRaw) . '). The customer got a receipt.');
            }
        }
        break;

    default:
        $error = 'Unknown action.';
}

if ($error) {
    flash('error', $error);
}
redirect($back . '#job' . $id);
