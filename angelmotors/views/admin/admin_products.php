<?php
/*
 * AI Declaration
 * AI Usage: 30%
 * Reason: I understood the core concepts from the labs. AI was used to
 * help implement them correctly and efficiently.
 */
require_once __DIR__ . '/../../settings/core.php';
Auth::requireAdmin();

$filters = [
    'q'           => mb_substr(input_str($_GET, 'q'), 0, 100),
    'category_id' => input_int($_GET, 'category_id'),
    'brand_id'    => input_int($_GET, 'brand_id'),
    'stock'       => in_array(input_str($_GET, 'stock'), ['low', 'out'], true) ? input_str($_GET, 'stock') : '',
    'status'      => in_array(input_str($_GET, 'status'), ['active', 'archived'], true) ? input_str($_GET, 'status') : '',
];
$result = (new Product())->adminSearch($filters, input_int($_GET, 'page') ?: 1);

// Data for the page below.
extract([
    'title'      => 'Products & stock',
    'section'    => 'products',
    'filters'    => $filters,
    'result'     => $result,
    'categories' => (new Category())->options(),
    'brands'     => (new Brand())->options(),
]);

view('layout/admin_header', ['title' => $title, 'section' => $section]); ?>

<div class="admin-toolbar">
  <form class="admin-filters" method="get" action="<?= e(url('views/admin/admin_products.php')) ?>">
    <div class="input-icon">
      <?= icon('search') ?>
      <input type="search" name="q" value="<?= e($filters['q']) ?>" placeholder="Search name or SKU" aria-label="Search products">
    </div>
    <select name="category_id" aria-label="Category">
      <option value="">All categories</option>
      <?php foreach ($categories as $c): ?>
        <option value="<?= $c['id'] ?>" <?= $c['id'] === $filters['category_id'] ? 'selected' : '' ?>><?= e($c['label']) ?></option>
      <?php endforeach; ?>
    </select>
    <select name="brand_id" aria-label="Brand">
      <option value="">All brands</option>
      <?php foreach ($brands as $b): ?>
        <option value="<?= (int) $b['id'] ?>" <?= (int) $b['id'] === $filters['brand_id'] ? 'selected' : '' ?>><?= e($b['name']) ?></option>
      <?php endforeach; ?>
    </select>
    <select name="stock" aria-label="Stock level">
      <option value="">Any stock</option>
      <option value="low" <?= $filters['stock'] === 'low' ? 'selected' : '' ?>>Low stock</option>
      <option value="out" <?= $filters['stock'] === 'out' ? 'selected' : '' ?>>Out of stock</option>
    </select>
    <select name="status" aria-label="Status">
      <option value="">Active & archived</option>
      <option value="active" <?= $filters['status'] === 'active' ? 'selected' : '' ?>>Active only</option>
      <option value="archived" <?= $filters['status'] === 'archived' ? 'selected' : '' ?>>Archived only</option>
    </select>
    <button class="btn btn--dark btn--sm" type="submit">Filter</button>
    <?php if (array_filter($filters)): ?><a class="btn btn--light btn--sm" href="<?= e(url('views/admin/admin_products.php')) ?>">Reset</a><?php endif; ?>
  </form>
  <a class="btn btn--red btn--sm" href="<?= e(url('views/admin/admin_product_form.php')) ?>"><?= icon('box') ?> Add product</a>
</div>

<section class="panel">
  <div class="panel__head">
    <h2 class="h4"><?= (int) $result['total'] ?> product<?= $result['total'] === 1 ? '' : 's' ?></h2>
    <span class="muted small">Use the stock box to add (+5), remove (−2) or set an exact count.</span>
  </div>
  <?php if (!$result['items']): ?>
    <div class="empty"><p>No products match these filters.</p></div>
  <?php else: ?>
    <div class="table-wrap">
      <table class="table table--admin">
        <thead>
          <tr><th>Product</th><th>Category</th><th class="num">Price</th><th>Stock</th><th>Update stock</th><th>Status</th><th></th></tr>
        </thead>
        <tbody>
        <?php foreach ($result['items'] as $p):
            $qty = (int) $p['stock_qty']; $low = $qty <= (int) $p['low_stock_threshold']; ?>
          <tr class="<?= (int) $p['is_active'] ? '' : 'is-muted' ?>">
            <td>
              <div class="cell-product">
                <span class="thumb"><?php view('layout/product_image', ['path' => $p['image_path'], 'alt' => '', 'iconKey' => $p['category_icon']]); ?></span>
                <div>
                  <a class="cell-product__name" href="<?= e(url('views/admin/admin_product_form.php?id=' . $p['id'])) ?>"><?= e($p['name']) ?></a>
                  <span class="muted small"><code><?= e($p['sku']) ?></code> · <?= e($p['brand_name'] ?? 'No brand') ?>
                    <?= (int) $p['is_genuine'] ? ' · <span class="oem">GENUINE</span>' : '' ?>
                    <?= (int) $p['fitment_count'] ? ' · ' . (int) $p['fitment_count'] . ' fitment' : '' ?></span>
                </div>
              </div>
            </td>
            <td><?= e($p['category_name']) ?></td>
            <td class="num"><strong><?= e(money($p['price'])) ?></strong></td>
            <td>
              <?php if ($qty === 0): ?>
                <?= status_badge('out_of_stock') ?>
              <?php elseif ($low): ?>
                <span class="status status--low"><?= $qty ?> · low</span>
              <?php else: ?>
                <span class="status status--paid"><?= $qty ?> in stock</span>
              <?php endif; ?>
            </td>
            <td>
              <form class="stock-form" method="post" action="<?= e(url('actions/admin_products_action.php')) ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="op" value="stock">
                <input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
                <input type="hidden" name="return" value="<?= e(current_relative_url()) ?>">
                <input type="number" name="value" step="1" placeholder="+/−" aria-label="Stock change for <?= e($p['sku']) ?>" required>
                <button class="btn btn--light btn--xs" type="submit" name="mode" value="add" title="Add or remove this many">Adjust</button>
                <button class="btn btn--light btn--xs" type="submit" name="mode" value="set" title="Set stock to exactly this number">Set</button>
              </form>
            </td>
            <td><?= (int) $p['is_active'] ? '<span class="status status--completed">Active</span>' : '<span class="status">Archived</span>' ?></td>
            <td class="actions">
              <a class="btn btn--light btn--xs" href="<?= e(url('views/admin/admin_product_form.php?id=' . $p['id'])) ?>">Edit</a>
              <?php if ((int) $p['is_active']): ?>
                <a class="btn btn--light btn--xs" href="<?= e(query_url('views/product.php', ['slug' => $p['slug']])) ?>" target="_blank" rel="noopener" title="View in shop"><?= icon('eye') ?></a>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php view('layout/pagination', ['page' => $result['page'], 'pages' => $result['pages'], 'state' => $filters, 'path' => 'views/admin/admin_products.php']); ?>
  <?php endif; ?>
</section>

<?php view('layout/admin_footer'); ?>
