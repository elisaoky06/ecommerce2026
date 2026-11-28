<?php
view('layouts/header', ['title' => $title, 'maps' => $maps]);

$isDelivery = $order['fulfilment'] === 'delivery';
$track = $isDelivery
    ? ['pending' => 'Order received', 'processing' => 'Preparing', 'out_for_delivery' => 'Out for delivery', 'completed' => 'Delivered']
    : ['pending' => 'Order received', 'processing' => 'Preparing', 'ready_for_pickup' => 'Ready for pickup', 'completed' => 'Collected'];
$keys = array_keys($track);
$pos = array_search($order['status'], $keys, true);
$cancelled = $order['status'] === 'cancelled';
?>

<section class="page-head">
  <div class="container">
    <nav class="breadcrumb" aria-label="Breadcrumb"><a href="<?= e(url('account.php')) ?>">My account</a><span>/</span><span aria-current="page">Order <?= e($order['order_number']) ?></span></nav>
    <?php if ($placed): ?>
      <?php view('partials/checkout-steps', ['step' => 3]); ?>
    <?php endif; ?>
  </div>
</section>

<section class="section section--tight">
  <div class="container order-page">
    <?php if ($placed): ?>
      <div class="order-success">
        <span class="order-success__icon"><?= icon('check') ?></span>
        <div>
          <p class="eyebrow">Thank you</p>
          <h1 class="h2">Order placed!</h1>
          <p>Your order number is <strong><?= e($order['order_number']) ?></strong>. We've reserved your parts and will call <strong><?= e($order['contact_phone']) ?></strong> to confirm<?= $isDelivery ? ' delivery' : ' when it\'s ready for pickup' ?>.</p>
        </div>
      </div>
    <?php else: ?>
      <h1 class="h2">Order <?= e($order['order_number']) ?></h1>
    <?php endif; ?>

    <div class="order-grid">
      <div class="admin-stack">
        <section class="panel">
          <div class="panel__head"><h2 class="h4">Order status</h2><?= status_badge($order['status']) ?></div>
          <?php if ($cancelled): ?>
            <p class="notice"><?= icon('info') ?> This order was cancelled. Contact us if you have questions.</p>
          <?php else: ?>
            <ol class="tracker">
              <?php foreach ($track as $key => $label): $i = array_search($key, $keys, true); ?>
                <li class="<?= $pos !== false && $i < $pos ? 'is-done' : ($i === $pos ? 'is-current' : '') ?>">
                  <span class="tracker__dot"><?= $pos !== false && $i <= $pos ? icon('check') : '' ?></span><?= e($label) ?>
                </li>
              <?php endforeach; ?>
            </ol>
          <?php endif; ?>
        </section>

        <section class="panel">
          <h2 class="h4">Items</h2>
          <ul class="summary-lines summary-lines--wide">
            <?php foreach ($items as $it): ?>
              <li>
                <span class="summary-lines__name"><?= $it['slug'] ? '<a class="cell-link" href="' . e(query_url('product.php', ['slug' => $it['slug']])) . '">' . e($it['product_name']) . '</a>' : e($it['product_name']) ?>
                  <span class="muted small">× <?= (int) $it['quantity'] ?> · <?= e(money($it['unit_price'])) ?> each</span></span>
                <strong><?= e(money($it['line_total'])) ?></strong>
              </li>
            <?php endforeach; ?>
          </ul>
          <dl class="totals">
            <dt>Subtotal</dt><dd><?= e(money($order['subtotal'])) ?></dd>
            <dt>Delivery</dt><dd><?= (float) $order['delivery_fee'] > 0 ? e(money($order['delivery_fee'])) : 'Free' ?></dd>
            <dt class="totals__total">Total</dt><dd class="totals__total"><?= e(money($order['total'])) ?></dd>
          </dl>
        </section>
      </div>

      <div class="admin-stack">
        <section class="panel">
          <div class="panel__head"><h2 class="h4">Payment</h2><?= status_badge($order['payment_status']) ?></div>
          <?php if ($order['payment_status'] !== 'paid'): ?>
            <p class="muted small">Online payment with Mobile Money or card is coming soon. For now, pay when you <?= $isDelivery ? 'receive your order' : 'collect your order' ?>.</p>
            <button class="btn btn--dark btn--block" type="button" disabled><?= icon('momo') ?> Pay online (coming soon)</button>
          <?php else: ?>
            <p class="muted small">Paid. Thank you!</p>
          <?php endif; ?>
        </section>

        <section class="panel">
          <h2 class="h4"><?= $isDelivery ? 'Delivery' : 'Pickup' ?></h2>
          <?php if ($isDelivery): ?>
            <dl class="detail-list">
              <dt>Address</dt><dd><?= e($order['delivery_address']) ?>, <?= e($order['delivery_city']) ?>, <?= e($order['delivery_region']) ?></dd>
              <?php if ($order['delivery_landmark']): ?><dt>Landmark</dt><dd><?= e($order['delivery_landmark']) ?></dd><?php endif; ?>
              <dt>Contact</dt><dd><?= e($order['contact_name']) ?> · <?= e($order['contact_phone']) ?></dd>
            </dl>
            <?php if ($order['delivery_lat'] !== null): ?>
              <div class="map map--small" data-map data-lat="<?= e((string) $order['delivery_lat']) ?>" data-lng="<?= e((string) $order['delivery_lng']) ?>" data-zoom="16" data-label="Delivery location"></div>
            <?php endif; ?>
          <?php else: ?>
            <p class="muted small"><?= e((string) config('business.address', '')) ?><br>Mon–Sat 8:00–17:00</p>
            <a class="btn btn--light btn--sm" href="<?= e(directions_url()) ?>" target="_blank" rel="noopener"><?= icon('pin') ?> Get directions</a>
          <?php endif; ?>
        </section>

        <a class="btn btn--outline btn--block" href="<?= e(url('shop.php')) ?>">Continue shopping</a>
      </div>
    </div>
  </div>
</section>

<?php view('layouts/footer'); ?>
