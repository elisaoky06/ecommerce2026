<?php
/*
 * AI Declaration
 * AI Usage: 30%
 * Reason: I understood the core concepts from the labs. AI was used to
 * help implement them correctly and efficiently.
 */
require_once __DIR__ . '/../../settings/core.php';
Auth::requireAdmin();

$catalog = new VehicleCatalog();
$makeId = input_int($_GET, 'make');
$modelId = input_int($_GET, 'model');
$editModel = $modelId ? $catalog->findModelRow($modelId) : null;
$products = new Product();

// Data for the page below.
extract([
    'modelParts'   => $editModel ? $products->forModel($modelId) : [],
    'pickerList'   => $editModel ? $products->pickerList() : [],
    'title'        => 'Vehicles & fitment',
    'section'      => 'vehicles',
    'makes'        => $catalog->makesWithModels(),
    'editMake'     => $makeId ? $catalog->findMake($makeId) : null,
    'editModel'    => $editModel,
    'newFor'       => input_str($_GET, 'new'),
    'presetMake'   => input_int($_GET, 'for_make'),
    'errors'       => take_errors(),
]);

view('layout/admin_header', ['title' => $title, 'section' => $section]);
$hasOld = !empty($_SESSION['_old']);
$action = url('actions/admin_catalog_action.php');
$showMakeForm = $editMake || $newFor === 'make';
$showModelForm = $editModel || $newFor === 'model';
$mv = fn (string $k, $d = '') => $hasOld ? old($k) : (string) ($editMake[$k] ?? $d);
$mo = fn (string $k, $d = '') => $hasOld ? old($k) : (string) ($editModel[$k] ?? $d);
?>

<div class="admin-toolbar">
  <p class="muted">Makes and models power the shop's vehicle finder. Link parts to them from each product's <strong>Vehicle fitment</strong> box.</p>
  <div class="admin-toolbar__actions">
    <a class="btn btn--light btn--sm" href="<?= e(url('views/admin/admin_vehicles.php?new=make#form')) ?>">Add make</a>
    <a class="btn btn--red btn--sm" href="<?= e(url('views/admin/admin_vehicles.php?new=model#form')) ?>">Add model</a>
  </div>
</div>

