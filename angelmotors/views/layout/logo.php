<?php
/*
 * AI Declaration
 * AI Usage: 30%
 * Reason: I understood the core concepts from the labs. AI was used to
 * help implement them correctly and efficiently.
 */
/**
 * AngelMotors logo: swept angel wings + "angelmotors" wordmark (Michroma),
 * with "from Glomasana Royal Ventures" underneath in a display serif
 * (Blore if its web font is installed, otherwise Gloock).
 * Variables: $tone 'light' (on dark backgrounds) | 'dark' (on light), $size 'sm' | 'md' | 'lg' | 'rail',
 *            $tagline bool (default true)
 */
$tone    = $tone ?? 'dark';
$size    = $size ?? 'md';
$tagline = $tagline ?? true;
?>
<span class="brand brand--<?= e($tone) ?> brand--<?= e($size) ?>">
  <?= brand_mark() ?>
  <span class="brand__text">
    <span class="brand__word">angel<span>motors</span></span>
    <?php if ($tagline): ?><span class="brand__by">from Glomasana Royal Ventures</span><?php endif; ?>
  </span>
</span>
