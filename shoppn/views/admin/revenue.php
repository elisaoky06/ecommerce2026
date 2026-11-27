<?php
require_once __DIR__ . "/../../core/core.php";
require_admin();
require_once __DIR__ . "/../../controllers/StockController.php";

$ctl = new StockController();

// Period: preset ranges or custom from/to (Y-m-d, inclusive).
$presets = ['all' => 'All time', '30' => 'Last 30 days', '90' => 'Last 90 days', '365' => 'Last 12 months', 'custom' => 'Custom'];
$range   = $_GET['range'] ?? 'all';
if (!isset($presets[$range])) $range = 'all';

$validDate = function ($d) { return is_string($d) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $d) && strtotime($d) ? $d : null; };
$from = $to = null;
if ($range === 'custom') {
    $from = $validDate($_GET['from'] ?? '');
    $to   = $validDate($_GET['to'] ?? '');
    if ($from && $to && $from > $to) [$from, $to] = [$to, $from];
} elseif ($range !== 'all') {
    $from = date('Y-m-d', strtotime('-' . ((int)$range - 1) . ' days'));
    $to   = date('Y-m-d');
}

$summary   = $ctl->getRevenueSummary($from, $to);
$monthly   = $ctl->getMonthlyRevenue($from, $to);
$top       = $ctl->getRevenueByProduct($from, $to, 10);
$inventory = $ctl->getInventoryValue();

// This month vs last month (independent of the period filter).
$thisMonth = $ctl->getRevenueSummary(date('Y-m-01'), date('Y-m-d'))['revenue'];
$lastMonth = $ctl->getRevenueSummary(date('Y-m-01', strtotime('first day of last month')), date('Y-m-t', strtotime('last day of last month')))['revenue'];
$change    = $lastMonth > 0 ? ($thisMonth - $lastMonth) / $lastMonth * 100 : null;

$maxMonth = 0;
foreach ($monthly as $m) $maxMonth = max($maxMonth, (float)$m['revenue']);

