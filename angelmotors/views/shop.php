<?php
/*
 * AI Declaration
 * AI Usage: 30%
 * Reason: I understood the core concepts from the labs. AI was used to
 * help implement them correctly and efficiently.
 */
require_once __DIR__ . '/../settings/core.php';

$data = (new ShopController())->index($_GET);
// Data for the page below.
extract($data + ['nav' => 'shop']);

view('layout/header', ['title' => $title, 'nav' => $nav]); ?>

<section class="zshop-head">
  <div class="container">
    <nav class="breadcrumb" aria-label="Breadcrumb">
      <a href="<?= e(url('index.php')) ?>">Home</a><span>/</span>
      <?php if ($category): ?>
        <a href="<?= e(url('views/shop.php')) ?>">Shop</a><span>/</span><span aria-current="page"><?= e($category['name']) ?></span>
      <?php else: ?>
        <span aria-current="page">Shop</span>
      <?php endif; ?>
    </nav>
    <h1 class="zshop-head__title"><?= e($title) ?></h1>
    <?php if ($vehicle): ?><p class="zshop-head__sub">Parts that fit your <?= e($vehicle['label']) ?></p><?php endif; ?>
    <nav class="zcats" aria-label="Categories">
      <a href="<?= e(query_url('views/shop.php', array_merge($state, ['category' => '']))) ?>" class="<?= $category ? '' : 'is-active' ?>">All</a>
      <?php foreach ($categories as $c): ?>
        <a href="<?= e(query_url('views/shop.php', array_merge($state, ['category' => $c['slug']]))) ?>" class="<?= (int) $c['id'] === $parentId ? 'is-active' : '' ?>"><?= e($c['name']) ?></a>
      <?php endforeach; ?>
    </nav>
    <?php if ($subcategories): ?>
      <nav class="zcats zcats--sub" aria-label="Subcategories">
        <?php foreach ($subcategories as $sc): ?>
          <a href="<?= e(query_url('views/shop.php', array_merge($state, ['category' => $sc['slug']]))) ?>" class="<?= $category && (int) $category['id'] === (int) $sc['id'] ? 'is-active' : '' ?>"><?= e($sc['name']) ?></a>
        <?php endforeach; ?>
      </nav>
    <?php endif; ?>
  </div>
</section>

