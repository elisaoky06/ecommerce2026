
<?php

require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/CartController.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ../views/products.php");
    exit;
}

$pid = filter_input(INPUT_POST, 'pro_id', FILTER_VALIDATE_INT);

if (!$pid || $pid < 1) {
    header("Location: ../views/products.php");
    exit;
}

$ip  = get_ip();
$cart = new CartController();
$qty = filter_input(INPUT_POST, 'qty', FILTER_VALIDATE_INT) ?: 1;
$qty = max(1, min(99, $qty));

// Quick add from the shop grid: stay on the shop (keeping filters) instead of opening the cart.
$quick = isset($_POST['quick']);

if ($cart->isInCart($pid, $ip)) {
    $_SESSION['cart_msg'] = 'This item is already in your cart. Go to cart to update quantity.';
} else {
    $cid  = $_SESSION['customer_id'] ?? null;
    $size = trim($_POST['size'] ?? '') ?: null;
    $cart->addToCart($pid, $qty, $ip, $cid, $size);
    if ($quick) {
        $_SESSION['cart_msg'] = 'Added to your bag. <a href="cart.php">View bag</a>';
    }
}

if ($quick) {
    parse_str($_POST['quick'], $qs);
    $keep = array_intersect_key($qs, ['cat' => 1, 'brand' => 1, 'q' => 1]);
    header("Location: ../views/products.php" . ($keep ? '?' . http_build_query($keep) : ''));
    exit;
}

header("Location: ../views/cart.php");
exit;