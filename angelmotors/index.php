<?php
require_once __DIR__ . '/settings/core.php';

// Business stats (claims about the business). Override in config.php under
// 'business' => ['stats' => [...]] with real figures before going live.
$stats = config('business.stats') ?: [
    ['value' => '2,500+', 'label' => 'Clients served'],
    ['value' => '4,000+', 'label' => 'Vehicles repaired'],
    ['value' => '10+',    'label' => 'Years of experience'],
];

// Live catalogue figures from the database (always accurate).
$db = Database::connection();
$catalogue = [
    'units'  => (int) $db->query('SELECT COALESCE(SUM(stock_qty), 0) FROM products WHERE is_active = 1')->fetchColumn(),
    'parts'  => (int) $db->query('SELECT COUNT(*) FROM products WHERE is_active = 1')->fetchColumn(),
    'models' => (int) $db->query('SELECT COUNT(*) FROM vehicle_models WHERE is_active = 1')->fetchColumn(),
    'brands' => (int) $db->query('SELECT COUNT(*) FROM brands WHERE is_active = 1')->fetchColumn(),
];

view('home', [
    'nav'        => 'home',
    'services'   => (new Service())->active(),
    'categories' => (new Category())->topLevel(),
    'featured'   => (new Product())->featured(8),
    'finder'     => (new VehicleCatalog())->finderData(),
    'vehicle'    => $_SESSION['vehicle'] ?? null,
    'stats'      => $stats,
    'catalogue'  => $catalogue,
    'reviews'    => (new Review())->highlights(3),
]);
