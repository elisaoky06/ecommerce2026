<?php
/*
 * AI Declaration
 * AI Usage: 30%
 * Reason: I understood the core concepts from the labs. AI was used to
 * help implement them correctly and efficiently.
 */
/**
 * Opens the split login/register layout: light left panel with a slowly
 * rotating part image, a divider, and the dark right panel for the form.
 * Variable: $authPage ('login' | 'register' | '') to highlight the switch.
 */
$authPage = $authPage ?? '';
?>
<section class="auth-split">
  <!-- One large image behind the whole page; the form panel is translucent glass over it -->
  <div class="auth-split__spin" aria-hidden="true"><img src="<?= e(login_visual()) ?>" alt=""></div>
  <div class="auth-split__visual">
    <a class="auth-split__logo" href="<?= e(url('views/login.php')) ?>" aria-label="<?= e(config('app.name', 'AngelMotors')) ?>">
      <?php view('layout/logo', ['tone' => 'dark', 'size' => 'lg']); ?>
    </a>
    <div class="auth-split__caption">
      <p class="mono-label">Genuine parts · Accra</p>
      <p>Shop genuine car parts, book servicing and track everything in one place.</p>
    </div>
  </div>
  <span class="auth-split__divider" aria-hidden="true"></span>
  <div class="auth-split__panel">
    <nav class="auth-switch auth-switch--dark" aria-label="Account">
      <a href="<?= e(url('views/login.php')) ?>" class="<?= $authPage === 'login' ? 'is-active' : '' ?>">Log in</a>
      <a href="<?= e(url('views/register.php')) ?>" class="<?= $authPage === 'register' ? 'is-active' : '' ?>">Create account</a>
    </nav>
    <?php view('layout/flash'); ?>
    <div class="auth-split__form">
