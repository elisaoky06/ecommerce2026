<?php
/*
 * AI Declaration
 * AI Usage: 30%
 * Reason: I understood the core concepts from the labs. AI was used to
 * help implement them correctly and efficiently.
 */
require_once __DIR__ . '/../settings/core.php';

// Policy terms come from config so the business can set its own numbers:
// 'returns' => ['days' => 7, 'refund_days' => 5, 'restocking_fee' => 0]
$terms = [
    'days'           => (int) config('returns.days', 7),
    'refund_days'    => (int) config('returns.refund_days', 5),
    'restocking_fee' => (float) config('returns.restocking_fee', 0),
];

// Data for the page below.
extract([
    'title'           => 'Return policy',
    'metaDescription' => 'How returns, exchanges, refunds and warranty claims work at AngelMotors.',
    'terms'           => $terms,
    'phone'           => (string) config('business.phone', ''),
    'email'           => (string) config('business.email', ''),
    'address'         => (string) config('business.address', ''),
]);

view('layout/header', ['title' => $title, 'metaDescription' => $metaDescription]);
$d = $terms['days'];
$sections = [
    ['01', 'Returns within ' . $d . ' days', [
        'You can return a part within ' . $d . ' days of collecting or receiving it if it is unused, not fitted, and in its original undamaged packaging.',
        'Bring or send the part with your order number (for example AM-261127-4F2A). You can find it in My orders.',
        $terms['restocking_fee'] > 0
            ? 'A restocking fee of ' . money($terms['restocking_fee']) . ' applies to parts returned because you changed your mind.'
            : 'There is no restocking fee.',
    ]],
    ['02', 'Wrong part or doesn\'t fit', [
        'If we supplied the wrong part, or a part listed as fitting your vehicle does not fit, we will exchange it or refund you in full, including any delivery fee.',
        'Please contact us before trying to fit a part you are unsure about. We are happy to check it against your vehicle or number plate.',
    ]],
    ['03', 'Faulty parts and warranty', [
        'If a part is faulty when it arrives, tell us within ' . $d . ' days and we will replace or refund it.',
        'Many parts carry a manufacturer warranty. The warranty period is shown on each product page and starts from the date of purchase.',
        'Warranty does not cover wear and tear, accident damage, or damage caused by incorrect fitting. Parts fitted in our workshop are also covered by our workmanship.',
    ]],
    ['04', 'Items we can\'t take back', [
        'Fluids and oils once opened, and filters, plugs, bulbs and gaskets once fitted.',
        'Electrical parts once fitted or connected, unless they are faulty.',
        'Parts ordered specially for you that we don\'t normally stock, unless they are faulty or wrong.',
    ]],
    ['05', 'How to return', [
        'Call or WhatsApp us, or send a message from the Contact page, with your order number and the reason for the return.',
        'Bring the part to our workshop at ' . $address . ', or we will arrange a collection for delivery orders.',
        'We inspect returned parts before approving a refund or exchange.',
    ]],
    ['06', 'Refunds', [
        'Approved refunds are paid within ' . $terms['refund_days'] . ' working days to the Mobile Money number or card used to pay, or in cash if you paid in store.',
        'Delivery fees are refunded only when the return is because of our mistake or a faulty part.',
    ]],
];
?>

<section class="page-banner-wrap">
  <div class="container">
    <div class="page-banner">
      <nav class="breadcrumb" aria-label="Breadcrumb"><a href="<?= e(url('index.php')) ?>">Home</a><span>/</span><span aria-current="page">Return policy</span></nav>
      <h1 class="h1">Return policy</h1>
      <p>Bought the wrong part, or something isn't right? Here is how returns, exchanges, refunds and warranty work.</p>
    </div>
  </div>
</section>

<section class="section section--tight">
  <div class="container policy">
    <aside class="policy__summary">
      <p class="mono-label">At a glance</p>
      <dl>
        <dt>Return window</dt><dd><?= $d ?> days</dd>
        <dt>Condition</dt><dd>Unused, unfitted, original packaging</dd>
        <dt>Wrong or faulty</dt><dd>Exchange or full refund</dd>
        <dt>Refund time</dt><dd><?= $terms['refund_days'] ?> working days</dd>
      </dl>
      <?php if ($phone): ?><a class="btn btn--dark btn--block" href="https://wa.me/<?= e(preg_replace('/\D/', '', $phone)) ?>" target="_blank" rel="noopener"><?= icon('phone') ?> <?= e($phone) ?></a><?php endif; ?>
      <a class="btn btn--outline btn--block" href="<?= e(url('views/contact.php#message')) ?>">Start a return</a>
    </aside>
    <div class="policy__body">
      <?php foreach ($sections as [$no, $heading, $points]): ?>
        <section class="policy__section">
          <span class="policy__no"><?= $no ?></span>
          <div>
            <h2><?= e($heading) ?></h2>
            <ul><?php foreach ($points as $pt): ?><li><?= e($pt) ?></li><?php endforeach; ?></ul>
          </div>
        </section>
      <?php endforeach; ?>
      <p class="muted small">This policy does not affect your rights under Ghanaian consumer law. Last updated <?= e(date('j F Y', filemtime(__FILE__))) ?>.</p>
    </div>
  </div>
</section>

<?php view('layout/footer'); ?>
