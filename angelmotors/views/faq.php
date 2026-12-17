<?php
/*
 * AI Declaration
 * AI Usage: 30%
 * Reason: I understood the core concepts from the labs. AI was used to
 * help implement them correctly and efficiently.
 */
require_once __DIR__ . '/../settings/core.php';

$groups = (new Faq())->grouped();

// Structured data so search engines can show the questions in results.
$schema = ['@context' => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => []];
foreach ($groups as $items) {
    foreach ($items as $f) {
        $schema['mainEntity'][] = ['@type' => 'Question', 'name' => $f['question'], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f['answer']]];
    }
}

// Data for the page below.
extract([
    'title'           => 'Frequently asked questions',
    'nav'             => 'faq',
    'metaDescription' => 'Answers about ordering car parts, delivery, payment, vehicle fitment, servicing and returns at AngelMotors.',
    'groups'          => $groups,
    'schema'          => $schema,
]);

view('layout/header', ['title' => $title, 'nav' => $nav, 'metaDescription' => $metaDescription]);

$icons = [
    'Orders & delivery' => 'truck', 'Payments' => 'card', 'Parts & fitment' => 'car',
    'Servicing & bookings' => 'wrench', 'Returns & warranty' => 'refresh', 'Your account' => 'user',
];
$anchor = fn (string $cat) => 'faq-' . slugify($cat);
$phone = (string) config('business.phone', '');
$whatsapp = preg_replace('/\D/', '', (string) config('business.whatsapp', ''));
$email = (string) config('business.email', '');
// Escape an answer, then turn the business phone and email into WhatsApp / mail links.
$answerHtml = function (string $text) use ($phone, $email): string {
    $html = nl2br(e($text));
    $links = [];
    if ($phone !== '') {
        $links[e($phone)] = '<a href="https://wa.me/' . e(preg_replace('/\D/', '', $phone)) . '" target="_blank" rel="noopener">' . e($phone) . '</a>';
    }
    if ($email !== '') {
        $links[e($email)] = '<a href="mailto:' . e($email) . '">' . e($email) . '</a>';
    }
    return strtr($html, $links);
};
$total = array_sum(array_map('count', $groups));
?>
<script type="application/ld+json"><?= json_for_script($schema) ?></script>

<section class="faq-hero">
  <div class="container">
    <div class="faq-hero__inner">
      <nav class="breadcrumb" aria-label="Breadcrumb"><a href="<?= e(url('index.php')) ?>">Home</a><span>/</span><span aria-current="page">FAQ</span></nav>
      <h1 class="faq-hero__title">How can we help?</h1>
      <p>Quick answers about orders, delivery, payments, fitment and servicing.</p>
      <label class="faq-search">
        <?= icon('search') ?>
        <span class="sr-only">Search questions</span>
        <input type="search" placeholder="Search questions, e.g. delivery, warranty, MoMo" data-faq-search autocomplete="off">
      </label>
      <p class="faq-search__count muted small" data-faq-count aria-live="polite"><?= $total ?> questions</p>
    </div>
  </div>
</section>

<section class="section section--tight">
  <div class="container faq-layout" data-faq>
    <aside class="faq-nav" aria-label="FAQ topics">
      <p class="small-heading">Topics</p>
      <?php foreach ($groups as $cat => $items): ?>
        <a href="#<?= e($anchor($cat)) ?>"><span class="faq-nav__icon"><?= icon($icons[$cat] ?? 'info') ?></span><span><?= e($cat) ?></span><em><?= count($items) ?></em></a>
      <?php endforeach; ?>
    </aside>

    <div class="faq-groups">
      <?php foreach ($groups as $cat => $items): ?>
        <section class="faq-group" id="<?= e($anchor($cat)) ?>" data-faq-group>
          <h2 class="faq-group__title"><span class="faq-nav__icon"><?= icon($icons[$cat] ?? 'info') ?></span><?= e($cat) ?></h2>
          <?php foreach ($items as $i => $f): ?>
            <details class="faq-item" data-faq-item <?= $i === 0 && $cat === array_key_first($groups) ? 'open' : '' ?>>
              <summary><?= e($f['question']) ?><span class="faq-item__toggle" aria-hidden="true"></span></summary>
              <div class="faq-item__answer"><p><?= $answerHtml($f['answer']) ?></p></div>
            </details>
          <?php endforeach; ?>
        </section>
      <?php endforeach; ?>

      <div class="empty empty--large" data-faq-empty hidden>
        <span class="empty__icon"><?= icon('search') ?></span>
        <h2 class="h3">No matching questions</h2>
        <p class="muted">Try another word, or ask us directly below.</p>
      </div>

      <div class="faq-help">
        <div>
          <p class="eyebrow">Still need help?</p>
          <h2 class="h3">Talk to a real person</h2>
          <p>Our team is happy to check a part, a price or a booking for you.</p>
        </div>
        <div class="faq-help__actions">
          <?php if ($phone): ?><a class="btn btn--red" href="https://wa.me/<?= e(preg_replace('/\D/', '', $phone)) ?>" target="_blank" rel="noopener"><?= icon('phone') ?> Call <?= e($phone) ?></a><?php endif; ?>
          <?php if ($whatsapp): ?><a class="btn btn--outline-light" href="https://wa.me/<?= e($whatsapp) ?>" target="_blank" rel="noopener"><?= icon('whatsapp') ?> WhatsApp</a><?php endif; ?>
          <a class="btn btn--outline-light" href="<?= e(url('views/contact.php#message')) ?>"><?= icon('mail') ?> Send a message</a>
        </div>
      </div>
    </div>
  </div>
</section>

<?php view('layout/footer'); ?>
