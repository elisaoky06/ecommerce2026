<?php
/*
 * AI Declaration
 * AI Usage: 30%
 * Reason: I understood the core concepts from the labs. AI was used to
 * help implement them correctly and efficiently.
 */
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
    'units'  => (int) $db->query('SELECT COALESCE(SUM(stock_qty), 0) FROM am_products WHERE is_active = 1')->fetchColumn(),
    'parts'  => (int) $db->query('SELECT COUNT(*) FROM am_products WHERE is_active = 1')->fetchColumn(),
    'models' => (int) $db->query('SELECT COUNT(*) FROM am_vehicle_models WHERE is_active = 1')->fetchColumn(),
    'brands' => (int) $db->query('SELECT COUNT(*) FROM am_brands WHERE is_active = 1')->fetchColumn(),
];

// Data for the page below.
extract([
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

view('layout/header', ['nav' => $nav, 'maps' => true]);
$shop = shop_location();
$bookUrl = url('views/book_service.php');

// Murphy's-style hero: one isolated part per slide.
$slides = [
    ['img' => 'engine', 'title' => 'Car Engines', 'sub' => 'Engine parts, servicing and repair',
     'links' => [['Engine parts', 'engine-parts'], ['Filters', 'filters'], ['Oils & fluids', 'oils-fluids']]],
    ['img' => 'chassis', 'title' => 'Running Gear', 'sub' => 'Brakes, suspension, steering and tyres',
     'links' => [['Brakes', 'brakes'], ['Suspension', 'suspension-steering'], ['Tyres & wheels', 'tyres-wheels']]],
    ['img' => 'v-engine', 'title' => 'Engine Internals', 'sub' => 'Genuine OEM and trusted aftermarket brands',
     'links' => [['Engine parts', 'engine-parts'], ['Cooling & AC', 'cooling-ac'], ['Electrical', 'batteries-electrical']]],
    ['img' => 'valvetrain', 'title' => 'Timing & Ignition', 'sub' => 'Belts, plugs, coils and everything in between',
     'links' => [['Spark plugs', 'engine-parts'], ['Batteries', 'batteries-electrical'], ['Lighting', 'lighting']]],
];

// "Spare Parts" grid: index categories by slug and decide which tiles are dark.
$cats = [];
foreach ($categories as $c) {
    $cats[$c['slug']] = $c;
}
$dark = ['filters', 'cooling-ac', 'batteries-electrical'];
$tile = function (string $slug, string $extra = '') use ($cats, $dark): string {
    if (!isset($cats[$slug])) {
        return '';
    }
    $c = $cats[$slug];
    $isDark = in_array($slug, $dark, true);
    $href = e(query_url('views/shop.php', ['category' => $slug]));
    return '<a class="sp-tile ' . ($isDark ? 'sp-tile--dark ' : '') . $extra . '" href="' . $href . '">'
        . '<span class="sp-tile__label">' . e(strtoupper($c['name'])) . '<sup>®</sup></span>'
        . '<img src="' . e(category_photo($slug)) . '" alt="" loading="lazy">'
        . '<span class="sp-tile__no">' . ($isDark ? 'SHOP NOW ↗' : '№' . sprintf('%02d', (int) $c['id'])) . '</span>'
        . '<span class="sp-tile__count">' . (int) $c['product_count'] . ' parts</span>'
        . '</a>';
};
$more = array_values(array_filter(array_keys($cats), fn ($s) => !in_array($s, ['engine-parts', 'filters', 'brakes'], true)));
?>

<!-- ================= HERO (Murphy's style) ================= -->
<section class="mhero" data-slider aria-roledescription="carousel" aria-label="Featured categories">
  <span class="mhero__vcount" aria-hidden="true"><span data-slide-current>01</span>/<?= sprintf('%02d', count($slides)) ?></span>
  <?php foreach ($slides as $i => $s): ?>
    <div class="mhero__slide <?= $i === 0 ? 'is-active' : '' ?>" data-slide aria-hidden="<?= $i === 0 ? 'false' : 'true' ?>">
      <div class="mhero__copy">
        <h1 class="mhero__title"><span aria-hidden="true">—</span> <?= e($s['title']) ?></h1>
        <p class="mhero__sub"><?= e($s['sub']) ?></p>
        <p class="mhero__links">
          <?php foreach ($s['links'] as $j => [$label, $slug]): ?><?= $j ? '<span>|</span>' : '' ?><a href="<?= e(query_url('views/shop.php', ['category' => $slug])) ?>"><?= e($label) ?></a><?php endforeach; ?>
        </p>
        <a class="see-link" href="<?= e(url('views/shop.php')) ?>">See catalogue <span aria-hidden="true">⟶</span></a>
      </div>
      <div class="mhero__media">
        <img src="<?= e(asset('images/parts/' . $s['img'] . '.jpg')) ?>" alt="" <?= $i === 0 ? 'fetchpriority="high"' : 'loading="lazy"' ?>>
      </div>
    </div>
  <?php endforeach; ?>
  <div class="mhero__controls">
    <button type="button" data-slide-prev aria-label="Previous">‹</button>
    <span class="mhero__bar"><span data-slide-progress></span></span>
    <span class="mhero__num">.<span data-slide-num>01</span></span>
    <button type="button" data-slide-next aria-label="Next">›</button>
  </div>
</section>

<section class="finder-strip">
  <p class="mono-label">Find parts for your vehicle</p>
  <?php view('layout/vehicle_finder', ['finder' => $finder, 'vehicle' => $vehicle, 'variant' => 'hero']); ?>
</section>

<!-- ================= SPARE PARTS (editorial grid) ================= -->
<section class="sp" id="parts">
  <div class="sp-grid">
    <?= $tile('engine-parts', 'sp-a') ?>
    <?= $tile('filters', 'sp-b') ?>
    <div class="sp-intro">
      <p class="mono-label">Let's go in detail</p>
      <h2 class="sp-intro__title">Spare<br>Parts</h2>
      <div class="sp-intro__foot">
        <p>Genuine OEM and trusted aftermarket parts for the cars on Ghana's roads, checked to fit before you pay.</p>
        <a class="see-link" href="<?= e(url('views/shop.php')) ?>">Details <span aria-hidden="true">↗</span></a>
      </div>
    </div>
    <?= $tile('brakes', 'sp-c') ?>
    <div class="sp-stats">
      <p class="mono-label">General information</p>
      <div class="sp-stats__row">
        <div><small>Units in stock</small><strong><?= number_format($catalogue['units']) ?></strong></div>
        <div><small>Vehicle models</small><strong><?= number_format($catalogue['models']) ?></strong></div>
      </div>
    </div>
  </div>

  <div class="sp-more">
    <?php foreach ($more as $i => $slug): ?>
      <?= $tile($slug, 'sp-more__t sp-more__t--' . ($i % 5)) ?>
      <?php if ($i === 2): ?>
        <div class="sp-more__note">
          <p class="mono-label">General information</p>
          <p>Can't find a part? We can usually source it. <a class="see-link" href="<?= e(url('views/contact.php#message')) ?>">Ask us <span aria-hidden="true">⟶</span></a></p>
          <p class="sp-more__figures"><span><?= number_format($catalogue['parts']) ?></span> parts · <span><?= number_format($catalogue['brands']) ?></span> brands</p>
        </div>
      <?php endif; ?>
    <?php endforeach; ?>
  </div>
</section>

<!-- ================= SERVICES (numbered list) ================= -->
<section class="svc" id="services">
  <div class="svc__head">
    <p class="mono-label">What we do</p>
    <h2 class="display">Services</h2>
    <p class="svc__lead">Book online, pick a time and follow every stage of your service.</p>
    <a class="see-link" href="<?= e($bookUrl) ?>">Book a service <span aria-hidden="true">⟶</span></a>
  </div>
  <ol class="svc__list">
    <?php foreach ($services as $i => $s): ?>
      <li>
        <a class="svc__row" href="<?= e(query_url('views/book_service.php', ['service' => $s['slug']])) ?>">
          <span class="svc__no"><?= sprintf('%02d', $i + 1) ?></span>
          <span class="svc__name"><?= e($s['name']) ?></span>
          <span class="svc__desc"><?= e($s['short_description'] ?? '') ?></span>
          <span class="svc__price"><?= $s['price_from'] !== null ? 'from ' . e(money($s['price_from'])) : 'on inspection' ?></span>
          <span class="svc__img"><img src="<?= e(service_photo($s)) ?>" alt="" loading="lazy"></span>
          <span class="svc__arrow" aria-hidden="true">⟶</span>
        </a>
      </li>
    <?php endforeach; ?>
  </ol>
</section>

<!-- ================= FEATURED PARTS ================= -->
<section class="mod">
  <div class="mod__head">
    <div><p class="mono-label">Popular right now</p><h2 class="display">Featured parts</h2></div>
    <a class="see-link" href="<?= e(url('views/shop.php')) ?>">View all parts <span aria-hidden="true">⟶</span></a>
  </div>
  <div class="zgrid zgrid--4">
    <?php foreach ($featured as $p): ?>
      <?php view('layout/product_card', ['p' => $p]); ?>
    <?php endforeach; ?>
  </div>
</section>

<!-- ================= NUMBERS + HOW IT WORKS ================= -->
<section class="mod mod--split">
  <div>
    <p class="mono-label">How it works</p>
    <h2 class="display">Three steps</h2>
  </div>
  <ol class="steps2">
    <li><span>01</span><strong>Pick your vehicle</strong><p>Choose make, model and year and we only show parts that fit.</p></li>
    <li><span>02</span><strong>Pay your way</strong><p>Mobile Money or card, with the full price shown upfront.</p></li>
    <li><span>03</span><strong>Collect or get it fitted</strong><p>Pick up in store, get it delivered, or book our mechanics to fit it.</p></li>
  </ol>
  <div class="numbers">
    <?php foreach ($stats as $st): ?>
      <div><strong><?= e($st['value']) ?></strong><small><?= e($st['label']) ?></small></div>
    <?php endforeach; ?>
  </div>
</section>

<!-- ================= BOOK (dark band) ================= -->
<section class="book2">
  <div class="book2__copy">
    <p class="mono-label">Servicing</p>
    <h2 class="display">Book your service<br>appointment online</h2>
    <p>Choose the service, a date and a time slot. We confirm your slot and you can follow every stage: confirmed, in progress, completed.</p>
    <a class="see-link see-link--light" href="<?= e($bookUrl) ?>">Book appointment <span aria-hidden="true">⟶</span></a>
  </div>
  <div class="book2__media"><img src="<?= e(asset('images/parts/crankshaft.jpg')) ?>" alt="" loading="lazy"></div>
</section>

<?php if ($reviews): ?>
<!-- ================= REVIEWS ================= -->
<section class="mod">
  <div class="mod__head"><div><p class="mono-label">Customer reviews</p><h2 class="display">What drivers say</h2></div></div>
  <div class="quote-grid">
    <?php foreach ($reviews as $r): ?>
      <figure class="quote">
        <?= stars((float) $r['rating']) ?>
        <blockquote>
          <?php if ($r['title']): ?><strong><?= e($r['title']) ?></strong><?php endif; ?>
          <p><?= e($r['body']) ?></p>
        </blockquote>
        <figcaption>
          <span class="avatar"><?= e(strtoupper(substr($r['author'], 0, 1))) ?></span>
          <span><strong><?= e($r['author']) ?></strong>
            <a href="<?= e(query_url('views/product.php', ['slug' => $r['product_slug']])) ?>"><?= e($r['product_name']) ?></a></span>
        </figcaption>
      </figure>
    <?php endforeach; ?>
  </div>
</section>
<?php endif; ?>

<!-- ================= FIND US ================= -->
<section class="mod find2">
  <div class="find2__copy">
    <p class="mono-label">Visit the workshop</p>
    <h2 class="display">Find us</h2>
    <p><?= e((string) config('business.address', '')) ?><br>Mon–Sat 8:00–17:00 · Sunday closed</p>
    <?php if (config('business.phone')): ?><p><a href="https://wa.me/<?= e(preg_replace('/\D/', '', (string) config('business.phone'))) ?>" target="_blank" rel="noopener"><?= e((string) config('business.phone')) ?></a></p><?php endif; ?>
    <a class="see-link" href="<?= e(directions_url()) ?>" target="_blank" rel="noopener">Get directions <span aria-hidden="true">⟶</span></a>
  </div>
  <div class="map find2__map" data-map data-lat="<?= e((string) $shop['lat']) ?>" data-lng="<?= e((string) $shop['lng']) ?>" data-zoom="<?= (int) $shop['zoom'] ?>" data-label="AngelMotors" data-style="light"></div>
</section>

<?php view('layout/footer'); ?>
