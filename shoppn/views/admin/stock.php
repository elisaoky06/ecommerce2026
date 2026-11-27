<?php
require_once __DIR__ . "/../../core/core.php";
require_admin();
require_once __DIR__ . "/../../controllers/StockController.php";

$all    = (new StockController())->getStockList();
$filter = $_GET['filter'] ?? 'all';
if (!in_array($filter, ['all', 'out', 'low', 'in'], true)) $filter = 'all';

$counts = ['all' => count($all), 'out' => 0, 'low' => 0, 'in' => 0];
$waitingTotal = 0;
foreach ($all as $p) {
    $counts[StockController::status($p['product_qty'], $p['stock_threshold'])]++;
    $waitingTotal += (int)$p['waiting'];
}
$rows = $filter === 'all' ? $all : array_filter($all, function ($p) use ($filter) {
    return StockController::status($p['product_qty'], $p['stock_threshold']) === $filter;
});
$labels = ['out' => 'Out of stock', 'low' => 'Running low', 'in' => 'In stock'];
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="stylesheet" href="../../css/style.css">
    <title>Manage Stock</title>
    <style>
    .stat-row { display: grid; grid-template-columns: repeat(auto-fit, minmax(170px, 1fr)); gap: 16px; margin: 0 0 40px; }
    .stat { background: #fff; padding: 20px 22px; border: 1px solid var(--line); }
    .stat small { display: block; font-size: 11px; letter-spacing: 0.18em; text-transform: uppercase; color: var(--muted); }
    .stat strong { display: block; margin-top: 6px; font-family: 'Cormorant Garamond', serif; font-size: 38px; font-weight: 400; line-height: 1.1; }
    .stat.out strong { color: var(--err); }
    .stat.low strong { color: var(--gold); }

    .stock-tabs { display: flex; flex-wrap: wrap; gap: 24px; margin: 0 0 24px; font-size: 12px; letter-spacing: 0.18em; text-transform: uppercase; }
    .stock-tabs a { color: var(--muted); text-decoration: none; padding-bottom: 6px; border-bottom: 1px solid transparent; }
    .stock-tabs a.on, .stock-tabs a:hover { color: var(--ink); border-bottom-color: var(--ink); }

    .stock-table td { vertical-align: middle; }
    .stock-table td:first-child { font-family: inherit; font-size: inherit; }
    .stock-prod { display: flex; align-items: center; gap: 14px; }
    .stock-prod img { width: 56px; height: 56px; object-fit: cover; background: #fff; }
    .stock-prod .t { font-family: 'Cormorant Garamond', serif; font-size: 22px; line-height: 1.2; }
    .stock-prod small { display: block; font-size: 11px; letter-spacing: 0.12em; text-transform: uppercase; color: var(--muted); }
    .stock-table input[type="number"] { width: 84px; padding: 6px 4px; }
    .stock-table td button { margin: 0; }
    .hint { display: block; font-size: 11px; color: var(--muted); margin-top: 4px; white-space: nowrap; }

    .badge { display: inline-block; padding: 4px 10px; font-size: 10px; letter-spacing: 0.16em; text-transform: uppercase; white-space: nowrap; }
    .badge.out { background: var(--err); color: #fff; }
    .badge.low { background: var(--gold); color: #fff; }
    .badge.in  { background: var(--ok); color: #fff; }
    .waiting { display: block; margin-top: 6px; font-size: 11px; color: var(--muted); }
    .intro { max-width: 720px; color: var(--muted); font-size: 14px; margin: -8px 0 32px; }
    </style>
</head>
<body>
<div class="admin-wrap">
<?php include __DIR__ . '/../layout/sidebar.php'; ?>
<main class="admin-main">

    <h2>Manage Stock</h2>
    <p class="intro">
        Set how many units you have and the number at which each item is tagged <strong>Out of stock</strong>.
        Customers can buy down to that number. When an out-of-stock item is restocked, everyone who asked
        to be notified gets an email automatically.
    </p>

    <?php if (!empty($_SESSION['success'])): ?>
        <p style="color:green;"><?= htmlspecialchars($_SESSION['success']); ?></p>
        <?php unset($_SESSION['success']); ?>
    <?php endif; ?>
    <?php if (!empty($_SESSION['error'])): ?>
        <p style="color:red;"><?= htmlspecialchars($_SESSION['error']); ?></p>
        <?php unset($_SESSION['error']); ?>
    <?php endif; ?>

    <div class="stat-row">
        <div class="stat"><small>Products</small><strong><?= $counts['all']; ?></strong></div>
        <div class="stat out"><small>Out of stock</small><strong><?= $counts['out']; ?></strong></div>
        <div class="stat low"><small>Running low</small><strong><?= $counts['low']; ?></strong></div>
        <div class="stat"><small>Waiting for restock</small><strong><?= $waitingTotal; ?></strong></div>
    </div>

    <nav class="stock-tabs">
        <?php foreach (['all' => 'All'] + $labels as $key => $label): ?>
            <a href="?filter=<?= $key; ?>" class="<?= $filter === $key ? 'on' : ''; ?>"><?= $label; ?> (<?= $counts[$key]; ?>)</a>
        <?php endforeach; ?>
    </nav>

    <?php if (!$rows): ?>
        <p>No products here.</p>
    <?php else: ?>
        <table class="stock-table">
            <tr>
                <th>Product</th><th>Status</th><th>In stock</th><th>Restock (+)</th><th>Out of stock at</th><th></th>
            </tr>
            <?php foreach ($rows as $p):
                $pid    = (int)$p['product_id'];
                $status = StockController::status($p['product_qty'], $p['stock_threshold']);
                $form   = 'stock-' . $pid;
            ?>
                <tr>
                    <td>
                        <div class="stock-prod">
                            <img src="../../images/products/<?= htmlspecialchars(basename($p['product_image'])); ?>" alt="">
                            <div>
                                <span class="t"><?= htmlspecialchars($p['product_title']); ?></span>
                                <small><?= htmlspecialchars($p['brand_name']); ?> &middot; <?= htmlspecialchars($p['cat_name']); ?></small>
                            </div>
                        </div>
                    </td>
                    <td>
                        <span class="badge <?= $status; ?>"><?= $labels[$status]; ?></span>
                        <span class="waiting"><?= StockController::available($p['product_qty'], $p['stock_threshold']); ?> available to buy</span>
                        <?php if ((int)$p['waiting'] > 0): ?>
                            <span class="waiting"><?= (int)$p['waiting']; ?> waiting for email</span>
                        <?php endif; ?>
                    </td>
                    <td><input form="<?= $form; ?>" type="number" name="product_qty" min="0" step="1" required value="<?= (int)$p['product_qty']; ?>"></td>
                    <td><input form="<?= $form; ?>" type="number" name="restock_add" min="0" step="1" placeholder="0"></td>
                    <td>
                        <input form="<?= $form; ?>" type="number" name="stock_threshold" min="0" step="1" required value="<?= (int)$p['stock_threshold']; ?>">
                        <span class="hint">Tagged when stock &le; this</span>
                    </td>
                    <td>
                        <form id="<?= $form; ?>" method="POST" action="../../actions/update_stock_action.php">
                            <input type="hidden" name="product_id" value="<?= $pid; ?>">
                            <input type="hidden" name="filter" value="<?= htmlspecialchars($filter); ?>">
                            <button type="submit">Save</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </table>
    <?php endif; ?>

</main>
</div>
</body>
</html>
