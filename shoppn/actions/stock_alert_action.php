<?php
// "Email me when it's back in stock" on an out-of-stock product page.
require_once __DIR__ . "/../core/core.php";
require_once __DIR__ . "/../controllers/StockController.php";

$pid  = (int)($_POST['product_id'] ?? 0);
$back = "../views/products.php" . ($pid > 0 ? "?pro_id=$pid" : '');

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || $pid < 1) { header("Location: $back"); exit; }

$email = trim($_POST['email'] ?? '');
if ($email === '' && is_logged_in()) $email = $_SESSION['customer_email'] ?? '';

$ctl = new StockController();
$p   = $ctl->getStock($pid);

if (!$p) {
    header("Location: ../views/products.php");
    exit;
}
if (!StockController::isOutOfStock($p['product_qty'], $p['stock_threshold'])) {
    $_SESSION['cart_msg'] = 'Good news, this item is in stock now.';
} elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $_SESSION['cart_msg'] = 'Please enter a valid email address.';
} elseif ($ctl->addAlert($pid, $email, $_SESSION['customer_id'] ?? null)) {
    $_SESSION['cart_msg'] = 'Thanks! We will email ' . htmlspecialchars($email) . ' as soon as this item is back in stock.';
    $_SESSION['stock_alert_email'] = strtolower($email);
} else {
    $_SESSION['cart_msg'] = 'Sorry, we could not save your request. Please try again.';
}

header("Location: $back");
exit;
