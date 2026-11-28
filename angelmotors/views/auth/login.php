<?php view('layouts/header', ['title' => $title, 'minimal' => 'split']); ?>
<?php view('partials/auth-split-open', ['authPage' => 'login']); ?>

      <h1 class="auth-split__title">Login</h1>

      <form class="auth-form" action="<?= e(url('actions/login.php')) ?>" method="post" novalidate>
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
          <a class="af__forgot" href="<?= e(url('forgot-password.php')) ?>">Forgot password?</a>
        </div>

        <p class="auth-form__switch">Don't have an account?<br><a href="<?= e(url('register.php')) ?>">Register here</a></p>

        <button class="auth-form__submit" type="submit">Login <?= icon('arrow-right') ?></button>
      </form>

<?php view('partials/auth-split-close'); ?>
<?php view('layouts/footer', ['minimal' => 'split']); ?>
