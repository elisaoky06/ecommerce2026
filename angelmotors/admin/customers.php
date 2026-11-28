<?php
require_once __DIR__ . '/../settings/core.php';
Auth::requireAdmin();

$q = mb_substr(input_str($_GET, 'q'), 0, 100);

view('admin/customers', [
    'title'   => 'Customers',
    'section' => 'customers',
    'q'       => $q,
    'result'  => (new User())->customers($q, input_int($_GET, 'page') ?: 1),
]);
