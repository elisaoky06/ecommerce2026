<?php
/*
 * AI Declaration
 * AI Usage: 30%
 * Reason: I understood the core concepts from the labs. AI was used to
 * help implement them correctly and efficiently.
 */
require_once __DIR__ . '/../settings/core.php';

// Data for the page below.
extract([
    'title'           => 'Contact us',
    'nav'             => 'contact',
    'maps'            => true,
    'metaDescription' => 'Visit, call or message AngelMotors. Find our workshop on the map and get directions.',
    'errors'          => take_errors(),
    'user'            => Auth::user(),
    'shop'            => shop_location(),
]);

view('layout/header', ['title' => $title, 'nav' => $nav, 'maps' => $maps, 'metaDescription' => $metaDescription]);

$phone    = (string) config('business.phone', '');
$email    = (string) config('business.email', '');
$address  = (string) config('business.address', '');
$whatsapp = preg_replace('/\D/', '', (string) config('business.whatsapp', ''));
$socials  = array_filter((array) config('business.socials', []));
$hasOld   = !empty($_SESSION['_old']);
$val = fn (string $k, string $d = '') => $hasOld ? old($k) : $d;
$err = fn (string $k) => isset($errors[$k]) ? 'has-error' : '';
?>

<section class="section contact-page">
  <div class="container">
    <h1 class="contact-title">Contact us</h1>

    <div class="contact-grid">
      <div class="contact-info">
        <p class="contact-info__lead">AngelMotors is on <?= e($address ?: 'Madina, Accra') ?>. You can reach us by phone, email or WhatsApp, or simply walk in.</p>

        <a class="contact-line contact-line--big" href="<?= e(directions_url()) ?>" target="_blank" rel="noopener">
          <?= e($address) ?> <?= icon('arrow-right') ?>
        </a>
        <p class="contact-hours">Monday – Saturday | 8:00 am – 5:00 pm · Sunday closed</p>

        <?php if ($phone): ?>
          <a class="contact-line" href="https://wa.me/<?= e(preg_replace('/\D/', '', $phone)) ?>" target="_blank" rel="noopener"><?= e($phone) ?> <?= icon('arrow-right') ?></a>
        <?php endif; ?>
        <?php if ($email): ?>
          <a class="contact-line" href="mailto:<?= e($email) ?>"><?= e($email) ?> <?= icon('arrow-right') ?></a>
        <?php endif; ?>
        <?php if ($whatsapp): ?>
          <a class="contact-line" href="https://wa.me/<?= e($whatsapp) ?>" target="_blank" rel="noopener">Chat on WhatsApp <?= icon('arrow-right') ?></a>
        <?php endif; ?>

        <?php if ($socials): ?>
          <div class="contact-socials">
            <?php foreach ($socials as $network => $link): ?>
              <a href="<?= e($link) ?>" target="_blank" rel="noopener" aria-label="<?= e(ucfirst($network)) ?>"><?= icon($network) ?></a>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>

      <form class="contact-form" id="message" method="post" action="<?= e(url('actions/contact_action.php')) ?>" novalidate>
        <?= csrf_field() ?>
        <p class="contact-form__title">Chat with us or fill out this form:</p>
        <!-- Spam trap: real visitors never see or fill this field -->
        <div class="hp" aria-hidden="true"><label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>

        <div class="line-field <?= $err('name') ?>">
          <label class="sr-only" for="cf-name">Name</label>
          <input id="cf-name" name="name" placeholder="Name" maxlength="120" autocomplete="name" required value="<?= e($val('name', $user ? trim($user['first_name'] . ' ' . $user['last_name']) : '')) ?>">
          <?= field_error($errors, 'name') ?>
        </div>
        <div class="line-field <?= $err('email') ?>">
          <label class="sr-only" for="cf-email">Email</label>
          <input id="cf-email" name="email" type="email" placeholder="Email" maxlength="190" autocomplete="email" required value="<?= e($val('email', $user['email'] ?? '')) ?>">
          <?= field_error($errors, 'email') ?>
        </div>
        <div class="line-field <?= $err('phone') ?>">
          <label class="sr-only" for="cf-phone">Phone (optional)</label>
          <input id="cf-phone" name="phone" type="tel" placeholder="Phone (optional)" autocomplete="tel" value="<?= e($val('phone', (string) ($user['phone'] ?? ''))) ?>">
          <?= field_error($errors, 'phone') ?>
        </div>
        <div class="line-field <?= $err('message') ?>">
          <label class="sr-only" for="cf-message">Message</label>
          <textarea id="cf-message" name="message" rows="4" placeholder="How can we help? Tell us the part you need, your car, or the service you're after." maxlength="2000" required><?= e($val('message')) ?></textarea>
          <?= field_error($errors, 'message') ?>
        </div>
        <label class="check check--small <?= $err('consent') ?>">
          <input type="checkbox" name="consent" value="1" <?= $val('consent') ? 'checked' : '' ?> required>
          <span>I agree that AngelMotors may contact me about this message.</span>
        </label>
        <?= field_error($errors, 'consent') ?>
        <button class="btn btn--red" type="submit">Submit</button>
      </form>
    </div>

    <h2 class="contact-title contact-title--sub" id="find-us">How to find us</h2>
    <div class="find-us">
      <div class="map map--wide" data-map data-lat="<?= e((string) $shop['lat']) ?>" data-lng="<?= e((string) $shop['lng']) ?>" data-zoom="<?= (int) $shop['zoom'] ?>" data-label="AngelMotors" data-style="light"></div>
      <a class="btn btn--red btn--sm find-us__open" href="<?= e(directions_url()) ?>" target="_blank" rel="noopener"><?= icon('pin') ?> Open in Google Maps</a>
    </div>
  </div>
</section>

<?php view('layout/footer'); ?>
