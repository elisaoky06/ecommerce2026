<?php
/*
 * AI Declaration
 * AI Usage: 30%
 * Reason: I understood the core concepts from the labs. AI was used to
 * help implement them correctly and efficiently.
 */
/**
 * Admin layout (top). Variables: $title, $section (active sidebar key).
 * Light sidebar with grouped menu and profile card; top bar with breadcrumb and search.
 */
$section = $section ?? 'dashboard';
$admin   = Auth::user();
$isTech  = Auth::isTechnician();
if ($isTech) {
    // Technicians see only their own jobs.
    $groups = [
        'Technician' => [
            'jobs' => ['My jobs', 'views/technician/tech_dashboard.php', 'calendar', count((new Booking())->forTechnician((int) $admin['id'])['requests'])],
        ],
    ];
} else {
$lowStockCount = (new Product())->countLowStock();
$pendingBookings = (new Booking())->countByStatus('pending');
$pendingOrders = (new Order())->countByStatus('pending');
$groups = [
    'Menu' => [
        'dashboard'  => ['Dashboard', 'views/admin/admin_dashboard.php', 'grid', 0],
        'sales'      => ['Sales', 'views/admin/admin_sales.php', 'chart', 0],
        'orders'     => ['Orders', 'views/admin/admin_orders.php', 'list', $pendingOrders],
        'bookings'   => ['Service schedule', 'views/admin/admin_bookings.php', 'calendar', $pendingBookings],
        'technicians' => ['Technicians', 'views/admin/admin_technicians.php', 'wrench', 0],
        'customers'  => ['Customers', 'views/admin/admin_customers.php', 'users', 0],
        'messages'   => ['Messages', 'views/admin/admin_messages.php', 'mail', (new ContactMessage())->countUnread()],
        'reviews'    => ['Reviews', 'views/admin/admin_reviews.php', 'star', 0],
    ],
    'Catalogue' => [
        'products'   => ['Products & stock', 'views/admin/admin_products.php', 'box', $lowStockCount],
        'categories' => ['Categories', 'views/admin/admin_categories.php', 'layers', 0],
        'brands'     => ['Brands', 'views/admin/admin_brands.php', 'award', 0],
        'vehicles'   => ['Vehicles & fitment', 'views/admin/admin_vehicles.php', 'car', 0],
    ],
    'Website' => [
        'faqs'       => ['FAQ', 'views/admin/admin_faqs.php', 'info', 0],
        'team'       => ['Team', 'views/admin/admin_team.php', 'user', 0],
    ],
];
}
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title><?= e(($title ?? 'Admin') . ($isTech ? ' | AngelMotors Technician' : ' | AngelMotors Admin')) ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Inter+Tight:wght@300;400;500;600;700;800&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
<?= brand_font_tags() ?>
<link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
<link rel="stylesheet" href="<?= e(asset('css/admin.css')) ?>">
<link rel="icon" href="data:image/svg+xml,<?= rawurlencode(favicon_svg()) ?>">
<?php if (!empty($maps)): $GLOBALS['__maps'] = true; ?>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.css">
<?php endif; ?>
</head>
<body class="admin-body">
<div class="admin">
  <aside class="admin__sidebar" id="admin-sidebar">
    <a class="logo logo--light" href="<?= e(url(Auth::homeFor())) ?>">
      <?php view('layout/logo', ['tone' => 'light', 'size' => 'sm']); ?>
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
    <div class="admin__side-foot">
      <a class="admin__shop-btn" href="<?= e(url('index.php')) ?>" target="_blank" rel="noopener"><?= icon('store') ?> View the shop</a>
      <form action="<?= e(url('actions/logout_action.php')) ?>" method="post"><?= csrf_field() ?><button class="admin__logout" type="submit"><?= icon('logout') ?> Log out</button></form>
    </div>
  </aside>
  <div class="admin__main">
    <header class="admin__topbar">
      <button class="icon-btn admin-nav-toggle" type="button" aria-controls="admin-sidebar" aria-expanded="false" title="Menu"><?= icon('menu') ?></button>
      <?php if ($isTech): ?>
        <p class="admin__search"><?= icon('wrench') ?> Technician dashboard</p>
      <?php else: ?>
      <form class="admin__search" action="<?= e(url('views/admin/admin_products.php')) ?>" method="get" role="search">
        <?= icon('search') ?>
        <label class="sr-only" for="admin-q">Search products</label>
        <input id="admin-q" type="search" name="q" placeholder="Search products, SKU…" value="<?= e($section === 'products' ? input_str($_GET, 'q') : '') ?>">
      </form>
      <a class="icon-btn admin__bell" href="<?= e(url('views/admin/admin_messages.php')) ?>" title="Messages"><?= icon('mail') ?><?php if ((new ContactMessage())->countUnread()): ?><i></i><?php endif; ?></a>
      <?php endif; ?>
      <div class="admin__me">
        <span class="avatar"><?= e(strtoupper(substr($admin['first_name'], 0, 1) . substr($admin['last_name'], 0, 1))) ?></span>
        <span class="admin__me-text"><strong><?= e($admin['first_name'] . ' ' . $admin['last_name']) ?></strong><small><?= e($admin['email']) ?></small></span>
      </div>
    </header>
    <div class="admin__content">
      <?php view('layout/flash'); ?>
