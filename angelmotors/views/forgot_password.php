<?php
/*
 * AI Declaration
 * AI Usage: 30%
 * Reason: I understood the core concepts from the labs. AI was used to
 * help implement them correctly and efficiently.
 */
require_once __DIR__ . '/../settings/core.php';

if (Auth::check()) {
    redirect('index.php');
}

$devLink = $_SESSION['_dev_reset_link'] ?? null;
unset($_SESSION['_dev_reset_link']);

// Data for the page below.
extract([
    'title'   => 'Forgot password',
    'errors'  => take_errors(),
    'sent'    => !empty($_GET['sent']),
    'devLink' => $devLink,
]);

view('layout/header', ['title' => $title, 'minimal' => 'split']); ?>

<?php view('layout/auth_split_open', ['authPage' => '']); ?>
      <?php if ($sent): ?>
        <span class="auth__icon auth__icon--ok"><?= icon('mail') ?></span>
        <p class="eyebrow">Check your email</p>
        <h1 class="h2">Reset link sent</h1>
        <p class="muted">If <strong><?= e(old('email')) ?></strong> has an AngelMotors account, we've sent a link to reset your password. It works once and expires in <?= PasswordReset::LIFETIME_MINUTES ?> minutes. Check your spam folder if it doesn't arrive.</p>

        <?php if ($devLink): ?>
          <div class="dev-note">
            <strong><?= icon('info') ?> Development mode</strong>
            <p>Emails aren't sent on this computer; they're saved in <code>storage/mail/</code>. Use this link to test:</p>
            <a class="btn btn--dark btn--sm" href="<?= e($devLink) ?>">Open reset link</a>
          </div>
        <?php endif; ?>

        <div class="auth__actions">
          <a class="btn btn--red btn--block" href="<?= e(url('views/login.php')) ?>">Back to log in</a>
          <a class="link-button" href="<?= e(url('views/forgot_password.php')) ?>">Didn't get it? Send again</a>
        </div>
      <?php else: ?>
        <span class="auth__icon"><?= icon('shield') ?></span>
        <p class="eyebrow">Forgot password</p>
        <h1 class="h2">Reset your password</h1>
        <p class="muted">Enter the email you registered with and we'll send you a link to choose a new password.</p>

        <form class="form" action="<?= e(url('actions/forgot_password_action.php')) ?>" method="post" novalidate>
          <?= csrf_field() ?>
          <div class="field <?= isset($errors['email']) ? 'has-error' : '' ?>">
            <label for="email">Email address</label>
            <input id="email" name="email" type="email" autocomplete="email" required value="<?= e(old('email')) ?>" autofocus>
            <?= field_error($errors, 'email') ?>
          </div>
          <button class="btn btn--red btn--block" type="submit">Send reset link <?= icon('arrow-right') ?></button>
        </form>

        <p class="auth__switch"><a href="<?= e(url('views/login.php')) ?>"><?= icon('arrow-left') ?> Back to log in</a></p>
      <?php endif; ?>
<?php view('layout/auth_split_close'); ?>

<?php view('layout/footer', ['minimal' => 'split']); ?>
