<?php
require_once __DIR__ . '/../settings/core.php';
Auth::requireLogin();

$summary = (new Cart())->summary();
if (!$summary['items']) {
    flash('info', 'Your cart is empty.');
    redirect('views/cart.php');
}
if ($summary['has_problems']) {
    flash('error', 'Some items in your cart are out of stock or over the available quantity. Please update your cart.');
    redirect('views/cart.php');
}

$user = Auth::user();

// Data for the page below.
extract([
    'title'       => 'Checkout',
    'maps'        => true,
    'summary'     => $summary,
    'user'        => $user,
    'errors'      => take_errors(),
    'rates'       => delivery_rates(),
    'regions'     => CheckoutController::REGIONS,
    'shop'        => shop_location(),
    'garage'      => (new VehicleCatalog())->forUser((int) $user['id']),
]);

view('layout/header', ['title' => $title, 'maps' => $maps]);

$hasOld = !empty($_SESSION['_old']);
$defaults = [
    'first_name'      => (string) $user['first_name'],
    'last_name'       => (string) $user['last_name'],
    'contact_phone'   => (string) ($user['phone'] ?? ''),
    'contact_email'   => (string) $user['email'],
    'fulfilment'      => 'pickup',
];
$val = fn (string $k) => $hasOld ? old($k) : (string) ($defaults[$k] ?? '');
$err = fn (string $k) => isset($errors[$k]) ? 'has-error' : '';
$isDelivery = $val('fulfilment') === 'delivery';
// Delivery fee depends on the distance from the shop to the customer's pin (null until a pin is dropped).
$pinLat = filter_var($val('delivery_lat'), FILTER_VALIDATE_FLOAT);
$pinLng = filter_var($val('delivery_lng'), FILTER_VALIDATE_FLOAT);
$deliveryFee = ($pinLat !== false && $pinLng !== false) ? delivery_fee_for_km(delivery_distance_km($pinLat, $pinLng)) : null;
$address = (string) config('business.address', '');
$items = $summary['items'];
$count = (int) $summary['count'];
?>

