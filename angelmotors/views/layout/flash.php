<?php
/*
 * AI Declaration
 * AI Usage: 30%
 * Reason: I understood the core concepts from the labs. AI was used to
 * help implement them correctly and efficiently.
 */
$flashes = get_flashes();
if (!$flashes) {
    return;
}
$icons = ['success' => 'check-circle', 'error' => 'x-circle', 'info' => 'info', 'warning' => 'alert'];
?>
<div class="container flash-stack" role="status">
  <?php foreach ($flashes as $f): ?>
    <div class="flash flash--<?= e($f['type']) ?>">
      <?= icon($icons[$f['type']] ?? 'info') ?>
      <span><?= e($f['message']) ?></span>
      <button type="button" class="flash__close" aria-label="Dismiss"><?= icon('close') ?></button>
    </div>
  <?php endforeach; ?>
</div>