$money = function ($v) { return 'GH₵ ' . number_format((float)$v, 2); };
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="stylesheet" href="../../css/style.css">
    <title>Revenue</title>
    <style>
    .rev-filter { display: flex; flex-wrap: wrap; gap: 16px; align-items: flex-end; margin: 0 0 36px; }
    .rev-filter label { display: block; font-size: 11px; letter-spacing: 0.18em; text-transform: uppercase; color: var(--muted); margin-bottom: 4px; }
    .rev-filter select, .rev-filter input { min-width: 160px; }
    .rev-filter .custom { display: none; gap: 16px; }
    .rev-filter.is-custom .custom { display: flex; }

    .stat-row { display: grid; grid-template-columns: repeat(auto-fit, minmax(190px, 1fr)); gap: 16px; margin: 0 0 48px; }
    .stat { background: #fff; padding: 20px 22px; border: 1px solid var(--line); }
    .stat small { display: block; font-size: 11px; letter-spacing: 0.18em; text-transform: uppercase; color: var(--muted); }
    .stat strong { display: block; margin-top: 6px; font-family: 'Cormorant Garamond', serif; font-size: 34px; font-weight: 400; line-height: 1.15; }
    .stat span { display: block; margin-top: 4px; font-size: 12px; color: var(--muted); }

    h3 { font-family: 'Cormorant Garamond', serif; font-weight: 400; font-size: 28px; margin: 0 0 16px; }
    .panel { background: #fff; border: 1px solid var(--line); padding: 24px; margin: 0 0 48px; }

    /* Monthly revenue bars: one series, one hue, recessive baseline */
    .chart { position: relative; display: flex; align-items: flex-end; gap: 2px; height: 240px; padding-top: 12px; border-bottom: 1px solid var(--line); overflow-x: auto; }
    .bar-col { flex: 1 0 28px; max-width: 64px; height: 100%; display: flex; align-items: flex-end; cursor: default; }
    .bar { width: 100%; min-height: 2px; background: var(--ink); border-radius: 4px 4px 0 0; transition: background 0.15s; }
    .bar-col:hover .bar, .bar-col:focus .bar { background: var(--gold); }
    .axis { display: flex; gap: 2px; margin-top: 8px; overflow: hidden; }
    .axis span { flex: 1 0 28px; max-width: 64px; font-size: 10px; letter-spacing: 0.08em; text-transform: uppercase; color: var(--muted); text-align: center; white-space: nowrap; }
    .chart-max { font-size: 11px; color: var(--muted); margin: 0 0 4px; }
    #tip { position: fixed; z-index: 90; pointer-events: none; display: none; background: var(--ink); color: #fff; padding: 8px 12px; font-size: 12px; line-height: 1.5; }

    .rev-table td:first-child { font-family: inherit; font-size: inherit; }
    .rev-table td, .rev-table th { padding: 12px 8px; }
    .rev-table th:nth-child(n+2), .rev-table td:nth-child(n+2) { text-align: right; }
    details summary { cursor: pointer; font-size: 12px; letter-spacing: 0.18em; text-transform: uppercase; margin-top: 20px; }
    .note { font-size: 12px; color: var(--muted); margin-top: 12px; }
    </style>
</head>
<body>
<div class="admin-wrap">
<?php include __DIR__ . '/../layout/sidebar.php'; ?>
<main class="admin-main">

    <h2>Revenue</h2>

    <form class="rev-filter <?= $range === 'custom' ? 'is-custom' : ''; ?>" method="get" id="revFilter">
        <div>
            <label for="range">Period</label>
            <select name="range" id="range">
                <?php foreach ($presets as $k => $label): ?>
                    <option value="<?= $k; ?>" <?= $range === (string)$k ? 'selected' : ''; ?>><?= $label; ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="custom">
            <div><label for="from">From</label><input type="date" id="from" name="from" value="<?= htmlspecialchars($from ?? ''); ?>"></div>
            <div><label for="to">To</label><input type="date" id="to" name="to" value="<?= htmlspecialchars($to ?? ''); ?>"></div>
        </div>
        <button type="submit">Apply</button>
    </form>

    <div class="stat-row">
        <div class="stat"><small>Revenue</small><strong><?= $money($summary['revenue']); ?></strong><span><?= htmlspecialchars($presets[$range]); ?></span></div>
        <div class="stat"><small>Paid orders</small><strong><?= $summary['orders']; ?></strong><span><?= $summary['units']; ?> units sold</span></div>
        <div class="stat"><small>Average order</small><strong><?= $money($summary['average']); ?></strong></div>
        <div class="stat"><small>This month</small><strong><?= $money($thisMonth); ?></strong>
            <span><?= $change === null ? 'No sales last month' : (($change >= 0 ? '▲ ' : '▼ ') . number_format(abs($change), 1) . '% vs last month'); ?></span></div>
        <div class="stat"><small>Stock value</small><strong><?= $money($inventory); ?></strong><span>Units in stock &times; price</span></div>
    </div>

    <h3>Revenue by month</h3>
    <div class="panel">
        <?php if (!$monthly): ?>
            <p>No paid orders in this period.</p>
        <?php else: ?>
            <p class="chart-max">Highest month: <?= $money($maxMonth); ?></p>
            <div class="chart" role="img" aria-label="Revenue by month bar chart">
                <?php foreach ($monthly as $m):
                    $h = $maxMonth > 0 ? max(1, round((float)$m['revenue'] / $maxMonth * 100)) : 0;
                    $label = date('M Y', strtotime($m['ym'] . '-01'));
                ?>
                    <div class="bar-col" tabindex="0"
                         data-tip="<?= htmlspecialchars($label . '|' . $money($m['revenue']) . '|' . (int)$m['orders'] . ' order' . ((int)$m['orders'] === 1 ? '' : 's')); ?>">
                        <div class="bar" style="height: <?= $h; ?>%;"></div>
                    </div>
                <?php endforeach; ?>
            </div>
            <div class="axis">
                <?php foreach ($monthly as $m): ?>
                    <span><?= date('M y', strtotime($m['ym'] . '-01')); ?></span>
                <?php endforeach; ?>
            </div>

            <details>
                <summary>Show as table</summary>
                <table class="rev-table">
                    <tr><th>Month</th><th>Orders</th><th>Revenue</th></tr>
                    <?php foreach (array_reverse($monthly) as $m): ?>
                        <tr>
                            <td><?= date('F Y', strtotime($m['ym'] . '-01')); ?></td>
                            <td><?= (int)$m['orders']; ?></td>
                            <td><?= $money($m['revenue']); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </table>
            </details>
        <?php endif; ?>
    </div>

    <h3>Top products</h3>
    <div class="panel">
        <?php if (!$top): ?>
            <p>No products sold in this period.</p>
        <?php else: ?>
            <table class="rev-table">
                <tr><th>Product</th><th>Units sold</th><th>Revenue</th></tr>
                <?php foreach ($top as $t): ?>
                    <tr>
                        <td><?= htmlspecialchars($t['product_title']); ?></td>
                        <td><?= (int)$t['units']; ?></td>
                        <td><?= $money($t['revenue']); ?></td>
                    </tr>
                <?php endforeach; ?>
            </table>
            <p class="note">Product revenue uses each item's current price. Totals above use the amounts actually paid.</p>
        <?php endif; ?>
    </div>

</main>
</div>

<div id="tip"></div>
<script>
document.getElementById('range').addEventListener('change', function () {
    var f = document.getElementById('revFilter');
    f.classList.toggle('is-custom', this.value === 'custom');
    if (this.value !== 'custom') f.submit();
});

var tip = document.getElementById('tip');
function showTip(el, x, y) {
    var p = el.dataset.tip.split('|');
    tip.innerHTML = '';
    p.forEach(function (line, i) {
        var d = document.createElement('div');
        d.textContent = line;
        if (i === 1) d.style.fontWeight = '600';
        tip.appendChild(d);
    });
    tip.style.display = 'block';
    var w = tip.offsetWidth;
    tip.style.left = Math.min(x + 12, window.innerWidth - w - 8) + 'px';
    tip.style.top = (y - tip.offsetHeight - 12) + 'px';
}
document.querySelectorAll('.bar-col').forEach(function (el) {
    el.addEventListener('mousemove', function (e) { showTip(el, e.clientX, e.clientY); });
    el.addEventListener('mouseleave', function () { tip.style.display = 'none'; });
    el.addEventListener('focus', function () { var r = el.getBoundingClientRect(); showTip(el, r.left, r.top); });
    el.addEventListener('blur', function () { tip.style.display = 'none'; });
});
</script>
</body>
</html>
