<?php
require_once __DIR__ . '/../settings/core.php';
Auth::requireAdmin();

$stats    = new AdminStats();
$orders   = new Order();
$bookings = new Booking();

// Last 30 days vs the 30 days before, for the trend badges.
$today = date('Y-m-d');
$from30 = date('Y-m-d', strtotime('-29 days'));
$prevTo = date('Y-m-d', strtotime('-30 days'));
$prevFrom = date('Y-m-d', strtotime('-59 days'));
[$sales, $orderCount] = $stats->salesBetween($from30, $today);
[$prevSales, $prevOrders] = $stats->salesBetween($prevFrom, $prevTo);
$weekStart = date('Y-m-d', strtotime('monday this week'));
$weekEnd = date('Y-m-d', strtotime('sunday this week'));

$change = fn (float $now, float $before): ?float => $before > 0 ? round(($now - $before) / $before * 100, 1) : null;

$ostatus = input_str($_GET, 'ostatus');
$pipeline = [];
foreach (Order::STATUSES as $s) {
    $pipeline[$s] = $orders->countByStatus($s);
}

view('admin/dashboard', [
    'title'     => 'Dashboard',
    'section'   => 'dashboard',
    'admin'     => Auth::user(),
    'kpi'       => [
        'sales'        => $sales,
        'sales_change' => $change($sales, $prevSales),
        'orders'       => $orderCount,
        'orders_change'=> $change((float) $orderCount, (float) $prevOrders),
        'bookings_week'=> $stats->bookingsBetween($weekStart, $weekEnd),
        'bookings_today' => $bookings->countOn($today),
        'customers'    => (new User())->countCustomers(),
        'new_customers'=> $stats->newCustomersBetween($from30, $today),
        'low_stock'    => (new Product())->countLowStock(),
    ],
    'daily'     => $stats->dailySales(30),
    'monthly'   => $stats->monthlySales(8),
    'pipeline'  => $pipeline,
    'lowStock'  => $stats->lowStock(6),
    'ostatus'   => in_array($ostatus, Order::STATUSES, true) ? $ostatus : '',
    'recentOrders' => $stats->recentOrders($ostatus, 6),
    'activity'  => $stats->activity(8),
    'upcoming'  => $bookings->upcoming(5),
]);
