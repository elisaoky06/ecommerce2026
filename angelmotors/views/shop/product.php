<?php
$stock = stock_status($product);
$save  = ($product['compare_at_price'] && $product['compare_at_price'] > $product['price'])
    ? (int) round(100 - $product['price'] / $product['compare_at_price'] * 100) : 0;
$maxQty = max(1, min(10, (int) $product['stock_qty']));
view('layouts/header', [
    'title' => $title,
    'nav' => $nav,
    'metaDescription' => $product['short_description'] ?: $product['name'],
]);
?>

<section class="page-head page-head--slim">
  <div class="container">
    <nav class="breadcrumb" aria-label="Breadcrumb">
      <a href="<?= e(url('index.php')) ?>">Home</a><span>/</span>
      <a href="<?= e(url('shop.php')) ?>">Shop</a><span>/</span>
      <?php if ($parent): ?>
        <a href="<?= e(query_url('shop.php', ['category' => $parent['slug']])) ?>"><?= e($parent['name']) ?></a><span>/</span>
      <?php endif; ?>
      <a href="<?= e(query_url('shop.php', ['category' => $product['category_slug']])) ?>"><?= e($product['category_name']) ?></a>
    </nav>
  </div>
</section>

<section class="section section--tight">
  <div class="container pdp">

    <!-- Gallery -->
    <div class="pdp__gallery" data-gallery>
      <div class="pdp__main-image">
        <?php if ($images): ?>
          <img src="<?= e(url($images[0]['path'])) ?>" alt="<?= e($images[0]['alt_text'] ?: $product['name']) ?>" data-gallery-main>
        <?php else: ?>
          <?php view('partials/product-image', ['path' => null, 'alt' => $product['name'], 'iconKey' => $product['category_icon'], 'size' => 'large']); ?>
        <?php endif; ?>
        <?php if ((int) $product['is_genuine'] === 1): ?>
          <span class="badge badge--genuine badge--lg"><?= icon('shield') ?> Genuine part</span>
        <?php endif; ?>
      </div>
      <?php if (count($images) > 1): ?>
        <div class="pdp__thumbs">
          <?php foreach ($images as $i => $img): ?>
            <button type="button" class="<?= $i === 0 ? 'is-active' : '' ?>" data-gallery-thumb="<?= e(url($img['path'])) ?>" aria-label="Show image <?= $i + 1 ?>">
              <img src="<?= e(url($img['path'])) ?>" alt="" loading="lazy">
            </button>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>

    <!-- Buy box -->
    <div class="pdp__info">
      <p class="pdp__brand"><?= e($product['brand_name'] ?? '') ?><?= (int) ($product['is_oem'] ?? 0) ? ' <span class="oem">OEM</span>' : '' ?></p>
      <h1 class="pdp__title"><?= e($product['name']) ?></h1>
      <div class="pdp__meta">
        <span>SKU: <code><?= e($product['sku']) ?></code></span>
        <?php if ($summary['count'] > 0): ?>
          <a href="#reviews" class="pdp__rating"><?= stars($summary['average']) ?> <?= e(number_format($summary['average'], 1)) ?> (<?= $summary['count'] ?> review<?= $summary['count'] === 1 ? '' : 's' ?>)</a>
        <?php else: ?>
          <span class="muted">No reviews yet</span>
        <?php endif; ?>
      </div>

      <div class="pdp__price">
        <strong><?= e(money($product['price'])) ?></strong>
        <?php if ($save > 0): ?>
          <s><?= e(money($product['compare_at_price'])) ?></s>
          <span class="badge badge--sale">Save <?= $save ?>%</span>
        <?php endif; ?>
      </div>

      <p class="stock stock--<?= e($stock['class']) ?> stock--lg"><span class="dot"></span><?= e($stock['label']) ?></p>

      <?php if ($product['short_description']): ?>
        <p class="pdp__lead"><?= e($product['short_description']) ?></p>
      <?php endif; ?>

      <!-- Fitment check -->
      <div class="fit-check fit-check--<?= e($fit ?? 'none') ?>">
        <?php if ($fit === 'universal'): ?>
          <?= icon('check-circle') ?><div><strong>Universal fit</strong><span>Suitable for most vehicles<?= $vehicle ? ', including your ' . e($vehicle['label']) : '' ?>. Check the specification below.</span></div>
        <?php elseif ($fit === 'fits'): ?>
          <?= icon('check-circle') ?><div><strong>Fits your <?= e($vehicle['label']) ?></strong><span>Based on our fitment data. Check the notes below for engine or axle details.</span></div>
        <?php elseif ($fit === 'no'): ?>
          <?= icon('alert') ?><div><strong>Not listed for your <?= e($vehicle['label']) ?></strong><span><a href="<?= e(query_url('shop.php', ['category' => $product['category_slug']])) ?>">See <?= e(strtolower($product['category_name'])) ?> that fit</a> or call us to confirm.</span></div>
        <?php else: ?>
          <?= icon('car') ?><div><strong>Will this fit my car?</strong><span>Choose your vehicle to check.</span></div>
        <?php endif; ?>
      </div>
      <?php if (!$vehicle): ?>
        <?php view('partials/vehicle-finder', ['finder' => $finder, 'vehicle' => null, 'variant' => 'sidebar']); ?>
      <?php endif; ?>

      <form class="pdp__buy" action="<?= e(url('actions/cart.php')) ?>" method="post" data-cart-add>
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
        <button class="btn btn--red btn--lg" type="submit" <?= (int) $product['stock_qty'] <= 0 ? 'disabled' : '' ?>>
          <?= icon('cart') ?> <span><?= (int) $product['stock_qty'] <= 0 ? 'Out of stock' : 'Add to cart' ?></span>
        </button>
      </form>

      <ul class="pdp__perks">
        <?php if ((int) $product['warranty_months'] > 0): ?>
          <li><?= icon('award') ?><span><strong><?= (int) $product['warranty_months'] ?>-month warranty</strong> on this part</span></li>
        <?php endif; ?>
        <li><?= icon('store') ?><span><strong>Free in-store pickup</strong> in Accra</span></li>
        <li><?= icon('truck') ?><span><strong>Delivery</strong> for a flat <?= e(money(config('shop.delivery_fee', 0))) ?></span></li>
        <li><?= icon('momo') ?><span><strong>Mobile Money</strong> or card at checkout</span></li>
      </ul>
    </div>
  </div>
