<?php
/*
 * AI Declaration
 * AI Usage: 30%
 * Reason: I understood the core concepts from the labs. AI was used to
 * help implement them correctly and efficiently.
 */
require_once __DIR__ . '/../settings/core.php';
Auth::requireLogin();

// Data for the page below.
extract([
    'title'    => 'Service bookings',
    'bookings' => (new Booking())->forUser((int) Auth::id(), 200),
]);

view('layout/header', ['title' => $title]);
$today = date('Y-m-d');
$upcoming = array_values(array_filter($bookings, fn ($b) => $b['booking_date'] >= $today && $b['status'] !== 'cancelled'));
$past = array_values(array_filter($bookings, fn ($b) => !($b['booking_date'] >= $today && $b['status'] !== 'cancelled')));
?>
<?php view('layout/account_nav', ['active' => 'bookings', 'heading' => 'Service bookings']); ?>

<section class="section section--tight">
  <div class="container">
    <div class="acct-toolbar">
      <p class="mono-label">Upcoming (<?= count($upcoming) ?>)</p>
      <a class="btn btn--dark btn--sm" href="<?= e(url('views/book_service.php')) ?>"><?= icon('calendar') ?> Book a service</a>
    </div>
    <?php if (!$upcoming): ?>
      <p class="muted">No upcoming bookings.</p>
    <?php endif; ?>
    <?php foreach (['upcoming' => $upcoming, 'past' => $past] as $group => $list): ?>
      <?php if ($group === 'past' && $list): ?><p class="mono-label acct-sub">Past and cancelled (<?= count($list) ?>)</p><?php endif; ?>
      <?php if ($list): ?>
        <ul class="acct-list">
          <?php foreach ($list as $b): ?>
            <li>
              <a class="acct-row" href="<?= e(query_url('views/booking.php', ['ref' => $b['booking_ref']])) ?>">
                <span class="acct-row__date"><small><?= e(format_date($b['booking_date'], 'M')) ?></small><strong><?= e(format_date($b['booking_date'], 'j')) ?></strong></span>
                <span class="acct-row__main"><strong><?= e($b['service_name']) ?></strong><span class="muted small"><?= e(format_date($b['booking_date'], 'l')) ?>, <?= e(date('g:i a', strtotime($b['time_slot']))) ?> · <?= e($b['vehicle_label']) ?> · <?= e($b['booking_ref']) ?></span></span>
                <?= status_badge($b['status']) ?>
                <span class="acct-row__arrow" aria-hidden="true">⟶</span>
              </a>
            </li>
          <?php endforeach; ?>
        </ul>
      <?php endif; ?>
    <?php endforeach; ?>
  </div>
</section>

<?php view('layout/footer'); ?>
