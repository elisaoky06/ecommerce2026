<?php
/*
 * AI Declaration
 * AI Usage: 30%
 * Reason: I understood the core concepts from the labs. AI was used to
 * help implement them correctly and efficiently.
 */
/** Variables: $page, $pages, $state (query params without page), $path (default shop.php) */
if ($pages <= 1) {
    return;
}
$path = $path ?? 'views/shop.php';
$link = fn (int $n) => query_url($path, array_merge($state, ['page' => $n > 1 ? $n : '']));
$window = array_unique(array_filter([1, $page - 1, $page, $page + 1, $pages], fn ($n) => $n >= 1 && $n <= $pages));
sort($window);
?>
<nav class="pagination" aria-label="Pages">
  <?php if ($page > 1): ?>
    <a href="<?= e($link($page - 1)) ?>" aria-label="Previous page"><?= icon('arrow-left') ?></a>
  <?php endif; ?>
  <?php $prev = 0; foreach ($window as $n): ?>
    <?php if ($n - $prev > 1): ?><span class="pagination__gap">…</span><?php endif; ?>
    <?php if ($n === $page): ?>
      <span class="is-current" aria-current="page"><?= $n ?></span>
    <?php else: ?>
      <a href="<?= e($link($n)) ?>"><?= $n ?></a>
    <?php endif; ?>
  <?php $prev = $n; endforeach; ?>
  <?php if ($page < $pages): ?>
    <a href="<?= e($link($page + 1)) ?>" aria-label="Next page"><?= icon('arrow-right') ?></a>
  <?php endif; ?>
</nav>
