<?php
require_once __DIR__ . '/../../settings/core.php';
Auth::requireAdmin();

// Data for the page below.
extract([
    'title'       => 'Technicians',
    'section'     => 'technicians',
    'technicians' => (new User())->technicians(true),
    'errors'      => take_errors(),
]);

view('layout/admin_header', ['title' => $title, 'section' => $section]);
$act = url('actions/admin_technicians_action.php');
?>
<div class="admin-form-layout admin-form-layout--wide-main">
  <section class="panel">
    <div class="panel__head"><h2 class="h4">Technicians</h2><span class="muted small"><?= count($technicians) ?></span></div>
    <p class="muted small">Technicians log in on the normal login page and land on their own <strong>My jobs</strong> dashboard. There they accept bookings, start the service, and mark it done and paid. You see every step in the <a class="text-link" href="<?= e(url('views/admin/admin_bookings.php')) ?>">Service schedule</a>.</p>
    <?php if (!$technicians): ?>
      <div class="empty"><p>No technicians yet. Add one using the form.</p></div>
    <?php else: ?>
      <div class="table-wrap">
        <table class="table">
          <thead><tr><th>Technician</th><th>Phone</th><th class="num">Requests</th><th class="num">Active jobs</th><th class="num">Done</th><th class="num">Collected</th><th>Last login</th><th></th></tr></thead>
          <tbody>
          <?php foreach ($technicians as $t): ?>
            <tr class="<?= (int) $t['is_active'] ? '' : 'is-muted' ?>">
              <td><strong><?= e($t['first_name'] . ' ' . $t['last_name']) ?></strong><br><span class="muted small"><?= e($t['email']) ?></span></td>
              <td><?= e($t['phone'] ?: '—') ?></td>
              <td class="num"><?= (int) $t['requests'] ?></td>
              <td class="num"><?= (int) $t['active_jobs'] ?></td>
              <td class="num"><?= (int) $t['done_jobs'] ?></td>
              <td class="num"><?= e(money($t['collected'])) ?></td>
              <td><?= $t['last_login_at'] ? e(format_date($t['last_login_at'], 'j M, g:ia')) : '<span class="muted">Never</span>' ?></td>
              <td>
                <form method="post" action="<?= e($act) ?>" data-confirm="Remove technician access? Their open requests go back to the open jobs; the account becomes a normal customer account.">
                  <?= csrf_field() ?><input type="hidden" name="op" value="remove"><input type="hidden" name="id" value="<?= (int) $t['id'] ?>">
                  <button class="btn btn--xs btn--light" type="submit">Remove</button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </section>

  <aside class="admin-form-side">
    <form class="panel admin-form" method="post" action="<?= e($act) ?>" novalidate>
      <?= csrf_field() ?><input type="hidden" name="op" value="create">
      <h2 class="h4">Add a technician</h2>
      <p class="muted small">Create their account here. Give them the password yourself; they log in on the normal login page and go straight to <strong>My jobs</strong>. They also get a welcome email with the login link.</p>
      <div class="form-row">
        <div class="field <?= isset($errors['first_name']) ? 'has-error' : '' ?>">
          <label for="t-first">First name</label>
          <input id="t-first" name="first_name" required maxlength="60" value="<?= e(old('first_name')) ?>" autocomplete="off">
          <?= field_error($errors, 'first_name') ?>
        </div>
        <div class="field <?= isset($errors['last_name']) ? 'has-error' : '' ?>">
          <label for="t-last">Last name</label>
          <input id="t-last" name="last_name" required maxlength="60" value="<?= e(old('last_name')) ?>" autocomplete="off">
          <?= field_error($errors, 'last_name') ?>
        </div>
      </div>
      <div class="field <?= isset($errors['email']) ? 'has-error' : '' ?>">
        <label for="t-email">Email</label>
        <input id="t-email" name="email" type="email" required placeholder="name@example.com" value="<?= e(old('email')) ?>" autocomplete="off">
        <?= field_error($errors, 'email') ?>
      </div>
      <div class="field <?= isset($errors['phone']) ? 'has-error' : '' ?>">
        <label for="t-phone">Phone</label>
        <input id="t-phone" name="phone" type="tel" required placeholder="024 123 4567" value="<?= e(old('phone')) ?>" autocomplete="off">
        <?= field_error($errors, 'phone') ?>
      </div>
      <div class="field <?= isset($errors['password']) ? 'has-error' : '' ?>">
        <label for="password">Password</label>
        <div class="password-wrap">
          <input id="password" name="password" type="password" autocomplete="new-password" required maxlength="72">
          <button type="button" class="password-toggle" aria-label="Show password"><?= icon('eye') ?></button>
        </div>
        <p class="hint">At least 8 characters, with an uppercase letter, a lowercase letter, a number and a symbol.</p>
        <?= field_error($errors, 'password') ?>
      </div>
      <div class="field <?= isset($errors['password_confirm']) ? 'has-error' : '' ?>">
        <label for="password_confirm">Confirm password</label>
        <div class="password-wrap">
          <input id="password_confirm" name="password_confirm" type="password" autocomplete="new-password" required maxlength="72">
          <button type="button" class="password-toggle" aria-label="Show password"><?= icon('eye') ?></button>
        </div>
        <?= field_error($errors, 'password_confirm') ?>
      </div>
      <button class="btn btn--red btn--block" type="submit">Create technician</button>
    </form>

    <details class="panel admin-form">
      <summary class="small"><strong>Already has an account?</strong> Make it a technician</summary>
      <form method="post" action="<?= e($act) ?>">
        <?= csrf_field() ?><input type="hidden" name="op" value="add">
        <div class="field">
          <label for="t-existing">Their account email</label>
          <input id="t-existing" name="email" type="email" required placeholder="name@example.com">
        </div>
        <button class="btn btn--light btn--block" type="submit">Make technician</button>
      </form>
    </details>
  </aside>
</div>

<?php view('layout/admin_footer'); ?>
