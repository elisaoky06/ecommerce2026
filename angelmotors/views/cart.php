<?php
/*
 * AI Declaration
 * AI Usage: 30%
 * Reason: I understood the core concepts from the labs. AI was used to
 * help implement them correctly and efficiently.
 */
require_once __DIR__ . '/../settings/core.php';

$cart = new Cart();
$summary = $cart->summary();

// Data for the page below.
extract([
    'title'           => 'Your cart',
    'summary'         => $summary,
    'recommendations' => $cart->recommendations($summary['items'], 4),
]);

view('layout/header', ['title' => $title]); ?>

<section class="section section--tight cart-page">
  <div class="container">
    <?php view('layout/cart_panel', ['summary' => $summary, 'recommendations' => $recommendations, 'variant' => 'page']); ?>
  </div>
</section>

<?php view('layout/footer'); ?>