<section class="co">
  <div class="container">
    <h1 class="co__title">Checkout</h1>

    <?php if (isset($errors['_cart'])): ?>
      <div class="flash flash--error"><?= icon('x-circle') ?><span><?= e($errors['_cart']) ?> <a class="text-link" href="<?= e(url('views/cart.php')) ?>">Go to cart</a></span></div>
    <?php endif; ?>

    <form class="co__grid" method="post" action="<?= e(url('actions/checkout_action.php')) ?>" novalidate data-checkout
          data-delivery-rates="<?= e(json_encode($rates)) ?>" data-shop-lat="<?= e((string) $shop['lat']) ?>" data-shop-lng="<?= e((string) $shop['lng']) ?>" data-subtotal="<?= e((string) $summary['subtotal']) ?>">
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
            <div class="map-picker co__map <?= $err('delivery_pin') ?>" data-map-picker data-lat="<?= e((string) $shop['lat']) ?>" data-lng="<?= e((string) $shop['lng']) ?>">
              <div class="map-picker__head">
                <div><strong>Where should we deliver?</strong><span class="co__muted">Search for your place, tap the map, or use your location to drop a pin. Your delivery fee is based on its distance from our shop.</span></div>
                <button type="button" class="co__link-btn" data-locate><?= icon('pin') ?> Use my location</button>
              </div>
              <div class="map-search" data-map-search>
                <span class="map-search__icon" aria-hidden="true"><?= icon('search') ?></span>
                <input type="search" class="map-search__input" placeholder="Search a place, street or landmark (e.g. Madina Zongo Junction)" autocomplete="off" enterkeyhint="search"
                       role="combobox" aria-label="Search for your delivery location" aria-autocomplete="list" aria-expanded="false" aria-controls="map-search-list">
                <ul class="map-search__list" id="map-search-list" role="listbox" hidden></ul>
              </div>
              <div class="map map--picker" data-map-canvas role="application" aria-label="Delivery location map"></div>
              <p class="map-picker__status co__muted" data-map-status><?= $val('delivery_lat') !== '' ? 'Pin set.' : 'No pin yet.' ?></p>
              <input type="hidden" name="delivery_lat" value="<?= e($val('delivery_lat')) ?>" data-lat-input>
              <input type="hidden" name="delivery_lng" value="<?= e($val('delivery_lng')) ?>" data-lng-input>
              <input type="hidden" name="delivery_pin_place" value="<?= e($val('delivery_pin_place')) ?>" data-pin-place>
              <p class="map-picker__fee" data-fee-explain hidden></p>
              <?= field_error($errors, 'delivery_pin') ?>
            </div>
            <h4 class="co__sub co__sub--small">Can't find your spot on the map?</h4>
            <p class="co__muted co__hint">Type your address and we'll place the pin for you. A landmark also helps our rider find you.</p>
            <div class="co__fields">
              <div class="uf <?= $err('delivery_region') ?>">
                <select id="delivery_region" name="delivery_region">
                  <option value="">Choose…</option>
                  <?php foreach ($regions as $r): ?><option <?= $val('delivery_region') === $r ? 'selected' : '' ?>><?= e($r) ?></option><?php endforeach; ?>
                </select>
                <label for="delivery_region" class="is-static">Region (optional)</label>
                <?= field_error($errors, 'delivery_region') ?>
              </div>
              <div class="uf <?= $err('delivery_city') ?>">
                <input id="delivery_city" name="delivery_city" placeholder=" " autocomplete="address-level2" maxlength="80" value="<?= e($val('delivery_city')) ?>">
                <label for="delivery_city">Town / city (optional)</label>
                <?= field_error($errors, 'delivery_city') ?>
              </div>
              <div class="uf <?= $err('delivery_address') ?>">
                <input id="delivery_address" name="delivery_address" placeholder=" " autocomplete="street-address" maxlength="255" value="<?= e($val('delivery_address')) ?>">
                <label for="delivery_address">Street / house address (optional)</label>
                <?= field_error($errors, 'delivery_address') ?>
              </div>
              <div class="uf <?= $err('delivery_landmark') ?>">
                <input id="delivery_landmark" name="delivery_landmark" placeholder=" " maxlength="160" value="<?= e($val('delivery_landmark')) ?>">
                <label for="delivery_landmark">Nearest landmark (optional)</label>
                <?= field_error($errors, 'delivery_landmark') ?>
              </div>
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
              <span class="co__option-price" data-fee-option><?= $deliveryFee !== null ? e(money($deliveryFee)) : 'From ' . e(money($rates['base_fee'])) ?></span>
            </label>
          </div>
          <?= field_error($errors, 'fulfilment') ?>
        </section>

        <!-- Payment -->
        <section class="co__section">
          <h2>Payment</h2>
          <div class="co__options" role="radiogroup" aria-label="Payment method">
            <?php $online = Paystack::enabled(); $payPick = $online && $val('payment_method') === 'online' ? 'online' : 'on_collection'; ?>
            <label class="co__option">
              <input type="radio" name="payment_method" value="on_collection" <?= $payPick === 'on_collection' ? 'checked' : '' ?>>
              <span class="co__radio"></span>
              <span class="co__option-text"><strong>Pay on collection or delivery</strong><small>Mobile Money or cash when you receive your parts</small></span>
              <span class="co__option-icons"><?= icon('momo') ?></span>
            </label>
            <label class="co__option <?= $online ? '' : 'is-disabled' ?>">
              <input type="radio" name="payment_method" value="online" <?= $online ? ($payPick === 'online' ? 'checked' : '') : 'disabled' ?>>
              <span class="co__radio"></span>
              <span class="co__option-text"><strong>Pay online now</strong><small>Mobile Money, Visa or Mastercard on Paystack's secure page<?= $online ? '' : ' · coming soon' ?></small></span>
              <span class="co__option-icons"><span class="paymark">VISA</span><span class="paymark paymark--mc"><i></i><i></i></span></span>
            </label>
          </div>
          <?= field_error($errors, 'payment_method') ?>

          <label class="co__check <?= $err('agree') ?>">
            <input type="checkbox" name="agree" value="1" <?= $val('agree') ? 'checked' : '' ?> required>
            <span>I agree to the <a href="<?= e(url('views/returns.php')) ?>" target="_blank" rel="noopener">return policy</a> and to AngelMotors using my details to process this order.</span>
          </label>
          <?= field_error($errors, 'agree') ?>

          <button class="co__submit" type="submit">Place order</button>
        </section>
      </div>

      <!-- Shopping bag -->
      <aside class="co__bag">
        <div class="co__section-head">
          <h2>Shopping Bag (<?= $count ?>)</h2>
          <a class="co__muted co__underline" href="<?= e(url('views/cart.php')) ?>">Edit</a>
        </div>
        <ul class="co__items">
          <?php foreach ($items as $it): ?>
            <li>
              <span class="co__thumb"><?php view('layout/product_image', ['path' => $it['image_path'], 'alt' => '', 'iconKey' => $it['category_icon']]); ?></span>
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
          <dt>Delivery</dt><dd data-fee-out><?= $isDelivery ? ($deliveryFee !== null ? e(money($deliveryFee)) : 'Drop a pin') : 'Free' ?></dd>
        </dl>
        <div class="co__grand"><span>Total:</span><strong data-total-out><?= e(money($summary['subtotal'] + ($isDelivery ? (float) $deliveryFee : 0))) ?></strong></div>
      </aside>
    </form>
  </div>
</section>

<?php view('layout/footer'); ?>
