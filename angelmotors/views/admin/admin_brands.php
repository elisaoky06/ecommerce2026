<?php
/*
 * AI Declaration
 * AI Usage: 30%
 * Reason: I understood the core concepts from the labs. AI was used to
 * help implement them correctly and efficiently.
 */
require_once __DIR__ . '/../../settings/core.php';
Auth::requireAdmin();

$brands = new Brand();
$editId = input_int($_GET, 'edit');
$editing = $editId ? $brands->find($editId) : null;

// Data for the page below.
extract([
    'title'    => 'Brands',
    'section'  => 'brands',
    'rows'     => $brands->allForAdmin(),
    'editing'  => $editing,
    'showForm' => $editing || isset($_GET['new']),
    'errors'   => take_errors(),
]);

view('layout/admin_header', ['title' => $title, 'section' => $section]);
$hasOld = !empty($_SESSION['_old']);
$val = fn (string $k) => $hasOld ? old($k) : (string) ($editing[$k] ?? '');
$isActive = $hasOld ? old('is_active') !== '' : (bool) ($editing['is_active'] ?? true);
$isOem = $hasOld ? old('is_oem') !== '' : (bool) ($editing['is_oem'] ?? false);
$action = url('actions/admin_catalog_action.php');
?>

<div class="admin-split">
  <section class="panel">
    <div class="panel__head">
      <h2 class="h4"><?= count($rows) ?> brands</h2>
      <a class="btn btn--red btn--sm" href="<?= e(url('views/admin/admin_brands.php?new=1#form')) ?>">Add brand</a>
    </div>
    <div class="table-wrap">
      <table class="table table--admin">
        <thead><tr><th>Brand</th><th>Type</th><th>Country</th><th class="num">Products</th><th>Status</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($rows as $b): ?>
          <tr class="<?= (int) $b['is_active'] ? '' : 'is-muted' ?> <?= $editing && (int) $editing['id'] === (int) $b['id'] ? 'is-selected' : '' ?>">
            <td><strong><?= e($b['name']) ?></strong></td>
            <td><?= (int) $b['is_oem'] ? '<span class="oem">OEM</span>' : '<span class="muted small">Aftermarket</span>' ?></td>
            <td><?= e($b['country'] ?? '—') ?></td>
            <td class="num"><?= (int) $b['product_count'] ?></td>
            <td><?= (int) $b['is_active'] ? '<span class="status status--completed">Visible</span>' : '<span class="status">Hidden</span>' ?></td>
            <td class="actions">
              <a class="btn btn--light btn--xs" href="<?= e(url('views/admin/admin_brands.php?edit=' . $b['id'] . '#form')) ?>">Edit</a>
              <form method="post" action="<?= e($action) ?>" data-confirm="Delete the brand &quot;<?= e($b['name']) ?>&quot;?">
                <?= csrf_field() ?><input type="hidden" name="op" value="brand_delete"><input type="hidden" name="id" value="<?= (int) $b['id'] ?>">
                <button class="btn btn--danger btn--xs" type="submit" <?= (int) $b['product_count'] ? 'disabled title="Used by products"' : '' ?>>Delete</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </section>

  <?php if ($showForm): ?>
  <form class="panel admin-form" id="form" method="post" action="<?= e($action) ?>" novalidate>
    <?= csrf_field() ?>
    <input type="hidden" name="op" value="brand_save">
    <?php if ($editing): ?><input type="hidden" name="id" value="<?= (int) $editing['id'] ?>"><?php endif; ?>
    <div class="panel__head"><h2 class="h4"><?= $editing ? 'Edit brand' : 'New brand' ?></h2>
      <a class="icon-btn" href="<?= e(url('views/admin/admin_brands.php')) ?>" aria-label="Close"><?= icon('close') ?></a></div>
    <div class="field <?= isset($errors['name']) ? 'has-error' : '' ?>">
      <label for="b-name">Name</label>
      <input id="b-name" name="name" maxlength="80" required value="<?= e($val('name')) ?>">
      <?= field_error($errors, 'name') ?>
    </div>
    <div class="field <?= isset($errors['country']) ? 'has-error' : '' ?>">
      <label for="b-country">Country <span class="muted">(optional)</span></label>
      <input id="b-country" name="country" maxlength="60" value="<?= e($val('country')) ?>" placeholder="e.g. Japan">
      <?= field_error($errors, 'country') ?>
    </div>
    <div class="switch-list">
      <label class="switch"><input type="checkbox" name="is_oem" value="1" <?= $isOem ? 'checked' : '' ?>><span></span><div><strong>OEM / genuine maker</strong><small>e.g. Toyota Genuine Parts</small></div></label>
      <label class="switch"><input type="checkbox" name="is_active" value="1" <?= $isActive ? 'checked' : '' ?>><span></span><div><strong>Visible in shop filters</strong></div></label>
    </div>
    <div class="admin-form__actions">
      <button class="btn btn--red" type="submit"><?= $editing ? 'Save brand' : 'Add brand' ?></button>
    </div>
  </form>
  <?php endif; ?>
</div>

<?php view('layout/admin_footer'); ?>