<section class="zshop-body">
  <div class="container shop shop--drawer">

    <!-- ============ Filters ============ -->
    <aside class="shop__filters" id="shop-filters" aria-label="Filters">
      <div class="shop__filters-head">
        <h2 class="h4">Filters</h2>
        <button type="button" class="icon-btn filters-close" aria-label="Close filters"><?= icon('close') ?></button>
      </div>

      <div class="filter-block filter-block--vehicle">
        <h3>Your vehicle</h3>
        <?php if ($vehicle): ?>
          <div class="vehicle-chip">
            <?= icon('car') ?>
            <div><small>Shopping for</small><strong><?= e($vehicle['label']) ?></strong></div>
            <a href="<?= e(query_url('views/shop.php', array_merge($state, ['clear_vehicle' => 1]))) ?>" aria-label="Clear vehicle" title="Clear vehicle"><?= icon('close') ?></a>
          </div>
        <?php endif; ?>
        <?php if ($garage): ?>
          <div class="garage-pick">
            <?php foreach ($garage as $g): ?>
              <a href="<?= e(query_url('views/shop.php', array_merge($state, ['garage' => $g['id']]))) ?>"><?= icon('car') ?> <?= e($g['year'] . ' ' . $g['make_name'] . ' ' . $g['model_name']) ?></a>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
        <?php view('layout/vehicle_finder', ['finder' => $finder, 'vehicle' => $vehicle, 'variant' => 'sidebar']); ?>
      </div>

      <form class="filter-form" action="<?= e(url('views/shop.php')) ?>" method="get">
        <?php if ($state['sort']): ?><input type="hidden" name="sort" value="<?= e($state['sort']) ?>"><?php endif; ?>
        <?php if ($state['category']): ?><input type="hidden" name="category" value="<?= e($state['category']) ?>"><?php endif; ?>

        <div class="filter-block">
          <h3><label for="f-q">Keyword</label></h3>
          <div class="input-icon">
            <?= icon('search') ?>
            <input id="f-q" type="search" name="q" value="<?= e($state['q']) ?>" placeholder="e.g. brake pads, NGK">
          </div>
        </div>

        <div class="filter-block">
          <h3>Category</h3>
          <ul class="cat-list">
            <li><a href="<?= e(query_url('views/shop.php', array_merge($state, ['category' => '']))) ?>" class="<?= $category ? '' : 'is-active' ?>">All parts</a></li>
            <?php foreach ($categories as $c): ?>
              <li>
                <a href="<?= e(query_url('views/shop.php', array_merge($state, ['category' => $c['slug']]))) ?>"
                   class="<?= (int) $c['id'] === $parentId ? 'is-active' : '' ?>">
                  <?= icon(category_icon($c['icon'])) ?><span><?= e($c['name']) ?></span><em><?= (int) $c['product_count'] ?></em>
                </a>
                <?php if ((int) $c['id'] === $parentId && $subcategories): ?>
                  <ul>
                    <?php foreach ($subcategories as $sc): ?>
                      <li><a href="<?= e(query_url('views/shop.php', array_merge($state, ['category' => $sc['slug']]))) ?>"
                             class="<?= $category && (int) $category['id'] === (int) $sc['id'] ? 'is-active' : '' ?>">
                          <span><?= e($sc['name']) ?></span><em><?= (int) $sc['product_count'] ?></em></a></li>
                    <?php endforeach; ?>
                  </ul>
                <?php endif; ?>
              </li>
            <?php endforeach; ?>
          </ul>
        </div>

        <div class="filter-block">
          <h3>Brand</h3>
          <div class="check-list">
            <?php foreach ($brands as $b): ?>
              <label class="check">
                <input type="checkbox" name="brand[]" value="<?= (int) $b['id'] ?>" <?= in_array((int) $b['id'], $state['brand'], true) ? 'checked' : '' ?>>
                <span><?= e($b['name']) ?><?= (int) $b['is_oem'] ? ' <small class="oem">OEM</small>' : '' ?></span>
                <em><?= (int) $b['product_count'] ?></em>
              </label>
            <?php endforeach; ?>
          </div>
        </div>

        <div class="filter-block">
          <h3>Price (GHS)</h3>
          <div class="price-range">
            <label><span class="sr-only">Minimum price</span><input type="number" name="min" min="0" step="1" inputmode="numeric" placeholder="Min" value="<?= e((string) $state['min']) ?>"></label>
            <span>–</span>
            <label><span class="sr-only">Maximum price</span><input type="number" name="max" min="0" step="1" inputmode="numeric" placeholder="Max" value="<?= e((string) $state['max']) ?>"></label>
          </div>
        </div>

        <div class="filter-block">
          <h3>Availability</h3>
          <label class="check"><input type="checkbox" name="in_stock" value="1" <?= $state['in_stock'] ? 'checked' : '' ?>><span>In stock only</span></label>
          <label class="check"><input type="checkbox" name="genuine" value="1" <?= $state['genuine'] ? 'checked' : '' ?>><span>Genuine parts only</span></label>
        </div>

        <div class="filter-actions">
          <button class="btn btn--dark btn--block" type="submit">Apply filters</button>
          <a class="btn btn--light btn--block" href="<?= e(url('views/shop.php')) ?>">Reset all</a>
        </div>
      </form>
    </aside>

    <!-- ============ Results ============ -->
    <div class="shop__results">
      <div class="results-bar">
        <button type="button" class="zfilter-btn filters-open" aria-controls="shop-filters"><?= icon('filter-lines') ?> Filters</button>
        <p class="results-bar__count"><strong><?= (int) $total ?></strong> <?= $total === 1 ? 'part' : 'parts' ?><?= $vehicle ? ' for <strong>' . e($vehicle['label']) . '</strong>' : '' ?></p>
        <form class="results-bar__sort" action="<?= e(url('views/shop.php')) ?>" method="get">
          <?php foreach ($state as $k => $v): if ($k === 'sort' || $v === '' || $v === []) continue; ?>
            <?php foreach ((array) $v as $vv): ?>
              <input type="hidden" name="<?= e($k) . (is_array($v) ? '[]' : '') ?>" value="<?= e((string) $vv) ?>">
            <?php endforeach; ?>
          <?php endforeach; ?>
          <label for="sort">Sort by</label>
          <select id="sort" name="sort" data-autosubmit>
            <?php foreach (Product::SORTS as $key => $label): ?>
              <option value="<?= e($key) ?>" <?= $key === $sort ? 'selected' : '' ?>><?= e($label) ?></option>
            <?php endforeach; ?>
          </select>
          <noscript><button class="btn btn--sm btn--dark" type="submit">Sort</button></noscript>
        </form>
      </div>

      <?php if ($chips): ?>
        <div class="chips">
          <?php foreach ($chips as $chip): ?>
            <a class="chip" href="<?= e($chip['url']) ?>"><?= e($chip['label']) ?> <?= icon('close') ?></a>
          <?php endforeach; ?>
          <a class="chip chip--clear" href="<?= e(url('views/shop.php')) ?>">Clear all</a>
        </div>
      <?php endif; ?>

      <?php if (!$products): ?>
        <div class="empty empty--large">
          <span class="empty__icon"><?= icon('search') ?></span>
          <h2 class="h3">No parts match your search</h2>
          <p class="muted">Try fewer filters<?= $vehicle ? ', a different vehicle' : '' ?>, or call us and we'll check what we can source for you.</p>
          <div class="empty__actions">
            <a class="btn btn--red" href="<?= e(url('views/shop.php')) ?>">Clear filters</a>
            <?php if ($vehicle): ?><a class="btn btn--outline" href="<?= e(query_url('views/shop.php', array_merge($state, ['clear_vehicle' => 1]))) ?>">Show all vehicles</a><?php endif; ?>
          </div>
        </div>
      <?php else: ?>
        <div class="zgrid">
          <?php foreach ($products as $p): ?>
            <?php view('layout/product_card', ['p' => $p]); ?>
          <?php endforeach; ?>
        </div>
        <?php view('layout/pagination', ['page' => $page, 'pages' => $pages, 'state' => $state]); ?>
      <?php endif; ?>
    </div>
  </div>
</section>

<?php view('layout/footer'); ?>
