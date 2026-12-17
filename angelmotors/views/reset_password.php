<?php
/*
 * AI Declaration
 * AI Usage: 30%
 * Reason: I understood the core concepts from the labs. AI was used to
 * help implement them correctly and efficiently.
 */
require_once __DIR__ . '/../settings/core.php';

$token = input_str($_GET, 'token');
$reset = (new PasswordReset())->findValid($token);

// Data for the page below.
extract([
    'title'  => 'Choose a new password',
    'token'  => $token,
    'reset'  => $reset,
    'errors' => take_errors(),
]);

view('layout/header', ['title' => $title, 'minimal' => 'split']); ?>

<?php view('layout/auth_split_open', ['authPage' => '']); ?>
      <?php if (!$reset): ?>
        <span class="auth__icon auth__icon--warn"><?= icon('alert') ?></span>
        <p class="eyebrow">Link expired</p>
        <h1 class="h2">This link no longer works</h1>
        <p class="muted"><?= e($errors['token'] ?? 'Reset links work once and expire after ' . PasswordReset::LIFETIME_MINUTES . ' minutes. Please request a new one.') ?></p>
        <div class="auth__actions">
          <a class="btn btn--red btn--block" href="<?= e(url('views/forgot_password.php')) ?>">Request a new link</a>
          <a class="link-button" href="<?= e(url('views/login.php')) ?>">Back to log in</a>
        </div>
      <?php else: ?>
        <span class="auth__icon"><?= icon('shield') ?></span>
        <p class="eyebrow">Almost done</p>
        <h1 class="h2">Choose a new password</h1>
        <p class="muted">For <strong><?= e($reset['email']) ?></strong>. Use at least 8 characters, with an uppercase letter, a lowercase letter, a number and a symbol.</p>

        <form class="form" action="<?= e(url('actions/reset_password_action.php')) ?>" method="post" novalidate>
          <?= csrf_field() ?>
          <input type="hidden" name="token" value="<?= e($token) ?>">
          <div class="field <?= isset($errors['password']) ? 'has-error' : '' ?>">
            <label for="password">New password</label>
            <div class="password-wrap">
              <input id="password" name="password" type="password" autocomplete="new-password" required minlength="8" maxlength="72" autofocus>
              <button type="button" class="password-toggle" aria-label="Show password"><?= icon('eye') ?></button>
            </div>
            <?= field_error($errors, 'password') ?>
          </div>
          <div class="field <?= isset($errors['password_confirm']) ? 'has-error' : '' ?>">
            <label for="password_confirm">Confirm new password</label>
            <div class="password-wrap">
              <input id="password_confirm" name="password_confirm" type="password" autocomplete="new-password" required maxlength="72">
              <button type="button" class="password-toggle" aria-label="Show password"><?= icon('eye') ?></button>
            </div>
            <?= field_error($errors, 'password_confirm') ?>
          </div>
          <button class="btn btn--red btn--block" type="submit">Save new password <?= icon('arrow-right') ?></button>
        </form>
      <?php endif; ?>
<?php view('layout/auth_split_close'); ?>

<?php view('layout/footer', ['minimal' => 'split']); ?>
