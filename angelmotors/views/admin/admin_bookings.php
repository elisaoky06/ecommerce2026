<?php
/*
 * AI Declaration
 * AI Usage: 30%
 * Reason: I understood the core concepts from the labs. AI was used to
 * help implement them correctly and efficiently.
 */
require_once __DIR__ . '/../../settings/core.php';
Auth::requireAdmin();

// Selected day (defaults to today); invalid dates fall back to today.
$dateIn = input_str($_GET, 'date');
$d = DateTime::createFromFormat('!Y-m-d', $dateIn);
$date = ($d && $d->format('Y-m-d') === $dateIn) ? $dateIn : date('Y-m-d');
$day = new DateTimeImmutable($date);

// Time slots from config (opening hours and slot length).
$slots = Schedule::slots();

$bookings = new Booking();
$rows = $bookings->forDate($date);
$bySlot = [];
foreach ($rows as $b) {
    $bySlot[$b['time_slot']][] = $b;
}
// Bookings outside normal slots still need to be shown.
foreach (array_keys($bySlot) as $t) {
    if (!in_array($t, $slots, true)) {
        $slots[] = $t;
    }
}
sort($slots);

$weekStart = $day->modify('monday this week');
$weekEnd = $weekStart->modify('+6 days');
$selected = input_int($_GET, 'booking');

// Data for the page below.
extract([
    'title'     => 'Service schedule',
    'section'   => 'bookings',
    'date'      => $date,
    'day'       => $day,
    'slots'     => $slots,
    'bySlot'    => $bySlot,
    'dayCount'  => count(array_filter($rows, fn ($b) => $b['status'] !== 'cancelled')),
    'bays'      => Schedule::bays(),
    'closed'    => Schedule::isClosed($day),
    'weekStart' => $weekStart,
    'weekCounts' => $bookings->countsBetween($weekStart->format('Y-m-d'), $weekEnd->format('Y-m-d')),
    'pending'   => $bookings->pending(8),
    'selected'  => $selected,
    'history'   => $selected ? $bookings->history($selected) : [],
    'technicians' => (new User())->technicians(),
]);

view('layout/admin_header', ['title' => $title, 'section' => $section]);
$link = fn (DateTimeImmutable $d) => url('views/admin/admin_bookings.php?date=' . $d->format('Y-m-d'));
$today = date('Y-m-d');
?>

<div class="schedule-head">
  <div class="schedule-head__nav">
    <?php if ($date > $today): ?>
      <a class="round-btn" href="<?= e($link($day->modify('-1 day'))) ?>" aria-label="Previous day"><?= icon('arrow-left') ?></a>
    <?php else: ?>
      <span class="round-btn is-past" aria-disabled="true" title="Past dates can't be selected"><?= icon('arrow-left') ?></span>
    <?php endif; ?>
    <div>
      <h2 class="h3"><?= e($day->format('l j F Y')) ?></h2>
      <span class="muted small"><?= $dayCount ?> booking<?= $dayCount === 1 ? '' : 's' ?> · <?= $bays ?> bay<?= $bays === 1 ? '' : 's' ?> per slot<?= $date === $today ? ' · Today' : '' ?></span>
    </div>
    <a class="round-btn" href="<?= e($link($day->modify('+1 day'))) ?>" aria-label="Next day"><?= icon('arrow-right') ?></a>
  </div>
  <form class="schedule-head__jump" method="get" action="<?= e(url('views/admin/admin_bookings.php')) ?>">
    <label class="sr-only" for="jump">Go to date</label>
    <input id="jump" type="date" name="date" value="<?= e(max($date, $today)) ?>" min="<?= e($today) ?>" data-autosubmit-change>
    <?php if ($date !== $today): ?><a class="btn btn--light btn--sm" href="<?= e(url('views/admin/admin_bookings.php')) ?>">Today</a><?php endif; ?>
  </form>
</div>

