<?php
/*
 * AI Declaration
 * AI Usage: 30%
 * Reason: I understood the core concepts from the labs. AI was used to
 * help implement them correctly and efficiently.
 */
require_once __DIR__ . '/../../settings/core.php';
Auth::requireTechnician();

$me = Auth::user();
$bookings = new Booking();

// Data for the page below.
extract([
    'title'   => 'My jobs',
    'section' => 'jobs',
    'jobs'    => $bookings->forTechnician((int) $me['id']),
    'totals'  => $bookings->technicianTotals((int) $me['id']),
]);

view('layout/admin_header', ['title' => $title, 'section' => $section]);

$act = url('actions/tech_bookings_action.php');
$when = fn (array $b) => format_date($b['booking_date'], 'D j M') . ' · ' . Schedule::label($b['time_slot']);

/** One job card. $actions: which buttons to show. */
$card = function (array $b, array $actions) use ($act, $when): void { ?>
  <article class="tech-job tech-job--<?= e($b['status']) ?>" id="job<?= (int) $b['id'] ?>">
    <div class="tech-job__when">
      <strong><?= e(format_date($b['booking_date'], 'j')) ?></strong><span><?= e(format_date($b['booking_date'], 'M')) ?></span>
    </div>
    <div class="tech-job__body">
      <p class="tech-job__top"><strong><?= e($b['service_name']) ?></strong> <?= status_badge($b['status']) ?><?php if ($b['payment_status'] === 'paid'): ?> <span class="status status--paid">Paid <?= e(money($b['amount_paid'])) ?></span><?php endif; ?></p>
      <p class="muted small"><?= e($when($b)) ?> · about <?= (int) $b['duration_minutes'] ?> min · <code><?= e($b['booking_ref']) ?></code></p>
      <p class="small"><?= icon('car') ?> <?= e($b['vehicle_label']) ?> &nbsp; <?= icon('user') ?> <?= e($b['customer']) ?><?php if ($b['customer_phone']): ?> · <a class="text-link" href="tel:<?= e($b['customer_phone']) ?>"><?= e($b['customer_phone']) ?></a><?php endif; ?></p>
      <?php if ($b['customer_notes']): ?><p class="tech-job__note">“<?= e($b['customer_notes']) ?>”</p><?php endif; ?>

      <?php if ($actions): ?>
        <div class="tech-job__actions">
          <?php if (in_array('accept', $actions, true)): ?>
            <form method="post" action="<?= e($act) ?>"><?= csrf_field() ?><input type="hidden" name="op" value="accept"><input type="hidden" name="id" value="<?= (int) $b['id'] ?>">
              <button class="btn btn--red btn--sm" type="submit"><?= icon('check') ?> Accept job</button></form>
          <?php endif; ?>
          <?php if (in_array('decline', $actions, true)): ?>
            <form method="post" action="<?= e($act) ?>" data-confirm="Pass this job on? It goes back to the open jobs for another technician."><?= csrf_field() ?><input type="hidden" name="op" value="decline"><input type="hidden" name="id" value="<?= (int) $b['id'] ?>">
              <button class="btn btn--light btn--sm" type="submit">Can't make it</button></form>
          <?php endif; ?>
          <?php if (in_array('start', $actions, true)): ?>
            <form method="post" action="<?= e($act) ?>"><?= csrf_field() ?><input type="hidden" name="op" value="start"><input type="hidden" name="id" value="<?= (int) $b['id'] ?>">
              <button class="btn btn--dark btn--sm" type="submit"><?= icon('wrench') ?> Start service</button></form>
          <?php endif; ?>
        </div>
        <?php if (in_array('complete', $actions, true)): ?>
          <details class="tech-job__done" <?= $b['status'] === 'in_progress' ? 'open' : '' ?>>
            <summary><?= icon('check') ?> Mark done &amp; paid</summary>
            <form class="admin-form" method="post" action="<?= e($act) ?>">
              <?= csrf_field() ?><input type="hidden" name="op" value="complete"><input type="hidden" name="id" value="<?= (int) $b['id'] ?>">
              <div class="form-row">
                <div class="field"><label for="amt<?= (int) $b['id'] ?>">Amount paid (GHS)</label>
                  <input id="amt<?= (int) $b['id'] ?>" name="amount_paid" inputmode="decimal" required value="<?= e((string) ($b['quoted_price'] ?? $b['price_from'] ?? '')) ?>"></div>
                <div class="field"><label for="pm<?= (int) $b['id'] ?>">Paid with</label>
                  <select id="pm<?= (int) $b['id'] ?>" name="payment_method" required>
                    <option value="mobile_money">Mobile Money</option><option value="cash">Cash</option><option value="card">Card</option>
                  </select></div>
              </div>
              <div class="field"><label for="nt<?= (int) $b['id'] ?>">Note for the customer <span class="muted">(optional)</span></label>
                <input id="nt<?= (int) $b['id'] ?>" name="note" maxlength="200" placeholder="e.g. Replaced front pads; rear pads have about 5,000 km left."></div>
              <button class="btn btn--red btn--sm" type="submit">Confirm: service done and paid</button>
            </form>
          </details>
        <?php endif; ?>
      <?php endif; ?>
    </div>
  </article>
<?php };
?>

