<?php
/**
 * Product card. Variable: $p (row from Product::CARD_SELECT)
 * Clicking anywhere on the card opens the product page; "Add to cart"
 * appears on hover (always visible on touch screens).
 */
$stock = stock_status($p);
$href  = query_url('product.php', ['slug' => $p['slug']]);
$save  = ($p['compare_at_price'] && $p['compare_at_price'] > $p['price'])
    ? (int) round(100 - $p['price'] / $p['compare_at_price'] * 100) : 0;
$soldOut = (int) $p['stock_qty'] <= 0;
?>
<article class="product-card <?= $soldOut ? 'is-sold-out' : '' ?>">
  <div class="product-card__media">
    <?php view('partials/product-image', ['path' => $p['image_path'], 'alt' => $p['name'], 'iconKey' => $p['category_icon']]); ?>
    <span class="product-card__badges">
      <?php if ((int) $p['is_genuine'] === 1): ?><span class="badge badge--genuine"><?= icon('shield') ?> Genuine</span><?php endif; ?>
      <?php if ($save > 0): ?><span class="badge badge--sale">-<?= $save ?>%</span><?php endif; ?>
      <?php if ($soldOut): ?><span class="badge badge--muted">Sold out</span><?php endif; ?>
    </span>
    <?php if (!$soldOut): ?>
      <form class="product-card__quick" action="<?= e(url('actions/cart.php')) ?>" method="post" data-cart-add>
        <?= csrf_field() ?>
        <input type="hidden" name="op" value="add">
        <input type="hidden" name="product_id" value="<?= (int) $p['id'] ?>">
        <input type="hidden" name="return" value="<?= e(current_relative_url()) ?>">
        <button class="quick-add" type="submit" aria-label="Add <?= e($p['name']) ?> to cart"><span>Add to cart</span></button>
      </form>
    <?php endif; ?>
  </div>
  <div class="product-card__body">
    <p class="product-card__brand"><?= e($p['brand_name'] ?? $p['category_name']) ?><span class="product-card__no">№ <?= e($p['sku']) ?></span></p>
    <h3 class="product-card__title"><a class="product-card__link" href="<?= e($href) ?>"><?= e($p['name']) ?></a></h3>
    <?php if ((int) $p['review_count'] > 0): ?>
      <p class="product-card__rating"><?= stars((float) $p['avg_rating']) ?> <span>(<?= (int) $p['review_count'] ?>)</span></p>
    <?php endif; ?>
    <p class="stock stock--<?= e($stock['class']) ?>"><span class="dot"></span><?= e($stock['label']) ?></p>
    <div class="price product-card__price">
      <strong><?= e(money($p['price'])) ?></strong>
      <?php if ($save > 0): ?><s><?= e(money($p['compare_at_price'])) ?></s><?php endif; ?>
    </div>
  </div>
</article>
