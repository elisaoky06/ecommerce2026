<?php
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/CartController.php';

if (session_status() === PHP_SESSION_NONE) session_start();

$order_id = (int)($_GET['order_id'] ?? 0);
$rows = (new CartController())->getOrderById($order_id);

if (!$rows || !isset($_SESSION['customer_id']) || $rows[0]['customer_id'] != $_SESSION['customer_id']) {
    header('Location: payment_failed.php?error=' . urlencode('Order not found'));
    exit;
}
$total = 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link rel="stylesheet" href="../css/style.css">
  <title>Payment Successful | SHOPPN</title>
</head>
<body>
<main class="co-page">
  <h1>Payment Successful</h1>
  <p>Thank you for your order.</p>

  <h2>Invoice #<?= htmlspecialchars($rows[0]['invoice_no']) ?></h2>
  <p>Order No: <?= (int)$rows[0]['order_id'] ?><br>
     Date: <?= htmlspecialchars($rows[0]['order_date']) ?><br>
     Status: <?= htmlspecialchars($rows[0]['order_status']) ?></p>

  <table class="co-table">
    <thead><tr><th>Product</th><th>Qty</th><th>Unit Price</th><th>Subtotal</th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r):
          $sub = $r['qty'] * $r['product_price']; $total += $sub; ?>
      <tr>
        <td><?= htmlspecialchars($r['product_title']) ?></td>
        <td><?= (int)$r['qty'] ?></td>
        <td>GH₵ <?= number_format($r['product_price'], 2) ?></td>
        <td>GH₵ <?= number_format($sub, 2) ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  <div class="co-totals">
    <div class="co-total"><span>Total</span><span>GH₵ <?= number_format($total, 2) ?></span></div>
  </div>

  <p><a href="../index.php">Continue shopping</a></p>
</main>
</body>
</html>