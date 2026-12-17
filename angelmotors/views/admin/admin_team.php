<?php
/*
 * AI Declaration
 * AI Usage: 30%
 * Reason: I understood the core concepts from the labs. AI was used to
 * help implement them correctly and efficiently.
 */
require_once __DIR__ . '/../../settings/core.php';
Auth::requireAdmin();

$team = new TeamMember();
$editId = input_int($_GET, 'edit');
$editing = $editId ? $team->find($editId) : null;

// Data for the page below.
extract([
    'title'    => 'Team',
    'section'  => 'team',
    'members'  => $team->all(),
    'editing'  => $editing,
    'showForm' => $editing || isset($_GET['new']),
    'errors'   => take_errors(),
]);

view('layout/admin_header', ['title' => $title, 'section' => $section]);
$hasOld = !empty($_SESSION['_old']);
$val = fn (string $k, $d = '') => $hasOld ? old($k) : (string) ($editing[$k] ?? $d);
$on = fn (string $k, bool $d) => ($hasOld ? old($k) !== '' : (bool) ($editing[$k] ?? $d)) ? 'checked' : '';
$err = fn (string $k) => isset($errors[$k]) ? 'has-error' : '';
$action = url('actions/admin_team_action.php');
?>

<div class="admin-toolbar">
  <p class="muted">These profiles appear on the public <a class="text-link" href="<?= e(url('views/team.php')) ?>" target="_blank" rel="noopener">Meet The Angels</a> page. The <strong>lead</strong> (e.g. your CEO) is shown in the centre when the page opens.</p>
  <a class="btn btn--red btn--sm" href="<?= e(url('views/admin/admin_team.php?new=1#form')) ?>">Add team member</a>
</div>

