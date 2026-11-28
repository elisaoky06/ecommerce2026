<?php
require_once __DIR__ . '/settings/core.php';

$members = (new TeamMember())->active();

// Start centred on the lead (e.g. the CEO), otherwise the middle person.
$start = 0;
foreach ($members as $i => $m) {
    if ((int) $m['is_lead'] === 1) {
        $start = $i;
        break;
    }
}
if ($members && !array_filter($members, fn ($m) => (int) $m['is_lead'] === 1)) {
    $start = intdiv(count($members) - 1, 2);
}

view('team', [
    'title'           => 'Meet The Angels',
    'nav'             => 'team',
    'metaDescription' => 'Meet the AngelMotors team: our founder and the mechanics who look after your car.',
    'members'         => $members,
    'start'           => $start,
]);
