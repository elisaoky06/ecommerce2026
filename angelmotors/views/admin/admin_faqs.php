<?php
/*
 * AI Declaration
 * AI Usage: 30%
 * Reason: I understood the core concepts from the labs. AI was used to
 * help implement them correctly and efficiently.
 */
require_once __DIR__ . '/../../settings/core.php';
Auth::requireAdmin();

$faqs = new Faq();
$editId = input_int($_GET, 'edit');
$editing = $editId ? $faqs->find($editId) : null;

// Group for display in the fixed category order, then any custom categories.
$grouped = array_fill_keys(Faq::CATEGORIES, []);
foreach ($faqs->all() as $f) {
    $grouped[$f['category']][] = $f;
}

// Data for the page below.
extract([
    'title'    => 'FAQ',
    'section'  => 'faqs',
    'grouped'  => array_filter($grouped),
    'editing'  => $editing,
    'showForm' => $editing || isset($_GET['new']),
    'errors'   => take_errors(),
]);

view('layout/admin_header', ['title' => $title, 'section' => $section]);
$hasOld = !empty($_SESSION['_old']);
$val = fn (string $k, $d = '') => $hasOld ? old($k) : (string) ($editing[$k] ?? $d);
$isActive = $hasOld ? old('is_active') !== '' : (bool) ($editing['is_active'] ?? true);
$err = fn (string $k) => isset($errors[$k]) ? 'has-error' : '';
$action = url('actions/admin_faqs_action.php');
?>

<div class="admin-toolbar">
  <p class="muted">Questions shown on the public <a class="text-link" href="<?= e(url('views/faq.php')) ?>" target="_blank" rel="noopener">FAQ page</a>. Answers can use <code>{delivery_fee}</code> <code>{phone}</code> <code>{email}</code> <code>{address}</code>, which are filled in from your settings.</p>
  <a class="btn btn--red btn--sm" href="<?= e(url('views/admin/admin_faqs.php?new=1#form')) ?>">Add question</a>
</div>

<div class="admin-split">
  <div class="admin-stack">
    <?php foreach ($grouped as $cat => $items): ?>
      <section class="panel">
        <div class="panel__head"><h2 class="h4"><?= e($cat) ?></h2><span class="muted small"><?= count($items) ?></span></div>
        <ul class="faq-admin-list">
          <?php foreach ($items as $f): ?>
            <li class="<?= (int) $f['is_active'] ? '' : 'is-muted' ?> <?= $editing && (int) $editing['id'] === (int) $f['id'] ? 'is-selected' : '' ?>">
              <div>
                <strong><?= e($f['question']) ?></strong>
                <span class="muted small"><?= e(mb_strimwidth($f['answer'], 0, 120, '…')) ?></span>
              </div>
              <?php if (!(int) $f['is_active']): ?><span class="status">Hidden</span><?php endif; ?>
              <a class="btn btn--light btn--xs" href="<?= e(url('views/admin/admin_faqs.php?edit=' . $f['id'] . '#form')) ?>">Edit</a>
            </li>
          <?php endforeach; ?>
        </ul>
      </section>
    <?php endforeach; ?>
    <?php if (!$grouped): ?><div class="panel empty"><p>No questions yet.</p></div><?php endif; ?>
  </div>

  <?php if ($showForm): ?>
  <div class="admin-form-side">
    <form class="panel admin-form admin-form--sticky" id="form" method="post" action="<?= e($action) ?>" novalidate>
      <?= csrf_field() ?>
      <input type="hidden" name="op" value="save">
      <?php if ($editing): ?><input type="hidden" name="id" value="<?= (int) $editing['id'] ?>"><?php endif; ?>
      <div class="panel__head"><h2 class="h4"><?= $editing ? 'Edit question' : 'New question' ?></h2>
        <a class="icon-btn" href="<?= e(url('views/admin/admin_faqs.php')) ?>" aria-label="Close"><?= icon('close') ?></a></div>
      <div class="field <?= $err('category') ?>">
        <label for="q-cat">Topic</label>
        <select id="q-cat" name="category">
          <?php foreach (Faq::CATEGORIES as $c): ?><option <?= $val('category', Faq::CATEGORIES[0]) === $c ? 'selected' : '' ?>><?= e($c) ?></option><?php endforeach; ?>
        </select>
        <?= field_error($errors, 'category') ?>
      </div>
      <div class="field <?= $err('question') ?>">
        <label for="q-q">Question</label>
        <input id="q-q" name="question" maxlength="255" required value="<?= e($val('question')) ?>">
        <?= field_error($errors, 'question') ?>
      </div>
      <div class="field <?= $err('answer') ?>">
        <label for="q-a">Answer</label>
        <textarea id="q-a" name="answer" rows="7" maxlength="3000" required><?= e($val('answer')) ?></textarea>
        <?= field_error($errors, 'answer') ?>
      </div>
      <div class="form-row">
        <div class="field"><label for="q-sort">Position</label><input id="q-sort" name="sort_order" type="number" min="0" max="999" value="<?= e($val('sort_order', '0')) ?>"></div>
        <label class="switch switch--inline"><input type="checkbox" name="is_active" value="1" <?= $isActive ? 'checked' : '' ?>><span></span><div><strong>Show on site</strong></div></label>
      </div>
      <div class="admin-form__actions"><button class="btn btn--red" type="submit"><?= $editing ? 'Save question' : 'Add question' ?></button></div>
    </form>
    <?php if ($editing): ?>
      <form class="panel panel--danger" method="post" action="<?= e($action) ?>" data-confirm="Delete this question?">
        <?= csrf_field() ?><input type="hidden" name="op" value="delete"><input type="hidden" name="id" value="<?= (int) $editing['id'] ?>">
        <button class="btn btn--danger btn--sm" type="submit">Delete question</button>
      </form>
    <?php endif; ?>
  </div>
  <?php endif; ?>
</div>

<?php view('layout/admin_footer'); ?>
