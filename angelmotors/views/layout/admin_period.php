<?php
/*
 * AI Declaration
 * AI Usage: 30%
 * Reason: I understood the core concepts from the labs. AI was used to
 * help implement them correctly and efficiently.
 */
/**
 * Date-range picker for admin report pages. Variables: $period (AdminStats::period), $action (page path),
 * $custom (bool, show from/to dates), $keep (extra query params to keep).
 */
$keep = $keep ?? [];
?>
<form class="period" method="get" action="<?= e(url($action)) ?>">
  <?php foreach ($keep as $k => $v): ?><input type="hidden" name="<?= e($k) ?>" value="<?= e($v) ?>"><?php endforeach; ?>
  <label class="period__pill">
    <?= icon('calendar') ?>
    <span class="sr-only">Period</span>
    <select name="range" data-autosubmit>
      <?php foreach ($period['ranges'] as $key => $lbl): ?>
        <option value="<?= e($key) ?>" <?= $period['range'] === $key ? 'selected' : '' ?>><?= e($lbl) ?></option>
      <?php endforeach; ?>
      <?php if (!empty($custom)): ?><option value="" <?= $period['range'] === 'custom' ? 'selected' : '' ?>>Custom dates…</option><?php endif; ?>
    </select>
    <?= icon('chevron-down') ?>
  </label>
  <?php if (!empty($custom)): ?>
    <span class="period__dates" <?= $period['range'] === 'custom' ? '' : 'data-when-custom hidden' ?>>
      <label><span class="sr-only">From</span><input type="date" name="from" value="<?= e($period['from']) ?>" max="<?= e(date('Y-m-d')) ?>"></label>
      <span aria-hidden="true">–</span>
      <label><span class="sr-only">To</span><input type="date" name="to" value="<?= e($period['to']) ?>" max="<?= e(date('Y-m-d')) ?>"></label>
      <button class="pill-btn" type="submit">Apply</button>
    </span>
  <?php endif; ?>
</form>
