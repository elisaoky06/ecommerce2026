<?php
// Copy this file to core/app_config.php and fill in your real values.
// core/app_config.php is listed in .gitignore so your secrets never get committed.

// ---- SMTP (Gmail) ----
// Use a Gmail "App password" (Google Account > Security > 2-Step Verification > App passwords),
// NOT your normal Gmail password.
define('SMTP_HOST',       'smtp.gmail.com');
define('SMTP_PORT',       587);            // 587 = STARTTLS, 465 = SMTPS
define('SMTP_SECURE',     'tls');          // 'tls' for 587, 'ssl' for 465
define('SMTP_USERNAME',   'elisanokyere@gmail.com');
define('SMTP_PASSWORD',   'lzrcldpvqnlioeeb');
define('SMTP_FROM_EMAIL', 'elisanokyere@gmail.com');
define('SMTP_FROM_NAME',  'SHOPPN by Elisa');

// ---- Site ----
// Full address of the shop (ending in /), used for links inside emails.
define('SITE_URL', 'http://your-server/~username/ECommerce2026/shoppn/');

// ---- Paystack ----
// Used to verify transactions and to check webhook signatures.
define('PAYSTACK_SECRET_KEY', 'sk_test_7cceccb82dd98c990c3b109e266a1a5b06814dfc');