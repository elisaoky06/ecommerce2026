<?php
require_once __DIR__ . '/../settings/core.php';
Auth::requireAdmin();

$filters = [
    'q'       => mb_substr(input_str($_GET, 'q'), 0, 100),
    'status'  => in_array(input_str($_GET, 'status'), Order::STATUSES, true) ? input_str($_GET, 'status') : '',
    'payment' => in_array(input_str($_GET, 'payment'), Order::PAYMENT_STATUSES, true) ? input_str($_GET, 'payment') : '',
];
$orders = new Order();
$counts = [];
foreach (Order::STATUSES as $s) {
    $counts[$s] = $orders->countByStatus($s);
}

view('admin/orders', [
    'title'   => 'Orders',
    'section' => 'orders',
    'filters' => $filters,
    'result'  => $orders->adminSearch($filters, input_int($_GET, 'page') ?: 1),
    'counts'  => $counts,
]);
