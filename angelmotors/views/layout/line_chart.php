<?php
/*
 * AI Declaration
 * AI Usage: 30%
 * Reason: I understood the core concepts from the labs. AI was used to
 * help implement them correctly and efficiently.
 */
/**
 * Line chart: this period (solid) vs the previous period (dashed), with a hover crosshair + tooltip.
 * Variables: $series (from AdminStats::salesSeries), $prev (optional, same shape), $label (aria label),
 *            $currentName / $prevName (legend names).
 * Lines are drawn in a stretched SVG; dots, gridlines and tooltips are HTML so they stay round and crisp.
 */
$values = $series['values'];
$prevValues = isset($prev) ? array_slice($prev['values'], 0, count($values)) : [];
$n = count($values);
$currentName = $currentName ?? 'This period';
$prevName = $prevName ?? 'Previous period';

// Round the top of the scale to a tidy number, with 4 gridline steps.
$max = max(array_merge([0], $values, $prevValues));
if ($max <= 0) {
    $step = 25;
} else {
    $raw = $max / 4;
    $mag = 10 ** floor(log10($raw));
    $step = $mag * (($raw / $mag) <= 1 ? 1 : (($raw / $mag) <= 2 ? 2 : (($raw / $mag) <= 2.5 ? 2.5 : (($raw / $mag) <= 5 ? 5 : 10))));
}
$top = $step * 4;
$x = fn (int $i): float => $n > 1 ? $i / ($n - 1) * 100 : 50;
$y = fn (float $v): float => 100 - ($v / $top) * 100;
$path = function (array $vals) use ($x, $y): string {
    $pts = [];
    foreach (array_values($vals) as $i => $v) {
        $pts[] = round($x($i) * 10, 2) . ',' . round($y((float) $v) * 2.4, 2);
    }
    return $pts ? 'M' . implode(' L', $pts) : '';
};
$short = function (float $v): string {
    if ($v >= 1000000) return rtrim(rtrim(number_format($v / 1000000, 1), '0'), '.') . 'M';
    if ($v >= 1000) return rtrim(rtrim(number_format($v / 1000, 1), '0'), '.') . 'k';
    return (string) round($v);
};
$labelEvery = max(1, (int) ceil($n / 7));
$showDots = $n <= 14;
?>
<div class="lc" role="img" aria-label="<?= e($label ?? 'Sales chart') ?>">
  <?php if ($prevValues): ?>
    <div class="lc__legend">
      <span><i class="lc__key"></i><?= e($currentName) ?></span>
      <span><i class="lc__key lc__key--prev"></i><?= e($prevName) ?></span>
    </div>
  <?php endif; ?>
  <div class="lc__body">
    <div class="lc__yaxis" aria-hidden="true">
      <?php for ($g = 4; $g >= 0; $g--): ?><span style="top: <?= 100 - $g * 25 ?>%"><?= e(config('app.currency', 'GHS') . ' ' . $short($step * $g)) ?></span><?php endfor; ?>
    </div>
    <div class="lc__plot">
      <?php for ($g = 0; $g <= 4; $g++): ?><i class="lc__grid" style="top: <?= $g * 25 ?>%"></i><?php endfor; ?>
      <svg class="lc__svg" viewBox="0 0 1000 240" preserveAspectRatio="none" aria-hidden="true">
        <?php if ($prevValues): ?><path class="lc__line lc__line--prev" d="<?= $path($prevValues) ?>"/><?php endif; ?>
        <path class="lc__line" d="<?= $path($values) ?>"/>
      </svg>
      <?php foreach ($values as $i => $v): $left = $x($i); ?>
        <div class="lc__col <?= $left > 70 ? 'is-right' : '' ?>" style="left: <?= round($left, 3) ?>%; width: <?= round(100 / max(1, $n), 3) ?>%">
          <i class="lc__cross"></i>
          <?php if (isset($prevValues[$i])): ?><i class="lc__dot lc__dot--prev" style="top: <?= round($y((float) $prevValues[$i]), 3) ?>%"></i><?php endif; ?>
          <i class="lc__dot <?= $showDots ? 'is-shown' : '' ?>" style="top: <?= round($y((float) $v), 3) ?>%"></i>
          <span class="lc__tip" style="top: <?= round(min(70, $y((float) $v)), 3) ?>%">
            <small><?= e($series['tips'][$i]) ?></small>
            <strong><?= e(money($v)) ?></strong>
            <small><?= (int) ($series['orders'][$i] ?? 0) ?> order<?= ($series['orders'][$i] ?? 0) == 1 ? '' : 's' ?></small>
            <?php if (isset($prevValues[$i])): ?><small class="lc__tip-prev"><?= e($prevName) ?>: <?= e(money($prevValues[$i])) ?></small><?php endif; ?>
          </span>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
  <div class="lc__xaxis" aria-hidden="true">
    <?php foreach ($series['labels'] as $i => $lbl): if ($i % $labelEvery !== 0 && $i !== $n - 1) continue; if ($i !== $n - 1 && $n - 1 - $i <= $labelEvery * 0.8) continue; ?>
      <span style="left: <?= round($x($i), 3) ?>%"><?= e($lbl) ?></span>
    <?php endforeach; ?>
  </div>
</div>
