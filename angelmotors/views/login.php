<?php
/*
 * AI Declaration
 * AI Usage: 30%
 * Reason: I understood the core concepts from the labs. AI was used to
 * help implement them correctly and efficiently.
 */
require_once __DIR__ . '/../settings/core.php';

// Coming from the cart: return to checkout after login or registration.
if (input_str($_GET, 'next') === 'checkout') {
    $_SESSION['_intended'] = 'views/checkout.php';
}

if (Auth::check()) {
    redirect(Auth::homeFor());
}

// Data for the page below.
extract([
    'title'  => 'Log in',
    'errors' => take_errors(),
]);

view('layout/header', ['title' => $title, 'minimal' => 'split']); ?>
<?php view('layout/auth_split_open', ['authPage' => 'login']); ?>

      <h1 class="auth-split__title">Login</h1>

      <form class="auth-form" action="<?= e(url('actions/login_action.php')) ?>" method="post" novalidate>
        <?= csrf_field() ?>
        <div class="af <?= isset($errors['email']) ? 'has-error' : '' ?>">
          <label for="email">Email</label>
          <div class="af__box">
            <?= icon('mail') ?>
            <input id="email" name="email" type="email" autocomplete="email" placeholder="Enter your email" required value="<?= e(old('email')) ?>" <?= old('email') === '' ? 'autofocus' : '' ?>>
          </div>
          <?= field_error($errors, 'email') ?>
        </div>
        <div class="af <?= isset($errors['password']) ? 'has-error' : '' ?>">
          <label for="password">Password</label>
          <div class="af__box password-wrap">
            <?= icon('lock') ?>
            <input id="password" name="password" type="password" autocomplete="current-password" placeholder="Enter your password" required <?= old('email') !== '' ? 'autofocus' : '' ?>>
            <button type="button" class="password-toggle" aria-label="Show password"><?= icon('eye') ?></button>
          </div>
          <?= field_error($errors, 'password') ?>
          <a class="af__forgot" href="<?= e(url('views/forgot_password.php')) ?>">Forgot password?</a>
        </div>

        <p class="auth-form__switch">Don't have an account?<br><a href="<?= e(url('views/register.php')) ?>">Register here</a></p>

        <button class="auth-form__submit" type="submit">Login <?= icon('arrow-right') ?></button>
      </form>

<?php view('layout/auth_split_close'); ?>
<?php view('layout/footer', ['minimal' => 'split']); ?>
