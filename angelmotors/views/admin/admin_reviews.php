<?php
/*
 * AI Declaration
 * AI Usage: 30%
 * Reason: I understood the core concepts from the labs. AI was used to
 * help implement them correctly and efficiently.
 */
require_once __DIR__ . '/../../settings/core.php';
Auth::requireAdmin();

$filter = input_str($_GET, 'filter');
$filter = in_array($filter, ['visible', 'hidden'], true) ? $filter : '';
$reviews = new Review();

// Data for the page below.
extract([
    'title'   => 'Reviews',
    'section' => 'reviews',
    'filter'  => $filter,
    'rows'    => $reviews->adminList($filter),
]);

view('layout/admin_header', ['title' => $title, 'section' => $section]); ?>

<nav class="status-tabs" aria-label="Filter reviews">
  <a href="<?= e(url('views/admin/admin_reviews.php')) ?>" class="<?= $filter === '' ? 'is-active' : '' ?>">All</a>
  <a href="<?= e(url('views/admin/admin_reviews.php?filter=visible')) ?>" class="<?= $filter === 'visible' ? 'is-active' : '' ?>">Visible</a>
  <a href="<?= e(url('views/admin/admin_reviews.php?filter=hidden')) ?>" class="<?= $filter === 'hidden' ? 'is-active' : '' ?>">Hidden</a>
</nav>

<section class="panel">
  <p class="muted small">Customers can review a part once their order with it is marked <strong>Completed</strong>. Reviews appear straight away; hide any that are abusive or off-topic.</p>
  <?php if (!$rows): ?>
    <div class="empty"><p>No reviews here yet.</p></div>
  <?php else: ?>
    <ul class="admin-reviews">
      <?php foreach ($rows as $r): $act = url('actions/admin_reviews_action.php'); ?>
        <li class="<?= (int) $r['is_approved'] ? '' : 'is-hidden' ?>">
          <div class="admin-reviews__main">
            <p class="admin-reviews__top"><?= stars((float) $r['rating']) ?>
              <a class="cell-link" href="<?= e(query_url('views/product.php', ['slug' => $r['product_slug']])) ?>#reviews" target="_blank" rel="noopener"><?= e($r['product_name']) ?></a>
              <?php if (!(int) $r['is_approved']): ?><span class="badge badge--muted">Hidden</span><?php endif; ?>
            </p>
            <?php if ($r['title']): ?><strong><?= e($r['title']) ?></strong><?php endif; ?>
            <p><?= nl2br(e((string) $r['body'])) ?></p>
            <p class="muted small"><?= e($r['customer']) ?> · <?= e($r['email']) ?> · <?= e(format_date($r['created_at'], 'j M Y')) ?><?= (int) $r['is_verified_purchase'] ? ' · Verified purchase' : '' ?></p>
          </div>
          <div class="admin-reviews__actions">
            <form method="post" action="<?= e($act) ?>">
              <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
              <input type="hidden" name="op" value="<?= (int) $r['is_approved'] ? 'hide' : 'show' ?>">
              <button class="btn btn--light btn--sm" type="submit"><?= (int) $r['is_approved'] ? 'Hide' : 'Show' ?></button>
            </form>
            <form method="post" action="<?= e($act) ?>" data-confirm="Delete this review permanently?" data-confirm-ok="Delete">
              <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $r['id'] ?>"><input type="hidden" name="op" value="delete">
              <button class="btn btn--danger btn--sm" type="submit">Delete</button>
            </form>
          </div>
        </li>
      <?php endforeach; ?>
    </ul>
  <?php endif; ?>
</section>

<?php view('layout/admin_footer'); ?>
