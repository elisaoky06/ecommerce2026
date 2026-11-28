<?php
view('layouts/admin_header', ['title' => $title, 'section' => $section]);

/** SVG sparkline path for a list of numbers (w x h box). */
$spark = function (array $values, int $w = 120, int $h = 36): string {
    $values = array_values($values);
    $n = count($values);
    $max = max($values) ?: 1;
    $pts = [];
    foreach ($values as $i => $v) {
        $pts[] = round($i / max(1, $n - 1) * $w, 1) . ',' . round($h - 2 - ($v / $max) * ($h - 6), 1);
    }
    return 'M' . implode(' L', $pts);
};
$trend = function (?float $pct): string {
    if ($pct === null) {
        return '<span class="trend trend--flat">new</span>';
    }
    $up = $pct >= 0;
    return '<span class="trend ' . ($up ? 'trend--up' : 'trend--down') . '">' . ($up ? '↑ ' : '↓ ') . abs($pct) . '%</span>';
};
$hour = (int) date('G');
$greeting = $hour < 12 ? 'Good morning' : ($hour < 17 ? 'Good afternoon' : 'Good evening');

// Monthly bar chart
$monthMax = max(array_column($monthly, 'sales')) ?: 1;
$lastKey = array_key_last($monthly);

$pipe = [
    ['pending', 'New orders', 'Waiting to be prepared', 'box'],
    ['processing', 'Preparing', 'Being picked and packed', 'layers'],
    ['ready_for_pickup', 'Ready for pickup', 'Waiting for the customer', 'store'],
    ['out_for_delivery', 'Out for delivery', 'With the rider', 'truck'],
];
$activityText = [
    'order'    => fn ($a) => ['list', 'Order ' . $a['ref'] . ' placed', $a['who'] . ' · ' . money($a['amount']), url('admin/order.php?id=' . $a['id'])],
    'booking'  => fn ($a) => ['calendar', 'Booking ' . $a['ref'] . ' ' . str_replace('_', ' ', (string) $a['extra']), $a['who'], url('admin/bookings.php')],
    'message'  => fn ($a) => ['mail', 'New message from ' . $a['who'], mb_strimwidth((string) $a['extra'], 0, 50, '…'), url('admin/messages.php?open=' . $a['id'])],
    'customer' => fn ($a) => ['user', 'New customer', $a['who'], url('admin/customers.php')],
];
$ago = function (string $ts): string {
    $s = time() - strtotime($ts);
    if ($s < 60) return 'just now';
    if ($s < 3600) return floor($s / 60) . ' min ago';
    if ($s < 86400) return floor($s / 3600) . ' h ago';
    if ($s < 7 * 86400) return floor($s / 86400) . ' d ago';
    return date('j M', strtotime($ts));
};
?>

<div class="dash-hello">
  <div>
    <h2 class="dash-hello__title"><?= e($greeting) ?>, <?= e($admin['first_name']) ?></h2>
    <p class="muted">Track orders, stock, bookings and customers, all in one place.</p>
  </div>
  <div class="dash-hello__actions">
    <span class="dash-date"><?= icon('calendar') ?> <?= e(date('l j F Y')) ?></span>
    <a class="btn btn--dark btn--sm" href="<?= e(url('admin/product-form.php')) ?>"><?= icon('box') ?> Add product</a>
  </div>
</div>

