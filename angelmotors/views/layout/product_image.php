<?php
/*
 * AI Declaration
 * AI Usage: 30%
 * Reason: I understood the core concepts from the labs. AI was used to
 * help implement them correctly and efficiently.
 */
/**
 * Product image, or a drawn part icon on light grey when no photo is uploaded yet.
 * Variables: $path (nullable), $alt, $iconKey, $size ('card' | 'large')
 */
$size = $size ?? 'card';
?>
<?php if (!empty($path)): ?>
  <img src="<?= e(url($path)) ?>" alt="<?= e($alt) ?>" loading="lazy" decoding="async">
<?php else: ?>
  <span class="part-placeholder part-placeholder--<?= e($size) ?>" role="img" aria-label="<?= e($alt) ?>">
    <?= icon(category_icon($iconKey ?? null)) ?>
  </span>
<?php endif; ?>
