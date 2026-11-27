<?php
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/CartController.php';
require_once __DIR__ . '/../controllers/ReviewController.php';

require_login();

$orderId = (int)($_GET['order_id'] ?? 0);
$rows    = (new CartController())->getOrderById($orderId);

if (!$rows || (int)$rows[0]['customer_id'] !== (int)$_SESSION['customer_id']) {
    header('Location: account/my_account.php');
    exit;
}

$o       = $rows[0];
$isPaid  = CartController::isPaidStatus($o['order_status']);
$reviews = (new ReviewController())->getReviewsForOrder($orderId);

$subtotal = 0;
foreach ($rows as $r) $subtotal += $r['qty'] * $r['product_price'];
$total    = $o['amount_paid'] !== null ? (float)$o['amount_paid'] : $subtotal;
$shipping = max(0, $total - $subtotal);

function stars($n) { $n = (int)round($n); return str_repeat('★', $n) . str_repeat('☆', 5 - $n); }
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link rel="stylesheet" href="../css/style.css">
  <title>Order #<?= (int)$o['order_id'] ?> | SHOPPN</title>
  <style>
    .od-meta { display: grid; grid-template-columns: 1fr 1fr; gap: 24px; margin: 0 0 32px; line-height: 1.8; }
    .od-stars { color: #b89b6a; letter-spacing: 2px; white-space: nowrap; }
    .od-actions { margin-top: 32px; }
    .rate-btn { padding: 8px 16px; margin: 0; }
    #rateBox select, #rateBox textarea { width: 100%; margin-bottom: 20px; }
    @media (max-width: 700px) { .od-meta { grid-template-columns: 1fr; } }
  </style>
</head>
<body>
<main class="co-page">
  <h1>Order #<?= (int)$o['order_id'] ?></h1>
  <a href="account/my_account.php" class="co-back">← My orders</a>

  <?php if (!empty($_SESSION['success'])): ?>
    <p style="color:green;"><?= htmlspecialchars($_SESSION['success']) ?></p>
    <?php unset($_SESSION['success']); ?>
  <?php endif; ?>
  <?php if (!empty($_SESSION['error'])): ?>
    <p style="color:red;"><?= htmlspecialchars($_SESSION['error']) ?></p>
    <?php unset($_SESSION['error']); ?>
  <?php endif; ?>

  <div class="od-meta">
    <div>
      <strong>Invoice No:</strong> <?= htmlspecialchars($o['invoice_no']) ?><br>
      <strong>Date:</strong> <?= htmlspecialchars($o['order_date']) ?><br>
      <strong>Status:</strong> <?= htmlspecialchars(ucfirst($o['order_status'])) ?><br>
      <?php if ($o['reference']): ?><strong>Paystack Ref:</strong> <?= htmlspecialchars($o['reference']) ?><?php endif; ?>
    </div>
    <?php if ($o['delivery_name'] || $o['delivery_address']): ?>
    <div>
      <strong>Deliver to:</strong><br>
      <?= htmlspecialchars($o['delivery_name']) ?><br>
      <?= htmlspecialchars($o['delivery_email']) ?><br>
      <?= htmlspecialchars($o['delivery_phone']) ?><br>
      <?= nl2br(htmlspecialchars($o['delivery_address'])) ?>
    </div>
    <?php endif; ?>
  </div>

  <table class="co-table">
    <thead><tr><th>Product</th><th>Qty</th><th>Unit Price</th><th>Subtotal</th><th>Rating</th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): $pid = (int)$r['product_id']; ?>
      <tr>
        <td><a href="products.php?pro_id=<?= $pid ?>" style="color:inherit;"><?= htmlspecialchars($r['product_title']) ?></a></td>
        <td><?= (int)$r['qty'] ?></td>
        <td>GH₵ <?= number_format($r['product_price'], 2) ?></td>
        <td>GH₵ <?= number_format($r['qty'] * $r['product_price'], 2) ?></td>
        <td>
          <?php if (isset($reviews[$pid])): ?>
            <span class="od-stars" title="You rated this <?= (int)$reviews[$pid]['rating'] ?>/5"><?= stars($reviews[$pid]['rating']) ?></span>
          <?php elseif ($isPaid): ?>
            <button type="button" class="rate-btn"
              onclick="openRate(<?= $pid ?>, <?= htmlspecialchars(json_encode($r['product_title']), ENT_QUOTES) ?>)">Rate this item</button>
          <?php else: ?>
            &mdash;
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>

  <div class="co-totals">
    <div><span>Sub Total</span><span>GH₵ <?= number_format($subtotal, 2) ?></span></div>
    <div><span>Shipping</span><span>GH₵ <?= number_format($shipping, 2) ?></span></div>
    <div class="co-total"><span>Total</span><span>GH₵ <?= number_format($total, 2) ?></span></div>
  </div>

  <?php if ($isPaid): ?>
  <form class="od-actions" method="POST" action="../actions/resend_invoice_action.php">
    <input type="hidden" name="order_id" value="<?= (int)$o['order_id'] ?>">
    <button type="submit">Resend invoice</button>
  </form>
  <?php endif; ?>
</main>

<dialog id="rateBox">
  <form method="POST" action="../actions/add_review_action.php">
    <p id="rateTitle"></p>
    <input type="hidden" name="order_id" value="<?= (int)$o['order_id'] ?>">
    <input type="hidden" name="product_id" id="rateProduct">
    <select name="rating" required>
      <option value="">Choose a rating</option>
      <option value="5">★★★★★ &nbsp;5 &ndash; Excellent</option>
      <option value="4">★★★★☆ &nbsp;4 &ndash; Good</option>
      <option value="3">★★★☆☆ &nbsp;3 &ndash; Okay</option>
      <option value="2">★★☆☆☆ &nbsp;2 &ndash; Poor</option>
      <option value="1">★☆☆☆☆ &nbsp;1 &ndash; Terrible</option>
    </select>
    <textarea name="comment" rows="4" maxlength="1000" placeholder="Tell other shoppers what you think (optional)"></textarea>
    <button type="submit">Submit review</button>
    <button type="button" onclick="document.getElementById('rateBox').close()">Cancel</button>
  </form>
</dialog>

<script>
function openRate(id, name) {
  document.getElementById('rateProduct').value = id;
  document.getElementById('rateTitle').textContent = 'Rate "' + name + '"';
  document.getElementById('rateBox').showModal();
}
</script>
</body>
</html>
