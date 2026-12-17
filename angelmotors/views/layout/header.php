<?php
/*
 * AI Declaration
 * AI Usage: 30%
 * Reason: I understood the core concepts from the labs. AI was used to
 * help implement them correctly and efficiently.
 */
/**
 * Customer-facing layout (top). Variables:
 *   $title  page title (optional)
 *   $nav    active nav key: home | shop | services | book | team | faq | contact
 *   $metaDescription (optional)
 *   $minimal  true on login/register: logo + Log in / Create account only
 *   $maps     true to load the map library
 *
 * Layout: a dark vertical rail on the left (logo, menu button, socials),
 * a minimal top bar (links + account, cart, search) and the page.
 */
$nav      = $nav ?? '';
$user     = Auth::user();
$appName  = config('app.name', 'AngelMotors');
$phone    = (string) config('business.phone', '');
$email    = (string) config('business.email', '');
$address  = (string) config('business.address', '');
$socials  = array_filter((array) config('business.socials', []));
$whatsapp = preg_replace('/\D/', '', (string) config('business.whatsapp', ''));

$navItems = [
    'home'     => ['Home', url('index.php')],
    'shop'     => ['Shop parts', url('views/shop.php')],
    'services' => ['Services', url('index.php#services')],
    'book'     => ['Book a service', url('views/book_service.php')],
    'team'     => ['Team', url('views/team.php')],
    'faq'      => ['FAQ', url('views/faq.php')],
    'contact'  => ['Contact', url('views/contact.php')],
];
$cartCount = empty($minimal) ? (new Cart())->count() : 0;
$pageTitle = isset($title) && $title !== '' ? $title . ' | ' . $appName : $appName . ' | Genuine car parts & servicing in Ghana';
$logoSvg = '<svg viewBox="0 0 32 32" aria-hidden="true"><path d="M9 23 16 8l7 15h-4l-3-7-3 7z" fill="currentColor"/></svg>';
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($pageTitle) ?></title>
<meta name="description" content="<?= e($metaDescription ?? 'Genuine car parts, transparent pricing and professional servicing in Accra. Pay with Mobile Money or card.') ?>">
<meta name="csrf-token" content="<?= e(csrf_token()) ?>">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Inter+Tight:wght@300;400;500;600;700&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
<?= brand_font_tags() ?>
<link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
<?php if (!empty($maps)): $GLOBALS['__maps'] = true; ?>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.css">
<?php endif; ?>
<link rel="icon" href="data:image/svg+xml,<?= rawurlencode(favicon_svg()) ?>">
</head>
<body class="<?= !empty($minimal) ? 'is-minimal' : 'has-rail' ?>">
<a class="skip-link" href="#main">Skip to content</a>

<?php if (($minimal ?? null) === 'split'): ?>
<main id="main" class="main--split">
<?php elseif (!empty($minimal)): ?>
<header class="site-header site-header--minimal">
  <div class="container site-header__inner">
    <a class="logo" href="<?= e(url('views/login.php')) ?>" aria-label="<?= e($appName) ?>">
      <?php view('layout/logo', ['tone' => 'dark', 'size' => 'sm']); ?>
    </a>
    <nav class="auth-switch" aria-label="Account">
      <a href="<?= e(url('views/login.php')) ?>" class="<?= ($authPage ?? '') === 'login' ? 'is-active' : '' ?>">Log in</a>
      <a href="<?= e(url('views/register.php')) ?>" class="<?= ($authPage ?? '') === 'register' ? 'is-active' : '' ?>">Create account</a>
    </nav>
  </div>
</header>
<main id="main">
<?php else: ?>

<!-- Dark vertical rail (desktop) / top bar (mobile) -->
<aside class="rail" aria-label="Site">
  <?php if (basename((string) ($_SERVER['SCRIPT_NAME'] ?? '')) !== 'index.php'): ?>
    <button class="rail__back" type="button" data-back data-fallback="<?= e(url(in_array($nav, ['shop'], true) ? 'views/shop.php' : 'index.php')) ?>" aria-label="Go back"><?= icon('arrow-left') ?></button>
  <?php endif; ?>
  <a class="rail__logo" href="<?= e(url('index.php')) ?>" aria-label="<?= e($appName) ?> home">
    <?php view('layout/logo', ['tone' => 'light', 'size' => 'rail']); ?>
  </a>
  <span class="rail__loc">GH · ACCRA</span>
  <button class="rail__menu" type="button" aria-controls="site-menu" aria-expanded="false" data-menu-open>
    <span class="rail__burger" aria-hidden="true"><i></i><i></i><i></i></span><span class="sr-only">Menu</span>
  </button>
  <div class="rail__foot">
    <?php foreach ($socials as $network => $link): ?>
      <a href="<?= e($link) ?>" target="_blank" rel="noopener"><?= e(['facebook' => 'FB', 'instagram' => 'INST', 'tiktok' => 'TT'][$network] ?? strtoupper($network)) ?></a>
    <?php endforeach; ?>
    <?php if ($whatsapp): ?><a href="https://wa.me/<?= e($whatsapp) ?>" target="_blank" rel="noopener">WA</a><?php endif; ?>
    <?php if ($phone): ?><a href="https://wa.me/<?= e(preg_replace('/\D/', '', $phone)) ?>" target="_blank" rel="noopener">TEL</a><?php endif; ?>
  </div>
  <div class="rail__mobile-actions">
    <a class="icon-btn cart-link" href="<?= e(url('views/cart.php')) ?>" aria-label="Cart"><?= icon('cart') ?><span class="cart-badge" data-cart-count <?= $cartCount ? '' : 'hidden' ?>><?= $cartCount ?></span></a>
  </div>
