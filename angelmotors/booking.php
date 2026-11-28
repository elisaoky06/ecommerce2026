<?php
require_once __DIR__ . '/settings/core.php';
Auth::requireLogin();

$bookings = new Booking();
$booking = $bookings->findForCustomer(input_str($_GET, 'ref'), (int) Auth::id());
if (!$booking) {
    http_response_code(404);
    view('errors/404', ['message' => "We couldn't find that booking"]);
    exit;
}

view('booking', [
    'title'   => 'Booking ' . $booking['booking_ref'],
    'nav'     => 'book',
    'booking' => $booking,
    'history' => $bookings->history((int) $booking['id']),
    'isNew'   => !empty($_GET['new']),
]);
