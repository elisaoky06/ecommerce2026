<?php
/*
 * AI Declaration
 * AI Usage: 30%
 * Reason: I understood the core concepts from the labs. AI was used to
 * help implement them correctly and efficiently.
 */
require_once __DIR__ . '/../settings/core.php';
Auth::requireLogin();

$catalog = new VehicleCatalog();
// Data for the page below.
extract([
    'title'    => 'My garage',
    'vehicles' => $catalog->forUser((int) Auth::id()),
    'finder'   => $catalog->finderData(),
    'errors'   => take_errors(),
]);

view('layout/header', ['title' => $title]); $action = url('actions/garage_action.php'); ?>
<?php view('layout/account_nav', ['active' => 'garage', 'heading' => 'My garage']); ?>

<section class="section section--tight">
  <div class="container garage">
    <div>
      <p class="mono-label">Saved vehicles (<?= count($vehicles) ?>)</p>
      <?php if (!$vehicles): ?>
        <p class="muted">No vehicles yet. Add your car and the shop will show parts that fit it.</p>
      <?php else: ?>
        <ul class="garage-cards">
          <?php foreach ($vehicles as $v): $label = $v['year'] . ' ' . $v['make_name'] . ' ' . $v['model_name']; ?>
            <li class="garage-card <?= (int) $v['is_default'] ? 'is-default' : '' ?>">
              <div class="garage-card__top">
                <span class="garage-card__icon"><?= icon('car') ?></span>
                <?php if ((int) $v['is_default']): ?><span class="status status--completed">Main car</span><?php endif; ?>
              </div>
              <strong class="garage-card__name"><?= e($label) ?></strong>
              <span class="muted small"><?= e(trim(($v['nickname'] ?? '') . ($v['registration_number'] ? ' · ' . $v['registration_number'] : ''), ' ·')) ?: 'No nickname or plate' ?></span>
              <div class="garage-card__actions">
                <a class="btn btn--dark btn--xs" href="<?= e(query_url('views/shop.php', ['garage' => $v['id']])) ?>">Shop parts</a>
                <a class="btn btn--light btn--xs" href="<?= e(url('views/book_service.php')) ?>">Book service</a>
                <?php if (!(int) $v['is_default']): ?>
                  <form method="post" action="<?= e($action) ?>"><?= csrf_field() ?><input type="hidden" name="op" value="default"><input type="hidden" name="id" value="<?= (int) $v['id'] ?>"><button class="btn btn--light btn--xs" type="submit">Make main</button></form>
                <?php endif; ?>
                <form method="post" action="<?= e($action) ?>" data-confirm="Remove <?= e($label) ?> from your garage?" data-confirm-ok="Remove"><?= csrf_field() ?><input type="hidden" name="op" value="remove"><input type="hidden" name="id" value="<?= (int) $v['id'] ?>"><button class="btn btn--danger btn--xs" type="submit">Remove</button></form>
              </div>
            </li>
          <?php endforeach; ?>
        </ul>
      <?php endif; ?>
    </div>

    <form class="garage-add" method="post" action="<?= e($action) ?>" data-finder novalidate>
      <?= csrf_field() ?>
      <input type="hidden" name="op" value="add">
      <script type="application/json" data-finder-data><?= json_for_script($finder['models']) ?></script>
      <p class="mono-label">Add a vehicle</p>
      <?= field_error($errors, 'vehicle') ?>
      <label class="field"><span class="field__label">Make</span>
        <select name="make" data-finder-make required><option value="">Make</option>
          <?php foreach ($finder['makes'] as $mk): ?><option value="<?= (int) $mk['id'] ?>"><?= e($mk['name']) ?></option><?php endforeach; ?>
        </select></label>
      <label class="field"><span class="field__label">Model</span><select name="model" data-finder-model disabled required><option value="">Model</option></select></label>
      <label class="field"><span class="field__label">Year</span><select name="year" data-finder-year disabled required><option value="">Year</option></select></label>
      <div class="field <?= isset($errors['registration']) ? 'has-error' : '' ?>"><label for="g-reg">Number plate <span class="muted">(optional)</span></label><input id="g-reg" name="registration" maxlength="20" placeholder="GR 1234-21"><?= field_error($errors, 'registration') ?></div>
      <div class="field"><label for="g-nick">Nickname <span class="muted">(optional)</span></label><input id="g-nick" name="nickname" maxlength="60" placeholder="e.g. Work car"></div>
      <button class="btn btn--dark btn--block" type="submit">Add to garage</button>
    </form>
  </div>
</section>

<?php view('layout/footer'); ?>
