<?php
require_once __DIR__ . '/../settings/core.php';
Auth::requireAdmin();

// Selected day (defaults to today); invalid dates fall back to today.
$dateIn = input_str($_GET, 'date');
$d = DateTime::createFromFormat('!Y-m-d', $dateIn);
$date = ($d && $d->format('Y-m-d') === $dateIn) ? $dateIn : date('Y-m-d');
$day = new DateTimeImmutable($date);

// Time slots from config (opening hours and slot length).
$slots = Schedule::slots();

$bookings = new Booking();
$rows = $bookings->forDate($date);
$bySlot = [];
foreach ($rows as $b) {
    $bySlot[$b['time_slot']][] = $b;
}
// Bookings outside normal slots still need to be shown.
foreach (array_keys($bySlot) as $t) {
    if (!in_array($t, $slots, true)) {
        $slots[] = $t;
    }
}
sort($slots);

$weekStart = $day->modify('monday this week');
$weekEnd = $weekStart->modify('+6 days');
$selected = input_int($_GET, 'booking');

view('admin/bookings', [
    'title'     => 'Service schedule',
    'section'   => 'bookings',
    'date'      => $date,
    'day'       => $day,
    'slots'     => $slots,
    'bySlot'    => $bySlot,
    'dayCount'  => count(array_filter($rows, fn ($b) => $b['status'] !== 'cancelled')),
    'bays'      => Schedule::bays(),
    'closed'    => Schedule::isClosed($day),
    'weekStart' => $weekStart,
    'weekCounts' => $bookings->countsBetween($weekStart->format('Y-m-d'), $weekEnd->format('Y-m-d')),
    'pending'   => $bookings->pending(8),
    'selected'  => $selected,
    'history'   => $selected ? $bookings->history($selected) : [],
]);
