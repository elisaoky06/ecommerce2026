<?php
/*
 * AI Declaration
 * AI Usage: 30%
 * Reason: I understood the core concepts from the labs. AI was used to
 * help implement them correctly and efficiently.
 */
require_once __DIR__ . '/../../settings/core.php';
Auth::requireAdmin();

$stats  = new AdminStats();
$orders = new Order();
$period = AdminStats::period($_GET, '30d');
[$from, $to, $pFrom, $pTo] = [$period['from'], $period['to'], $period['prev_from'], $period['prev_to']];

$change = fn (float $now, float $before): ?float => $before > 0 ? round(($now - $before) / $before * 100, 1) : null;
$now  = $stats->summary($from, $to);
$prev = $stats->summary($pFrom, $pTo);
$bookingsNow  = $stats->bookingsBetween($from, $to);
$bookingsPrev = $stats->bookingsBetween($pFrom, $pTo);
$custNow  = $stats->newCustomersBetween($from, $to);
$custPrev = $stats->newCustomersBetween($pFrom, $pTo);
$periodQuery = $period['range'] === 'custom' ? ['from' => $from, 'to' => $to] : ['range' => $period['range']];

// Booking calendar: ?cal=YYYY-MM, default this month.
$cal = input_str($_GET, 'cal');
$cal = preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $cal) ? $cal : date('Y-m');

$pipeline = [];
foreach (Order::STATUSES as $s) {
    $pipeline[$s] = $orders->countByStatus($s);
}

// Data for the page below.
extract([
    'title'       => 'Dashboard',
    'section'     => 'dashboard',
    'admin'       => Auth::user(),
    'period'      => $period,
    'periodQuery' => $periodQuery,
    // [label, value, % change vs previous period, icon, link]
    'cards'       => [
        ['Sales', money($now['sales']), $change($now['sales'], $prev['sales']), 'tag', query_url('views/admin/admin_sales.php', $periodQuery)],
        ['Orders', number_format($now['orders']), $change((float) $now['orders'], (float) $prev['orders']), 'list', url('views/admin/admin_orders.php')],
        ['Service bookings', number_format($bookingsNow), $change((float) $bookingsNow, (float) $bookingsPrev), 'calendar', url('views/admin/admin_bookings.php')],
        ['New customers', number_format($custNow), $change((float) $custNow, (float) $custPrev), 'users', url('views/admin/admin_customers.php')],
    ],
    'series'      => $stats->salesSeries($from, $to),
    'prevSeries'  => $stats->salesSeries($pFrom, $pTo),
    'regions'     => $stats->salesByRegion($from, $to),
    'top'         => $stats->topProducts($from, $to, 4),
    'cal'         => $cal,
    'calDays'     => $stats->bookingDays($cal),
    'pipeline'    => $pipeline,
    'recentOrders' => $stats->recentOrders('', 6),
    'lowStock'    => $stats->lowStock(5),
    'lowStockCount' => (new Product())->countLowStock(),
]);

view('layout/admin_header', ['title' => $title, 'section' => $section]);

/** "↗ 5.4%" trend next to a figure, compared with the previous period. */
$trend = function (?float $pct): string {
    if ($pct === null) {
        return '<span class="delta delta--flat" title="No data for the previous period">new</span>';
    }
    $up = $pct >= 0;
    return '<span class="delta ' . ($up ? 'delta--up' : 'delta--down') . '" title="vs previous period">'
        . icon($up ? 'trend-up' : 'trend-down') . abs($pct) . '%</span>';
};
$hour = (int) date('G');
$greeting = $hour < 12 ? 'Good morning' : ($hour < 17 ? 'Good afternoon' : 'Good evening');

// Regions: share of orders, for the bars.
$regionMax = $regions ? max(array_map(fn ($r) => (int) $r['orders'], $regions)) : 1;

// Calendar grid for $cal (YYYY-MM), weeks starting Sunday.
$first = strtotime($cal . '-01');
$daysInMonth = (int) date('t', $first);
$lead = (int) date('w', $first);
$prevMonth = date('Y-m', strtotime('-1 month', $first));
$nextMonth = date('Y-m', strtotime('+1 month', $first));
$calUrl = fn (string $m) => query_url('views/admin/admin_dashboard.php', $periodQuery + ['cal' => $m]);
$today = date('Y-m-d');

$stockPill = function ($p): string {
    if ($p['stock_qty'] === null) return '<span class="pill">Removed</span>';
    $qty = (int) $p['stock_qty'];
    if ($qty === 0) return '<span class="pill pill--bad">Out of stock</span>';
    if ($qty <= (int) $p['low_stock_threshold']) return '<span class="pill pill--warn">Low stock</span>';
    return '<span class="pill pill--dot">In stock</span>';
};
?>

