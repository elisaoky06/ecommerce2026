<?php
require_once __DIR__ . '/settings/core.php';
Auth::requireLogin();

$catalog = new VehicleCatalog();
view('account/garage', [
    'title'    => 'My garage',
    'vehicles' => $catalog->forUser((int) Auth::id()),
    'finder'   => $catalog->finderData(),
    'errors'   => take_errors(),
]);
