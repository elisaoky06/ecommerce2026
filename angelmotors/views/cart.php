<?php view('layouts/header', ['title' => $title]); ?>

<section class="section section--tight cart-page">
  <div class="container">
    <?php view('partials/cart-panel', ['summary' => $summary, 'recommendations' => $recommendations, 'variant' => 'page']); ?>
  </div>
</section>

<?php view('layouts/footer'); ?>