<div class="pg-head">
  <div>
    <h1 class="pg-head__title"><?= e($greeting) ?>, <?= e($admin['first_name']) ?></h1>
    <p class="pg-head__sub">Your shop at a glance · <?= e($period['label']) ?></p>
  </div>
  <div class="pg-head__tools">
    <?php view('layout/admin_period', ['period' => $period, 'action' => 'views/admin/admin_dashboard.php']); ?>
  </div>
</div>

<div class="dash2">
  <!-- Headline figures: each opens its own page -->
  <div class="dash2__stats">
    <?php foreach ($cards as [$label, $value, $pct, $ico, $href]): ?>
      <a class="stat" href="<?= e($href) ?>">
        <span class="stat__top">
          <span class="stat__icon"><?= icon($ico) ?></span>
          <span class="pill-btn">Details <?= icon('arrow-right') ?></span>
        </span>
        <span class="stat__label"><?= e($label) ?></span>
        <span class="stat__value"><strong><?= e($value) ?></strong><?= $trend($pct) ?></span>
      </a>
    <?php endforeach; ?>
  </div>

  <!-- Sales trend -->
  <section class="panel dash2__chart">
    <div class="panel__head">
      <div><h2>Sales trend</h2><p>Order value (cancelled orders excluded), compared with the period before</p></div>
      <a class="link-sm" href="<?= e(query_url('views/admin/admin_sales.php', $periodQuery)) ?>">Sales report <?= icon('arrow-right') ?></a>
    </div>
    <?php view('layout/line_chart', ['series' => $series, 'prev' => $prevSeries, 'label' => 'Sales per ' . $series['unit'] . ', ' . $period['label'],
        'currentName' => $period['label'], 'prevName' => 'Period before']); ?>
  </section>

  <!-- Where orders go -->
  <section class="panel dash2__regions">
    <div class="panel__head"><div><h2>Top regions</h2><p>Where orders were delivered</p></div>
      <a class="icon-link" href="<?= e(query_url('views/admin/admin_sales.php', $periodQuery)) ?>#regions" title="Open in sales report"><?= icon('arrow-right') ?></a></div>
    <?php if (!$regions): ?>
      <p class="empty">No orders in this period.</p>
    <?php else: ?>
      <ul class="hbars">
        <?php foreach (array_slice($regions, 0, 5) as $r): ?>
          <li title="<?= e($r['label'] . ': ' . $r['orders'] . ' orders, ' . money($r['sales'])) ?>">
            <span class="hbars__label"><?= e($r['label']) ?></span>
            <span class="hbars__value"><?= (int) $r['orders'] ?> order<?= (int) $r['orders'] === 1 ? '' : 's' ?></span>
            <span class="hbars__track"><span class="hbars__bar" style="width: <?= max(3, round($r['orders'] / $regionMax * 100)) ?>%"></span></span>
          </li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
  </section>

  <!-- Best sellers -->
  <section class="panel dash2__top">
    <div class="panel__head"><div><h2>Best selling products</h2><p>By sales value</p></div>
      <a class="pill-btn pill-btn--light" href="<?= e(query_url('views/admin/admin_sales.php', $periodQuery)) ?>#products">View all</a></div>
    <?php if (!$top): ?>
      <p class="empty">No products sold in this period.</p>
    <?php else: ?>
      <ul class="plist">
        <?php foreach ($top as $p): ?>
          <li>
            <span class="plist__img"><?php view('layout/product_image', ['path' => $p['image_path'], 'alt' => '', 'iconKey' => $p['category_icon']]); ?></span>
            <span class="plist__main">
              <?php if ($p['product_id']): ?><a href="<?= e(url('views/admin/admin_product_form.php?id=' . $p['product_id'])) ?>"><?= e($p['name']) ?></a><?php else: ?><strong><?= e($p['name']) ?></strong><?php endif; ?>
              <span><?= e(money($p['revenue'])) ?> <small>· <?= (int) $p['qty'] ?> sold</small></span>
            </span>
            <span class="plist__side">
              <small><?= e(format_date($p['last_sold'], 'j M Y')) ?></small>
              <?= $stockPill($p) ?>
            </span>
          </li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
  </section>

  <!-- Booking calendar -->
  <section class="panel dash2__cal">
    <a class="btn-pill" href="<?= e(url('views/admin/admin_product_form.php')) ?>"><?= icon('plus') ?> Add product</a>
    <div class="cal">
      <div class="cal__head">
        <strong><?= e(date('F Y', $first)) ?></strong>
        <span>
          <?php if ($cal > date('Y-m')): ?><a href="<?= e($calUrl($prevMonth)) ?>" aria-label="Previous month"><?= icon('chevron-left') ?></a><?php else: ?><span class="cal__nav-off" aria-disabled="true"><?= icon('chevron-left') ?></span><?php endif; ?>
          <a href="<?= e($calUrl($nextMonth)) ?>" aria-label="Next month"><?= icon('chevron-right') ?></a>
        </span>
      </div>
      <div class="cal__grid">
        <?php foreach (['S', 'M', 'T', 'W', 'T', 'F', 'S'] as $d): ?><span class="cal__dow"><?= $d ?></span><?php endforeach; ?>
        <?php for ($i = 0; $i < $lead; $i++): ?><span></span><?php endfor; ?>
        <?php for ($d = 1; $d <= $daysInMonth; $d++): $date = $cal . '-' . str_pad((string) $d, 2, '0', STR_PAD_LEFT); $n = $calDays[$date] ?? 0; ?>
          <?php if ($date < $today): ?>
          <span class="cal__day is-past" aria-disabled="true"><?= $d ?></span>
          <?php else: ?>
          <a class="cal__day <?= $date === $today ? 'is-today' : '' ?> <?= $n ? 'has-bookings' : '' ?>" href="<?= e(url('views/admin/admin_bookings.php?date=' . $date)) ?>"
             title="<?= e(date('D j M', strtotime($date)) . ': ' . ($n ? $n . ' booking' . ($n === 1 ? '' : 's') : 'no bookings')) ?>"><?= $d ?></a>
          <?php endif; ?>
        <?php endfor; ?>
      </div>
      <p class="cal__key"><i></i> Days with service bookings</p>
    </div>
  </section>

  <!-- Recent orders -->
  <section class="panel dash2__orders">
    <div class="panel__head"><div><h2>Recent orders</h2><p>
      <?= (int) $pipeline['pending'] ?> new · <?= (int) $pipeline['processing'] ?> preparing · <?= (int) ($pipeline['ready_for_pickup'] + $pipeline['out_for_delivery']) ?> ready or on the way</p></div>
      <a class="pill-btn pill-btn--light" href="<?= e(url('views/admin/admin_orders.php')) ?>">All orders</a></div>
    <?php if (!$recentOrders): ?>
      <p class="empty">No orders yet.</p>
    <?php else: ?>
      <div class="table-wrap">
        <table class="table table--clean">
          <thead><tr><th>Order</th><th>Customer</th><th>Date</th><th class="num">Total</th><th>Status</th></tr></thead>
          <tbody>
          <?php foreach ($recentOrders as $o): ?>
            <tr>
              <td><a class="cell-link" href="<?= e(url('views/admin/admin_order.php?id=' . $o['id'])) ?>"><?= e($o['order_number']) ?></a></td>
              <td><?= e($o['contact_name']) ?></td>
              <td><?= e(format_date($o['created_at'], 'j M')) ?></td>
              <td class="num"><?= e(money($o['total'])) ?></td>
              <td><?= status_badge($o['status']) ?></td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </section>

  <!-- Low stock -->
  <section class="panel dash2__low">
    <div class="panel__head"><div><h2>Low stock</h2><p><?= (int) $lowStockCount ?> part<?= $lowStockCount === 1 ? '' : 's' ?> at or below the reorder level</p></div>
      <a class="icon-link" href="<?= e(url('views/admin/admin_products.php?stock=low')) ?>" title="Manage stock"><?= icon('arrow-right') ?></a></div>
    <?php if (!$lowStock): ?>
      <p class="empty">All parts are above their reorder level.</p>
    <?php else: ?>
      <ul class="plist plist--compact">
        <?php foreach ($lowStock as $p): $out = (int) $p['stock_qty'] === 0; ?>
          <li>
            <span class="plist__img"><?php view('layout/product_image', ['path' => $p['image_path'], 'alt' => '', 'iconKey' => $p['category_icon']]); ?></span>
            <span class="plist__main"><a href="<?= e(url('views/admin/admin_product_form.php?id=' . $p['id'])) ?>"><?= e($p['name']) ?></a><small><?= e($p['sku']) ?> · reorder at <?= (int) $p['low_stock_threshold'] ?></small></span>
            <span class="pill <?= $out ? 'pill--bad' : 'pill--warn' ?>"><?= (int) $p['stock_qty'] ?> left</span>
          </li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
  </section>
</div>

<?php view('layout/admin_footer'); ?>
