<?php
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
