<?php
/*
 * AI Declaration
 * AI Usage: 30%
 * Reason: I understood the core concepts from the labs. AI was used to
 * help implement them correctly and efficiently.
 */
/**
 * Make -> model -> year selector. Submits to shop.php.
 * Variables: $finder (VehicleCatalog::finderData), $vehicle (current or null), $variant ('hero' | 'sidebar')
 * Works without JavaScript (models for the selected make are rendered server-side);
 * app.js fills the model and year lists as the shopper picks.
 */
$variant = $variant ?? 'hero';
$selMake  = (int) ($vehicle['make_id'] ?? 0);
$selModel = (int) ($vehicle['model_id'] ?? 0);
$selYear  = (int) ($vehicle['year'] ?? 0);
$modelsForMake = $selMake ? ($finder['models'][$selMake] ?? []) : [];
$years = [];
foreach ($modelsForMake as $m) {
    if ($m['id'] === $selModel) {
        $years = range($m['to'], $m['from']);
    }
}
?>
<form class="finder finder--<?= e($variant) ?>" action="<?= e(url('views/shop.php')) ?>" method="get" data-finder>
  <script type="application/json" data-finder-data><?= json_for_script($finder['models']) ?></script>
  <div class="finder__title">
    <span class="finder__icon"><?= icon('car') ?></span>
    <div>
      <strong>Find parts for your vehicle</strong>
      <small>Only see parts that fit</small>
    </div>
  </div>
  <label class="finder__field">
    <span class="sr-only">Make</span>
    <select name="make" data-finder-make required>
      <option value="">Make</option>
      <?php foreach ($finder['makes'] as $mk): ?>
        <option value="<?= (int) $mk['id'] ?>" <?= (int) $mk['id'] === $selMake ? 'selected' : '' ?>><?= e($mk['name']) ?></option>
      <?php endforeach; ?>
    </select>
  </label>
  <label class="finder__field">
    <span class="sr-only">Model</span>
    <select name="model" data-finder-model <?= $selMake ? '' : 'disabled' ?>>
      <option value="">Model</option>
      <?php foreach ($modelsForMake as $m): ?>
        <option value="<?= (int) $m['id'] ?>" <?= $m['id'] === $selModel ? 'selected' : '' ?>><?= e($m['name']) ?></option>
      <?php endforeach; ?>
    </select>
  </label>
  <label class="finder__field">
    <span class="sr-only">Year</span>
    <select name="year" data-finder-year <?= $selModel ? '' : 'disabled' ?>>
      <option value="">Year</option>
      <?php foreach ($years as $y): ?>
        <option value="<?= $y ?>" <?= $y === $selYear ? 'selected' : '' ?>><?= $y ?></option>
      <?php endforeach; ?>
    </select>
  </label>
  <button class="btn btn--red" type="submit"><?= icon('search') ?> <span>Find parts</span></button>
</form>