<div class="week-strip">
  <?php for ($i = 0; $i < 7; $i++): $d = $weekStart->modify("+{$i} days"); $key = $d->format('Y-m-d'); $n = (int) ($weekCounts[$key] ?? 0); ?>
    <?php if ($key < $today): ?>
      <span class="is-past" aria-disabled="true"><span><?= e($d->format('D')) ?></span><strong><?= e($d->format('j')) ?></strong><em>—</em></span>
    <?php else: ?>
    <a href="<?= e($link($d)) ?>" class="<?= $key === $date ? 'is-active' : '' ?> <?= $key === $today ? 'is-today' : '' ?>">
      <span><?= e($d->format('D')) ?></span><strong><?= e($d->format('j')) ?></strong>
      <em><?= $n ? $n . ' booked' : '—' ?></em>
    </a>
    <?php endif; ?>
  <?php endfor; ?>
</div>

<div class="admin-form-layout admin-form-layout--wide-main">
  <section class="panel">
    <?php if ($closed): ?>
      <p class="notice"><?= icon('info') ?> The workshop is normally closed on <?= e($day->format('l')) ?>s.</p>
    <?php endif; ?>
    <ol class="timeline">
      <?php foreach ($slots as $slot): $list = $bySlot[$slot] ?? []; $active = count(array_filter($list, fn ($b) => $b['status'] !== 'cancelled')); ?>
        <li class="timeline__slot <?= $active >= $bays ? 'is-full' : '' ?>">
          <div class="timeline__time">
            <strong><?= e(date('g:i', strtotime($slot))) ?></strong><span><?= e(date('a', strtotime($slot))) ?></span>
            <em class="<?= $active >= $bays ? 'is-full' : '' ?>"><?= $active ?>/<?= $bays ?></em>
          </div>
          <div class="timeline__items">
            <?php if (!$list): ?>
              <span class="timeline__free">Free</span>
            <?php endif; ?>
            <?php foreach ($list as $b): $open = $selected === (int) $b['id']; ?>
              <article class="booking-card booking-card--<?= e($b['status']) ?> <?= $open ? 'is-open' : '' ?>">
                <a class="booking-card__summary" href="<?= e(url('views/admin/admin_bookings.php?date=' . $date . '&booking=' . $b['id'] . '#b' . $b['id'])) ?>" id="b<?= (int) $b['id'] ?>">
                  <div>
                    <strong><?= e($b['service_name']) ?></strong>
                    <span><?= e($b['customer']) ?> · <?= e($b['vehicle_label']) ?></span>
                    <span class="muted small"><?= icon('wrench') ?> <?= $b['technician_name'] ? e($b['technician_name']) . ($b['status'] === 'pending' ? ' (requested, not yet accepted)' : '') : 'No technician yet' ?></span>
                  </div>
                  <span><?= status_badge($b['status']) ?><?php if ($b['payment_status'] === 'paid'): ?> <span class="status status--paid">Paid <?= e(money($b['amount_paid'])) ?></span><?php endif; ?></span>
                </a>
                <?php if ($open): ?>
                  <div class="booking-card__detail">
                    <dl class="detail-list detail-list--inline">
                      <dt>Ref</dt><dd><code><?= e($b['booking_ref']) ?></code></dd>
                      <dt>Phone</dt><dd><?= $b['customer_phone'] ? '<a class="text-link" href="tel:' . e($b['customer_phone']) . '">' . e($b['customer_phone']) . '</a>' : '—' ?></dd>
                      <dt>Duration</dt><dd><?= (int) $b['duration_minutes'] ?> min</dd>
                      <dt>Technician</dt><dd><?= $b['technician_name'] ? e($b['technician_name']) . ($b['accepted_at'] ? ' · accepted ' . e(format_date($b['accepted_at'], 'j M, g:ia')) : ' · not accepted yet') : '—' ?></dd>
                      <?php if ($b['payment_status'] === 'paid'): ?>
                        <dt>Paid</dt><dd><strong><?= e(money($b['amount_paid'])) ?></strong> · <?= e(ucwords(str_replace('_', ' ', (string) $b['payment_method']))) ?> · <?= e(format_date($b['paid_at'], 'j M, g:ia')) ?></dd>
                      <?php endif; ?>
                      <?php if ($b['customer_notes']): ?><dt>Customer note</dt><dd><?= e($b['customer_notes']) ?></dd><?php endif; ?>
                    </dl>
                    <form class="admin-form" method="post" action="<?= e(url('actions/admin_bookings_action.php')) ?>">
                      <?= csrf_field() ?>
                      <input type="hidden" name="op" value="update"><input type="hidden" name="id" value="<?= (int) $b['id'] ?>">
                      <input type="hidden" name="return" value="views/admin/admin_bookings.php?date=<?= e($date) ?>&booking=<?= (int) $b['id'] ?>">
                      <div class="status-picker" role="radiogroup" aria-label="Status">
                        <?php foreach (Booking::STATUSES as $s): ?>
                          <label><input type="radio" name="status" value="<?= e($s) ?>" <?= $b['status'] === $s ? 'checked' : '' ?>><span class="status status--<?= e($s) ?>"><?= e(ucfirst(str_replace('_', ' ', $s))) ?></span></label>
                        <?php endforeach; ?>
                      </div>
                      <div class="field"><label for="tech<?= (int) $b['id'] ?>">Technician</label>
                        <select id="tech<?= (int) $b['id'] ?>" name="technician_id">
                          <option value="">Open (any technician can accept)</option>
                          <?php foreach ($technicians as $t): ?>
                            <option value="<?= (int) $t['id'] ?>" <?= (int) $b['technician_id'] === (int) $t['id'] ? 'selected' : '' ?>><?= e($t['first_name'] . ' ' . $t['last_name']) ?></option>
                          <?php endforeach; ?>
                        </select>
                        <p class="hint">Technicians accept and complete jobs from their own dashboard. Choosing one here sends the job to them as a request.</p></div>
                      <div class="form-row">
                        <div class="field"><label for="note<?= (int) $b['id'] ?>">Update for customer <span class="muted">(shown on their timeline)</span></label>
                          <input id="note<?= (int) $b['id'] ?>" name="note" maxlength="255" placeholder="e.g. Car is on the lift, brake pads being replaced"></div>
                        <div class="field"><label for="quote<?= (int) $b['id'] ?>">Quoted price (GHS)</label>
                          <input id="quote<?= (int) $b['id'] ?>" name="quoted_price" inputmode="decimal" value="<?= e((string) ($b['quoted_price'] ?? '')) ?>"></div>
                      </div>
                      <div class="field"><label for="an<?= (int) $b['id'] ?>">Internal notes <span class="muted">(staff only)</span></label>
                        <textarea id="an<?= (int) $b['id'] ?>" name="admin_notes" rows="2" maxlength="500"><?= e($b['admin_notes'] ?? '') ?></textarea></div>
                      <button class="btn btn--red btn--sm" type="submit">Save update</button>
                    </form>
                    <?php if ($history): ?>
                      <h3 class="small-heading">History</h3>
                      <ul class="history">
                        <?php foreach ($history as $h): ?>
                          <li><?= status_badge($h['status']) ?><span><?= e($h['note'] ?? '') ?></span>
                            <time class="muted small"><?= e(format_date($h['created_at'], 'j M, g:ia')) ?><?= $h['changed_by_name'] ? ' · ' . e($h['changed_by_name']) : '' ?></time></li>
                        <?php endforeach; ?>
                      </ul>
                    <?php endif; ?>
                  </div>
                <?php endif; ?>
              </article>
            <?php endforeach; ?>
          </div>
        </li>
      <?php endforeach; ?>
    </ol>
  </section>

  <aside class="admin-form-side">
    <section class="panel">
      <div class="panel__head"><h2 class="h4">Awaiting confirmation</h2><span class="status status--pending"><?= count($pending) ?></span></div>
      <?php if (!$pending): ?>
        <p class="muted small">Nothing waiting. All upcoming bookings are confirmed.</p>
      <?php else: ?>
        <ul class="booking-list booking-list--compact">
          <?php foreach ($pending as $p): ?>
            <li>
              <div class="booking-list__date"><span><?= e(format_date($p['booking_date'], 'M')) ?></span><strong><?= e(format_date($p['booking_date'], 'j')) ?></strong></div>
              <a class="booking-list__body" href="<?= e(url('views/admin/admin_bookings.php?date=' . $p['booking_date'] . '&booking=' . $p['id'] . '#b' . $p['id'])) ?>">
                <strong><?= e($p['service_name']) ?></strong>
                <span class="muted"><?= e(date('g:i a', strtotime($p['time_slot']))) ?> · <?= e($p['customer']) ?></span>
              </a>
            </li>
          <?php endforeach; ?>
        </ul>
      <?php endif; ?>
    </section>
  </aside>
</div>

<?php view('layout/admin_footer'); ?>
