<?php
/*
 * AI Declaration
 * AI Usage: 30%
 * Reason: I understood the core concepts from the labs. AI was used to
 * help implement them correctly and efficiently.
 */
require_once __DIR__ . '/../settings/core.php';

$products = new Product();
$slug     = input_str($_GET, 'slug');
$product  = $slug !== '' ? $products->findBySlug($slug) : null;

if (!$product) {
    http_response_code(404);
    view('errors/404', ['message' => "We couldn't find that part"]);
    exit;
}

$id      = (int) $product['id'];
$vehicle = $_SESSION['vehicle'] ?? null;
$parent  = $product['category_parent_id'] ? (new Category())->find((int) $product['category_parent_id']) : null;
$reviews = new Review();

// Data for the page below.
extract([
    'title'    => $product['name'],
    'nav'      => 'shop',
    'product'  => $product,
    'parent'   => $parent,
    'images'   => $products->images($id),
    'spin'     => array_map('url', $products->spinFrames($id)),
    'fitment'  => $products->fitment($id),
    'vehicle'  => $vehicle,
    'fit'      => $vehicle ? $products->fitStatus($product, $vehicle) : null,
    'reviews'  => $reviews->forProduct($id),
    'summary'  => $reviews->summary($id),
    'related'  => $products->related($product, 4),
    'finder'   => (new VehicleCatalog())->finderData(),
    // Review form: only for customers who received this part; prefilled if they already reviewed it.
    'canReview' => Auth::check() && $reviews->hasBought((int) Auth::id(), $id),
    'myReview'  => Auth::check() ? $reviews->findByUser((int) Auth::id(), $id) : null,
    'errors'    => take_errors(),
]);

$stock = stock_status($product);
$save  = ($product['compare_at_price'] && $product['compare_at_price'] > $product['price'])
    ? (int) round(100 - $product['price'] / $product['compare_at_price'] * 100) : 0;
$maxQty = max(1, min(10, (int) $product['stock_qty']));
view('layout/header', [
    'title' => $title,
    'nav' => $nav,
    'metaDescription' => $product['short_description'] ?: $product['name'],
]);
?>