</aside>

<!-- Full-screen menu -->
<div class="menu" id="site-menu" hidden>
  <div class="menu__inner">
    <button class="menu__close" type="button" data-menu-close aria-label="Close menu"><?= icon('close') ?></button>
    <p class="mono-label">Menu</p>
    <nav class="menu__nav" aria-label="Main">
      <?php $i = 0; foreach ($navItems as $key => [$label, $href]): $i++; ?>
        <a href="<?= e($href) ?>" class="<?= $key === $nav ? 'is-active' : '' ?>" data-menu-link><span><?= sprintf('%02d', $i) ?></span><?= e($label) ?></a>
      <?php endforeach; ?>
    </nav>
    <div class="menu__aside">
      <p class="mono-label">Visit</p>
      <p><?= e($address) ?><br>Mon–Sat 8:00–17:00</p>
      <?php if ($phone): ?><p class="mono-label">Call</p><p><a href="https://wa.me/<?= e(preg_replace('/\D/', '', $phone)) ?>" target="_blank" rel="noopener"><?= e($phone) ?></a></p><?php endif; ?>
      <?php if ($email): ?><p class="mono-label">Email</p><p><a href="mailto:<?= e($email) ?>"><?= e($email) ?></a></p><?php endif; ?>
      <?php if ($user): ?>
        <form action="<?= e(url('actions/logout_action.php')) ?>" method="post"><?= csrf_field() ?><button class="menu__logout" type="submit">Log out ⟶</button></form>
      <?php endif; ?>
    </div>
  </div>
</div>

<div class="shell">
  <header class="topbar2">
    <nav class="topbar2__nav" aria-label="Quick links">
      <?php foreach (['shop', 'services', 'book', 'team', 'contact'] as $key): [$label, $href] = $navItems[$key]; ?>
        <a href="<?= e($href) ?>" class="<?= $key === $nav ? 'is-active' : '' ?>"<?= $key === $nav ? ' aria-current="page"' : '' ?>><?= e($label) ?></a>
      <?php endforeach; ?>
    </nav>
    <div class="topbar2__actions">
      <form class="topbar2__search" action="<?= e(url('views/shop.php')) ?>" method="get" role="search" data-search>
        <label class="sr-only" for="nav-q">Search parts</label>
        <input id="nav-q" type="search" name="q" placeholder="Search parts, brands, SKU" value="<?= e(input_str($_GET, 'q')) ?>">
        <button type="button" class="icon-btn" aria-label="Search" data-search-toggle><?= icon('search') ?></button>
      </form>
      <?php if ($user && $user['role'] === 'admin'): ?>
        <a class="topbar2__admin" href="<?= e(url('views/admin/admin_dashboard.php')) ?>">Admin</a>
      <?php elseif ($user && $user['role'] === 'technician'): ?>
        <a class="topbar2__admin" href="<?= e(url('views/technician/tech_dashboard.php')) ?>">My jobs</a>
      <?php endif; ?>
      <?php if ($user): ?>
        <div class="acct-menu" data-dropdown>
          <button class="icon-btn acct-menu__btn" type="button" aria-haspopup="true" aria-expanded="false" data-dropdown-btn><?= icon('user') ?><span class="icon-btn__label"><?= e($user['first_name']) ?></span><?= icon('chevron-down') ?></button>
          <div class="acct-menu__panel" role="menu" hidden data-dropdown-panel>
            <p class="acct-menu__who"><strong><?= e($user['first_name'] . ' ' . $user['last_name']) ?></strong><span><?= e($user['email']) ?></span></p>
            <?php if ($user['role'] === 'admin'): ?><a role="menuitem" href="<?= e(url('views/admin/admin_dashboard.php')) ?>"><?= icon('grid') ?> Admin dashboard</a><?php endif; ?>
            <?php if ($user['role'] === 'technician'): ?><a role="menuitem" href="<?= e(url('views/technician/tech_dashboard.php')) ?>"><?= icon('wrench') ?> My jobs</a><?php endif; ?>
            <a role="menuitem" href="<?= e(url('views/my_orders.php')) ?>"><?= icon('list') ?> My orders</a>
            <a role="menuitem" href="<?= e(url('views/my_garage.php')) ?>"><?= icon('car') ?> My garage</a>
            <a role="menuitem" href="<?= e(url('views/my_bookings.php')) ?>"><?= icon('calendar') ?> Service bookings</a>
            <form action="<?= e(url('actions/logout_action.php')) ?>" method="post"><?= csrf_field() ?><button role="menuitem" type="submit"><?= icon('logout') ?> Log out</button></form>
          </div>
        </div>
      <?php else: ?>
        <a class="icon-btn" href="<?= e(url('views/login.php')) ?>" title="Log in"><?= icon('user') ?><span class="icon-btn__label">Log in</span></a>
      <?php endif; ?>
      <a class="icon-btn cart-link" href="<?= e(url('views/cart.php')) ?>" title="Cart"><?= icon('cart') ?><span class="cart-badge" data-cart-count <?= $cartCount ? '' : 'hidden' ?>><?= $cartCount ?></span></a>
    </div>
  </header>

<main id="main">
<?php endif; ?>
<?php if (($minimal ?? null) !== 'split') { view('layout/flash'); } ?>
