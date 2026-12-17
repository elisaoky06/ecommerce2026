<?php
/*
 * AI Declaration
 * AI Usage: 30%
 * Reason: I understood the core concepts from the labs. AI was used to
 * help implement them correctly and efficiently.
 */
/**
 * The cart, used in two places:
 *   - the slide-in drawer ($variant = 'drawer', loaded by app.js from cart-panel.php)
 *   - the cart page ($variant = 'page')
 * Variables: $summary (Cart::summary), $recommendations, $variant
 */
$variant = $variant ?? 'page';
$items = $summary['items'];
$count = (int) $summary['count'];
$checkoutUrl = url('views/checkout.php');
$action = url('actions/cart_action.php');
$dur = fn (array $it) => trim(($it['brand_name'] ?? '') . ((int) $it['is_genuine'] ? ' · Genuine part' : ''), ' ·');
?>
<div class="cartp cartp--<?= e($variant) ?>" data-cart-panel>
  <header class="cartp__head">
    <h2 class="cartp__title">Cart<sup><?= $count ?></sup></h2>
    <?php if ($variant === 'drawer'): ?>
      <button type="button" class="cartp__close" data-cart-close aria-label="Close cart"><?= icon('close') ?></button>
    <?php else: ?>
      <a class="cartp__close" href="<?= e(url('views/shop.php')) ?>" aria-label="Back to shop"><?= icon('close') ?></a>
    <?php endif; ?>
  </header>

  <?php if (!$items): ?>
    <div class="cartp__empty">
      <span class="empty__icon"><?= icon('cart') ?></span>
      <p><strong>Your cart is empty</strong></p>
      <p class="muted">Choose your vehicle in the shop and we'll only show parts that fit.</p>
      <a class="cartp__cta" href="<?= e(url('views/shop.php')) ?>">Shop parts <span class="cartp__dot"></span></a>
    </div>
  <?php else: ?>
    <div class="cartp__secure">
      <div>
        <strong>SECURE PAYMENT</strong>
        <span>Mobile Money, Visa and Mastercard, or pay when you collect.</span>
      </div>
      <span class="cartp__secure-icons"><?= icon('lock') ?></span>
    </div>

    <ul class="cartp__items">
      <?php foreach ($items as $it):
          $href = query_url('views/product.php', ['slug' => $it['slug']]);
          $max = max(1, min(Cart::MAX_QTY, (int) $it['stock_qty'])); ?>
        <li class="cartp__item <?= $it['problem'] ? 'has-problem' : '' ?>">
          <a class="cartp__media" href="<?= e($href) ?>">
            <?php view('layout/product_image', ['path' => $it['image_path'], 'alt' => $it['name'], 'iconKey' => $it['category_icon']]); ?>
          </a>
          <div class="cartp__info">
            <div class="cartp__row">
              <a class="cartp__name" href="<?= e($href) ?>"><?= e($it['name']) ?></a>
              <span class="cartp__price"><?= e(money($it['line_total'])) ?></span>
            </div>
            <span class="cartp__sub"><?= e($dur($it)) ?></span>
            <span class="cartp__meta"><?= e(money($it['price'])) ?> each · SKU <?= e($it['sku']) ?></span>
            <?php if ($it['problem'] === 'out'): ?>
              <span class="cartp__warn"><?= icon('alert') ?> Out of stock. Please remove it.</span>
            <?php elseif ($it['problem'] === 'short'): ?>
              <span class="cartp__warn"><?= icon('alert') ?> Only <?= (int) $it['stock_qty'] ?> left. Lower the quantity.</span>
            <?php endif; ?>
            <div class="cartp__controls">
              <form class="cartp__qty" method="post" action="<?= e($action) ?>" data-cart-panel-form>
                <?= csrf_field() ?>
                <input type="hidden" name="op" value="update">
                <input type="hidden" name="product_id" value="<?= (int) $it['product_id'] ?>">
                <button type="submit" name="quantity" value="<?= (int) $it['quantity'] - 1 ?>" aria-label="Decrease quantity"
                  <?= (int) $it['quantity'] <= 1 ? 'data-confirm="Remove ' . e($it['name']) . ' from your cart?" data-confirm-ok="Remove"' : '' ?>>−</button>
                <span aria-live="polite"><?= (int) $it['quantity'] ?></span>
                <button type="submit" name="quantity" value="<?= min($max, (int) $it['quantity'] + 1) ?>" aria-label="Increase quantity" <?= (int) $it['quantity'] >= $max ? 'disabled' : '' ?>>+</button>
              </form>
              <form method="post" action="<?= e($action) ?>" data-cart-panel-form data-confirm="Remove <?= e($it['name']) ?> from your cart?" data-confirm-ok="Remove">
                <?= csrf_field() ?>
                <input type="hidden" name="op" value="remove">
                <input type="hidden" name="product_id" value="<?= (int) $it['product_id'] ?>">
                <button class="cartp__remove" type="submit"><?= icon('trash') ?> REMOVE</button>
              </form>
            </div>
          </div>
        </li>
      <?php endforeach; ?>
    </ul>

    <?php if ($recommendations): ?>
      <section class="cartp__recs">
        <h3>Complete your car care</h3>
        <div class="cartp__recs-row">
          <?php foreach ($recommendations as $r): ?>
            <article class="rec">
              <a class="rec__media" href="<?= e(query_url('views/product.php', ['slug' => $r['slug']])) ?>">
                <?php view('layout/product_image', ['path' => $r['image_path'], 'alt' => $r['name'], 'iconKey' => $r['category_icon']]); ?>
              </a>
              <div class="rec__body">
                <div class="cartp__row">
                  <a class="rec__name" href="<?= e(query_url('views/product.php', ['slug' => $r['slug']])) ?>"><?= e($r['name']) ?></a>
                </div>
                <span class="rec__price"><?= e(money($r['price'])) ?></span>
                <form method="post" action="<?= e($action) ?>" data-cart-panel-form>
                  <?= csrf_field() ?>
                  <input type="hidden" name="op" value="add">
                  <input type="hidden" name="product_id" value="<?= (int) $r['id'] ?>">
                  <input type="hidden" name="return" value="views/cart.php">
                  <button class="rec__add" type="submit">ADD <span class="cartp__dot"></span></button>
                </form>
              </div>
            </article>
          <?php endforeach; ?>
        </div>
      </section>
    <?php endif; ?>

    <footer class="cartp__foot">
      <div class="cartp__total">
        <div><strong>Total</strong><span>Delivery and payment options at checkout</span></div>
        <strong class="cartp__total-amount"><?= e(money($summary['subtotal'])) ?></strong>
      </div>
      <?php if ($summary['has_problems']): ?>
        <button class="cartp__cta" type="button" disabled>FIX YOUR CART TO CONTINUE</button>
      <?php else: ?>
        <a class="cartp__cta" href="<?= e($checkoutUrl) ?>">CHECKOUT SECURELY <span class="cartp__dot"></span></a>
      <?php endif; ?>
    </footer>
  <?php endif; ?>
</div>
