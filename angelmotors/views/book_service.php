<?php
/*
 * AI Declaration
 * AI Usage: 30%
 * Reason: I understood the core concepts from the labs. AI was used to
 * help implement them correctly and efficiently.
 */

require_once __DIR__ . '/../settings/core.php';

$services = (new Service())->active();
$user = Auth::user();

// Prefill: validation errors (old input) > a guest's saved draft from before logging in > ?service=slug
$prefill = $_SESSION['_old'] ?? [];
if (!$prefill && !empty($_SESSION['booking_draft']) && $user) {
    $prefill = $_SESSION['booking_draft'];
}
unset($_SESSION['booking_draft']);
if (empty($prefill['service_id']) && ($slug = input_str($_GET, 'service')) !== '') {
    foreach ($services as $s) {
        if ($s['slug'] === $slug) {
            $prefill['service_id'] = (string) $s['id'];
        }
    }
}

$availability = (new Booking())->availability();
$dates = [];
foreach (Schedule::bookableDates() as $d) {
    $key = $d->format('Y-m-d');
    $free = array_sum($availability[$key] ?? []);
    $dates[] = [
        'key'    => $key,
        'dow'    => $d->format('D'),
        'day'    => $d->format('j'),
        'month'  => $d->format('M'),
        'closed' => Schedule::isClosed($d),
        'free'   => $free,
        'label'  => $d->format('l j F'),
        'ym'     => $d->format('Y-m'),
        'dow_n'  => (int) $d->format('N'),
        'today'  => $key === date('Y-m-d'),
    ];
}
// Show slot labels in the page so JS can render times without date maths.
$slotLabels = [];
foreach (Schedule::slots() as $s) {
    $slotLabels[$s] = Schedule::label($s);
}

// Data for the page below.
extract([
    'title'        => 'Book a service',
    'nav'          => 'book',
    'services'     => $services,
    'user'         => $user,
    'garage'       => $user ? (new VehicleCatalog())->forUser((int) $user['id']) : [],
    'finder'       => (new VehicleCatalog())->finderData(),
    'availability' => $availability,
    'slotLabels'   => $slotLabels,
    'dates'        => $dates,
    'prefill'      => $prefill,
    'errors'       => take_errors(),
    'bays'         => Schedule::bays(),
]);

view('layout/header', ['title' => $title, 'nav' => $nav]);

$p = fn (string $k, string $d = '') => (string) ($prefill[$k] ?? $d);
$err = fn (string $k) => isset($errors[$k]) ? 'has-error' : '';
$selService = $p('service_id');
$selVehicle = $p('vehicle_id', $garage ? (string) $garage[0]['id'] : '');
$usingSaved = $garage && $selVehicle !== '' && $selVehicle !== 'new';
$prefVehicle = ['make_id' => (int) $p('make'), 'model_id' => (int) $p('model'), 'year' => (int) $p('year')];
$needsPhone = $user && empty($user['phone']);
?>

<section>
  <div class="container">
    <div class="page-banner">
      <img class="page-banner__bg" src="<?= e(asset('images/photos/hero-mechanic.jpg')) ?>" alt="">
      <nav class="breadcrumb" aria-label="Breadcrumb"><a href="<?= e(url('index.php')) ?>">Home</a><span>/</span><span aria-current="page">Book a service</span></nav>
      <h1 class="h1">Book a service</h1>
      <p>Pick a service, tell us about your car and choose a time. We'll confirm, and you can follow every stage online.</p>
    </div>
  </div>
</section>

