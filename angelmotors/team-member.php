<?php
require_once __DIR__ . '/settings/core.php';

$team = new TeamMember();
$member = $team->find(input_int($_GET, 'id'));
if (!$member || !(int) $member['is_active']) {
    http_response_code(404);
    view('errors/404', ['message' => "We couldn't find that team member"]);
    exit;
}

view('team-member', [
    'title'           => $member['name'] . ' · ' . $member['role'],
    'nav'             => 'team',
    'metaDescription' => mb_strimwidth((string) ($member['bio'] ?: $member['name'] . ', ' . $member['role'] . ' at AngelMotors'), 0, 155, '…'),
    'member'          => $member,
    'others'          => array_values(array_filter($team->active(), fn ($m) => (int) $m['id'] !== (int) $member['id'])),
]);