<!-- KPI cards -->
<div class="kpis">
  <a class="kpi2 kpi2--dark" href="<?= e(url('admin/orders.php')) ?>">
    <div class="kpi2__head"><span class="kpi2__icon"><?= icon('tag') ?></span><span>Sales · 30 days</span><span class="kpi2__go">↗</span></div>
    <strong class="kpi2__value"><?= e(money($kpi['sales'])) ?></strong>
    <div class="kpi2__foot"><?= $trend($kpi['sales_change']) ?><span>vs previous 30 days</span>
      <svg class="kpi2__spark" viewBox="0 0 120 36" preserveAspectRatio="none" aria-hidden="true"><path d="<?= $spark($daily) ?>"/></svg></div>
  </a>
  <a class="kpi2" href="<?= e(url('admin/orders.php')) ?>">
    <div class="kpi2__head"><span class="kpi2__icon"><?= icon('list') ?></span><span>Orders · 30 days</span><span class="kpi2__go">↗</span></div>
    <strong class="kpi2__value"><?= number_format($kpi['orders']) ?></strong>
    <div class="kpi2__foot"><?= $trend($kpi['orders_change']) ?><span>vs previous 30 days</span></div>
  </a>
  <a class="kpi2" href="<?= e(url('admin/bookings.php')) ?>">
    <div class="kpi2__head"><span class="kpi2__icon"><?= icon('calendar') ?></span><span>Bookings this week</span><span class="kpi2__go">↗</span></div>
    <strong class="kpi2__value"><?= number_format($kpi['bookings_week']) ?></strong>
    <div class="kpi2__foot"><span class="trend trend--flat"><?= (int) $kpi['bookings_today'] ?> today</span><span>in the workshop</span></div>
  </a>
  <a class="kpi2" href="<?= e(url('admin/customers.php')) ?>">
    <div class="kpi2__head"><span class="kpi2__icon"><?= icon('users') ?></span><span>Customers</span><span class="kpi2__go">↗</span></div>
    <strong class="kpi2__value"><?= number_format($kpi['customers']) ?></strong>
    <div class="kpi2__foot"><span class="trend trend--up">+<?= (int) $kpi['new_customers'] ?></span><span>new in 30 days</span></div>
  </a>
</div>

