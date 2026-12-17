<?php
/*
 * AI Declaration
 * AI Usage: 30%
 * Reason: I understood the core concepts from the labs. AI was used to
 * help implement them correctly and efficiently.
 */
require_once __DIR__ . '/../../settings/core.php';
Auth::requireAdmin();

$categories = new Category();
$editId = input_int($_GET, 'edit');
$editing = $editId ? $categories->find($editId) : null;

// Data for the page below.
extract([
    'title'      => 'Categories',
    'section'    => 'categories',
    'rows'       => $categories->allForAdmin(),
    'editing'    => $editing,
    'showForm'   => $editing || isset($_GET['new']),
    'errors'     => take_errors(),
    'parents'    => array_filter($categories->allForAdmin(), fn ($c) => $c['parent_id'] === null && (int) $c['id'] !== $editId),
    'icons'      => AdminCatalogController::CATEGORY_ICONS,
]);

view('layout/admin_header', ['title' => $title, 'section' => $section]);
$hasOld = !empty($_SESSION['_old']);
$val = fn (string $k, $d = '') => $hasOld ? old($k) : (string) ($editing[$k] ?? $d);
$isActive = $hasOld ? old('is_active') !== '' : (bool) ($editing['is_active'] ?? true);
$action = url('actions/admin_catalog_action.php');
?>

<div class="admin-split">
  <section class="panel">
    <div class="panel__head">
      <h2 class="h4"><?= count($rows) ?> categories</h2>
      <a class="btn btn--red btn--sm" href="<?= e(url('views/admin/admin_categories.php?new=1#form')) ?>">Add category</a>
    </div>
    <div class="table-wrap">
      <table class="table table--admin">
        <thead><tr><th>Category</th><th>URL name</th><th class="num">Products</th><th>Status</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($rows as $c): ?>
          <tr class="<?= (int) $c['is_active'] ? '' : 'is-muted' ?> <?= $editing && (int) $editing['id'] === (int) $c['id'] ? 'is-selected' : '' ?>">
            <td>
              <div class="cell-icon <?= $c['parent_id'] ? 'cell-icon--child' : '' ?>">
                <span><?= icon(category_icon($c['icon'])) ?></span>
                <strong><?= e($c['name']) ?></strong>
              </div>
            </td>
            <td><code><?= e($c['slug']) ?></code></td>
            <td class="num"><?= (int) $c['product_count'] ?></td>
            <td><?= (int) $c['is_active'] ? '<span class="status status--completed">Visible</span>' : '<span class="status">Hidden</span>' ?></td>
            <td class="actions">
              <a class="btn btn--light btn--xs" href="<?= e(url('views/admin/admin_categories.php?edit=' . $c['id'] . '#form')) ?>">Edit</a>
              <form method="post" action="<?= e($action) ?>" data-confirm="Delete the category &quot;<?= e($c['name']) ?>&quot;?">
                <?= csrf_field() ?><input type="hidden" name="op" value="category_delete"><input type="hidden" name="id" value="<?= (int) $c['id'] ?>">
                <button class="btn btn--danger btn--xs" type="submit" <?= ((int) $c['product_count'] || (int) $c['child_count']) ? 'disabled title="Has products or sub-categories"' : '' ?>>Delete</button>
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
    <input type="hidden" name="op" value="category_save">
    <?php if ($editing): ?><input type="hidden" name="id" value="<?= (int) $editing['id'] ?>"><?php endif; ?>
    <div class="panel__head"><h2 class="h4"><?= $editing ? 'Edit category' : 'New category' ?></h2>
      <a class="icon-btn" href="<?= e(url('views/admin/admin_categories.php')) ?>" aria-label="Close"><?= icon('close') ?></a></div>

    <div class="field <?= isset($errors['name']) ? 'has-error' : '' ?>">
      <label for="c-name">Name</label>
      <input id="c-name" name="name" maxlength="80" required value="<?= e($val('name')) ?>">
      <?= field_error($errors, 'name') ?>
    </div>
    <div class="field <?= isset($errors['slug']) ? 'has-error' : '' ?>">
      <label for="c-slug">URL name <span class="muted">(optional)</span></label>
      <input id="c-slug" name="slug" maxlength="100" value="<?= e($val('slug')) ?>" placeholder="Created from the name">
      <?= field_error($errors, 'slug') ?>
    </div>
    <div class="field <?= isset($errors['parent_id']) ? 'has-error' : '' ?>">
      <label for="c-parent">Parent category</label>
      <select id="c-parent" name="parent_id">
        <option value="">None (top level)</option>
        <?php foreach ($parents as $p): ?>
          <option value="<?= (int) $p['id'] ?>" <?= (string) $p['id'] === $val('parent_id') ? 'selected' : '' ?>><?= e($p['name']) ?></option>
        <?php endforeach; ?>
      </select>
      <?= field_error($errors, 'parent_id') ?>
    </div>
    <div class="field">
      <span class="field__label">Icon</span>
      <div class="icon-picker">
        <?php foreach ($icons as $key => $label): ?>
          <label title="<?= e($label) ?>"><input type="radio" name="icon" value="<?= e($key) ?>" <?= $val('icon', 'box') === $key ? 'checked' : '' ?>><span><?= icon($key) ?></span></label>
        <?php endforeach; ?>
      </div>
    </div>
    <div class="field">
      <label for="c-desc">Description</label>
      <input id="c-desc" name="description" maxlength="255" value="<?= e($val('description')) ?>">
    </div>
    <div class="form-row">
      <div class="field">
        <label for="c-sort">Sort order</label>
        <input id="c-sort" name="sort_order" type="number" min="0" max="999" value="<?= e($val('sort_order', '0')) ?>">
      </div>
      <label class="switch switch--inline"><input type="checkbox" name="is_active" value="1" <?= $isActive ? 'checked' : '' ?>><span></span><div><strong>Visible</strong></div></label>
    </div>
    <div class="admin-form__actions">
      <button class="btn btn--red" type="submit"><?= $editing ? 'Save category' : 'Add category' ?></button>
    </div>
  </form>
  <?php endif; ?>
</div>

<?php view('layout/admin_footer'); ?>