<section class="zpdp">
  <div class="container zpdp__wrap">

    <!-- Photos: stacked large on desktop, swipe on phones -->
    <div class="zpdp__gallery" data-gallery>
      <?php
        // A rotate view only appears when real material was uploaded in Admin
        // (360° photos of the actual part, or a 3D scan of it).
        $canRotate = $spin || !empty($product['model_path']);
      ?>
      <?php if ($canRotate): ?>
        <div class="view-switch" data-view-switch role="tablist" aria-label="Product view" data-default-3d>
          <button type="button" class="is-active" data-view="photo" role="tab"><?= icon('eye') ?> Photos</button>
          <button type="button" data-view="3d" role="tab"><?= icon('refresh') ?> <?= $spin ? '360° view' : '3D view' ?></button>
        </div>
        <div class="viewer3d viewer3d--pdp" data-viewer3d data-spin="<?= e(json_encode($spin)) ?>"<?= !empty($product['model_path']) ? ' data-src="' . e(url($product['model_path'])) . '"' : '' ?>>
          <span class="viewer3d__hint"><?= $spin ? 'Drag left or right to spin' : 'Drag to rotate · scroll to zoom · double-click to reset' ?></span>
        </div>
      <?php endif; ?>
      <div class="zpdp__shots <?= count($images) > 1 ? 'is-multi' : '' ?>" data-zpdp-shots>
        <?php if ($images): foreach ($images as $i => $img): ?>
          <figure class="zpdp__shot">
            <img src="<?= e(url($img['path'])) ?>" alt="<?= e($img['alt_text'] ?: $product['name'] . ' – photo ' . ($i + 1)) ?>" <?= $i ? 'loading="lazy"' : '' ?> decoding="async">
          </figure>
        <?php endforeach; else: ?>
          <figure class="zpdp__shot"><?php view('layout/product_image', ['path' => null, 'alt' => $product['name'], 'iconKey' => $product['category_icon'], 'size' => 'large']); ?></figure>
        <?php endif; ?>
      </div>
      <?php if (count($images) > 1): ?>
        <p class="zpdp__count" data-zpdp-count aria-hidden="true">1 / <?= count($images) ?></p>
      <?php endif; ?>
    </div>

    <!-- Details: stays in view while the photos scroll -->
    <div class="zpdp__info">
      <nav class="zpdp__crumbs" aria-label="Breadcrumb">
        <a href="<?= e(url('views/shop.php')) ?>">Shop</a> /
        <?php if ($parent): ?><a href="<?= e(query_url('views/shop.php', ['category' => $parent['slug']])) ?>"><?= e($parent['name']) ?></a> / <?php endif; ?>
        <a href="<?= e(query_url('views/shop.php', ['category' => $product['category_slug']])) ?>"><?= e($product['category_name']) ?></a>
      </nav>

      <h1 class="zpdp__name"><?= e($product['name']) ?></h1>
      <p class="zpdp__brand"><?= e($product['brand_name'] ?? '') ?><?= (int) ($product['is_oem'] ?? 0) ? ' · Original equipment' : '' ?><?= (int) $product['is_genuine'] === 1 ? ' · Genuine part' : '' ?></p>

      <p class="zpdp__price">
        <span><?= e(money($product['price'])) ?></span>
        <?php if ($save > 0): ?><s><?= e(money($product['compare_at_price'])) ?></s><em>-<?= $save ?>%</em><?php endif; ?>
      </p>

      <?php if ($product['short_description']): ?>
        <p class="zpdp__lead"><?= e($product['short_description']) ?></p>
      <?php endif; ?>

      <p class="zpdp__stock zpdp__stock--<?= e($stock['class']) ?>"><?= e($stock['label']) ?></p>

      <!-- Fitment check -->
      <div class="zfit zfit--<?= e($fit ?? 'none') ?>">
        <?php if ($fit === 'universal'): ?>
          <strong>Universal fit</strong><span>Suitable for most vehicles<?= $vehicle ? ', including your ' . e($vehicle['label']) : '' ?>.</span>
        <?php elseif ($fit === 'fits'): ?>
          <strong>✓ Fits your <?= e($vehicle['label']) ?></strong><span>Check the fitment notes below for engine or axle details.</span>
        <?php elseif ($fit === 'no'): ?>
          <strong>Not listed for your <?= e($vehicle['label']) ?></strong><span><a href="<?= e(query_url('views/shop.php', ['category' => $product['category_slug']])) ?>">See <?= e(strtolower($product['category_name'])) ?> that fit</a> or call us to confirm.</span>
        <?php else: ?>
          <strong>Will this fit my car?</strong><span>Choose your vehicle to check.</span>
        <?php endif; ?>
      </div>
      <?php if (!$vehicle): ?>
        <?php view('layout/vehicle_finder', ['finder' => $finder, 'vehicle' => null, 'variant' => 'sidebar']); ?>
      <?php endif; ?>

      <form class="zpdp__buy" action="<?= e(url('actions/cart_action.php')) ?>" method="post" data-cart-add>
        <?= csrf_field() ?>
        <input type="hidden" name="op" value="add">
        <input type="hidden" name="product_id" value="<?= (int) $product['id'] ?>">
        <input type="hidden" name="return" value="<?= e(current_relative_url()) ?>">
        <div class="qty" data-qty>
          <button type="button" data-qty-step="-1" aria-label="Decrease quantity">−</button>
          <label class="sr-only" for="qty">Quantity</label>
          <input id="qty" type="number" name="quantity" value="1" min="1" max="<?= $maxQty ?>" inputmode="numeric">
          <button type="button" data-qty-step="1" aria-label="Increase quantity">+</button>
        </div>
        <button class="zpdp__add" type="submit" <?= (int) $product['stock_qty'] <= 0 ? 'disabled' : '' ?>>
          <span><?= (int) $product['stock_qty'] <= 0 ? 'Out of stock' : 'Add to cart' ?></span>
        </button>
      </form>

      <div class="zacc">
        <details open>
          <summary>Description</summary>
          <div class="zacc__body">
            <?= $product['description'] ? nl2br(e($product['description'])) : '<p class="muted">Call us with any questions about this part.</p>' ?>
            <p class="zacc__meta">Ref. <?= e($product['sku']) ?></p>
          </div>
        </details>
        <details id="fitment">
          <summary>Vehicle fitment</summary>
          <div class="zacc__body">
            <?php if ((int) $product['is_universal'] === 1): ?>
              <p>Universal part. Check the size or specification against your vehicle handbook.</p>
            <?php elseif (!$fitment): ?>
              <p>No fitment data yet. Contact us with your vehicle details and we'll confirm.</p>
            <?php else: ?>
              <ul class="zfitlist">
                <?php foreach ($fitment as $f): ?>
                  <li><span><?= e($f['make_name'] . ' ' . $f['model_name']) ?></span><span><?= (int) $f['year_from'] ?>–<?= (int) $f['year_to'] ?></span><?php if (!empty($f['notes'])): ?><small><?= e($f['notes']) ?></small><?php endif; ?></li>
                <?php endforeach; ?>
              </ul>
            <?php endif; ?>
          </div>
        </details>
        <details>
          <summary>Delivery, pickup &amp; payment</summary>
          <div class="zacc__body">
            <p>Free pickup at our shop in Madina, Accra. Delivery from <?= e(money(delivery_rates()['base_fee'])) ?>, based on distance (shown at checkout). Pay online with Mobile Money or card, or when you collect.</p>
          </div>
        </details>
        <details>
          <summary>Warranty &amp; returns</summary>
          <div class="zacc__body">
            <p><?= (int) $product['warranty_months'] > 0 ? (int) $product['warranty_months'] . '-month warranty on this part. ' : '' ?>Unused parts can be returned within <?= (int) config('returns.days', 7) ?> days. <a href="<?= e(url('views/returns.php')) ?>">Return policy</a></p>
          </div>
        </details>
      </div>

      <a class="zpdp__reviews-link" href="#reviews">
        <?php if ($summary['count'] > 0): ?><?= stars($summary['average']) ?> <?= e(number_format($summary['average'], 1)) ?> · <?= $summary['count'] ?> review<?= $summary['count'] === 1 ? '' : 's' ?><?php else: ?>No reviews yet<?php endif; ?>
      </a>
    </div>
  </div>
