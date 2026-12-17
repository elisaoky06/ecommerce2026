<?php
/*
 * AI Declaration
 * AI Usage: 30%
 * Reason: I understood the core concepts from the labs. AI was used to
 * help implement them correctly and efficiently.
 */
?>
<?php view('layout/header', ['title' => 'Access denied']); ?>
<section class="section">
  <div class="container error-page">
    <span class="error-page__code">403</span>
    <h1 class="h2">You don't have access to this page</h1>
    <p class="muted">This area is for AngelMotors staff only.</p>
    <a class="btn btn--red" href="<?= e(url('index.php')) ?>">Back to the shop</a>
  </div>
</section>
<?php view('layout/footer'); ?>