<div class="admin-split">
  <div class="team-admin-grid">
    <?php foreach ($members as $m): ?>
      <article class="panel team-admin-card <?= (int) $m['is_active'] ? '' : 'is-muted' ?> <?= $editing && (int) $editing['id'] === (int) $m['id'] ? 'is-selected' : '' ?>">
        <div class="team-admin-card__photo">
          <?php if ($m['photo_path']): ?>
            <img src="<?= e(url($m['photo_path'])) ?>" alt="">
          <?php else: ?>
            <span><?= icon('user') ?></span>
          <?php endif; ?>
        </div>
        <div class="team-admin-card__body">
          <strong><?= e($m['name']) ?></strong>
          <span class="muted small"><?= e($m['role']) ?></span>
          <div class="team-admin-card__tags">
            <?php if ((int) $m['is_lead']): ?><span class="status status--confirmed">Lead</span><?php endif; ?>
            <?php if (!(int) $m['is_active']): ?><span class="status">Hidden</span><?php endif; ?>
            <?php if (!$m['photo_path']): ?><span class="status status--pending">No photo</span><?php endif; ?>
          </div>
        </div>
        <a class="btn btn--light btn--xs" href="<?= e(url('views/admin/admin_team.php?edit=' . $m['id'] . '#form')) ?>">Edit</a>
      </article>
    <?php endforeach; ?>
    <?php if (!$members): ?><div class="panel empty"><p>No team members yet.</p></div><?php endif; ?>
  </div>

  <?php if ($showForm): ?>
  <div class="admin-form-side">
    <form class="panel admin-form" id="form" method="post" action="<?= e($action) ?>" enctype="multipart/form-data" novalidate>
      <?= csrf_field() ?>
      <input type="hidden" name="op" value="save">
      <?php if ($editing): ?><input type="hidden" name="id" value="<?= (int) $editing['id'] ?>"><?php endif; ?>
      <div class="panel__head"><h2 class="h4"><?= $editing ? 'Edit profile' : 'New team member' ?></h2>
        <a class="icon-btn" href="<?= e(url('views/admin/admin_team.php')) ?>" aria-label="Close"><?= icon('close') ?></a></div>

      <div class="form-row">
        <div class="field <?= $err('name') ?>"><label for="t-name">Full name</label>
          <input id="t-name" name="name" maxlength="100" required value="<?= e($val('name')) ?>"><?= field_error($errors, 'name') ?></div>
        <div class="field <?= $err('role') ?>"><label for="t-role">Role</label>
          <input id="t-role" name="role" maxlength="100" required value="<?= e($val('role')) ?>" placeholder="e.g. Senior Mechanic"><?= field_error($errors, 'role') ?></div>
      </div>

      <div class="field <?= $err('photo') ?>">
        <span class="field__label">Photo</span>
        <?php if ($editing && $editing['photo_path']): ?>
          <div class="photo-current"><img src="<?= e(url($editing['photo_path'])) ?>" alt=""><label class="check"><input type="checkbox" name="remove_photo" value="1"><span>Remove current photo</span></label></div>
        <?php endif; ?>
        <label class="upload-box__drop upload-box__drop--compact">
          <?= icon('user') ?><strong><?= $editing && $editing['photo_path'] ? 'Replace photo' : 'Upload photo' ?></strong>
          <small>Portrait, JPG/PNG/WebP up to 5 MB. A plain background looks best.</small>
          <input type="file" name="photo" accept="image/jpeg,image/png,image/webp" data-file-label>
          <span class="upload-box__files" data-file-names></span>
        </label>
        <?= field_error($errors, 'photo') ?>
      </div>

      <div class="field <?= $err('bio') ?>"><label for="t-bio">Short bio</label>
        <textarea id="t-bio" name="bio" rows="3" maxlength="600"><?= e($val('bio')) ?></textarea><?= field_error($errors, 'bio') ?></div>
      <div class="form-row">
        <div class="field <?= $err('specialties') ?>"><label for="t-spec">Specialties <span class="muted">(comma-separated)</span></label>
          <input id="t-spec" name="specialties" maxlength="255" value="<?= e($val('specialties')) ?>" placeholder="Brakes, Suspension"><?= field_error($errors, 'specialties') ?></div>
        <div class="field <?= $err('years_experience') ?>"><label for="t-years">Years of experience</label>
          <input id="t-years" name="years_experience" type="number" min="0" max="60" value="<?= e($val('years_experience')) ?>"><?= field_error($errors, 'years_experience') ?></div>
      </div>

      <details class="admin-details" <?= ($errors['facebook_url'] ?? $errors['instagram_url'] ?? $errors['linkedin_url'] ?? null) ? 'open' : '' ?>>
        <summary>Social links (optional)</summary>
        <?php foreach (['facebook_url' => 'Facebook', 'instagram_url' => 'Instagram', 'linkedin_url' => 'LinkedIn'] as $k => $label): ?>
          <div class="field <?= $err($k) ?>"><label for="t-<?= $k ?>"><?= $label ?> URL</label>
            <input id="t-<?= $k ?>" name="<?= $k ?>" type="url" maxlength="255" value="<?= e($val($k)) ?>" placeholder="https://"><?= field_error($errors, $k) ?></div>
        <?php endforeach; ?>
      </details>

      <div class="form-row">
        <div class="field"><label for="t-sort">Position <span class="muted">(left to right)</span></label>
          <input id="t-sort" name="sort_order" type="number" min="0" max="999" value="<?= e($val('sort_order', '0')) ?>"></div>
        <div class="switch-list">
          <label class="switch"><input type="checkbox" name="is_lead" value="1" <?= $on('is_lead', false) ?>><span></span><div><strong>Lead</strong><small>Centred when the page opens</small></div></label>
          <label class="switch"><input type="checkbox" name="is_active" value="1" <?= $on('is_active', true) ?>><span></span><div><strong>Show on website</strong></div></label>
        </div>
      </div>

      <div class="admin-form__actions">
        <button class="btn btn--red" type="submit"><?= $editing ? 'Save profile' : 'Add to team' ?></button>
      </div>
    </form>
    <?php if ($editing): ?>
      <form class="panel panel--danger" method="post" action="<?= e($action) ?>" data-confirm="Remove <?= e($editing['name']) ?> from the team?">
        <?= csrf_field() ?><input type="hidden" name="op" value="delete"><input type="hidden" name="id" value="<?= (int) $editing['id'] ?>">
        <button class="btn btn--danger btn--sm" type="submit">Remove from team</button>
      </form>
    <?php endif; ?>
  </div>
  <?php endif; ?>
</div>

<?php view('layout/admin_footer'); ?>
