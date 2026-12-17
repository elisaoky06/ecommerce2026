<?php
/*
 * AI Declaration
 * AI Usage: 30%
 * Reason: I understood the core concepts from the labs. AI was used to
 * help implement them correctly and efficiently.
 */
/** Account section header + tabs. Variables: $active ('orders' | 'garage' | 'bookings'), $heading */
$u = Auth::user();
$tabs = [
    'orders'   => ['My orders', 'views/my_orders.php', 'list'],
    'garage'   => ['My garage', 'views/my_garage.php', 'car'],
    'bookings' => ['Service bookings', 'views/my_bookings.php', 'calendar'],
];
?>
<section class="acct-head">
  <div class="container">
    <p class="mono-label">My account · <?= e($u['first_name'] . ' ' . $u['last_name']) ?></p>
    <h1 class="display"><?= e($heading) ?></h1>
    <nav class="acct-tabs" aria-label="My account">
      <?php foreach ($tabs as $key => [$label, $href, $ico]): ?>
        <a href="<?= e(url($href)) ?>" class="<?= $key === $active ? 'is-active' : '' ?>"<?= $key === $active ? ' aria-current="page"' : '' ?>><?= icon($ico) ?><?= e($label) ?></a>
      <?php endforeach; ?>
      <form action="<?= e(url('actions/logout_action.php')) ?>" method="post" class="acct-tabs__logout"><?= csrf_field() ?><button type="submit"><?= icon('logout') ?>Log out</button></form>
    </nav>
  </div>
</section>
