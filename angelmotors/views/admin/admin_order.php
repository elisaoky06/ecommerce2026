<?php
require_once __DIR__ . '/../../settings/core.php';
Auth::requireAdmin();

$orders = new Order();
$id = input_int($_GET, 'id');
$order = $id ? $orders->find($id) : null;
if (!$order) {
    flash('error', 'Order not found.');
    redirect('views/admin/admin_orders.php');
}

// Data for the page below.
extract([
    'title'    => 'Order ' . $order['order_number'],
    'section'  => 'orders',
    'order'    => $order,
    'maps'     => $order['delivery_lat'] !== null,
    'items'    => $orders->items($id),
    'payments' => $orders->payments($id),
]);

view('layout/admin_header', ['title' => $title, 'section' => $section, 'maps' => $maps]); ?>

<div class="admin-toolbar">
  <a class="link-arrow link-arrow--back" href="<?= e(url('views/admin/admin_orders.php')) ?>"><?= icon('arrow-left') ?> All orders</a>
  <span class="muted small">Placed <?= e(format_date($order['created_at'], 'j M Y \a\t g:ia')) ?></span>
</div>

<div class="admin-form-layout">
  <div class="admin-stack">
    <section class="panel">
      <div class="panel__head"><h2 class="h4">Items</h2><?= status_badge($order['status']) ?></div>
      <div class="table-wrap">
        <table class="table">
          <thead><tr><th>Product</th><th>SKU</th><th class="num">Unit price</th><th class="num">Qty</th><th class="num">Total</th></tr></thead>
          <tbody>
          <?php foreach ($items as $i): ?>
            <tr>
              <td><?= $i['slug'] ? '<a class="cell-link" href="' . e(query_url('views/product.php', ['slug' => $i['slug']])) . '" target="_blank" rel="noopener">' . e($i['product_name']) . '</a>' : e($i['product_name']) ?></td>
              <td><code><?= e($i['sku']) ?></code></td>
              <td class="num"><?= e(money($i['unit_price'])) ?></td>
              <td class="num"><?= (int) $i['quantity'] ?></td>
              <td class="num"><?= e(money($i['line_total'])) ?></td>
            </tr>
          <?php endforeach; ?>
          </tbody>
          <tfoot>
            <tr><td colspan="4" class="num muted">Subtotal</td><td class="num"><?= e(money($order['subtotal'])) ?></td></tr>
            <tr><td colspan="4" class="num muted">Delivery</td><td class="num"><?= e(money($order['delivery_fee'])) ?></td></tr>
            <tr class="total-row"><td colspan="4" class="num">Total</td><td class="num"><?= e(money($order['total'])) ?></td></tr>
          </tfoot>
        </table>
      </div>
    </section>

    <section class="panel">
      <div class="panel__head"><h2 class="h4">Payments</h2><span class="muted small"><?= $order['payment_method'] === 'online' ? 'Chose: pay online' : 'Chose: pay on collection' ?></span> <?= status_badge($order['payment_status']) ?><?php if ($order['payment_status'] === 'paid'): ?> <a class="btn btn--xs btn--light" href="<?= e(url('views/invoice.php?id=' . (int) $order['id'])) ?>" target="_blank" rel="noopener">View invoice</a><?php endif; ?></div>
      <?php if (!$payments): ?>
        <p class="muted small">No payment attempts recorded.</p>
      <?php else: ?>
        <div class="table-wrap">
          <table class="table">
            <thead><tr><th>Reference</th><th>Channel</th><th class="num">Amount</th><th>Status</th><th>Paid at</th></tr></thead>
            <tbody>
            <?php foreach ($payments as $p): ?>
              <tr>
                <td><code><?= e($p['reference']) ?></code></td>
                <td><?= e(ucwords(str_replace('_', ' ', (string) $p['channel']))) ?></td>
                <td class="num"><?= e(money($p['amount'])) ?></td>
                <td><?= status_badge($p['status']) ?></td>
                <td><?= e(format_date($p['paid_at'], 'j M Y, g:ia')) ?: '—' ?></td>
              </tr>
            <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </section>

    <?php
      // Automatic flow: what the customer has been sent, and when the order moves on by itself.
      $sentList = (new OrderNotifier())->forOrder((int) $order['id']);
      $paidAt = null;
      foreach ($payments as $p) { if ($p['status'] === 'success') { $paidAt = $p['paid_at']; break; } }
      $autoSlot = ($order['status'] === 'processing' && $order['payment_status'] === 'paid' && $paidAt
                   && array_filter($sentList, fn ($n) => $n['kind'] === 'paid')) ? OrderAutomation::dispatchSlot($paidAt) : null;
      $kindLabel = ['paid' => 'Invoice / payment received', 'out_for_delivery' => 'Out for delivery', 'ready_for_pickup' => 'Ready for pickup'];
    ?>
    <section class="panel">
      <div class="panel__head"><h2 class="h4">Customer messages</h2><span class="muted small">Sent automatically</span></div>
      <?php if ($autoSlot): ?>
        <p class="notice notice--info small"><?= icon('info') ?> Will be marked <strong><?= $order['fulfilment'] === 'delivery' ? 'Out for delivery' : 'Ready for pickup' ?></strong> automatically <?= e(OrderAutomation::describeSlot($autoSlot)) ?>, and the customer will get an email and SMS.</p>
      <?php endif; ?>
      <?php if (!$sentList): ?>
        <p class="muted small">No messages yet. The invoice is emailed when the payment is confirmed.</p>
      <?php else: ?>
        <div class="table-wrap">
          <table class="table">
            <thead><tr><th>Message</th><th>Channel</th><th>To</th><th>Status</th><th>When</th></tr></thead>
            <tbody>
            <?php foreach ($sentList as $n): ?>
              <tr>
                <td><?= e($kindLabel[$n['kind']] ?? $n['kind']) ?></td>
                <td><?= $n['channel'] === 'sms' ? 'SMS' : 'Email' ?></td>
                <td><?= e($n['recipient']) ?></td>
                <td><?= (int) $n['sent'] === 1 ? '<span class="status status--completed">Sent</span>' : '<span class="status status--cancelled">Failed</span>' ?></td>
                <td><?= e(format_date($n['created_at'], 'j M Y, g:ia')) ?></td>
              </tr>
            <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </section>
  </div>

  <div class="admin-form-side">
    <form class="panel admin-form" method="post" action="<?= e(url('actions/admin_orders_action.php')) ?>">
      <?= csrf_field() ?>
      <input type="hidden" name="op" value="update"><input type="hidden" name="id" value="<?= (int) $order['id'] ?>">
      <h2 class="h4">Update order</h2>
      <div class="field">
        <label for="o-status">Order status</label>
        <select id="o-status" name="status">
          <?php foreach (Order::STATUSES as $s): ?>
            <option value="<?= e($s) ?>" <?= $order['status'] === $s ? 'selected' : '' ?>><?= e(ucfirst(str_replace('_', ' ', $s))) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="field">
        <label for="o-pay">Payment status</label>
        <select id="o-pay" name="payment_status">
          <?php foreach (Order::PAYMENT_STATUSES as $s): ?>
            <option value="<?= e($s) ?>" <?= $order['payment_status'] === $s ? 'selected' : '' ?>><?= e(ucfirst($s)) ?></option>
          <?php endforeach; ?>
        </select>
        <p class="hint">Paystack payments are marked paid automatically, the invoice is emailed, and the order moves to out for delivery / ready for pickup at the next dispatch time. Use this only for cash/MoMo paid in person, refunds, or to change the plan; the customer is emailed and texted the same way.</p>
      </div>
      <button class="btn btn--red btn--block" type="submit">Save status</button>
    </form>

    <section class="panel">
      <h2 class="h4">Customer</h2>
      <dl class="detail-list">
        <dt>Name</dt><dd><?= e($order['contact_name']) ?></dd>
        <dt>Phone</dt><dd><a class="text-link" href="tel:<?= e($order['contact_phone']) ?>"><?= e($order['contact_phone']) ?></a></dd>
        <dt>Email</dt><dd><a class="text-link" href="mailto:<?= e($order['contact_email']) ?>"><?= e($order['contact_email']) ?></a></dd>
        <dt>Account</dt><dd><?= e($order['account_name']) ?></dd>
        <dt>Fulfilment</dt><dd><?= e(ucfirst($order['fulfilment'])) ?></dd>
        <?php if ($order['fulfilment'] === 'delivery'): ?>
          <dt>Address</dt><dd><?= e(trim(implode(', ', array_filter([$order['delivery_address'], $order['delivery_city'], $order['delivery_region']])))) ?></dd>
          <?php if ($order['delivery_landmark']): ?><dt>Landmark</dt><dd><?= e($order['delivery_landmark']) ?></dd><?php endif; ?>
        <?php endif; ?>
        <?php if ($order['customer_notes']): ?><dt>Notes</dt><dd><?= nl2br(e($order['customer_notes'])) ?></dd><?php endif; ?>
      </dl>
      <?php if ($order['delivery_lat'] !== null): ?>
        <div class="map map--small" data-map data-lat="<?= e((string) $order['delivery_lat']) ?>" data-lng="<?= e((string) $order['delivery_lng']) ?>" data-zoom="16" data-label="Delivery pin"></div>
        <a class="btn btn--light btn--sm btn--block" href="https://www.google.com/maps/dir/?api=1&amp;destination=<?= e($order['delivery_lat'] . ',' . $order['delivery_lng']) ?>" target="_blank" rel="noopener"><?= icon('pin') ?> Directions for rider</a>
      <?php endif; ?>
    </section>
  </div>
</div>

<?php view('layout/admin_footer'); ?>
