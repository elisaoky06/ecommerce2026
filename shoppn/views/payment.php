<?php
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/CartController.php';

if (session_status() === PHP_SESSION_NONE) session_start();

if (!isset($_SESSION['customer_id'])) {
    header('Location: login.php?next=checkout.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $_SESSION['checkout'] = [
        'name'    => $_POST['name'] ?? '',
        'email'   => $_POST['email'] ?? '',
        'phone'   => $_POST['phone'] ?? '',
        'address' => $_POST['address'] ?? '',
    ];
}
if (empty($_SESSION['checkout'])) {
    header('Location: checkout.php');
    exit;
}

// Don't let the customer pay for more than we have in stock.
require_once __DIR__ . '/../controllers/StockController.php';
if ((new StockController())->getCartStockProblems(get_ip())) {
    header('Location: cart.php');
    exit;
}

$cart  = new CartController();
$ip    = get_ip();
$items = $cart->getCartItems($ip);
$total = $cart->getCartTotal($ip);
$email = $_SESSION['checkout']['email'];

if (empty($items)) {
    header('Location: cart.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link rel="stylesheet" href="../css/style.css">
  <title>Payment | SHOPPN</title>
</head>
<body>
<main class="co-page">
  <h1>Payment</h1>
  <a href="checkout.php" class="co-back">← Back to Checkout</a>

  <section class="co-summary">
    <h2>Order Summary</h2>
    <table class="co-table">
      <thead><tr><th>Product</th><th>Qty</th><th>Unit Price</th><th>Subtotal</th></tr></thead>
      <tbody>
      <?php foreach ($items as $i): ?>
        <tr>
          <td><?= htmlspecialchars($i['product_title']) ?></td>
          <td><?= (int)$i['qty'] ?></td>
          <td>GH₵ <?= number_format($i['product_price'], 2) ?></td>
          <td>GH₵ <?= number_format($i['qty'] * $i['product_price'], 2) ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
    <div class="co-totals">
      <div class="co-total"><span>Total</span><span>GH₵ <?= number_format($total, 2) ?></span></div>
    </div>
    <button onclick="payWithPaystack()">Pay GH₵ <?= number_format($total, 2) ?></button>
  </section>
</main>

<script src="https://js.paystack.co/v1/inline.js"></script>
<script>
  function payWithPaystack() {
    var handler = PaystackPop.setup({
      key: 'pk_test_00534aa34476a53d1b875119e077b8ec22a2709b',
      email: '<?= htmlspecialchars($email) ?>',
      amount: <?= (int) round($total * 100) ?>,
      currency: 'GHS',
      // Read back by actions/paystack_webhook.php (it has no session).
      metadata: <?= json_encode([
          'customer_id' => (int)$_SESSION['customer_id'],
          'ip'          => $ip,
          'delivery'    => $_SESSION['checkout'],
      ], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
      callback: function (response) {
        window.location = '../actions/process_payment_action.php?ref=' + response.reference;
      },
      onClose: function () { alert('Payment cancelled.'); }
    });
    handler.openIframe();
  }
</script>
</body>
</html>