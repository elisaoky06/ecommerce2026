<?php
view('layouts/admin_header', ['title' => $title, 'section' => $section]);
$link = fn (DateTimeImmutable $d) => url('admin/bookings.php?date=' . $d->format('Y-m-d'));
$today = date('Y-m-d');
?>

<div class="schedule-head">
  <div class="schedule-head__nav">
    <a class="round-btn" href="<?= e($link($day->modify('-1 day'))) ?>" aria-label="Previous day"><?= icon('arrow-left') ?></a>
    <div>
      <h2 class="h3"><?= e($day->format('l j F Y')) ?></h2>
      <span class="muted small"><?= $dayCount ?> booking<?= $dayCount === 1 ? '' : 's' ?> · <?= $bays ?> bay<?= $bays === 1 ? '' : 's' ?> per slot<?= $date === $today ? ' · Today' : '' ?></span>
    </div>
    <a class="round-btn" href="<?= e($link($day->modify('+1 day'))) ?>" aria-label="Next day"><?= icon('arrow-right') ?></a>
  </div>
  <form class="schedule-head__jump" method="get" action="<?= e(url('admin/bookings.php')) ?>">
    <label class="sr-only" for="jump">Go to date</label>
    <input id="jump" type="date" name="date" value="<?= e($date) ?>" data-autosubmit-change>
    <?php if ($date !== $today): ?><a class="btn btn--light btn--sm" href="<?= e(url('admin/bookings.php')) ?>">Today</a><?php endif; ?>
  </form>
</div>

<div class="week-strip">
  <?php for ($i = 0; $i < 7; $i++): $d = $weekStart->modify("+{$i} days"); $key = $d->format('Y-m-d'); $n = (int) ($weekCounts[$key] ?? 0); ?>
    <a href="<?= e($link($d)) ?>" class="<?= $key === $date ? 'is-active' : '' ?> <?= $key === $today ? 'is-today' : '' ?>">
      <span><?= e($d->format('D')) ?></span><strong><?= e($d->format('j')) ?></strong>
      <em><?= $n ? $n . ' booked' : '—' ?></em>
    </a>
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
                <a class="booking-card__summary" href="<?= e(url('admin/bookings.php?date=' . $date . '&booking=' . $b['id'] . '#b' . $b['id'])) ?>" id="b<?= (int) $b['id'] ?>">
                  <div>
                    <strong><?= e($b['service_name']) ?></strong>
                    <span><?= e($b['customer']) ?> · <?= e($b['vehicle_label']) ?></span>
                  </div>
                  <?= status_badge($b['status']) ?>
                </a>
                <?php if ($open): ?>
                  <div class="booking-card__detail">
                    <dl class="detail-list detail-list--inline">
                      <dt>Ref</dt><dd><code><?= e($b['booking_ref']) ?></code></dd>
                      <dt>Phone</dt><dd><?= $b['customer_phone'] ? '<a class="text-link" href="tel:' . e($b['customer_phone']) . '">' . e($b['customer_phone']) . '</a>' : '—' ?></dd>
                      <dt>Duration</dt><dd><?= (int) $b['duration_minutes'] ?> min</dd>
                      <?php if ($b['customer_notes']): ?><dt>Customer note</dt><dd><?= e($b['customer_notes']) ?></dd><?php endif; ?>
                    </dl>
                    <form class="admin-form" method="post" action="<?= e(url('actions/admin/bookings.php')) ?>">
                      <?= csrf_field() ?>
                      <input type="hidden" name="op" value="update"><input type="hidden" name="id" value="<?= (int) $b['id'] ?>">
                      <input type="hidden" name="return" value="admin/bookings.php?date=<?= e($date) ?>&booking=<?= (int) $b['id'] ?>">
                      <div class="status-picker" role="radiogroup" aria-label="Status">
                        <?php foreach (Booking::STATUSES as $s): ?>
                          <label><input type="radio" name="status" value="<?= e($s) ?>" <?= $b['status'] === $s ? 'checked' : '' ?>><span class="status status--<?= e($s) ?>"><?= e(ucfirst(str_replace('_', ' ', $s))) ?></span></label>
                        <?php endforeach; ?>
                      </div>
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
              <a class="booking-list__body" href="<?= e(url('admin/bookings.php?date=' . $p['booking_date'] . '&booking=' . $p['id'] . '#b' . $p['id'])) ?>">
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

<?php view('layouts/admin_footer'); ?>
