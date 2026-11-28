<?php
view('layouts/header', ['title' => $title, 'maps' => $maps]);

$hasOld = !empty($_SESSION['_old']);
$defaults = [
    'first_name'      => (string) $user['first_name'],
    'last_name'       => (string) $user['last_name'],
    'contact_phone'   => (string) ($user['phone'] ?? ''),
    'contact_email'   => (string) $user['email'],
    'fulfilment'      => 'pickup',
    'delivery_city'   => 'Accra',
    'delivery_region' => 'Greater Accra',
];
$val = fn (string $k) => $hasOld ? old($k) : (string) ($defaults[$k] ?? '');
$err = fn (string $k) => isset($errors[$k]) ? 'has-error' : '';
$isDelivery = $val('fulfilment') === 'delivery';
$address = (string) config('business.address', '');
$items = $summary['items'];
$count = (int) $summary['count'];
?>

<section class="co">
  <div class="container">
    <h1 class="co__title">Checkout</h1>

    <?php if (isset($errors['_cart'])): ?>
      <div class="flash flash--error"><?= icon('x-circle') ?><span><?= e($errors['_cart']) ?> <a class="text-link" href="<?= e(url('cart.php')) ?>">Go to cart</a></span></div>
    <?php endif; ?>

    <form class="co__grid" method="post" action="<?= e(url('actions/checkout.php')) ?>" novalidate data-checkout
          data-delivery-fee="<?= e((string) $deliveryFee) ?>" data-subtotal="<?= e((string) $summary['subtotal']) ?>">
      <?= csrf_field() ?>

      <div class="co__main">
        <!-- Information -->
        <section class="co__section">
          <div class="co__section-head">
            <h2>Information</h2>
            <span class="co__muted">Logged in as <?= e($user['email']) ?></span>
          </div>
          <h3 class="co__sub">Personal information</h3>
          <div class="co__fields">
            <div class="uf <?= $err('first_name') ?>">
              <input id="first_name" name="first_name" placeholder=" " autocomplete="given-name" maxlength="60" value="<?= e($val('first_name')) ?>" required>
              <label for="first_name">First name</label>
              <?= field_error($errors, 'first_name') ?>
            </div>
            <div class="uf <?= $err('last_name') ?>">
              <input id="last_name" name="last_name" placeholder=" " autocomplete="family-name" maxlength="60" value="<?= e($val('last_name')) ?>" required>
              <label for="last_name">Last name</label>
              <?= field_error($errors, 'last_name') ?>
            </div>
            <div class="uf <?= $err('contact_phone') ?>">
              <input id="contact_phone" name="contact_phone" type="tel" placeholder=" " autocomplete="tel" value="<?= e($val('contact_phone')) ?>" required>
              <label for="contact_phone">Phone number</label>
              <?= field_error($errors, 'contact_phone') ?>
            </div>
            <div class="uf <?= $err('contact_email') ?>">
              <input id="contact_email" name="contact_email" type="email" placeholder=" " autocomplete="email" value="<?= e($val('contact_email')) ?>" required>
              <label for="contact_email">Email</label>
              <?= field_error($errors, 'contact_email') ?>
            </div>
          </div>

          <div data-show-for="delivery" <?= $isDelivery ? '' : 'hidden' ?>>
            <h3 class="co__sub">Shipping information</h3>
            <div class="co__fields">
              <div class="uf <?= $err('delivery_region') ?>">
                <select id="delivery_region" name="delivery_region">
                  <option value="">Choose…</option>
                  <?php foreach ($regions as $r): ?><option <?= $val('delivery_region') === $r ? 'selected' : '' ?>><?= e($r) ?></option><?php endforeach; ?>
                </select>
                <label for="delivery_region" class="is-static">Region</label>
                <?= field_error($errors, 'delivery_region') ?>
              </div>
              <div class="uf <?= $err('delivery_city') ?>">
                <input id="delivery_city" name="delivery_city" placeholder=" " autocomplete="address-level2" maxlength="80" value="<?= e($val('delivery_city')) ?>">
                <label for="delivery_city">Town / city</label>
                <?= field_error($errors, 'delivery_city') ?>
              </div>
              <div class="uf <?= $err('delivery_address') ?>">
                <input id="delivery_address" name="delivery_address" placeholder=" " autocomplete="street-address" maxlength="255" value="<?= e($val('delivery_address')) ?>">
                <label for="delivery_address">Address</label>
                <?= field_error($errors, 'delivery_address') ?>
              </div>
              <div class="uf <?= $err('delivery_landmark') ?>">
                <input id="delivery_landmark" name="delivery_landmark" placeholder=" " maxlength="160" value="<?= e($val('delivery_landmark')) ?>">
                <label for="delivery_landmark">Nearest landmark</label>
                <?= field_error($errors, 'delivery_landmark') ?>
              </div>
            </div>

            <div class="map-picker co__map <?= $err('delivery_pin') ?>" data-map-picker data-lat="<?= e((string) $shop['lat']) ?>" data-lng="<?= e((string) $shop['lng']) ?>">
              <div class="map-picker__head">
                <div><strong>Pin your exact location</strong><span class="co__muted">Optional, but it helps our rider find you.</span></div>
                <button type="button" class="co__link-btn" data-locate><?= icon('pin') ?> Use my location</button>
              </div>
              <div class="map map--picker" data-map-canvas role="application" aria-label="Delivery location map"></div>
              <p class="map-picker__status co__muted" data-map-status><?= $val('delivery_lat') !== '' ? 'Pin set.' : 'No pin yet.' ?></p>
              <input type="hidden" name="delivery_lat" value="<?= e($val('delivery_lat')) ?>" data-lat-input>
              <input type="hidden" name="delivery_lng" value="<?= e($val('delivery_lng')) ?>" data-lng-input>
              <?= field_error($errors, 'delivery_pin') ?>
            </div>
          </div>

          <div class="uf uf--area <?= $err('customer_notes') ?>">
            <textarea id="customer_notes" name="customer_notes" placeholder=" " rows="2" maxlength="500"><?= e($val('customer_notes')) ?></textarea>
            <label for="customer_notes">Order notes (optional)</label>
            <?= field_error($errors, 'customer_notes') ?>
          </div>
        </section>

        <!-- Delivery -->
        <section class="co__section">
          <h2>Delivery</h2>
          <div class="co__options <?= $err('fulfilment') ?>" role="radiogroup" aria-label="Delivery method">
            <label class="co__option">
              <input type="radio" name="fulfilment" value="pickup" <?= $isDelivery ? '' : 'checked' ?> data-fulfilment>
              <span class="co__radio"></span>
              <span class="co__option-text"><strong>Pick up in store</strong><small><?= e($address) ?> · we will call when it is ready</small></span>
              <span class="co__option-price">Free</span>
            </label>
            <label class="co__option">
              <input type="radio" name="fulfilment" value="delivery" <?= $isDelivery ? 'checked' : '' ?> data-fulfilment>
              <span class="co__radio"></span>
              <span class="co__option-text"><strong>Delivery</strong><small>To your home, office or garage</small></span>
              <span class="co__option-price"><?= e(money($deliveryFee)) ?></span>
            </label>
          </div>
          <?= field_error($errors, 'fulfilment') ?>
        </section>

        <!-- Payment -->
        <section class="co__section">
          <h2>Payment</h2>
          <div class="co__options" role="radiogroup" aria-label="Payment method">
            <label class="co__option">
              <input type="radio" name="payment_method" value="on_collection" checked>
              <span class="co__radio"></span>
              <span class="co__option-text"><strong>Pay on collection or delivery</strong><small>Mobile Money or cash when you receive your parts</small></span>
              <span class="co__option-icons"><?= icon('momo') ?></span>
            </label>
            <label class="co__option is-disabled">
              <input type="radio" name="payment_method" value="online" disabled>
              <span class="co__radio"></span>
              <span class="co__option-text"><strong>Pay online now</strong><small>Mobile Money, Visa or Mastercard via Paystack · coming soon</small></span>
              <span class="co__option-icons"><span class="paymark">VISA</span><span class="paymark paymark--mc"><i></i><i></i></span></span>
            </label>
          </div>

          <label class="co__check <?= $err('agree') ?>">
            <input type="checkbox" name="agree" value="1" <?= $val('agree') ? 'checked' : '' ?> required>
            <span>I agree to the <a href="<?= e(url('returns.php')) ?>" target="_blank" rel="noopener">return policy</a> and to AngelMotors using my details to process this order.</span>
          </label>
          <?= field_error($errors, 'agree') ?>

          <button class="co__submit" type="submit">Place order</button>
        </section>
      </div>

      <!-- Shopping bag -->
      <aside class="co__bag">
        <div class="co__section-head">
          <h2>Shopping Bag (<?= $count ?>)</h2>
          <a class="co__muted co__underline" href="<?= e(url('cart.php')) ?>">Edit</a>
        </div>
        <ul class="co__items">
          <?php foreach ($items as $it): ?>
            <li>
              <span class="co__thumb"><?php view('partials/product-image', ['path' => $it['image_path'], 'alt' => '', 'iconKey' => $it['category_icon']]); ?></span>
              <div class="co__item-info">
                <strong><?= e($it['name']) ?></strong>
                <dl>
                  <dt>Brand:</dt><dd><?= e($it['brand_name'] ?? '—') ?></dd>
                  <dt>SKU:</dt><dd><?= e($it['sku']) ?></dd>
                  <dt>Quantity:</dt><dd><?= (int) $it['quantity'] ?></dd>
                </dl>
              </div>
              <span class="co__item-price"><?= e(money($it['line_total'])) ?></span>
            </li>
          <?php endforeach; ?>
        </ul>
        <dl class="co__totals">
          <dt>Subtotal</dt><dd><?= e(money($summary['subtotal'])) ?></dd>
          <dt>Delivery</dt><dd data-fee-out><?= $isDelivery ? e(money($deliveryFee)) : 'Free' ?></dd>
        </dl>
        <div class="co__grand"><span>Total:</span><strong data-total-out><?= e(money($summary['subtotal'] + ($isDelivery ? $deliveryFee : 0))) ?></strong></div>
      </aside>
    </form>
  </div>
</section>

<?php view('layouts/footer'); ?>
