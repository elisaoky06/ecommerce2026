<?php
/*
 * AI Declaration
 * AI Usage: 30%
 * Reason: I understood the core concepts from the labs. AI was used to
 * help implement them correctly and efficiently.
 */
?>
<?php view('layout/header', ['title' => 'Page not found']); ?>
<section class="section">
  <div class="container error-page">
    <span class="error-page__code">404</span>
    <h1 class="h2"><?= e($message ?? "We couldn't find that page") ?></h1>
    <p class="muted">It may have been moved, or the part is no longer available.</p>
    <div class="error-page__actions">
      <a class="btn btn--red" href="<?= e(url('views/shop.php')) ?>">Browse parts</a>
      <a class="btn btn--outline" href="<?= e(url('index.php')) ?>">Home</a>
    </div>
  </div>
</section>
<?php view('layout/footer'); ?>
