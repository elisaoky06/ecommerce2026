<?php
/*
 * AI Declaration
 * AI Usage: 30%
 * Reason: I understood the core concepts from the labs. AI was used to
 * help implement them correctly and efficiently.
 */
/**
 * Sales report: totals, trend, and breakdowns by product, category, region,
 * pickup/delivery and payment for a chosen period.
 */
require_once __DIR__ . '/../../settings/core.php';
Auth::requireAdmin();

$stats  = new AdminStats();
$period = AdminStats::period($_GET, '30d');
[$from, $to, $pFrom, $pTo] = [$period['from'], $period['to'], $period['prev_from'], $period['prev_to']];

$change = fn (float $now, float $before): ?float => $before > 0 ? round(($now - $before) / $before * 100, 1) : null;
$now  = $stats->summary($from, $to);
$prev = $stats->summary($pFrom, $pTo);

// Data for the page below.
extract([
    'title'      => 'Sales',
    'section'    => 'sales',
    'period'     => $period,
    'now'        => $now,
    'deltas'     => [
        'sales'  => $change($now['sales'], $prev['sales']),
        'orders' => $change((float) $now['orders'], (float) $prev['orders']),
        'avg'    => $change($now['avg'], $prev['avg']),
        'items'  => $change((float) $now['items'], (float) $prev['items']),
    ],
    'series'     => $stats->salesSeries($from, $to),
    'prevSeries' => $stats->salesSeries($pFrom, $pTo),
    'categories' => $stats->salesByCategory($from, $to),
    'products'   => $stats->topProducts($from, $to, 15),
    'regions'    => $stats->salesByRegion($from, $to),
    'fulfilment' => $stats->splitBy('fulfilment', $from, $to),
    'payment'    => $stats->splitBy('payment_status', $from, $to),
    'orders'     => $stats->ordersBetween($from, $to, 25),
]);

view('layout/admin_header', ['title' => $title, 'section' => $section]);

$trend = function (?float $pct): string {
    if ($pct === null) {
        return '<span class="delta delta--flat" title="No data for the previous period">new</span>';
    }
    $up = $pct >= 0;
    return '<span class="delta ' . ($up ? 'delta--up' : 'delta--down') . '" title="vs previous period">'
        . icon($up ? 'trend-up' : 'trend-down') . abs($pct) . '%</span>';
};
$share = fn (float $part, float $whole): string => $whole > 0 ? round($part / $whole * 100) . '%' : '0%';
$catMax = $categories ? max(array_map(fn ($c) => (float) $c['sales'], $categories)) : 1;
$regMax = $regions ? max(array_map(fn ($r) => (float) $r['sales'], $regions)) : 1;
$productTotal = array_sum(array_map(fn ($p) => (float) $p['revenue'], $products));
$itemsTotal = array_sum(array_map(fn ($c) => (float) $c['sales'], $categories));

/** Two-part split bar (e.g. pickup vs delivery), labelled on both sides so colour is not the only cue. */
$split = function (array $parts, array $names) use ($share): string {
    $total = array_sum(array_column($parts, 'orders'));
    if (!$total) return '<p class="empty">No orders in this period.</p>';
    $html = '<div class="split">';
    $i = 0;
    foreach ($parts as $k => $p) {
        if (!$p['orders']) { $i++; continue; }
        $html .= '<span class="split__seg split__seg--' . $i . '" style="flex: ' . $p['orders'] . '" title="' . e($names[$k] . ': ' . $p['orders'] . ' orders, ' . money($p['sales'])) . '"></span>';
        $i++;
    }
    $html .= '</div><ul class="split__legend">';
    $i = 0;
    foreach ($parts as $k => $p) {
        $html .= '<li><i class="split__key split__seg--' . $i . '"></i><span>' . e($names[$k]) . '</span><strong>' . (int) $p['orders'] . '</strong><small>'
            . e(money($p['sales'])) . ' · ' . $share((float) $p['orders'], (float) $total) . '</small></li>';
        $i++;
    }
    return $html . '</ul>';
};
?>

<div class="pg-head">
  <div>
    <h1 class="pg-head__title">Sales</h1>
    <p class="pg-head__sub"><?= e(format_date($period['from'], 'j M Y')) ?> – <?= e(format_date($period['to'], 'j M Y')) ?> · compared with the <?= (int) $period['days'] ?> days before</p>
  </div>
  <div class="pg-head__tools">
    <?php view('layout/admin_period', ['period' => $period, 'action' => 'views/admin/admin_sales.php', 'custom' => true]); ?>
  </div>
