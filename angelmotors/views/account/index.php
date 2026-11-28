<?php view('layouts/header', ['title' => $title]); ?>

<section class="page-head">
  <div class="container page-head__inner">
    <div>
      <p class="eyebrow">My account</p>
      <h1 class="h2">Hello, <?= e($user['first_name']) ?></h1>
      <p class="muted"><?= e($user['email']) ?><?= $user['phone'] ? ' · ' . e($user['phone']) : '' ?></p>
    </div>
    <div class="page-head__actions">
      <?php if ($user['role'] === 'admin'): ?>
        <a class="btn btn--dark" href="<?= e(url('admin/')) ?>"><?= icon('grid') ?> Admin dashboard</a>
      <?php endif; ?>
      <form action="<?= e(url('actions/logout.php')) ?>" method="post">
        <?= csrf_field() ?>
        <button class="btn btn--outline" type="submit"><?= icon('logout') ?> Log out</button>
      </form>
    </div>
  </div>
</section>

<section class="section section--tight">
  <div class="container account-grid">

    <div class="panel">
      <div class="panel__head">
        <h2 class="h4"><?= icon('list') ?> Recent orders</h2>
      </div>
      <?php if (!$orders): ?>
        <div class="empty">
          <p>You haven't placed any orders yet.</p>
          <a class="btn btn--red btn--sm" href="<?= e(url('shop.php')) ?>">Shop parts</a>
        </div>
      <?php else: ?>
        <div class="table-wrap">
          <table class="table">
            <thead><tr><th>Order</th><th>Date</th><th>Items</th><th>Total</th><th>Payment</th><th>Status</th></tr></thead>
            <tbody>
            <?php foreach ($orders as $o): ?>
              <tr>
                <td><a class="cell-link" href="<?= e(query_url('order.php', ['n' => $o['order_number']])) ?>"><?= e($o['order_number']) ?></a></td>
                <td><?= e(format_date($o['created_at'])) ?></td>
                <td><?= (int) $o['item_count'] ?></td>
                <td><?= e(money($o['total'])) ?></td>
                <td><?= status_badge($o['payment_status']) ?></td>
                <td><?= status_badge($o['status']) ?></td>
              </tr>
            <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </div>

    <div class="panel">
      <div class="panel__head">
        <h2 class="h4"><?= icon('calendar') ?> Service bookings</h2>
        <a class="link-arrow" href="<?= e(url('book-service.php')) ?>">Book a service <?= icon('arrow-right') ?></a>
      </div>
      <?php if (!$bookings): ?>
        <div class="empty"><p>No service bookings yet.</p></div>
      <?php else: ?>
        <ul class="booking-list">
          <?php foreach ($bookings as $b): ?>
            <li>
              <div class="booking-list__date">
                <span><?= e(format_date($b['booking_date'], 'M')) ?></span>
                <strong><?= e(format_date($b['booking_date'], 'j')) ?></strong>
              </div>
              <div class="booking-list__body">
                <a class="cell-link" href="<?= e(query_url('booking.php', ['ref' => $b['booking_ref']])) ?>"><?= e($b['service_name']) ?></a>
                <span class="muted"><?= e($b['vehicle_label']) ?> · <?= e(date('g:i a', strtotime($b['time_slot']))) ?> · <?= e($b['booking_ref']) ?></span>
              </div>
              <?= status_badge($b['status']) ?>
            </li>
          <?php endforeach; ?>
        </ul>
      <?php endif; ?>
    </div>

    <div class="panel">
      <div class="panel__head">
        <h2 class="h4"><?= icon('car') ?> My garage</h2>
      </div>
      <?php if (!$vehicles): ?>
        <div class="empty"><p>No saved vehicles yet. Use the vehicle finder in the shop to find parts that fit.</p></div>
      <?php else: ?>
        <ul class="garage-list">
          <?php foreach ($vehicles as $v): ?>
            <li>
              <span class="garage-list__icon"><?= icon('car') ?></span>
              <div>
                <strong><?= e($v['year'] . ' ' . $v['make_name'] . ' ' . $v['model_name']) ?></strong>
                <span class="muted"><?= e(trim(($v['nickname'] ?? '') . ($v['registration_number'] ? ' · ' . $v['registration_number'] : ''), ' ·')) ?></span>
              </div>
              <a class="btn btn--light btn--sm" href="<?= e(query_url('shop.php', ['garage' => $v['id']])) ?>">Shop parts</a>
            </li>
          <?php endforeach; ?>
        </ul>
      <?php endif; ?>
    </div>

  </div>
</section>

<?php view('layouts/footer'); ?>
