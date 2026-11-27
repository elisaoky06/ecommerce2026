<?php
require_once __DIR__ . "/../core/core.php";
require_admin();
require_once __DIR__ . "/../controllers/StockController.php";

$back = BASE_URL . "views/admin/stock.php";
if (!empty($_POST['filter'])) $back .= '?filter=' . urlencode($_POST['filter']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header("Location: $back"); exit; }

$pid       = (int)($_POST['product_id'] ?? 0);
$qty       = filter_var($_POST['product_qty'] ?? '', FILTER_VALIDATE_INT);
$threshold = filter_var($_POST['stock_threshold'] ?? '', FILTER_VALIDATE_INT);
$add       = filter_var($_POST['restock_add'] ?? '', FILTER_VALIDATE_INT) ?: 0;

if ($pid < 1 || $qty === false || $threshold === false || $qty < 0 || $threshold < 0 || $add < 0) {
    $_SESSION['error'] = 'Enter whole numbers of 0 or more.';
    header("Location: $back");
    exit;
}

$ctl    = new StockController();
$result = $ctl->updateStock($pid, $qty + $add, $threshold);

if (!$result['ok']) {
    $_SESSION['error'] = 'Could not update stock.';
    header("Location: $back");
    exit;
}

$p   = $ctl->getStock($pid);
$msg = '"' . $p['product_title'] . '" saved: ' . (int)$p['product_qty'] . ' in stock, out of stock at ' . (int)$p['stock_threshold'] . '.';
if ($result['waiting'] > 0) {
    $msg .= ' Emailing ' . $result['waiting'] . ' customer' . ($result['waiting'] === 1 ? '' : 's') . ' that it is back in stock.';
}
$_SESSION['success'] = $msg;

if ($result['waiting'] < 1) {
    header("Location: $back");
    exit;
}

// Redirect the admin straight away, then send the emails in the background.
session_write_close();
header("Location: $back");
send_response_now('');
$ctl->notifyRestock($pid);
exit;
