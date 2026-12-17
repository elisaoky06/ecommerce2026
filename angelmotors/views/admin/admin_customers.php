<?php
/*
 * AI Declaration
 * AI Usage: 30%
 * Reason: I understood the core concepts from the labs. AI was used to
 * help implement them correctly and efficiently.
 */
require_once __DIR__ . '/../../settings/core.php';
Auth::requireAdmin();

$q = mb_substr(input_str($_GET, 'q'), 0, 100);

// Data for the page below.
extract([
    'title'   => 'Customers',
    'section' => 'customers',
    'q'       => $q,
    'result'  => (new User())->customers($q, input_int($_GET, 'page') ?: 1),
]);

view('layout/admin_header', ['title' => $title, 'section' => $section]); ?>

<div class="admin-toolbar">
  <form class="admin-filters" method="get" action="<?= e(url('views/admin/admin_customers.php')) ?>">
    <div class="input-icon"><?= icon('search') ?>
      <input type="search" name="q" value="<?= e($q) ?>" placeholder="Name, email or phone" aria-label="Search customers"></div>
    <button class="btn btn--dark btn--sm" type="submit">Search</button>
  </form>
</div>

<section class="panel">
  <div class="panel__head"><h2 class="h4"><?= (int) $result['total'] ?> customer<?= $result['total'] === 1 ? '' : 's' ?></h2></div>
  <?php if (!$result['items']): ?>
    <div class="empty"><p>No customers found.</p></div>
  <?php else: ?>
    <div class="table-wrap">
      <table class="table table--admin">
        <thead><tr><th>Customer</th><th>Phone</th><th class="num">Orders</th><th class="num">Paid total</th><th class="num">Bookings</th><th class="num">Vehicles</th><th>Joined</th><th>Last login</th><th>Account</th></tr></thead>
        <tbody>
        <?php foreach ($result['items'] as $u): ?>
          <tr class="<?= (int) $u['is_active'] ? '' : 'is-muted' ?>">
            <td><div class="cell-product"><span class="avatar"><?= e(strtoupper(substr($u['first_name'], 0, 1) . substr($u['last_name'], 0, 1))) ?></span>
              <div><strong><?= e($u['first_name'] . ' ' . $u['last_name']) ?></strong><span class="muted small"><?= e($u['email']) ?></span></div></div></td>
            <td><?= e($u['phone'] ?? '—') ?></td>
            <td class="num"><?= (int) $u['order_count'] ?></td>
            <td class="num"><?= e(money($u['total_spent'])) ?></td>
            <td class="num"><?= (int) $u['booking_count'] ?></td>
            <td class="num"><?= (int) $u['vehicle_count'] ?></td>
            <td><?= e(format_date($u['created_at'])) ?></td>
            <td><?= e(format_date($u['last_login_at'])) ?: '<span class="muted">Never</span>' ?></td>
            <td>
              <form method="post" action="<?= e(url('actions/admin_customers_action.php')) ?>" <?= (int) $u['is_active'] ? 'data-confirm="Disable this account? The customer will not be able to log in."' : '' ?>>
                <?= csrf_field() ?>
                <input type="hidden" name="op" value="toggle"><input type="hidden" name="id" value="<?= (int) $u['id'] ?>">
                <input type="hidden" name="active" value="<?= (int) $u['is_active'] ? '' : '1' ?>">
                <input type="hidden" name="return" value="<?= e(current_relative_url()) ?>">
                <button class="btn btn--xs <?= (int) $u['is_active'] ? 'btn--light' : 'btn--dark' ?>" type="submit"><?= (int) $u['is_active'] ? 'Disable' : 'Enable' ?></button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php view('layout/pagination', ['page' => $result['page'], 'pages' => $result['pages'], 'state' => ['q' => $q], 'path' => 'views/admin/admin_customers.php']); ?>
  <?php endif; ?>
</section>

<?php view('layout/admin_footer'); ?>
