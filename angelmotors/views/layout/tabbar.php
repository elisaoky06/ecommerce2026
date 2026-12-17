<?php
/*
 * AI Declaration
 * AI Usage: 30%
 * Reason: I understood the core concepts from the labs. AI was used to
 * help implement them correctly and efficiently.
 */
/**
 * App-style bottom tab bar (phones and small tablets only, see CSS).
 * Highlights the current section from the page's $nav key or the script name.
 */
$script = strtok(current_relative_url(), '?#') ?: 'index.php'; // e.g. "views/shop.php"
$cartCount = $cartCount ?? (new Cart())->count();
$tabs = [
    'home'    => ['Home', 'index.php', 'home', $script === 'index.php'],
    'shop'    => ['Shop', 'views/shop.php', 'search', in_array($script, ['views/shop.php', 'views/product.php'], true)],
    'book'    => ['Book', 'views/book_service.php', 'calendar', in_array($script, ['views/book_service.php', 'views/booking.php'], true)],
    'cart'    => ['Cart', 'views/cart.php', 'cart', in_array($script, ['views/cart.php', 'views/checkout.php'], true)],
    'account' => ['Account', Auth::check() ? 'views/my_orders.php' : 'views/login.php', 'user', in_array($script, ['views/my_orders.php', 'views/my_garage.php', 'views/my_bookings.php', 'views/order.php', 'views/account.php'], true)],
];
?>
<nav class="tabbar" aria-label="App navigation">
  <?php foreach ($tabs as $key => [$label, $href, $ico, $active]): ?>
    <a href="<?= e(url($href)) ?>" class="tabbar__item <?= $active ? 'is-active' : '' ?>"<?= $active ? ' aria-current="page"' : '' ?>>
      <span class="tabbar__icon"><?= icon($ico) ?><?php if ($key === 'cart'): ?><span class="cart-badge" data-cart-count <?= $cartCount ? '' : 'hidden' ?>><?= (int) $cartCount ?></span><?php endif; ?></span>
      <span class="tabbar__label"><?= e($label) ?></span>
    </a>
  <?php endforeach; ?>
</nav>
