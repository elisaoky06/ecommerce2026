<?php
/*
 * AI Declaration
 * AI Usage: 30%
 * Reason: I understood the core concepts from the labs. AI was used to
 * help implement them correctly and efficiently.
 */
/**
 * Image credits. Creative Commons licences require attribution, so every
 * third-party photo used on the site is listed here with its licence and source.
 */
require_once __DIR__ . '/../settings/core.php';

$file = APP_ROOT . '/images/products/credits.json';
$credits = is_file($file) ? (json_decode((string) file_get_contents($file), true) ?: []) : [];

view('layout/header', ['title' => 'Image credits']);
?>
<section class="section section--tight">
  <div class="container credits">
    <nav class="breadcrumb" aria-label="Breadcrumb"><a href="<?= e(url('index.php')) ?>">Home</a><span>/</span><span aria-current="page">Image credits</span></nav>
    <h1 class="h2">Image credits</h1>
    <p class="muted">Workshop, car and team photos are from <a class="text-link" href="https://unsplash.com" target="_blank" rel="noopener">Unsplash</a>, used under the Unsplash License. Product photos below are shown under Creative Commons licences, unmodified apart from resizing. Product photos are illustrative and may not show the exact item.</p>
    <div class="credits-grid">
      <?php foreach ($credits as $c): ?>
        <figure class="credit">
          <img src="<?= e(url($c['file'])) ?>" alt="" loading="lazy">
          <figcaption>
            <strong><?= e($c['title'] ?: 'Untitled') ?></strong>
            <span>by <?= e($c['creator'] ?: 'Unknown') ?></span>
            <span><a class="text-link" href="<?= e($c['license_url']) ?>" target="_blank" rel="noopener license"><?= e($c['license']) ?></a> ·
              <a class="text-link" href="<?= e($c['source']) ?>" target="_blank" rel="noopener">Source</a></span>
          </figcaption>
        </figure>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php view('layout/footer'); ?>
