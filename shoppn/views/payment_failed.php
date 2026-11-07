<?php $error = $_GET['error'] ?? 'Your payment could not be completed.'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link rel="stylesheet" href="../css/style.css">
  <title>Payment Failed | SHOPPN</title>
</head>
<body>
<main class="co-page">
  <h1>Payment Failed</h1>
  <p><?= htmlspecialchars($error) ?></p>
  <a href="payment.php">Try again</a> | <a href="cart.php">Back to cart</a>
</main>
</body>
</html>