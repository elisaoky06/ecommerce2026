<?php
/*
 * AI Declaration
 * AI Usage: 30%
 * Reason: I understood the core concepts from the labs. AI was used to
 * help implement them correctly and efficiently.
 */
require_once __DIR__ . '/../../settings/core.php';
Auth::requireAdmin();

$filters = [
    'q'       => mb_substr(input_str($_GET, 'q'), 0, 100),
    'status'  => in_array(input_str($_GET, 'status'), Order::STATUSES, true) ? input_str($_GET, 'status') : '',
    'payment' => in_array(input_str($_GET, 'payment'), Order::PAYMENT_STATUSES, true) ? input_str($_GET, 'payment') : '',
];
$orders = new Order();
$counts = [];
foreach (Order::STATUSES as $s) {
    $counts[$s] = $orders->countByStatus($s);
}

// Data for the page below.
extract([
    'title'   => 'Orders',
    'section' => 'orders',
    'filters' => $filters,
    'result'  => $orders->adminSearch($filters, input_int($_GET, 'page') ?: 1),
    'counts'  => $counts,
]);

view('layout/admin_header', ['title' => $title, 'section' => $section]); ?>

<nav class="status-tabs" aria-label="Filter by status">
  <a href="<?= e(query_url('views/admin/admin_orders.php', ['q' => $filters['q'], 'payment' => $filters['payment']])) ?>" class="<?= $filters['status'] === '' ? 'is-active' : '' ?>">All</a>
  <?php foreach ($counts as $s => $n): ?>
    <a href="<?= e(query_url('views/admin/admin_orders.php', ['status' => $s, 'q' => $filters['q'], 'payment' => $filters['payment']])) ?>" class="<?= $filters['status'] === $s ? 'is-active' : '' ?>">
      <?= e(ucfirst(str_replace('_', ' ', $s))) ?> <em><?= (int) $n ?></em></a>
  <?php endforeach; ?>
</nav>

<div class="admin-toolbar">
  <form class="admin-filters" method="get" action="<?= e(url('views/admin/admin_orders.php')) ?>">
    <?php if ($filters['status']): ?><input type="hidden" name="status" value="<?= e($filters['status']) ?>"><?php endif; ?>
    <div class="input-icon"><?= icon('search') ?>
      <input type="search" name="q" value="<?= e($filters['q']) ?>" placeholder="Order number, name, phone or email" aria-label="Search orders"></div>
    <select name="payment" aria-label="Payment status">
      <option value="">Any payment</option>
      <?php foreach (Order::PAYMENT_STATUSES as $p): ?>
        <option value="<?= e($p) ?>" <?= $filters['payment'] === $p ? 'selected' : '' ?>><?= e(ucfirst($p)) ?></option>
      <?php endforeach; ?>
    </select>
    <button class="btn btn--dark btn--sm" type="submit">Search</button>
  </form>
</div>

<section class="panel">
  <div class="panel__head"><h2 class="h4"><?= (int) $result['total'] ?> order<?= $result['total'] === 1 ? '' : 's' ?></h2></div>
  <?php if (!$result['items']): ?>
    <div class="empty"><p>No orders found. Online checkout arrives in step 5; seeded orders appear here for now.</p></div>
  <?php else: ?>
    <div class="table-wrap">
      <table class="table table--admin">
        <thead><tr><th>Order</th><th>Customer</th><th>Date</th><th>Items</th><th>Fulfilment</th><th class="num">Total</th><th>Payment</th><th>Status</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($result['items'] as $o): ?>
          <tr>
            <td><a class="cell-link" href="<?= e(url('views/admin/admin_order.php?id=' . $o['id'])) ?>"><?= e($o['order_number']) ?></a></td>
            <td><?= e($o['contact_name']) ?><br><span class="muted small"><?= e($o['contact_phone']) ?></span></td>
            <td><?= e(format_date($o['created_at'], 'j M Y, g:ia')) ?></td>
            <td><?= (int) $o['item_count'] ?></td>
            <td><?= e(ucfirst($o['fulfilment'])) ?></td>
            <td class="num"><strong><?= e(money($o['total'])) ?></strong></td>
            <td><?= status_badge($o['payment_status']) ?></td>
            <td><?= status_badge($o['status']) ?></td>
            <td class="actions"><a class="btn btn--light btn--xs" href="<?= e(url('views/admin/admin_order.php?id=' . $o['id'])) ?>">Open</a></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php view('layout/pagination', ['page' => $result['page'], 'pages' => $result['pages'], 'state' => $filters, 'path' => 'views/admin/admin_orders.php']); ?>
  <?php endif; ?>
</section>

<?php view('layout/admin_footer'); ?>
