<?php
require_once __DIR__ . '/../settings/core.php';

if (Auth::check()) {
    redirect('index.php');
}

// Data for the page below.
extract(['title' => 'Create an account', 'errors' => take_errors()]);

view('layout/header', ['title' => $title, 'minimal' => 'split']); ?>

<?php view('layout/auth_split_open', ['authPage' => 'register']); ?>
      <p class="eyebrow">Join AngelMotors</p>
      <h1 class="h2">Create your account</h1>

      <form class="form" action="<?= e(url('actions/register_action.php')) ?>" method="post" novalidate>
        <?= csrf_field() ?>
        <div class="form-row">
          <div class="field <?= isset($errors['first_name']) ? 'has-error' : '' ?>">
            <label for="first_name">First name</label>
            <input id="first_name" name="first_name" autocomplete="given-name" required maxlength="60" value="<?= e(old('first_name')) ?>">
            <?= field_error($errors, 'first_name') ?>
          </div>
          <div class="field <?= isset($errors['last_name']) ? 'has-error' : '' ?>">
            <label for="last_name">Last name</label>
            <input id="last_name" name="last_name" autocomplete="family-name" required maxlength="60" value="<?= e(old('last_name')) ?>">
            <?= field_error($errors, 'last_name') ?>
          </div>
        </div>
        <div class="field <?= isset($errors['email']) ? 'has-error' : '' ?>">
          <label for="email">Email address</label>
          <input id="email" name="email" type="email" autocomplete="email" required maxlength="190" value="<?= e(old('email')) ?>">
          <?= field_error($errors, 'email') ?>
        </div>
        <div class="field <?= isset($errors['phone']) ? 'has-error' : '' ?>">
          <label for="phone">Phone number <span class="muted">(optional, for order and booking updates)</span></label>
          <input id="phone" name="phone" type="tel" autocomplete="tel" placeholder="024 123 4567" value="<?= e(old('phone')) ?>">
          <?= field_error($errors, 'phone') ?>
        </div>
        <div class="form-row">
          <div class="field <?= isset($errors['password']) ? 'has-error' : '' ?>">
            <label for="password">Password</label>
            <div class="password-wrap">
              <input id="password" name="password" type="password" autocomplete="new-password" required minlength="8" maxlength="72">
              <button type="button" class="password-toggle" aria-label="Show password"><?= icon('eye') ?></button>
            </div>
            <p class="hint">At least 8 characters, with an uppercase letter, a lowercase letter, a number and a symbol (e.g. ! @ # ?).</p>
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
        </div>
        <button class="btn btn--red btn--block" type="submit">Create account <?= icon('arrow-right') ?></button>
      </form>

      <p class="auth__switch">Already have an account? <a href="<?= e(url('views/login.php')) ?>">Log in</a></p>
<?php view('layout/auth_split_close'); ?>

<?php view('layout/footer', ['minimal' => 'split']); ?>
