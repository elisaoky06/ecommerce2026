<?php
require_once __DIR__ . '/settings/core.php';

$services = (new Service())->active();
$user = Auth::user();

// Prefill: validation errors (old input) > a guest's saved draft from before logging in > ?service=slug
$prefill = $_SESSION['_old'] ?? [];
if (!$prefill && !empty($_SESSION['booking_draft']) && $user) {
    $prefill = $_SESSION['booking_draft'];
}
unset($_SESSION['booking_draft']);
if (empty($prefill['service_id']) && ($slug = input_str($_GET, 'service')) !== '') {
    foreach ($services as $s) {
        if ($s['slug'] === $slug) {
            $prefill['service_id'] = (string) $s['id'];
        }
    }
}

$availability = (new Booking())->availability();
$dates = [];
foreach (Schedule::bookableDates() as $d) {
    $key = $d->format('Y-m-d');
    $free = array_sum($availability[$key] ?? []);
    $dates[] = [
        'key'    => $key,
        'dow'    => $d->format('D'),
        'day'    => $d->format('j'),
        'month'  => $d->format('M'),
        'closed' => Schedule::isClosed($d),
        'free'   => $free,
        'label'  => $d->format('l j F'),
        'ym'     => $d->format('Y-m'),
        'dow_n'  => (int) $d->format('N'),
        'today'  => $key === date('Y-m-d'),
    ];
}
// Show slot labels in the page so JS can render times without date maths.
$slotLabels = [];
foreach (Schedule::slots() as $s) {
    $slotLabels[$s] = Schedule::label($s);
}

view('book-service', [
    'title'        => 'Book a service',
    'nav'          => 'book',
    'services'     => $services,
    'user'         => $user,
    'garage'       => $user ? (new VehicleCatalog())->forUser((int) $user['id']) : [],
    'finder'       => (new VehicleCatalog())->finderData(),
    'availability' => $availability,
    'slotLabels'   => $slotLabels,
    'dates'        => $dates,
    'prefill'      => $prefill,
    'errors'       => take_errors(),
    'bays'         => Schedule::bays(),
]);