<div class="admin-split">
  <div class="make-list">
    <?php foreach ($makes as $mk): ?>
      <section class="panel make-card <?= (int) $mk['is_active'] ? '' : 'is-muted' ?>">
        <div class="panel__head">
          <h2 class="h4"><?= icon('car') ?> <?= e($mk['name']) ?> <?= (int) $mk['is_active'] ? '' : '<span class="status">Hidden</span>' ?></h2>
          <div class="actions">
            <a class="btn btn--light btn--xs" href="<?= e(url('views/admin/admin_vehicles.php?make=' . $mk['id'] . '#form')) ?>">Edit make</a>
            <a class="btn btn--light btn--xs" href="<?= e(url('views/admin/admin_vehicles.php?new=model&for_make=' . $mk['id'] . '#form')) ?>">+ Model</a>
          </div>
        </div>
        <?php if (!$mk['models']): ?>
          <p class="muted small">No models yet.</p>
        <?php else: ?>
          <ul class="model-chips">
            <?php foreach ($mk['models'] as $m): ?>
              <li class="<?= (int) $m['is_active'] ? '' : 'is-muted' ?>">
                <a href="<?= e(url('views/admin/admin_vehicles.php?model=' . $m['id'] . '#form')) ?>" title="Edit model">
                  <strong><?= e($m['name']) ?></strong>
                  <span><?= (int) $m['year_start'] ?>–<?= $m['year_end'] ? (int) $m['year_end'] : 'now' ?></span>
                  <em><?= (int) $m['fitment_count'] ?> part<?= (int) $m['fitment_count'] === 1 ? '' : 's' ?></em>
                </a>
              </li>
            <?php endforeach; ?>
          </ul>
        <?php endif; ?>
      </section>
    <?php endforeach; ?>
  </div>

  <?php if ($showMakeForm): ?>
  <form class="panel admin-form admin-form--sticky" id="form" method="post" action="<?= e($action) ?>" novalidate>
    <?= csrf_field() ?>
    <input type="hidden" name="op" value="make_save">
    <?php if ($editMake): ?><input type="hidden" name="id" value="<?= (int) $editMake['id'] ?>"><?php endif; ?>
    <div class="panel__head"><h2 class="h4"><?= $editMake ? 'Edit make' : 'New make' ?></h2>
      <a class="icon-btn" href="<?= e(url('views/admin/admin_vehicles.php')) ?>" aria-label="Close"><?= icon('close') ?></a></div>
    <div class="field <?= isset($errors['name']) ? 'has-error' : '' ?>">
      <label for="mk-name">Make</label>
      <input id="mk-name" name="name" maxlength="80" required value="<?= e($mv('name')) ?>" placeholder="e.g. Peugeot">
      <?= field_error($errors, 'name') ?>
    </div>
    <div class="form-row">
      <div class="field"><label for="mk-sort">Sort order</label><input id="mk-sort" name="sort_order" type="number" min="0" max="999" value="<?= e($mv('sort_order', '0')) ?>"></div>
      <label class="switch switch--inline"><input type="checkbox" name="is_active" value="1" <?= ($hasOld ? old('is_active') !== '' : (bool) ($editMake['is_active'] ?? true)) ? 'checked' : '' ?>><span></span><div><strong>Visible</strong></div></label>
    </div>
    <div class="admin-form__actions"><button class="btn btn--red" type="submit"><?= $editMake ? 'Save make' : 'Add make' ?></button></div>
  </form>
  <?php elseif ($showModelForm): ?>
  <div class="admin-form-side">
  <form class="panel admin-form" id="form" method="post" action="<?= e($action) ?>" novalidate>
    <?= csrf_field() ?>
    <input type="hidden" name="op" value="model_save">
    <?php if ($editModel): ?><input type="hidden" name="id" value="<?= (int) $editModel['id'] ?>"><?php endif; ?>
    <div class="panel__head"><h2 class="h4"><?= $editModel ? 'Edit model' : 'New model' ?></h2>
      <a class="icon-btn" href="<?= e(url('views/admin/admin_vehicles.php')) ?>" aria-label="Close"><?= icon('close') ?></a></div>
    <div class="field <?= isset($errors['make_id']) ? 'has-error' : '' ?>">
      <label for="mo-make">Make</label>
      <select id="mo-make" name="make_id" required>
        <option value="">Choose…</option>
        <?php $selMake = $mo('make_id', $presetMake ? (string) $presetMake : ''); foreach ($makes as $mk): ?>
          <option value="<?= (int) $mk['id'] ?>" <?= (string) $mk['id'] === $selMake ? 'selected' : '' ?>><?= e($mk['name']) ?></option>
        <?php endforeach; ?>
      </select>
      <?= field_error($errors, 'make_id') ?>
    </div>
    <div class="field <?= isset($errors['name']) ? 'has-error' : '' ?>">
      <label for="mo-name">Model</label>
      <input id="mo-name" name="name" maxlength="80" required value="<?= e($mo('name')) ?>" placeholder="e.g. Corolla">
      <?= field_error($errors, 'name') ?>
    </div>
    <div class="form-row">
      <div class="field <?= isset($errors['year_start']) ? 'has-error' : '' ?>">
        <label for="mo-from">First year</label>
        <input id="mo-from" name="year_start" type="number" min="1950" max="<?= date('Y') + 1 ?>" required value="<?= e($mo('year_start')) ?>">
        <?= field_error($errors, 'year_start') ?>
      </div>
      <div class="field <?= isset($errors['year_end']) ? 'has-error' : '' ?>">
        <label for="mo-to">Last year <span class="muted">(empty = still made)</span></label>
        <input id="mo-to" name="year_end" type="number" min="1950" max="<?= date('Y') + 1 ?>" value="<?= e($mo('year_end')) ?>">
        <?= field_error($errors, 'year_end') ?>
      </div>
    </div>
    <label class="switch"><input type="checkbox" name="is_active" value="1" <?= ($hasOld ? old('is_active') !== '' : (bool) ($editModel['is_active'] ?? true)) ? 'checked' : '' ?>><span></span><div><strong>Visible in vehicle finder</strong></div></label>
    <div class="admin-form__actions"><button class="btn btn--red" type="submit"><?= $editModel ? 'Save model' : 'Add model' ?></button></div>
  </form>

  <?php if ($editModel):
      $mFrom = (int) $editModel['year_start'];
      $mTo = (int) ($editModel['year_end'] ?? date('Y'));
      $linked = array_column($modelParts, 'id');
      $back = 'views/admin/admin_vehicles.php?model=' . (int) $editModel['id'] . '#parts'; ?>
    <section class="panel model-parts" id="parts">
      <div class="panel__head">
        <h2 class="h4"><?= icon('box') ?> Parts for this model</h2>
        <span class="muted small"><?= count($modelParts) ?> linked</span>
      </div>

      <?php if (!$modelParts): ?>
        <p class="muted small">No parts linked to <?= e($editModel['name']) ?> yet. Add one below.</p>
      <?php else: ?>
        <ul class="mp-list">
          <?php foreach ($modelParts as $mp): $qty = (int) $mp['stock_qty']; ?>
            <li class="<?= (int) $mp['is_active'] ? '' : 'is-muted' ?>">
              <span class="thumb"><?php view('layout/product_image', ['path' => $mp['image_path'], 'alt' => '', 'iconKey' => $mp['category_icon']]); ?></span>
              <div class="mp-list__info">
                <a class="cell-link" href="<?= e(url('views/admin/admin_product_form.php?id=' . $mp['id'])) ?>"><?= e($mp['name']) ?></a>
                <span class="muted small"><?= e($mp['sku']) ?> · fits <?= (int) $mp['year_from'] ?>–<?= (int) $mp['year_to'] ?><?= $mp['notes'] ? ' · ' . e($mp['notes']) : '' ?></span>
                <span class="mp-list__stock <?= $qty === 0 ? 'is-out' : ($qty <= (int) $mp['low_stock_threshold'] ? 'is-low' : '') ?>"><?= $qty ?> in stock</span>
              </div>
              <form class="mp-list__stockform" method="post" action="<?= e(url('actions/admin_products_action.php')) ?>">
                <?= csrf_field() ?><input type="hidden" name="op" value="stock"><input type="hidden" name="mode" value="add">
                <input type="hidden" name="id" value="<?= (int) $mp['id'] ?>"><input type="hidden" name="return" value="<?= e($back) ?>">
                <input type="number" name="value" step="1" placeholder="+/−" aria-label="Add or remove stock for <?= e($mp['sku']) ?>" required>
                <button class="btn btn--light btn--xs" type="submit">Update</button>
              </form>
              <form method="post" action="<?= e($action) ?>" data-confirm="Unlink <?= e($mp['name']) ?> from <?= e($editModel['name']) ?>? The part stays in the shop." data-confirm-ok="Unlink">
                <?= csrf_field() ?><input type="hidden" name="op" value="model_part_remove">
                <input type="hidden" name="id" value="<?= (int) $editModel['id'] ?>"><input type="hidden" name="fitment_id" value="<?= (int) $mp['fitment_id'] ?>">
                <button class="icon-btn icon-btn--danger" type="submit" aria-label="Unlink <?= e($mp['name']) ?>"><?= icon('close') ?></button>
              </form>
            </li>
          <?php endforeach; ?>
        </ul>
      <?php endif; ?>

      <form class="mp-add" method="post" action="<?= e($action) ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="op" value="model_part_add">
        <input type="hidden" name="id" value="<?= (int) $editModel['id'] ?>">
        <h3 class="small-heading">Add a part</h3>
        <?= field_error($errors, 'part') ?>
        <label class="field"><span class="field__label">Part</span>
          <input list="mp-parts" name="part" placeholder="Type to search name or SKU…" autocomplete="off" required>
          <datalist id="mp-parts">
            <?php foreach ($pickerList as $pp): if (in_array($pp['id'], $linked, false)) continue; ?>
              <option value="<?= e($pp['sku'] . ' — ' . $pp['name']) ?>"><?= (int) $pp['stock_qty'] ?> in stock<?= (int) $pp['is_active'] ? '' : ' (archived)' ?></option>
            <?php endforeach; ?>
          </datalist>
        </label>
        <div class="form-row">
          <div class="field"><label for="mp-from">Fits from</label><input id="mp-from" name="year_from" type="number" min="1950" max="<?= date('Y') + 1 ?>" value="<?= $mFrom ?>" required></div>
          <div class="field"><label for="mp-to">to</label><input id="mp-to" name="year_to" type="number" min="1950" max="<?= date('Y') + 1 ?>" value="<?= $mTo ?>" required></div>
        </div>
        <div class="form-row">
          <div class="field"><label for="mp-stock">Add to stock <span class="muted">(optional)</span></label><input id="mp-stock" name="add_stock" type="number" min="0" max="100000" step="1" placeholder="0"></div>
          <div class="field"><label for="mp-notes">Notes <span class="muted">(optional)</span></label><input id="mp-notes" name="notes" maxlength="160" placeholder="e.g. 1.8L petrol only"></div>
        </div>
        <button class="btn btn--dark btn--block" type="submit"><?= icon('box') ?> Add part to <?= e($editModel['name']) ?></button>
      </form>

      <a class="btn btn--light btn--block mp-new" href="<?= e(url('views/admin/admin_product_form.php?fit_model=' . (int) $editModel['id'])) ?>">+ Create a new part for this model</a>
    </section>
  <?php endif; ?>
  </div>
  <?php endif; ?>
</div>

<?php view('layout/admin_footer'); ?>