<section class="section section--tight" id="booking">
  <div class="container">
    <form class="checkout-layout booking-form" method="post" action="<?= e(url('actions/booking_action.php')) ?>" novalidate data-booking>
      <?= csrf_field() ?>
      <input type="hidden" name="op" value="create">
      <script type="application/json" data-availability><?= json_for_script(['slots' => $availability, 'labels' => $slotLabels, 'bays' => $bays]) ?></script>

      <div class="checkout-main">
        <!-- 1. Service -->
        <section class="panel checkout-block <?= $err('service_id') ?>">
          <h2 class="h4"><span class="step-num">1</span> Choose a service</h2>
          <?= field_error($errors, 'service_id') ?>
          <div class="service-picker">
            <?php foreach ($services as $s): ?>
              <label class="service-option">
                <input type="radio" name="service_id" value="<?= (int) $s['id'] ?>" <?= (string) $s['id'] === $selService ? 'checked' : '' ?> required
                       data-service-name="<?= e($s['name']) ?>"
                       data-service-price="<?= $s['price_from'] !== null ? e('From ' . money($s['price_from'])) : 'Quote on inspection' ?>"
                       data-service-duration="<?= (int) $s['duration_minutes'] ?>"
                       data-service-photo="<?= e(service_photo($s)) ?>">
                <span class="service-option__body">
                  <span class="service-option__photo"><img src="<?= e(service_photo($s)) ?>" alt="" loading="lazy"></span>
                  <span class="service-option__text">
                    <strong><?= e($s['name']) ?></strong>
                    <small><?= e($s['short_description'] ?? '') ?></small>
                    <span class="service-option__meta">
                      <em><?= $s['price_from'] !== null ? 'From ' . e(money($s['price_from'])) : 'Quote on inspection' ?></em>
                      <span><?= icon('clock') ?> ~<?= (int) $s['duration_minutes'] >= 60 ? rtrim(rtrim(number_format($s['duration_minutes'] / 60, 1), '0'), '.') . ' h' : (int) $s['duration_minutes'] . ' min' ?></span>
                    </span>
                  </span>
                  <span class="service-option__check"><?= icon('check') ?></span>
                </span>
              </label>
            <?php endforeach; ?>
          </div>
        </section>

        <!-- 2. Vehicle -->
        <section class="panel checkout-block <?= $err('vehicle') ?: $err('registration') ?>">
          <h2 class="h4"><span class="step-num">2</span> Your vehicle</h2>
          <?= field_error($errors, 'vehicle') ?>
          <?php if ($garage): ?>
            <div class="vehicle-options">
              <?php foreach ($garage as $g): ?>
                <label class="vehicle-option">
                  <input type="radio" name="vehicle_id" value="<?= (int) $g['id'] ?>" <?= (string) $g['id'] === $selVehicle ? 'checked' : '' ?> data-vehicle-choice
                         data-vehicle-label="<?= e($g['year'] . ' ' . $g['make_name'] . ' ' . $g['model_name']) ?>">
                  <span><?= icon('car') ?><span><strong><?= e($g['year'] . ' ' . $g['make_name'] . ' ' . $g['model_name']) ?></strong>
                    <small><?= e(trim(($g['nickname'] ?? '') . ' ' . ($g['registration_number'] ?? ''))) ?: 'Saved vehicle' ?></small></span></span>
                </label>
              <?php endforeach; ?>
              <label class="vehicle-option">
                <input type="radio" name="vehicle_id" value="new" <?= $usingSaved ? '' : 'checked' ?> data-vehicle-choice data-vehicle-new>
                <span><?= icon('wrench') ?><span><strong>Another vehicle</strong><small>Enter make, model and year</small></span></span>
              </label>
            </div>
          <?php endif; ?>

          <div class="vehicle-new" data-vehicle-new-fields <?= $usingSaved ? 'hidden' : '' ?>>
            <div class="vehicle-new__finder" data-finder>
              <script type="application/json" data-finder-data><?= json_for_script($finder['models']) ?></script>
              <?php
                $selMake = $prefVehicle['make_id'];
                $modelsForMake = $selMake ? ($finder['models'][$selMake] ?? []) : [];
                $years = [];
                foreach ($modelsForMake as $m) {
                    if ($m['id'] === $prefVehicle['model_id']) { $years = range($m['to'], $m['from']); }
                }
              ?>
              <label class="field"><span class="field__label">Make</span>
                <select name="make" data-finder-make>
                  <option value="">Make</option>
                  <?php foreach ($finder['makes'] as $mk): ?><option value="<?= (int) $mk['id'] ?>" <?= (int) $mk['id'] === $selMake ? 'selected' : '' ?>><?= e($mk['name']) ?></option><?php endforeach; ?>
                </select></label>
              <label class="field"><span class="field__label">Model</span>
                <select name="model" data-finder-model <?= $selMake ? '' : 'disabled' ?>>
                  <option value="">Model</option>
                  <?php foreach ($modelsForMake as $m): ?><option value="<?= (int) $m['id'] ?>" <?= $m['id'] === $prefVehicle['model_id'] ? 'selected' : '' ?>><?= e($m['name']) ?></option><?php endforeach; ?>
                </select></label>
              <label class="field"><span class="field__label">Year</span>
                <select name="year" data-finder-year <?= $years ? '' : 'disabled' ?>>
                  <option value="">Year</option>
                  <?php foreach ($years as $y): ?><option value="<?= $y ?>" <?= $y === $prefVehicle['year'] ? 'selected' : '' ?>><?= $y ?></option><?php endforeach; ?>
                </select></label>
            </div>
            <div class="form-grid">
              <div class="field <?= $err('registration') ?>">
                <label for="registration">Number plate <span class="muted">(optional)</span></label>
                <input id="registration" name="registration" maxlength="20" placeholder="GR 1234-21" value="<?= e($p('registration')) ?>">
                <?= field_error($errors, 'registration') ?>
              </div>
              <?php if ($user): ?>
                <label class="switch switch--inline"><input type="checkbox" name="save_vehicle" value="1" <?= $p('save_vehicle', '1') ? 'checked' : '' ?>><span></span><div><strong>Save to My garage</strong><small>Faster bookings and parts search next time</small></div></label>
              <?php endif; ?>
            </div>
            <p class="muted small">Car not listed? Choose the closest model and tell us in the notes, or <a class="text-link" href="<?= e(url('views/contact.php')) ?>">contact us</a>.</p>
          </div>
        </section>

        <!-- 3. Date & time -->
        <section class="panel checkout-block <?= $err('when') ?>">
          <h2 class="h4"><span class="step-num">3</span> Pick a date and time</h2>
          <?= field_error($errors, 'when') ?>
          <?php
            // Group bookable days by month for the calendar.
            $months = [];
            foreach ($dates as $d) { $months[$d['ym']][(int) $d['day']] = $d; }
            $selYm = $p('date') !== '' ? substr($p('date'), 0, 7) : array_key_first($months);
          ?>
          <div class="when">
            <div class="cal" data-calendar>
              <?php $mi = 0; foreach ($months as $ym => $days): $first = new DateTimeImmutable($ym . '-01'); $mi++; ?>
                <div class="cal__month" data-cal-month <?= $ym === $selYm ? '' : 'hidden' ?>>
                  <div class="cal__head">
                    <button type="button" class="cal__nav" data-cal-prev aria-label="Previous month" <?= $mi === 1 ? 'disabled' : '' ?>><?= icon('arrow-left') ?></button>
                    <strong><?= e($first->format('F Y')) ?></strong>
                    <button type="button" class="cal__nav" data-cal-next aria-label="Next month" <?= $mi === count($months) ? 'disabled' : '' ?>><?= icon('arrow-right') ?></button>
                  </div>
                  <div class="cal__grid" role="radiogroup" aria-label="<?= e($first->format('F Y')) ?>">
                    <?php foreach (['Mo', 'Tu', 'We', 'Th', 'Fr', 'Sa', 'Su'] as $wd): ?><span class="cal__wd"><?= $wd ?></span><?php endforeach; ?>
                    <?php for ($i = 1; $i < (int) $first->format('N'); $i++): ?><span></span><?php endfor; ?>
                    <?php for ($day = 1; $day <= (int) $first->format('t'); $day++): $d = $days[$day] ?? null; ?>
                      <?php if (!$d): $isPast = $first->format('Y-m-') . str_pad((string) $day, 2, '0', STR_PAD_LEFT) < date('Y-m-d'); ?>
                        <span class="cal__day is-out <?= $isPast ? 'is-past' : '' ?>" <?= $isPast ? 'aria-disabled="true"' : '' ?>><?= $day ?></span>
                      <?php else: $off = $d['closed'] || $d['free'] < 1; ?>
                        <label class="cal__day <?= $off ? 'is-off' : '' ?> <?= $d['today'] ? 'is-today' : '' ?>" title="<?= e($d['label'] . ' · ' . ($d['closed'] ? 'Closed' : ($d['free'] < 1 ? 'Fully booked' : $d['free'] . ' slots free'))) ?>">
                          <input type="radio" name="date" value="<?= e($d['key']) ?>" <?= $off ? 'disabled' : '' ?> <?= $p('date') === $d['key'] ? 'checked' : '' ?> data-date-label="<?= e($d['label']) ?>">
                          <span><?= $day ?><i></i></span>
                        </label>
                      <?php endif; ?>
                    <?php endfor; ?>
                  </div>
                  <p class="cal__legend"><span><i class="dot-free"></i> Free</span><span><i class="dot-off"></i> Closed / full</span></p>
                </div>
              <?php endforeach; ?>
            </div>

            <div class="clock-wrap">
              <div class="clock" data-slots data-selected="<?= e($p('slot')) ?>" aria-live="polite">
                <div class="clock__face" data-clock-face>
                  <?php for ($h = 1; $h <= 12; $h++): ?><span class="clock__tick" style="--a: <?= $h * 30 ?>deg"></span><?php endfor; ?>
                  <span class="clock__hand" data-clock-hand></span>
                  <span class="clock__center"></span>
                  <div class="clock__readout" data-clock-readout><small>Time</small><strong>--:--</strong></div>
                </div>
                <p class="muted small clock__hint" data-clock-hint>Choose a date to see available times.</p>
              </div>
            </div>
          </div>
          <noscript><p class="notice">Please enable JavaScript to see times, or call us to book.</p></noscript>
        </section>

        <!-- 4. Notes -->
        <section class="panel checkout-block <?= $err('phone') ?>">
          <h2 class="h4"><span class="step-num">4</span> Anything we should know?</h2>
          <?php if ($needsPhone): ?>
            <div class="field <?= $err('phone') ?>">
              <label for="phone">Phone number <span class="muted">(so we can confirm your booking)</span></label>
              <input id="phone" name="phone" type="tel" autocomplete="tel" placeholder="024 123 4567" value="<?= e($p('phone')) ?>" required>
              <?= field_error($errors, 'phone') ?>
            </div>
          <?php endif; ?>
          <?php $technicians = (new User())->technicians(); ?>
          <?php if ($technicians): ?>
            <div class="field <?= $err('technician_id') ?>">
              <label for="technician_id">Technician <span class="muted">(optional)</span></label>
              <select id="technician_id" name="technician_id">
                <option value="">Any available technician</option>
                <?php foreach ($technicians as $t): ?>
                  <option value="<?= (int) $t['id'] ?>" <?= $p('technician_id') === (string) $t['id'] ? 'selected' : '' ?>><?= e($t['first_name'] . ' ' . $t['last_name']) ?></option>
                <?php endforeach; ?>
              </select>
              <p class="hint">Your technician confirms the booking. If they're busy, another technician will take it.</p>
              <?= field_error($errors, 'technician_id') ?>
            </div>
          <?php endif; ?>
          <div class="field">
            <label for="notes">Describe the problem or request <span class="muted">(optional)</span></label>
            <textarea id="notes" name="notes" rows="4" maxlength="500" placeholder="e.g. Squeaking from the front left wheel when braking. Car has done about 85,000 km."><?= e($p('notes')) ?></textarea>
          </div>
        </section>
      </div>

      <!-- Summary -->
      <aside class="order-summary panel booking-summary">
        <div class="booking-summary__photo" data-sum-photo-wrap hidden><img alt="" data-sum-photo></div>
        <h2 class="h4">Your booking</h2>
        <dl class="booking-summary__list">
          <dt><?= icon('wrench') ?> Service</dt><dd data-sum-service>Not chosen yet</dd>
          <dt><?= icon('tag') ?> Price</dt><dd data-sum-price>—</dd>
          <dt><?= icon('clock') ?> Takes about</dt><dd data-sum-duration>—</dd>
          <dt><?= icon('car') ?> Vehicle</dt><dd data-sum-vehicle>—</dd>
          <dt><?= icon('calendar') ?> When</dt><dd data-sum-when>—</dd>
        </dl>
        <p class="muted small">Prices are starting prices. We'll inspect your car and agree the final price with you before any extra work.</p>
        <?php if ($user): ?>
          <button class="btn btn--red btn--lg btn--block" type="submit">Confirm booking <?= icon('arrow-right') ?></button>
        <?php else: ?>
          <button class="btn btn--red btn--lg btn--block" type="submit">Log in to confirm <?= icon('arrow-right') ?></button>
          <p class="muted small center">Your choices are kept while you log in or create an account.</p>
        <?php endif; ?>
        <ul class="summary-perks">
          <li><?= icon('shield') ?> Genuine parts used</li>
          <li><?= icon('check-circle') ?> Track progress online</li>
          <li><?= icon('phone') ?> Free to cancel before we start</li>
        </ul>
      </aside>
    </form>
  </div>
</section>

<?php view('layout/footer'); ?>
