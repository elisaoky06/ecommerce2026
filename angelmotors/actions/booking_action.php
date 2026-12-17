<?php
/*
 * AI Declaration
 * AI Usage: 30%
 * Reason: I understood the core concepts from the labs. AI was used to
 * help implement them correctly and efficiently.
 */
/**
 * op: create | cancel
 */
require_once __DIR__ . '/../settings/core.php';
require_post();
csrf_verify();

$op = input_str($_POST, 'op');

if ($op === 'create') {
    $keep = array_intersect_key($_POST, array_flip(['service_id', 'vehicle_id', 'make', 'model', 'year', 'registration', 'save_vehicle', 'date', 'slot', 'notes', 'phone']));

    // Guests: keep their choices, log in, then come back to finish.
    if (!Auth::check()) {
        $_SESSION['booking_draft'] = array_map(fn ($v) => is_scalar($v) ? (string) $v : '', $keep);
        $_SESSION['_intended'] = 'views/book_service.php';
        flash('info', 'Log in or create an account to confirm your booking. Your choices are saved.');
        redirect('views/login.php');
    }

    [$ref, $errors] = (new BookingController())->book($_POST, Auth::user());
    if ($errors) {
        remember_input($keep);
        set_errors($errors);
        flash('error', 'Please check the highlighted steps.');
        redirect('views/book_service.php#booking');
    }
    clear_old_input();
    redirect('views/booking.php?ref=' . rawurlencode($ref) . '&new=1');
}

if ($op === 'cancel') {
    if (!Auth::check()) {
        redirect('views/login.php');
    }
    $ref = input_str($_POST, 'ref');
    $bookings = new Booking();
    $b = $bookings->findForCustomer($ref, (int) Auth::id());
    if ($b && $bookings->cancelByCustomer((int) $b['id'], (int) Auth::id())) {
        flash('success', 'Your booking has been cancelled.');
    } else {
        flash('error', 'This booking can no longer be cancelled online. Please call us.');
    }
    redirect('views/booking.php?ref=' . rawurlencode($ref));
}

http_response_code(400);
exit('Unknown action.');
