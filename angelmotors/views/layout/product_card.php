<?php
/*
 * AI Declaration
 * AI Usage: 30%
 * Reason: I understood the core concepts from the labs. AI was used to
 * help implement them correctly and efficiently.
 */
/**
 * Product card (clean catalogue style): photos edge to edge, then name and price.
 * Up to 4 photos: swipe on touch screens, arrows on hover with a mouse.
 * Variable: $p (row from Product::CARD_SELECT)
 */
$href  = query_url('views/product.php', ['slug' => $p['slug']]);
$save  = ($p['compare_at_price'] && $p['compare_at_price'] > $p['price'])
    ? (int) round(100 - $p['price'] / $p['compare_at_price'] * 100) : 0;
$qty = (int) $p['stock_qty'];
$soldOut = $qty <= 0;
$photos = array_slice(array_values(array_filter(explode('|', (string) ($p['image_paths'] ?? $p['image_path'] ?? '')))), 0, 4);
$tag = $soldOut ? 'Sold out' : ($qty <= (int) $p['low_stock_threshold'] ? 'Only ' . $qty . ' left' : ((int) $p['is_genuine'] === 1 ? 'Genuine' : ''));
?>
<article class="zcard <?= $soldOut ? 'is-sold-out' : '' ?>" data-zcard>
  <div class="zcard__media">
    <a class="zcard__track" href="<?= e($href) ?>" tabindex="-1" aria-hidden="true" data-zcard-track>
      <?php if ($photos): foreach ($photos as $i => $ph): ?>
        <span class="zcard__slide"><img src="<?= e(url($ph)) ?>" alt="" loading="lazy" decoding="async"></span>
      <?php endforeach; else: ?>
        <span class="zcard__slide"><?php view('layout/product_image', ['path' => null, 'alt' => '', 'iconKey' => $p['category_icon']]); ?></span>
      <?php endif; ?>
    </a>
    <?php if (count($photos) > 1): ?>
      <button type="button" class="zcard__nav zcard__nav--prev" data-zcard-step="-1" aria-label="Previous photo">‹</button>
      <button type="button" class="zcard__nav zcard__nav--next" data-zcard-step="1" aria-label="Next photo">›</button>
      <span class="zcard__dots" aria-hidden="true"><?php foreach ($photos as $i => $_): ?><i class="<?= $i === 0 ? 'is-on' : '' ?>"></i><?php endforeach; ?></span>
    <?php endif; ?>
    <?php if (!$soldOut): ?>
      <form class="zcard__add" action="<?= e(url('actions/cart_action.php')) ?>" method="post" data-cart-add>
        <?= csrf_field() ?>
        <input type="hidden" name="op" value="add">
        <input type="hidden" name="product_id" value="<?= (int) $p['id'] ?>">
        <input type="hidden" name="return" value="<?= e(current_relative_url()) ?>">
        <button class="zcard__add-btn" type="submit" aria-label="Add <?= e($p['name']) ?> to cart" title="Add to cart"><span>+</span></button>
      </form>
    <?php endif; ?>
  </div>
  <div class="zcard__info">
    <h3 class="zcard__name"><a href="<?= e($href) ?>"><?= e($p['name']) ?></a></h3>
    <p class="zcard__price">
      <span><?= e(money($p['price'])) ?></span>
      <?php if ($save > 0): ?><s><?= e(money($p['compare_at_price'])) ?></s><em>-<?= $save ?>%</em><?php endif; ?>
    </p>
    <?php if ($tag !== ''): ?><p class="zcard__tag <?= $soldOut || $tag !== 'Genuine' ? 'is-alert' : '' ?>"><?= e($tag) ?></p><?php endif; ?>
  </div>
</article>
