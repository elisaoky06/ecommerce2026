<?php
require_once __DIR__ . "/../core/core.php";
require_once __DIR__ . "/../controllers/CartController.php";

require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id     = (int)($_POST['order_id'] ?? 0);
    $status = $_POST['order_status'] ?? '';

    if ((new CartController())->updateOrderStatus($id, $status)) {
        $_SESSION['success'] = 'Order #' . $id . ' is now ' . ucfirst(strtolower($status)) . '.';
    } else {
        $_SESSION['error'] = 'Could not update order status.';
    }
}

header("Location: " . BASE_URL . "views/admin/orders.php");
exit;
