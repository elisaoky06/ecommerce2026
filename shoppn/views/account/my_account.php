<?php
require_once __DIR__ . '/../../core/core.php';
require_once __DIR__ . '/../../controllers/CartController.php';

require_login();

$orders = (new CartController())->getOrdersByCustomer($_SESSION['customer_id']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link rel="stylesheet" href="../../css/style.css">
  <title>My Orders | SHOPPN</title>
</head>
<body>
<main class="co-page">
  <h1>My Orders</h1>
  <a href="../products.php" class="co-back">← Back to shop</a>

  <?php if (!$orders): ?>
    <p>You have no orders yet.</p>
  <?php else: ?>
    <table class="co-table">
      <thead><tr><th>Order</th><th>Invoice</th><th>Date</th><th>Total</th><th>Status</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($orders as $ord): ?>
        <tr>
          <td><a href="../order_details.php?order_id=<?= (int)$ord['order_id'] ?>" style="color:inherit;">#<?= (int)$ord['order_id'] ?></a></td>
          <td><?= htmlspecialchars($ord['invoice_no']) ?></td>
          <td><?= htmlspecialchars($ord['order_date']) ?></td>
          <td>GH₵ <?= number_format($ord['total'], 2) ?></td>
          <td><?= htmlspecialchars(ucfirst($ord['order_status'])) ?></td>
          <td><a href="../order_details.php?order_id=<?= (int)$ord['order_id'] ?>" style="color:inherit;">View details</a></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  <?php endif; ?>
</main>
</body>
</html>