</section>

<!-- Details -->
<section class="section section--tight">
  <div class="container pdp-details">
    <div class="panel">
      <h2 class="h3">Description</h2>
      <div class="prose">
        <?php if ($product['description']): ?>
          <?= nl2br(e($product['description'])) ?>
        <?php else: ?>
          <p class="muted">No further description for this part. Call us with any questions.</p>
        <?php endif; ?>
      </div>
    </div>

    <div class="panel" id="fitment">
      <h2 class="h3">Vehicle fitment</h2>
      <?php if ((int) $product['is_universal'] === 1): ?>
        <p class="muted">This is a universal part. Check the size or specification against your vehicle handbook.</p>
      <?php elseif (!$fitment): ?>
        <p class="muted">No fitment data yet. Contact us with your vehicle details and we'll confirm.</p>
      <?php else: ?>
        <div class="table-wrap">
          <table class="table">
            <thead><tr><th>Make</th><th>Model</th><th>Years</th><th>Notes</th></tr></thead>
            <tbody>
            <?php foreach ($fitment as $f): ?>
              <tr>
                <td><?= e($f['make_name']) ?></td>
                <td><?= e($f['model_name']) ?></td>
                <td><?= (int) $f['year_from'] ?>–<?= (int) $f['year_to'] ?></td>
                <td class="muted"><?= e($f['notes'] ?? '') ?></td>
              </tr>
            <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </div>

    <div class="panel pdp-details__wide" id="reviews">
      <h2 class="h3">Customer reviews</h2>
      <?php if ($summary['count'] === 0): ?>
        <p class="muted">No reviews yet. Customers who buy this part can leave a review.</p>
      <?php else: ?>
        <div class="reviews">
          <div class="reviews__summary">
            <strong class="reviews__avg"><?= e(number_format($summary['average'], 1)) ?></strong>
            <?= stars($summary['average'], 'stars--lg') ?>
            <span class="muted"><?= $summary['count'] ?> review<?= $summary['count'] === 1 ? '' : 's' ?></span>
            <ul class="reviews__bars">
              <?php foreach ($summary['bars'] as $n => $c): ?>
                <li><span><?= $n ?>★</span><span class="bar"><span style="width:<?= $summary['count'] ? round($c / $summary['count'] * 100) : 0 ?>%"></span></span><span><?= $c ?></span></li>
              <?php endforeach; ?>
            </ul>
          </div>
          <ul class="reviews__list">
            <?php foreach ($reviews as $r): ?>
              <li class="review">
                <div class="review__head">
                  <?= stars((float) $r['rating']) ?>
                  <?php if ($r['title']): ?><strong><?= e($r['title']) ?></strong><?php endif; ?>
                </div>
                <?php if ($r['body']): ?><p><?= nl2br(e($r['body'])) ?></p><?php endif; ?>
                <p class="review__by">
                  <?= e($r['author']) ?> · <?= e(format_date($r['created_at'])) ?>
                  <?php if ((int) $r['is_verified_purchase'] === 1): ?><span class="verified"><?= icon('check') ?> Verified purchase</span><?php endif; ?>
                </p>
              </li>
            <?php endforeach; ?>
          </ul>
        </div>
      <?php endif; ?>
    </div>
  </div>
</section>

<?php if ($related): ?>
<section class="section">
  <div class="container">
    <div class="section-head">
      <h2 class="h2">You may also need</h2>
      <a class="link-arrow" href="<?= e(query_url('shop.php', ['category' => $product['category_slug']])) ?>">View all <?= icon('arrow-right') ?></a>
    </div>
    <div class="product-grid product-grid--4">
      <?php foreach ($related as $p): ?>
        <?php view('partials/product-card', ['p' => $p]); ?>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<?php view('layouts/footer'); ?>
