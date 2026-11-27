<?php
require_once __DIR__ . "/../../core/core.php";
require_admin();
require_once __DIR__ . "/../../controllers/CartController.php";

$orders = (new CartController())->getAllOrders();
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="stylesheet" href="../../css/style.css">
    <title>Orders</title>
    <style>
    .status-form { display: inline-flex; gap: 8px; align-items: center; }
    .status-form select { min-width: 140px; }
    .status-form button { padding: 8px 16px; margin: 0; }
    </style>
</head>
<body>
<div class="admin-wrap">
<?php include __DIR__ . '/../layout/sidebar.php'; ?>
<main class="admin-main">

    <h2>Orders</h2>

    <?php if (!empty($_SESSION['success'])): ?>
        <p style="color:green;"><?= htmlspecialchars($_SESSION['success']); ?></p>
        <?php unset($_SESSION['success']); ?>
    <?php endif; ?>

    <?php if (!empty($_SESSION['error'])): ?>
        <p style="color:red;"><?= htmlspecialchars($_SESSION['error']); ?></p>
        <?php unset($_SESSION['error']); ?>
    <?php endif; ?>

    <?php if (empty($orders)): ?>
        <p>No orders yet.</p>
    <?php else: ?>
        <table border="1" cellpadding="6">
            <tr><th>Order</th><th>Invoice</th><th>Customer</th><th>Date</th><th>Total</th><th>Status</th></tr>
            <?php foreach ($orders as $o): ?>
                <tr>
                    <td>#<?= (int)$o['order_id']; ?></td>
                    <td><?= htmlspecialchars($o['invoice_no']); ?></td>
                    <td><?= htmlspecialchars($o['customer_name']); ?><br><small><?= htmlspecialchars($o['customer_email']); ?></small></td>
                    <td><?= htmlspecialchars($o['order_date']); ?></td>
                    <td>GH₵ <?= number_format($o['total'], 2); ?></td>
                    <td>
                        <form method="POST" action="../../actions/update_order_status_action.php" class="status-form">
                            <input type="hidden" name="order_id" value="<?= (int)$o['order_id']; ?>">
                            <select name="order_status">
                                <?php foreach (CartController::ORDER_STATUSES as $s): ?>
                                    <option value="<?= $s; ?>" <?= strtolower($o['order_status']) === $s ? 'selected' : ''; ?>><?= ucfirst($s); ?></option>
                                <?php endforeach; ?>
                            </select>
                            <button type="submit">Update</button>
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
