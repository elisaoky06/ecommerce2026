<?php
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/ReviewController.php';

require_login();

$orderId   = (int)($_POST['order_id'] ?? 0);
$productId = (int)($_POST['product_id'] ?? 0);
$rating    = (int)($_POST['rating'] ?? 0);
$comment   = mb_substr(trim(strip_tags($_POST['comment'] ?? '')), 0, 1000);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $orderId > 0 && $productId > 0) {
    $result = (new ReviewController())->addReview($productId, $_SESSION['customer_id'], $orderId, $rating, $comment);
    $_SESSION[$result['success'] ? 'success' : 'error'] = $result['message'];
}

header('Location: ../views/order_details.php?order_id=' . $orderId);
exit;
