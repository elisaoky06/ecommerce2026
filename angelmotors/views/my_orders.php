<?php
/*
 * AI Declaration
 * AI Usage: 30%
 * Reason: I understood the core concepts from the labs. AI was used to
 * help implement them correctly and efficiently.
 */
require_once __DIR__ . '/../settings/core.php';
Auth::requireLogin();

// Data for the page below.
extract([
    'title'  => 'My orders',
    'orders' => (new Order())->forUser((int) Auth::id(), 200),
]);

view('layout/header', ['title' => $title]); ?>
<?php view('layout/account_nav', ['active' => 'orders', 'heading' => 'My orders']); ?>

<section class="section section--tight">
  <div class="container">
    <?php if (!$orders): ?>
      <div class="empty empty--large">
        <span class="empty__icon"><?= icon('list') ?></span>
        <h2 class="h3">No orders yet</h2>
        <p class="muted">When you order parts, you can follow each order here.</p>
        <div class="empty__actions"><a class="btn btn--dark" href="<?= e(url('views/shop.php')) ?>">Shop parts</a></div>
      </div>
    <?php else: ?>
      <ul class="acct-list">
        <?php foreach ($orders as $o): ?>
          <li>
            <a class="acct-row" href="<?= e(query_url('views/order.php', ['n' => $o['order_number']])) ?>">
              <span class="acct-row__main"><strong><?= e($o['order_number']) ?></strong><span class="muted small"><?= e(format_date($o['created_at'], 'j M Y, g:ia')) ?> · <?= (int) $o['item_count'] ?> item<?= (int) $o['item_count'] === 1 ? '' : 's' ?> · <?= e(ucfirst($o['fulfilment'])) ?></span></span>
              <?= status_badge($o['payment_status']) ?>
              <?= status_badge($o['status']) ?>
              <strong class="acct-row__amount"><?= e(money($o['total'])) ?></strong>
              <span class="acct-row__arrow" aria-hidden="true">⟶</span>
            </a>
          </li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
  </div>
</section>

<?php view('layout/footer'); ?>
