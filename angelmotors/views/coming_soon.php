<?php
/*
 * AI Declaration
 * AI Usage: 30%
 * Reason: I understood the core concepts from the labs. AI was used to
 * help implement them correctly and efficiently.
 */
/**
 * TEMPORARY placeholder for features built in later steps.
 * Each link that points here is replaced as its step is completed, then this file is deleted.
 */
require_once __DIR__ . '/../settings/core.php';

$features = [
    'pricing' => ['Transparent pricing', '', 'tag', 'A full breakdown of our labour rates and service prices is coming soon.'],
];
$key = input_str($_GET, 'feature');
[$heading, $nav, $ico, $text] = $features[$key] ?? ['Coming soon', '', 'info', 'This page is being built.'];

$phone = (string) config('business.phone', '');
$whatsapp = preg_replace('/\D/', '', (string) config('business.whatsapp', ''));

view('layout/header', ['title' => $heading, 'nav' => $nav]);
?>
<section class="section">
  <div class="container error-page">
    <span class="empty__icon empty__icon--lg"><?= icon($ico) ?></span>
    <h1 class="h2"><?= e($heading) ?></h1>
    <p class="muted"><?= e($text) ?></p>
    <div class="error-page__actions">
      <?php if ($phone): ?><a class="btn btn--red" href="https://wa.me/<?= e(preg_replace('/\D/', '', $phone)) ?>" target="_blank" rel="noopener"><?= icon('phone') ?> <?= e($phone) ?></a><?php endif; ?>
      <?php if ($whatsapp): ?><a class="btn btn--dark" href="https://wa.me/<?= e($whatsapp) ?>" target="_blank" rel="noopener"><?= icon('whatsapp') ?> WhatsApp us</a><?php endif; ?>
      <a class="btn btn--outline" href="<?= e(url('views/shop.php')) ?>">Browse parts</a>
    </div>
  </div>
</section>
<?php view('layout/footer'); ?>
