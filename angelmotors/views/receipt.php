<?php
/**
 * Service receipt for a paid booking (same design as the receipt email).
 * Only the customer who booked (or an admin) can open it, and only once the job is paid.
 */
require_once __DIR__ . '/../settings/core.php';
Auth::requireLogin();

$bookings = new Booking();
$own = $bookings->findForCustomer(input_str($_GET, 'ref'), (int) Auth::id());
$id = $own ? (int) $own['id'] : (Auth::isAdmin() ? input_int($_GET, 'id') : 0);
$b = $id ? $bookings->findForTechnician($id) : null;
if (!$b) {
    http_response_code(404);
    view('errors/404', ['message' => "We couldn't find that receipt"]);
    exit;
}
if (($b['payment_status'] ?? '') !== 'paid') {
    flash('info', 'The receipt is ready once the service has been done and paid.');
    redirect('views/booking.php?ref=' . rawurlencode($b['booking_ref']));
}

header('Content-Type: text/html; charset=utf-8');
echo Receipt::html($b, true);
