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
$o = $rows[0];
$subtotal = 0;
foreach ($rows as $r) $subtotal += $r['qty'] * $r['product_price'];
$total = $o['amount_paid'] !== null ? (float)$o['amount_paid'] : $subtotal;
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link rel="stylesheet" href="../css/style.css">
  <title>Payment Successful | SHOPPN</title>
  <style>
    .inv-meta { display: grid; grid-template-columns: 1fr 1fr; gap: 24px; margin: 0 0 32px; line-height: 1.8; }
    .inv-brand { display: none; }
    .inv-actions { margin-top: 32px; }
    @media (max-width: 700px) { .inv-meta { grid-template-columns: 1fr; } }
    @media print {
      .no-print { display: none !important; }
      .inv-brand { display: block; font-family: 'Cormorant Garamond', serif; font-size: 32px; margin-bottom: 8px; }
      body { background: #fff; }
      .co-page { padding: 0; }
    }
  </style>
</head>
<body>
<main class="co-page">
  <div class="inv-brand">SHOPPN by Elisa</div>
  <h1 class="no-print">Payment Successful</h1>
  <p class="no-print">Thank you for your order.</p>

  <h2>Invoice #<?= htmlspecialchars($o['invoice_no']) ?></h2>

  <div class="inv-meta">
    <div>
      <strong>Customer:</strong> <?= htmlspecialchars($o['customer_name']) ?><br>
      <strong>Order No:</strong> <?= (int)$o['order_id'] ?><br>
      <strong>Order Date:</strong> <?= htmlspecialchars($o['order_date']) ?><br>
      <strong>Payment Date:</strong> <?= htmlspecialchars($o['payment_date'] ?? $o['order_date']) ?><br>
      <strong>Status:</strong> <?= htmlspecialchars(ucfirst($o['order_status'])) ?>
      <?php if ($o['reference']): ?><br><strong>Paystack Ref:</strong> <?= htmlspecialchars($o['reference']) ?><?php endif; ?>
    </div>
    <?php if ($o['delivery_name'] || $o['delivery_address']): ?>
    <div>
      <strong>Delivery Details:</strong><br>
      <?= htmlspecialchars($o['delivery_name']) ?><br>
      <?= htmlspecialchars($o['delivery_email']) ?><br>
      <?= htmlspecialchars($o['delivery_phone']) ?><br>
      <?= nl2br(htmlspecialchars($o['delivery_address'])) ?>
    </div>
    <?php endif; ?>
  </div>

  <table class="co-table">
    <thead><tr><th>Product</th><th>Qty</th><th>Unit Price</th><th>Subtotal</th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): ?>
      <tr>
        <td><?= htmlspecialchars($r['product_title']) ?></td>
        <td><?= (int)$r['qty'] ?></td>
        <td>GH₵ <?= number_format($r['product_price'], 2) ?></td>
        <td>GH₵ <?= number_format($r['qty'] * $r['product_price'], 2) ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  <div class="co-totals">
    <div class="co-total"><span>Total</span><span>GH₵ <?= number_format($total, 2) ?></span></div>
  </div>

  <div class="inv-actions no-print">
    <button type="button" onclick="window.print()">Print Invoice</button>
  </div>

  <p class="no-print"><a href="order_details.php?order_id=<?= (int)$o['order_id'] ?>">View order details</a> |
     <a href="account/my_account.php">My Orders</a> |
     <a href="../index.php">Continue shopping</a></p>
</main>
</body>
</html>