</div>

<div class="sales">
  <div class="sales__kpis">
    <div class="stat stat--static"><span class="stat__label">Sales</span><span class="stat__value"><strong><?= e(money($now['sales'])) ?></strong><?= $trend($deltas['sales']) ?></span><small>Value of orders, not counting cancelled ones</small></div>
    <div class="stat stat--static"><span class="stat__label">Orders</span><span class="stat__value"><strong><?= number_format($now['orders']) ?></strong><?= $trend($deltas['orders']) ?></span><small><?= (int) $now['cancelled'] ?> cancelled</small></div>
    <div class="stat stat--static"><span class="stat__label">Average order</span><span class="stat__value"><strong><?= e(money($now['avg'])) ?></strong><?= $trend($deltas['avg']) ?></span><small>Sales ÷ orders</small></div>
    <div class="stat stat--static"><span class="stat__label">Items sold</span><span class="stat__value"><strong><?= number_format($now['items']) ?></strong><?= $trend($deltas['items']) ?></span><small>Units across all orders</small></div>
    <div class="stat stat--static"><span class="stat__label">Paid</span><span class="stat__value"><strong><?= e(money($now['paid'])) ?></strong></span><small><?= e($share($now['paid'], $now['sales'])) ?> of sales · <?= e(money(max(0, $now['sales'] - $now['paid']))) ?> unpaid</small></div>
    <div class="stat stat--static"><span class="stat__label">Delivery fees</span><span class="stat__value"><strong><?= e(money($now['delivery_fees'])) ?></strong></span><small>Included in sales</small></div>
  </div>

  <section class="panel sales__chart">
    <div class="panel__head"><div><h2>Sales over time</h2><p>Per <?= e($series['unit']) ?>. Hover the chart for details.</p></div></div>
    <?php view('layout/line_chart', ['series' => $series, 'prev' => $prevSeries, 'label' => 'Sales per ' . $series['unit'],
        'currentName' => 'This period', 'prevName' => 'Period before']); ?>
    <details class="sales__table-toggle">
      <summary>Show as a table</summary>
      <div class="table-wrap">
        <table class="table table--clean">
          <thead><tr><th><?= e(ucfirst($series['unit'])) ?></th><th class="num">Orders</th><th class="num">Sales</th><th class="num">Period before</th></tr></thead>
          <tbody>
          <?php foreach ($series['values'] as $i => $v): ?>
            <tr><td><?= e($series['tips'][$i]) ?></td><td class="num"><?= (int) $series['orders'][$i] ?></td><td class="num"><?= e(money($v)) ?></td><td class="num"><?= e(money($prevSeries['values'][$i] ?? 0)) ?></td></tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </details>
  </section>

  <section class="panel">
    <div class="panel__head"><div><h2>Sales by category</h2><p>Value of items sold (delivery fees not included)</p></div></div>
    <?php if (!$categories): ?>
      <p class="empty">No items sold in this period.</p>
    <?php else: ?>
      <ul class="hbars">
        <?php foreach ($categories as $c): ?>
          <li title="<?= e($c['label'] . ': ' . money($c['sales']) . ', ' . $c['qty'] . ' items') ?>">
            <span class="hbars__label"><?= e($c['label']) ?></span>
            <span class="hbars__value"><?= e(money($c['sales'])) ?> <small><?= e($share((float) $c['sales'], $itemsTotal)) ?></small></span>
            <span class="hbars__track"><span class="hbars__bar" style="width: <?= max(3, round($c['sales'] / $catMax * 100)) ?>%"></span></span>
          </li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
  </section>

  <section class="panel">
    <div class="panel__head"><div><h2>How orders were fulfilled</h2><p>Number of orders</p></div></div>
    <?= $split($fulfilment, ['pickup' => 'In-store pickup', 'delivery' => 'Delivery']) ?>
    <h3 class="panel__sub">Payment</h3>
    <?= $split($payment, ['paid' => 'Paid', 'unpaid' => 'Not paid yet', 'failed' => 'Payment failed', 'refunded' => 'Refunded']) ?>
  </section>

  <section class="panel sales__wide" id="products">
    <div class="panel__head"><div><h2>Products sold</h2><p>Best sellers by sales value</p></div></div>
    <?php if (!$products): ?>
      <p class="empty">No products sold in this period.</p>
    <?php else: ?>
      <div class="table-wrap">
        <table class="table table--clean">
          <thead><tr><th>#</th><th>Product</th><th class="num">Units</th><th class="num">Orders</th><th class="num">Sales</th><th class="num">Share</th><th>Stock</th></tr></thead>
          <tbody>
          <?php foreach ($products as $i => $p): ?>
            <tr>
              <td class="muted"><?= $i + 1 ?></td>
              <td>
                <span class="prod-cell">
                  <span class="plist__img"><?php view('layout/product_image', ['path' => $p['image_path'], 'alt' => '', 'iconKey' => $p['category_icon']]); ?></span>
                  <span><?php if ($p['product_id']): ?><a class="cell-link" href="<?= e(url('views/admin/admin_product_form.php?id=' . $p['product_id'])) ?>"><?= e($p['name']) ?></a><?php else: ?><?= e($p['name']) ?><?php endif; ?><small><?= e($p['sku']) ?></small></span>
                </span>
              </td>
              <td class="num"><?= (int) $p['qty'] ?></td>
              <td class="num"><?= (int) $p['orders'] ?></td>
              <td class="num"><?= e(money($p['revenue'])) ?></td>
              <td class="num"><?= e($share((float) $p['revenue'], $productTotal)) ?></td>
              <td><?= $p['stock_qty'] === null ? '<span class="pill">Removed</span>' : ((int) $p['stock_qty'] === 0 ? '<span class="pill pill--bad">Out</span>'
                  : ((int) $p['stock_qty'] <= (int) $p['low_stock_threshold'] ? '<span class="pill pill--warn">' . (int) $p['stock_qty'] . ' left</span>' : '<span class="pill pill--dot">' . (int) $p['stock_qty'] . ' in stock</span>')) ?></td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </section>

  <section class="panel" id="regions">
    <div class="panel__head"><div><h2>Sales by region</h2><p>Delivery region, or pickup at the shop</p></div></div>
    <?php if (!$regions): ?>
      <p class="empty">No orders in this period.</p>
    <?php else: ?>
      <ul class="hbars">
        <?php foreach ($regions as $r): ?>
          <li title="<?= e($r['label'] . ': ' . $r['orders'] . ' orders, ' . money($r['sales'])) ?>">
            <span class="hbars__label"><?= e($r['label']) ?></span>
            <span class="hbars__value"><?= e(money($r['sales'])) ?> <small><?= (int) $r['orders'] ?> order<?= (int) $r['orders'] === 1 ? '' : 's' ?></small></span>
            <span class="hbars__track"><span class="hbars__bar" style="width: <?= max(3, round($r['sales'] / $regMax * 100)) ?>%"></span></span>
          </li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
  </section>

  <section class="panel">
    <div class="panel__head"><div><h2>Orders in this period</h2><p>Newest first<?= count($orders) >= 25 ? ', latest 25' : '' ?></p></div>
      <a class="pill-btn pill-btn--light" href="<?= e(url('views/admin/admin_orders.php')) ?>">All orders</a></div>
    <?php if (!$orders): ?>
      <p class="empty">No orders in this period.</p>
    <?php else: ?>
      <div class="table-wrap">
        <table class="table table--clean">
          <thead><tr><th>Order</th><th>Customer</th><th>Date</th><th class="num">Items</th><th class="num">Total</th><th>Payment</th><th>Status</th></tr></thead>
          <tbody>
          <?php foreach ($orders as $o): ?>
            <tr class="<?= $o['status'] === 'cancelled' ? 'is-muted' : '' ?>">
              <td><a class="cell-link" href="<?= e(url('views/admin/admin_order.php?id=' . $o['id'])) ?>"><?= e($o['order_number']) ?></a></td>
              <td><?= e($o['contact_name']) ?><small class="cell-sub"><?= $o['fulfilment'] === 'delivery' ? 'Delivery' : 'Pickup' ?></small></td>
              <td><?= e(format_date($o['created_at'], 'j M, g:i a')) ?></td>
              <td class="num"><?= (int) $o['items'] ?></td>
              <td class="num"><?= e(money($o['total'])) ?></td>
              <td><?= status_badge($o['payment_status']) ?></td>
              <td><?= status_badge($o['status']) ?></td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </section>
</div>

<?php view('layout/admin_footer'); ?>