<div class="kpi-grid">
  <div class="kpi <?= $jobs['requests'] ? 'kpi--alert' : '' ?>"><span class="kpi__icon"><?= icon('calendar') ?></span><div><small>Waiting for you</small><strong><?= count($jobs['requests']) + count($jobs['open']) ?></strong></div></div>
  <div class="kpi"><span class="kpi__icon"><?= icon('wrench') ?></span><div><small>Jobs done this month</small><strong><?= (int) $totals['jobs_month'] ?></strong></div></div>
  <div class="kpi"><span class="kpi__icon"><?= icon('tag') ?></span><div><small>Collected this month</small><strong><?= e(money($totals['collected_month'])) ?></strong></div></div>
</div>

<div class="tech-grid">
  <section class="panel">
    <div class="panel__head"><h2 class="h4">Requested for you</h2><span class="status status--pending"><?= count($jobs['requests']) ?></span></div>
    <p class="muted small">Customers chose you for these. Accept to confirm the booking. They get an email and SMS.</p>
    <?php if (!$jobs['requests']): ?><p class="empty small">No new requests.</p><?php endif; ?>
    <?php foreach ($jobs['requests'] as $b) { $card($b, ['accept', 'decline']); } ?>
  </section>

  <section class="panel">
    <div class="panel__head"><h2 class="h4">Open jobs</h2><span class="status status--pending"><?= count($jobs['open']) ?></span></div>
    <p class="muted small">No technician chosen. The first technician to accept gets the job.</p>
    <?php if (!$jobs['open']): ?><p class="empty small">No open jobs right now.</p><?php endif; ?>
    <?php foreach ($jobs['open'] as $b) { $card($b, ['accept']); } ?>
  </section>

  <section class="panel tech-grid__wide">
    <div class="panel__head"><h2 class="h4">My schedule</h2><span class="status status--confirmed"><?= count($jobs['upcoming']) ?></span></div>
    <p class="muted small">Start the service when the car arrives. When you finish, mark it done and record the payment. The admin sees it straight away.</p>
    <?php if (!$jobs['upcoming']): ?><p class="empty small">Nothing scheduled. Accept a job above.</p><?php endif; ?>
    <?php foreach ($jobs['upcoming'] as $b) { $card($b, $b['status'] === 'confirmed' ? ['start', 'complete'] : ['complete']); } ?>
  </section>

  <section class="panel tech-grid__wide">
    <div class="panel__head"><h2 class="h4">Recently completed</h2><span class="muted small"><?= (int) $totals['jobs'] ?> jobs · <?= e(money($totals['collected'])) ?> collected in total</span></div>
    <?php if (!$jobs['done']): ?><p class="empty small">No completed jobs yet.</p><?php endif; ?>
    <?php foreach ($jobs['done'] as $b) { $card($b, []); } ?>
  </section>
</div>

<?php view('layout/admin_footer'); ?>
