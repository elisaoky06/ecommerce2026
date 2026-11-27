<?php
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/CartController.php';
require_once __DIR__ . '/../controllers/StockController.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $cart = new CartController();
    $ip   = get_ip();
    $ids  = $_POST['update'] ?? [];
    $qtys = $_POST['qty'] ?? [];
    $stock = new StockController();
    foreach ($ids as $i => $pid) {
        $q     = max(1, min(99, (int)($qtys[$i] ?? 1)));
        $avail = $stock->getAvailable((int)$pid);
        if ($avail > 0 && $q > $avail) {
            $q = $avail;
            $_SESSION['cart_msg'] = 'Some quantities were reduced to what we have in stock.';
        }
        $cart->updateQty((int)$pid, $q, $ip);
    }
}
header("Location: ../views/cart.php");
exit;