<?php
require_once __DIR__ . '/../settings/core.php';
Auth::requireAdmin();

$team = new TeamMember();
$editId = input_int($_GET, 'edit');
$editing = $editId ? $team->find($editId) : null;

view('admin/team', [
    'title'    => 'Team',
    'section'  => 'team',
    'members'  => $team->all(),
    'editing'  => $editing,
    'showForm' => $editing || isset($_GET['new']),
    'errors'   => take_errors(),
]);
