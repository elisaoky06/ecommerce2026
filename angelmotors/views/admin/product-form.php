<?php
view('layouts/admin_header', ['title' => $title, 'section' => $section]);

$hasOld = !empty($_SESSION['_old']);
$val = fn (string $k, $default = '') => $hasOld ? old($k) : (string) ($product[$k] ?? $default);
$checked = fn (string $k, bool $default = false) => ($hasOld ? old($k) !== '' : (bool) ($product[$k] ?? $default)) ? 'checked' : '';
$err = fn (string $k) => isset($errors[$k]) ? 'has-error' : '';
$action = url('actions/admin/products.php');
$pid = (int) ($product['id'] ?? 0);
?>

<div class="admin-toolbar">
  <a class="link-arrow link-arrow--back" href="<?= e(url('admin/products.php')) ?>"><?= icon('arrow-left') ?> All products</a>
  <?php if ($product && (int) $product['is_active']): ?>
    <a class="btn btn--light btn--sm" href="<?= e(query_url('product.php', ['slug' => $product['slug']])) ?>" target="_blank" rel="noopener"><?= icon('eye') ?> View in shop</a>
  <?php endif; ?>
</div>

<div class="admin-form-layout">
  <!-- ============ Main details ============ -->
  <form class="panel admin-form" method="post" action="<?= e($action) ?>" id="form" novalidate>
    <?= csrf_field() ?>
    <input type="hidden" name="op" value="save">
    <?php if (!empty($fitModel)): ?>
      <input type="hidden" name="fit_model" value="<?= (int) $fitModel['id'] ?>">
      <p class="notice"><?= icon('car') ?> This part will be linked to <strong><?= e($fitModel['name']) ?></strong> (<?= (int) $fitModel['year_start'] ?>–<?= $fitModel['year_end'] ? (int) $fitModel['year_end'] : 'now' ?>) when you create it.</p>
    <?php endif; ?>
    <?php if ($pid): ?><input type="hidden" name="id" value="<?= $pid ?>"><?php endif; ?>

    <h2 class="h4">Product details</h2>
    <div class="form-grid">
      <div class="field field--full <?= $err('name') ?>">
        <label for="name">Product name</label>
        <input id="name" name="name" maxlength="160" required value="<?= e($val('name')) ?>" placeholder="e.g. Front Brake Pad Set - Toyota Corolla">
        <?= field_error($errors, 'name') ?>
      </div>
      <div class="field <?= $err('sku') ?>">
        <label for="sku">SKU</label>
        <input id="sku" name="sku" maxlength="40" required value="<?= e($val('sku')) ?>" placeholder="TGP-BP-COR09">
        <?= field_error($errors, 'sku') ?>
      </div>
      <div class="field <?= $err('slug') ?>">
        <label for="slug">URL name <span class="muted">(optional)</span></label>
        <input id="slug" name="slug" maxlength="180" value="<?= e($val('slug')) ?>" placeholder="Created from the name">
        <?= field_error($errors, 'slug') ?>
      </div>
      <div class="field <?= $err('category_id') ?>">
        <label for="category_id">Category</label>
        <select id="category_id" name="category_id" required>
          <option value="">Choose…</option>
          <?php foreach ($categories as $c): ?>
            <option value="<?= $c['id'] ?>" <?= (string) $c['id'] === $val('category_id') ? 'selected' : '' ?>><?= e($c['label']) ?></option>
          <?php endforeach; ?>
        </select>
        <?= field_error($errors, 'category_id') ?>
      </div>
      <div class="field <?= $err('brand_id') ?>">
        <label for="brand_id">Brand</label>
        <select id="brand_id" name="brand_id">
          <option value="">No brand</option>
          <?php foreach ($brands as $b): ?>
            <option value="<?= (int) $b['id'] ?>" <?= (string) $b['id'] === $val('brand_id') ? 'selected' : '' ?>><?= e($b['name']) ?><?= (int) $b['is_active'] ? '' : ' (hidden)' ?></option>
          <?php endforeach; ?>
        </select>
        <?= field_error($errors, 'brand_id') ?>
      </div>
      <div class="field field--full <?= $err('short_description') ?>">
        <label for="short_description">Short description <span class="muted">(shown on product cards and at the top of the page)</span></label>
        <input id="short_description" name="short_description" maxlength="255" value="<?= e($val('short_description')) ?>">
        <?= field_error($errors, 'short_description') ?>
      </div>
      <div class="field field--full">
        <label for="description">Full description</label>
        <textarea id="description" name="description" rows="6"><?= e($val('description')) ?></textarea>
      </div>
    </div>

    <h2 class="h4">Price & stock</h2>
    <div class="form-grid form-grid--4">
      <div class="field <?= $err('price') ?>">
        <label for="price">Price (GHS)</label>
        <input id="price" name="price" inputmode="decimal" required value="<?= e($val('price')) ?>" placeholder="0.00">
        <?= field_error($errors, 'price') ?>
      </div>
      <div class="field <?= $err('compare_at_price') ?>">
        <label for="compare_at_price">Was price <span class="muted">(sale)</span></label>
        <input id="compare_at_price" name="compare_at_price" inputmode="decimal" value="<?= e($val('compare_at_price')) ?>" placeholder="Optional">
        <?= field_error($errors, 'compare_at_price') ?>
      </div>
      <div class="field <?= $err('stock_qty') ?>">
        <label for="stock_qty">In stock</label>
        <input id="stock_qty" name="stock_qty" type="number" min="0" step="1" value="<?= e($val('stock_qty', '0')) ?>">
        <?= field_error($errors, 'stock_qty') ?>
      </div>
      <div class="field <?= $err('low_stock_threshold') ?>">
        <label for="low_stock_threshold">Low-stock alert at</label>
        <input id="low_stock_threshold" name="low_stock_threshold" type="number" min="0" step="1" value="<?= e($val('low_stock_threshold', '5')) ?>">
        <?= field_error($errors, 'low_stock_threshold') ?>
      </div>
      <div class="field <?= $err('warranty_months') ?>">
        <label for="warranty_months">Warranty (months)</label>
        <input id="warranty_months" name="warranty_months" type="number" min="0" max="120" step="1" value="<?= e($val('warranty_months', '0')) ?>">
        <?= field_error($errors, 'warranty_months') ?>
      </div>
    </div>

    <h2 class="h4">Display</h2>
    <div class="switch-list">
      <label class="switch"><input type="checkbox" name="is_active" value="1" <?= $checked('is_active', true) ?>><span></span><div><strong>Visible in shop</strong><small>Untick to archive (hidden, kept for order history)</small></div></label>
      <label class="switch"><input type="checkbox" name="is_genuine" value="1" <?= $checked('is_genuine') ?>><span></span><div><strong>Genuine part</strong><small>Shows the "Genuine" badge</small></div></label>
      <label class="switch"><input type="checkbox" name="is_universal" value="1" <?= $checked('is_universal') ?>><span></span><div><strong>Universal fit</strong><small>Fits any vehicle (oils, bulbs, wipers…)</small></div></label>
      <label class="switch"><input type="checkbox" name="is_featured" value="1" <?= $checked('is_featured') ?>><span></span><div><strong>Featured</strong><small>Shown on the homepage</small></div></label>
    </div>

    <div class="admin-form__actions">
      <button class="btn btn--red" type="submit"><?= icon('check') ?> <?= $product ? 'Save changes' : 'Create product' ?></button>
      <a class="btn btn--light" href="<?= e(url('admin/products.php')) ?>">Cancel</a>
    </div>
  </form>

  <!-- ============ Side: images, fitment, danger zone ============ -->
  <div class="admin-form-side">
    <?php if (!$product): ?>
      <section class="panel">
        <h2 class="h4"><?= icon('info') ?> Next steps</h2>
        <p class="muted small">After you create the product you can upload photos and add the vehicles it fits.</p>
      </section>
    <?php else: ?>
      <section class="panel" id="images">
        <div class="panel__head"><h2 class="h4">Photos</h2><span class="muted small"><?= count($images) ?> uploaded</span></div>
        <?php if ($images): ?>
          <div class="image-grid">
            <?php foreach ($images as $img): ?>
              <figure class="image-tile <?= (int) $img['is_primary'] ? 'is-primary' : '' ?>">
                <img src="<?= e(url($img['path'])) ?>" alt="" loading="lazy">
                <?php if ((int) $img['is_primary']): ?><span class="image-tile__tag">Main</span><?php endif; ?>
                <figcaption>
                  <?php if (!(int) $img['is_primary']): ?>
                    <form method="post" action="<?= e($action) ?>"><?= csrf_field() ?>
                      <input type="hidden" name="op" value="image_primary"><input type="hidden" name="id" value="<?= $pid ?>"><input type="hidden" name="image_id" value="<?= (int) $img['id'] ?>">
                      <button class="btn btn--light btn--xs" type="submit">Make main</button>
                    </form>
                  <?php endif; ?>
                  <form method="post" action="<?= e($action) ?>" data-confirm="Remove this photo?"><?= csrf_field() ?>
                    <input type="hidden" name="op" value="image_delete"><input type="hidden" name="id" value="<?= $pid ?>"><input type="hidden" name="image_id" value="<?= (int) $img['id'] ?>">
                    <button class="btn btn--danger btn--xs" type="submit">Remove</button>
                  </form>
                </figcaption>
              </figure>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
        <form class="upload-box" method="post" action="<?= e($action) ?>" enctype="multipart/form-data">
          <?= csrf_field() ?>
          <input type="hidden" name="op" value="image_upload"><input type="hidden" name="id" value="<?= $pid ?>">
          <label class="upload-box__drop">
            <?= icon('box') ?>
            <strong>Choose photos</strong>
            <small>JPG, PNG or WebP, up to 5 MB each. A plain light background works best.</small>
            <input type="file" name="images[]" accept="image/jpeg,image/png,image/webp" multiple required data-file-label>
            <span class="upload-box__files" data-file-names></span>
          </label>
          <button class="btn btn--dark btn--sm btn--block" type="submit">Upload</button>
        </form>
      </section>

      <section class="panel" id="fitment">
        <div class="panel__head"><h2 class="h4">Vehicle fitment</h2><span class="muted small"><?= count($fitment) ?> vehicle<?= count($fitment) === 1 ? '' : 's' ?></span></div>
        <?php if ((int) $product['is_universal']): ?>
          <p class="notice"><?= icon('info') ?> Marked as universal, so it shows for every vehicle. Fitment rows are optional.</p>
        <?php endif; ?>
        <?php if ($fitment): ?>
          <ul class="fit-list">
            <?php foreach ($fitment as $f): ?>
              <li>
                <div><strong><?= e($f['make_name'] . ' ' . $f['model_name']) ?></strong>
                  <span class="muted small"><?= (int) $f['year_from'] ?>–<?= (int) $f['year_to'] ?><?= $f['notes'] ? ' · ' . e($f['notes']) : '' ?></span></div>
                <form method="post" action="<?= e($action) ?>"><?= csrf_field() ?>
                  <input type="hidden" name="op" value="fitment_delete"><input type="hidden" name="id" value="<?= $pid ?>"><input type="hidden" name="fitment_id" value="<?= (int) $f['id'] ?>">
                  <button class="icon-btn icon-btn--danger" type="submit" aria-label="Remove <?= e($f['make_name'] . ' ' . $f['model_name']) ?>"><?= icon('close') ?></button>
                </form>
              </li>
            <?php endforeach; ?>
          </ul>
        <?php endif; ?>
        <form class="fit-add" method="post" action="<?= e($action) ?>" data-finder>
          <?= csrf_field() ?>
          <input type="hidden" name="op" value="fitment_add"><input type="hidden" name="id" value="<?= $pid ?>">
          <script type="application/json" data-finder-data><?= json_for_script($finder['models']) ?></script>
          <select data-finder-make aria-label="Make" required>
            <option value="">Make</option>
            <?php foreach ($finder['makes'] as $mk): ?><option value="<?= (int) $mk['id'] ?>"><?= e($mk['name']) ?></option><?php endforeach; ?>
          </select>
          <select name="model_id" data-finder-model aria-label="Model" required disabled><option value="">Model</option></select>
          <input type="number" name="year_from" placeholder="From" min="1950" max="<?= date('Y') + 1 ?>" required aria-label="Year from" data-year-from>
          <input type="number" name="year_to" placeholder="To" min="1950" max="<?= date('Y') + 1 ?>" required aria-label="Year to" data-year-to>
          <input type="text" name="notes" maxlength="160" placeholder="Notes, e.g. 1.8L petrol, front axle" class="fit-add__notes">
          <button class="btn btn--dark btn--sm" type="submit">Add vehicle</button>
        </form>
        <p class="muted small">Missing a make or model? <a class="text-link" href="<?= e(url('admin/vehicles.php')) ?>">Add it under Vehicles</a>.</p>
      </section>

      <section class="panel panel--danger">
        <h2 class="h4">Archive or delete</h2>
        <div class="danger-actions">
          <form method="post" action="<?= e($action) ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="op" value="<?= (int) $product['is_active'] ? 'archive' : 'restore' ?>"><input type="hidden" name="id" value="<?= $pid ?>">
            <input type="hidden" name="return" value="admin/product-form.php?id=<?= $pid ?>">
            <button class="btn btn--light btn--sm" type="submit"><?= (int) $product['is_active'] ? 'Archive (hide from shop)' : 'Restore to shop' ?></button>
          </form>
          <form method="post" action="<?= e($action) ?>" data-confirm="Delete this product permanently? This cannot be undone.">
            <?= csrf_field() ?>
            <input type="hidden" name="op" value="delete"><input type="hidden" name="id" value="<?= $pid ?>">
            <button class="btn btn--danger btn--sm" type="submit" <?= $hasOrders ? 'disabled title="Has past orders, archive instead"' : '' ?>>Delete permanently</button>
          </form>
        </div>
        <?php if ($hasOrders): ?><p class="muted small">This product is in past orders, so it can be archived but not deleted.</p><?php endif; ?>
      </section>
    <?php endif; ?>
  </div>
</div>

<?php view('layouts/admin_footer'); ?>
