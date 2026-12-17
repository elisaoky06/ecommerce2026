<?php
/*
 * AI Declaration
 * AI Usage: 30%
 * Reason: I understood the core concepts from the labs. AI was used to
 * help implement them correctly and efficiently.
 */
/** op: add | remove | default */
require_once __DIR__ . '/../settings/core.php';
require_post();
csrf_verify();
Auth::requireLogin();

$catalog = new VehicleCatalog();
$userId = (int) Auth::id();
$op = input_str($_POST, 'op');

if ($op === 'add') {
    $v = $catalog->resolve(input_int($_POST, 'make'), input_int($_POST, 'model'), input_int($_POST, 'year'));
    $reg = strtoupper(preg_replace('/\s+/', ' ', mb_substr(input_str($_POST, 'registration'), 0, 20)));
    if (!$v || !$v['model_id'] || !$v['year']) {
        set_errors(['vehicle' => 'Choose the make, model and year.']);
    } elseif ($reg !== '' && !preg_match('/^[A-Z0-9 -]{3,20}$/', $reg)) {
        set_errors(['registration' => 'Enter a number plate like GR 1234-21, or leave it empty.']);
    } else {
        $id = $catalog->addForUser($userId, $v['model_id'], $v['year'], $reg !== '' ? $reg : null);
        $nick = mb_substr(input_str($_POST, 'nickname'), 0, 60);
        if ($nick !== '') {
            $catalog->setNickname($id, $userId, $nick);
        }
        flash('success', $v['label'] . ' added to your garage.');
    }
} elseif ($op === 'remove') {
    $catalog->removeForUser(input_int($_POST, 'id'), $userId);
    flash('success', 'Vehicle removed.');
} elseif ($op === 'default') {
    $catalog->setDefault(input_int($_POST, 'id'), $userId);
    flash('success', 'Main car updated.');
}
redirect('views/my_garage.php');
