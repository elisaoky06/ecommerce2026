<?php
/**
 * Admin layout (top). Variables: $title, $section (active sidebar key).
 * Light sidebar with grouped menu and profile card; top bar with breadcrumb and search.
 */
$section = $section ?? 'dashboard';
$admin   = Auth::user();
$lowStockCount = (new Product())->countLowStock();
$pendingBookings = (new Booking())->countByStatus('pending');
$pendingOrders = (new Order())->countByStatus('pending');
$groups = [
    'Main menu' => [
        'dashboard'  => ['Dashboard', 'admin/', 'grid', 0],
        'orders'     => ['Orders', 'admin/orders.php', 'list', $pendingOrders],
        'bookings'   => ['Service schedule', 'admin/bookings.php', 'calendar', $pendingBookings],
        'customers'  => ['Customers', 'admin/customers.php', 'users', 0],
        'messages'   => ['Messages', 'admin/messages.php', 'mail', (new ContactMessage())->countUnread()],
    ],
    'Catalogue' => [
        'products'   => ['Products & stock', 'admin/products.php', 'box', $lowStockCount],
        'categories' => ['Categories', 'admin/categories.php', 'layers', 0],
        'brands'     => ['Brands', 'admin/brands.php', 'award', 0],
        'vehicles'   => ['Vehicles & fitment', 'admin/vehicles.php', 'car', 0],
    ],
    'Website' => [
        'faqs'       => ['FAQ', 'admin/faqs.php', 'info', 0],
        'team'       => ['Team', 'admin/team.php', 'user', 0],
    ],
];
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title><?= e(($title ?? 'Admin') . ' | AngelMotors Admin') ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Inter+Tight:wght@300;400;500;600;700;800&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
<?= brand_font_tags() ?>
<link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
<link rel="icon" href="data:image/svg+xml,<?= rawurlencode(favicon_svg()) ?>">
<?php if (!empty($maps)): $GLOBALS['__maps'] = true; ?>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.css">
<?php endif; ?>
</head>
<body class="admin-body">
<div class="admin">
  <aside class="admin__sidebar" id="admin-sidebar">
    <a class="logo logo--light" href="<?= e(url('admin/')) ?>">
      <?php view('partials/logo', ['tone' => 'light', 'size' => 'sm']); ?>
    </a>
    <nav class="admin__nav" aria-label="Admin">
      <?php foreach ($groups as $groupLabel => $items): ?>
        <p class="admin__group"><?= e($groupLabel) ?></p>
        <?php foreach ($items as $key => [$label, $href, $ico, $count]): ?>
          <a href="<?= e(url($href)) ?>" class="<?= $key === $section ? 'is-active' : '' ?>"<?= $key === $section ? ' aria-current="page"' : '' ?>>
            <?= icon($ico) ?><span><?= e($label) ?></span>
            <?php if ($count > 0): ?><em class="nav-count" title="Needs attention"><?= (int) $count ?></em><?php endif; ?>
          </a>
        <?php endforeach; ?>
      <?php endforeach; ?>
    </nav>
    <a class="admin__shop-card" href="<?= e(url('index.php')) ?>" target="_blank" rel="noopener">
      <?= icon('store') ?><span><strong>View the shop</strong><small>See what customers see</small></span>
    </a>
    <div class="admin__profile">
      <span class="avatar"><?= e(strtoupper(substr($admin['first_name'], 0, 1) . substr($admin['last_name'], 0, 1))) ?></span>
      <span class="admin__profile-text"><strong><?= e($admin['first_name'] . ' ' . $admin['last_name']) ?></strong><small><?= e($admin['email']) ?></small></span>
      <form action="<?= e(url('actions/logout.php')) ?>" method="post"><?= csrf_field() ?><button class="icon-btn" type="submit" title="Log out" aria-label="Log out"><?= icon('logout') ?></button></form>
    </div>
  </aside>
  <div class="admin__main">
    <header class="admin__topbar">
      <button class="icon-btn admin-nav-toggle" type="button" aria-controls="admin-sidebar" aria-expanded="false" title="Menu"><?= icon('menu') ?></button>
      <nav class="admin__crumbs" aria-label="Breadcrumb">
        <span>Admin</span><span>/</span><strong><?= icon($section === 'dashboard' ? 'grid' : 'layers') ?> <?= e($title ?? 'Dashboard') ?></strong>
      </nav>
      <form class="admin__search" action="<?= e(url('admin/products.php')) ?>" method="get" role="search">
        <?= icon('search') ?>
        <label class="sr-only" for="admin-q">Search products</label>
        <input id="admin-q" type="search" name="q" placeholder="Search products, SKU…" value="<?= e($section === 'products' ? input_str($_GET, 'q') : '') ?>">
      </form>
      <a class="icon-btn admin__bell" href="<?= e(url('admin/messages.php')) ?>" title="Messages"><?= icon('mail') ?><?php if ((new ContactMessage())->countUnread()): ?><i></i><?php endif; ?></a>
    </header>
    <div class="admin__content">
      <?php view('partials/flash'); ?>