<div class="dash-grid">
  <!-- Sales overview chart -->
  <section class="card dash-chart">
    <div class="card__head">
      <div><h3>Sales overview</h3><p class="muted small">Order value per month (cancelled orders excluded)</p></div>
      <span class="chip-static">Last 8 months</span>
    </div>
    <div class="bars" role="img" aria-label="Monthly sales chart">
      <?php foreach ($monthly as $ym => $m): $h = max(4, round($m['sales'] / $monthMax * 100)); $isLast = $ym === $lastKey; ?>
        <div class="bars__col <?= $isLast ? 'is-current' : '' ?>">
          <span class="bars__tip"><?= e(date('F Y', strtotime($ym . '-01'))) ?><strong><?= e(money($m['sales'])) ?></strong><small><?= (int) $m['orders'] ?> order<?= $m['orders'] === 1 ? '' : 's' ?></small></span>
          <span class="bars__bar" style="height: <?= $h ?>%"></span>
          <span class="bars__label"><?= e(date('M', strtotime($ym . '-01'))) ?></span>
        </div>
      <?php endforeach; ?>
    </div>
  </section>

  <!-- Order pipeline -->
  <section class="card dash-pipe">
    <div class="card__head"><h3>Order pipeline</h3><a class="link-arrow" href="<?= e(url('admin/orders.php')) ?>">View all <?= icon('arrow-right') ?></a></div>
    <div class="pipe">
      <?php foreach ($pipe as $i => [$st, $label, $sub, $ico]): ?>
        <a class="pipe__item <?= $i === 0 ? 'is-hot' : '' ?>" href="<?= e(query_url('admin/orders.php', ['status' => $st])) ?>">
          <span class="pipe__icon"><?= icon($ico) ?></span>
          <span class="pipe__label"><?= e($label) ?></span>
          <strong><?= (int) $pipeline[$st] ?></strong>
          <small><?= e($sub) ?></small>
        </a>
      <?php endforeach; ?>
    </div>
  </section>

  <!-- Inventory watch -->
  <section class="card dash-wide">
    <div class="card__head"><div><h3>Inventory watch</h3><p class="muted small"><?= (int) $kpi['low_stock'] ?> part<?= $kpi['low_stock'] === 1 ? '' : 's' ?> at or below the reorder level</p></div><a class="link-arrow" href="<?= e(url('admin/products.php?stock=low')) ?>">Manage stock <?= icon('arrow-right') ?></a></div>
    <?php if (!$lowStock): ?>
      <p class="muted">All parts are above their reorder level.</p>
    <?php else: ?>
      <div class="inv">
        <?php foreach ($lowStock as $p): $out = (int) $p['stock_qty'] === 0; ?>
          <article class="inv__card">
            <span class="inv__img"><?php view('partials/product-image', ['path' => $p['image_path'], 'alt' => '', 'iconKey' => $p['category_icon']]); ?></span>
            <div class="inv__body">
              <strong><?= e($p['name']) ?></strong>
              <span class="muted small"><?= e($p['sku']) ?></span>
              <div class="inv__nums">
                <span><small>Stock left</small><b class="<?= $out ? 'is-out' : 'is-low' ?>"><?= (int) $p['stock_qty'] ?></b></span>
                <span><small>Reorder at</small><b><?= (int) $p['low_stock_threshold'] ?></b></span>
              </div>
              <a class="btn btn--light btn--xs btn--block" href="<?= e(url('admin/product-form.php?id=' . $p['id'])) ?>">Review</a>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </section>

  <!-- Recent orders -->
  <section class="card dash-orders">
    <div class="card__head"><h3>Recent orders</h3><a class="link-arrow" href="<?= e(url('admin/orders.php')) ?>">View all <?= icon('arrow-right') ?></a></div>
    <nav class="tabs-sm" aria-label="Filter recent orders">
      <a href="<?= e(url('admin/')) ?>" class="<?= $ostatus === '' ? 'is-active' : '' ?>">All</a>
      <?php foreach (['pending' => 'New', 'processing' => 'Preparing', 'completed' => 'Completed', 'cancelled' => 'Cancelled'] as $st => $lbl): ?>
        <a href="<?= e(url('admin/?ostatus=' . $st)) ?>" class="<?= $ostatus === $st ? 'is-active' : '' ?>"><?= e($lbl) ?> <em><?= (int) $pipeline[$st] ?></em></a>
      <?php endforeach; ?>
    </nav>
    <?php if (!$recentOrders): ?>
      <p class="muted">No orders here yet.</p>
    <?php else: ?>
      <div class="table-wrap">
        <table class="table">
          <thead><tr><th>Order</th><th>Customer</th><th>Date</th><th class="num">Total</th><th>Status</th></tr></thead>
          <tbody>
          <?php foreach ($recentOrders as $o): ?>
            <tr>
              <td><a class="cell-link" href="<?= e(url('admin/order.php?id=' . $o['id'])) ?>"><?= e($o['order_number']) ?></a></td>
              <td><span class="who"><span class="avatar avatar--sm"><?= e(strtoupper(mb_substr($o['contact_name'], 0, 1))) ?></span><?= e($o['contact_name']) ?></span></td>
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

  <!-- Recent activity -->
  <section class="card dash-activity">
    <div class="card__head"><h3>Recent activity</h3></div>
    <?php if (!$activity): ?>
      <p class="muted">Nothing yet.</p>
    <?php else: ?>
      <ul class="feed">
        <?php foreach ($activity as $a): [$ico, $line, $sub, $href] = $activityText[$a['kind']]($a); ?>
          <li><a href="<?= e($href) ?>"><span class="feed__icon"><?= icon($ico) ?></span><span class="feed__text"><strong><?= e($line) ?></strong><small><?= e($sub) ?></small></span><time><?= e($ago($a['at'])) ?></time></a></li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
  </section>

  <!-- Upcoming bookings -->
  <section class="card dash-wide">
    <div class="card__head"><h3>Upcoming service bookings</h3><a class="link-arrow" href="<?= e(url('admin/bookings.php')) ?>">Open schedule <?= icon('arrow-right') ?></a></div>
    <?php if (!$upcoming): ?>
      <p class="muted">No upcoming bookings.</p>
    <?php else: ?>
      <div class="up">
        <?php foreach ($upcoming as $b): ?>
          <a class="up__item" href="<?= e(url('admin/bookings.php?date=' . $b['booking_date'] . '&booking=' . $b['id'] . '#b' . $b['id'])) ?>">
            <span class="up__date"><small><?= e(format_date($b['booking_date'], 'D')) ?></small><strong><?= e(format_date($b['booking_date'], 'j')) ?></strong><small><?= e(format_date($b['booking_date'], 'M')) ?></small></span>
            <span class="up__body"><strong><?= e($b['service_name']) ?></strong><small><?= e(date('g:i a', strtotime($b['time_slot']))) ?> · <?= e($b['customer']) ?></small><small><?= e($b['vehicle_label']) ?></small></span>
            <?= status_badge($b['status']) ?>
          </a>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </section>
</div>

<?php view('layouts/admin_footer'); ?>
