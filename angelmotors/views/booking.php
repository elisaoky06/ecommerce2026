<?php
require_once __DIR__ . '/../settings/core.php';
Auth::requireLogin();

$bookings = new Booking();
$booking = $bookings->findForCustomer(input_str($_GET, 'ref'), (int) Auth::id());
if (!$booking) {
    http_response_code(404);
    view('errors/404', ['message' => "We couldn't find that booking"]);
    exit;
}

// Data for the page below.
extract([
    'title'   => 'Booking ' . $booking['booking_ref'],
    'nav'     => 'book',
    'booking' => $booking,
    'history' => $bookings->history((int) $booking['id']),
    'isNew'   => !empty($_GET['new']),
]);

view('layout/header', ['title' => $title, 'nav' => $nav]);

$steps = ['pending' => 'Requested', 'confirmed' => 'Confirmed', 'in_progress' => 'In progress', 'completed' => 'Completed'];
$keys = array_keys($steps);
$pos = array_search($booking['status'], $keys, true);
$cancelled = $booking['status'] === 'cancelled';
$when = format_date($booking['booking_date'], 'l j F Y') . ' at ' . Schedule::label($booking['time_slot']);
$canCancel = in_array($booking['status'], ['pending', 'confirmed'], true);
?>

<section class="page-head">
  <div class="container">
    <nav class="breadcrumb" aria-label="Breadcrumb"><a href="<?= e(url('views/account.php')) ?>">My account</a><span>/</span><span aria-current="page">Booking <?= e($booking['booking_ref']) ?></span></nav>
  </div>
</section>

<section class="section section--tight">
  <div class="container order-page">
    <?php if ($isNew): ?>
      <div class="order-success">
        <span class="order-success__icon"><?= icon('calendar') ?></span>
        <div>
          <p class="eyebrow">Booking received</p>
          <h1 class="h2">You're booked in!</h1>
          <p><strong><?= e($booking['service_name']) ?></strong> for your <?= e($booking['vehicle_label']) ?> on <strong><?= e($when) ?></strong>. Reference <strong><?= e($booking['booking_ref']) ?></strong>. We'll confirm shortly and you can follow progress on this page.</p>
        </div>
      </div>
    <?php else: ?>
      <h1 class="h2"><?= e($booking['service_name']) ?> <span class="muted">· <?= e($booking['booking_ref']) ?></span></h1>
    <?php endif; ?>

    <div class="order-grid">
      <div class="admin-stack">
        <section class="panel">
          <div class="panel__head"><h2 class="h4">Progress</h2><?= status_badge($booking['status']) ?></div>
          <?php if ($cancelled): ?>
            <p class="notice"><?= icon('info') ?> This booking was cancelled.</p>
          <?php else: ?>
            <ol class="tracker">
              <?php foreach ($steps as $key => $label): $i = array_search($key, $keys, true); ?>
                <li class="<?= $pos !== false && $i < $pos ? 'is-done' : ($i === $pos ? 'is-current' : '') ?>">
                  <span class="tracker__dot"><?= $pos !== false && $i <= $pos ? icon('check') : '' ?></span><?= e($label) ?>
                </li>
              <?php endforeach; ?>
            </ol>
          <?php endif; ?>

          <h3 class="small-heading">Updates</h3>
          <ol class="timeline-updates">
            <?php foreach (array_reverse($history) as $h): ?>
              <li>
                <span class="timeline-updates__dot status--<?= e($h['status']) ?>"></span>
                <div>
                  <strong><?= e(ucfirst(str_replace('_', ' ', $h['status']))) ?></strong>
                  <?php if ($h['note']): ?><p><?= e($h['note']) ?></p><?php endif; ?>
                  <time class="muted small"><?= e(format_date($h['created_at'], 'D j M, g:ia')) ?></time>
                </div>
              </li>
            <?php endforeach; ?>
          </ol>
        </section>
      </div>

      <div class="admin-stack">
        <section class="panel booking-card-summary">
          <img src="<?= e(service_photo(['slug' => $booking['service_slug'], 'image_path' => $booking['image_path']])) ?>" alt="">
          <dl class="detail-list">
            <dt>Service</dt><dd><?= e($booking['service_name']) ?></dd>
            <dt>When</dt><dd><?= e($when) ?></dd>
            <dt>Vehicle</dt><dd><?= e($booking['vehicle_label']) ?></dd>
            <dt>Takes about</dt><dd><?= (int) $booking['duration_minutes'] ?> minutes</dd>
            <?php $tech = $booking['technician_id'] ? (new User())->findById((int) $booking['technician_id']) : null; ?>
            <dt>Technician</dt><dd><?= $tech ? e($tech['first_name'] . ' ' . $tech['last_name']) . ($booking['status'] === 'pending' ? ' <span class="muted">(waiting to confirm)</span>' : '') : '<span class="muted">Assigned when confirmed</span>' ?></dd>
            <?php if ($booking['payment_status'] === 'paid'): ?>
              <dt>Paid</dt><dd><strong><?= e(money($booking['amount_paid'])) ?></strong> <span class="muted">(<?= e(ucwords(str_replace('_', ' ', (string) $booking['payment_method']))) ?>)</span>
                <br><a class="btn btn--dark btn--sm" style="margin-top:8px" href="<?= e(url('views/receipt.php?ref=' . rawurlencode($booking['booking_ref']))) ?>">View receipt</a></dd>
            <?php else: ?>
              <dt>Price</dt><dd><?= $booking['quoted_price'] !== null ? '<strong>' . e(money($booking['quoted_price'])) . '</strong> (quoted)' : ($booking['price_from'] !== null ? 'From ' . e(money($booking['price_from'])) : 'Quote on inspection') ?></dd>
            <?php endif; ?>
            <?php if ($booking['customer_notes']): ?><dt>Your notes</dt><dd><?= e($booking['customer_notes']) ?></dd><?php endif; ?>
          </dl>
        </section>

        <section class="panel">
          <h2 class="h4">Getting here</h2>
          <p class="muted small"><?= e((string) config('business.address', '')) ?><br>Mon–Sat 8:00–17:00</p>
          <a class="btn btn--light btn--sm" href="<?= e(directions_url()) ?>" target="_blank" rel="noopener"><?= icon('pin') ?> Get directions</a>
        </section>

        <?php if ($canCancel): ?>
          <form class="panel panel--danger" method="post" action="<?= e(url('actions/booking_action.php')) ?>" data-confirm="Cancel this booking?">
            <?= csrf_field() ?>
            <input type="hidden" name="op" value="cancel"><input type="hidden" name="ref" value="<?= e($booking['booking_ref']) ?>">
            <h2 class="h4">Can't make it?</h2>
            <p class="muted small">You can cancel online until work starts.</p>
            <button class="btn btn--danger btn--sm" type="submit">Cancel booking</button>
          </form>
        <?php endif; ?>

        <a class="btn btn--outline btn--block" href="<?= e(url('views/book_service.php')) ?>">Book another service</a>
      </div>
    </div>
  </div>
</section>

<?php view('layout/footer'); ?>