</section>

<!-- Reviews -->
<section class="zreviews" id="reviews">
  <div class="container">
    <div class="zreviews__head">
      <h2>Reviews</h2>
      <?php if ($summary['count'] > 0): ?>
        <p><?= stars($summary['average']) ?> <strong><?= e(number_format($summary['average'], 1)) ?></strong> out of 5 · <?= $summary['count'] ?> review<?= $summary['count'] === 1 ? '' : 's' ?></p>
      <?php endif; ?>
    </div>

    <div class="zreviews__grid">
      <div>
        <?php if (!$reviews): ?>
          <p class="muted">No reviews yet. Customers who buy this part can review it once they have received it.</p>
        <?php else: ?>
          <ul class="zreviews__list">
            <?php foreach ($reviews as $r): ?>
              <li>
                <p class="zreviews__stars"><?= stars((float) $r['rating']) ?><?php if ($r['title']): ?> <strong><?= e($r['title']) ?></strong><?php endif; ?></p>
                <?php if ($r['body']): ?><p><?= nl2br(e($r['body'])) ?></p><?php endif; ?>
                <p class="zreviews__by"><?= e($r['author']) ?> · <?= e(format_date($r['created_at'])) ?><?php if ((int) $r['is_verified_purchase'] === 1): ?> · <span class="verified">Verified purchase</span><?php endif; ?></p>
              </li>
            <?php endforeach; ?>
          </ul>
        <?php endif; ?>
      </div>

      <div class="zreviews__write" id="write-review">
        <?php if (!Auth::check()): ?>
          <h3>Write a review</h3>
          <p class="muted"><a href="<?= e(url('views/login.php')) ?>">Log in</a> to review a part you've bought.</p>
        <?php elseif (!$canReview): ?>
          <h3>Write a review</h3>
          <p class="muted">You can review this part once you've bought it and your order is complete. Find it later under <a href="<?= e(url('views/my_orders.php')) ?>">My orders</a>.</p>
        <?php else:
          $rv = fn (string $k, $d = '') => old($k) !== '' ? old($k) : ($myReview[$k] ?? $d);
          $myRating = (int) $rv('rating', 0); ?>
          <h3><?= $myReview ? 'Edit your review' : 'Write a review' ?></h3>
          <form method="post" action="<?= e(url('actions/review_action.php')) ?>" class="zreview-form" novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="product_id" value="<?= (int) $product['id'] ?>">
            <fieldset class="star-input <?= isset($errors['rating']) ? 'has-error' : '' ?>">
              <legend>Your rating</legend>
              <?php for ($s = 5; $s >= 1; $s--): ?>
                <input type="radio" id="star<?= $s ?>" name="rating" value="<?= $s ?>" <?= $myRating === $s ? 'checked' : '' ?>><label for="star<?= $s ?>" title="<?= $s ?> star<?= $s > 1 ? 's' : '' ?>">★</label>
              <?php endfor; ?>
            </fieldset>
            <?= field_error($errors, 'rating') ?>
            <div class="field <?= isset($errors['title']) ? 'has-error' : '' ?>">
              <label for="rv-title">Title <span class="muted">(optional)</span></label>
              <input id="rv-title" name="title" maxlength="120" value="<?= e((string) $rv('title')) ?>" placeholder="e.g. Perfect fit on my 2014 Corolla">
              <?= field_error($errors, 'title') ?>
            </div>
            <div class="field <?= isset($errors['body']) ? 'has-error' : '' ?>">
              <label for="rv-body">Your review</label>
              <textarea id="rv-body" name="body" rows="4" maxlength="1500" required placeholder="How did it fit and perform?"><?= e((string) $rv('body')) ?></textarea>
              <?= field_error($errors, 'body') ?>
            </div>
            <button class="zpdp__add" type="submit"><span><?= $myReview ? 'Update review' : 'Post review' ?></span></button>
          </form>
        <?php endif; ?>
      </div>
    </div>
  </div>
</section>

<?php if ($related): ?>
<section class="section">
  <div class="container">
    <div class="section-head">
      <h2 class="h2">You may also need</h2>
      <a class="link-arrow" href="<?= e(query_url('views/shop.php', ['category' => $product['category_slug']])) ?>">View all <?= icon('arrow-right') ?></a>
    </div>
    <div class="zgrid zgrid--4">
      <?php foreach ($related as $p): ?>
        <?php view('layout/product_card', ['p' => $p]); ?>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<?php view('layout/footer'); ?>
