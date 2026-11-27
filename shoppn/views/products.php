<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

require_once __DIR__ . "/../core/core.php";
require_once __DIR__ . "/../controllers/ProductController.php";
require_once __DIR__ . "/../controllers/CartController.php";
require_once __DIR__ . "/../controllers/ReviewController.php";
require_once __DIR__ . "/../controllers/StockController.php";

$controller = new ProductController();
$cartCtl    = new CartController();
$cartIp     = get_ip();
$cartCount  = $cartCtl->getCartCount($cartIp);
$cartTotal  = $cartCtl->getCartTotal($cartIp);

$proId   = (int)($_GET['pro_id'] ?? 0);
$catId   = (int)($_GET['cat'] ?? 0);
$brandId = (int)($_GET['brand'] ?? 0);
$q       = mb_substr(trim(strip_tags($_GET['q'] ?? '')), 0, 100);

$product = null;
if ($proId > 0) {
    $product = $controller->getProductById($proId);
    if (!$product) { header("Location: products.php"); exit; }
    $reviewCtl     = new ReviewController();
    $ratingSummary = $reviewCtl->getRatingSummary($proId);
    $reviews       = $reviewCtl->getReviewsForProduct($proId);
}

// Star string for a 0-5 rating, e.g. 3.6 => ★★★★☆
function stars($n) { $n = (int)round($n); return str_repeat('★', $n) . str_repeat('☆', 5 - $n); }

// Size options by category name (empty array = no size needed)
function sizes_for($catName) {
    $cat = strtolower($catName);
    if (preg_match('/shoe|sneaker|sandal|heel|boot|slipper|footwear/', $cat)) {
        return ['36','37','38','39','40','41','42','43','44','45'];
    }
    if (preg_match('/cloth|dress|shirt|top|trouser|pant|jacket|skirt|wear|apparel/', $cat)) {
        return ['XS','S','M','L','XL','XXL'];
    }
    return [];
}
$sizes = $product ? sizes_for($product['cat_name']) : [];

// Stock for the single product page
$stockStatus = $available = null;
$alertEmail  = '';
$alertSet    = false;
if ($product) {
    $stockStatus = StockController::status($product['product_qty'] ?? 0, $product['stock_threshold'] ?? 0);
    $available   = StockController::available($product['product_qty'] ?? 0, $product['stock_threshold'] ?? 0);
    $alertEmail  = $_SESSION['customer_email'] ?? ($_SESSION['stock_alert_email'] ?? '');
    $alertSet    = $stockStatus === 'out' && $alertEmail !== ''
                   && (new StockController())->hasPendingAlert($proId, strtolower($alertEmail));
}

$categories = $controller->getAllCategories();
$brands     = $controller->getAllBrands();
$products   = $product ? [] : $controller->getFilteredProducts($catId, $brandId, $q);
$filtered   = ($catId > 0 || $brandId > 0 || $q !== '');
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="stylesheet" href="../css/style.css">
    <title><?= $product ? htmlspecialchars($product['product_title']) . ' | SHOPPN' : 'Shop | SHOPPN'; ?></title>
    <style>
    .shop-top { display: grid; grid-template-columns: 1fr auto 1fr; align-items: center; margin-bottom: 56px; padding-bottom: 20px; border-bottom: 1px solid #d8d3c8; font-size: 12px; letter-spacing: 0.18em; text-transform: uppercase; }
    .shop-top a { color: #0a0a0a; text-decoration: none; }
    .shop-top a:hover { color: #b89b6a; }
    .shop-top .top-logo { font-family: 'Cormorant Garamond', serif; font-size: 28px; letter-spacing: -0.02em; text-transform: none; }
    .shop-top .shop-right { justify-self: end; display: flex; gap: 28px; }
    .cart-link { display: inline-flex; align-items: center; gap: 8px; }
    .cart-link svg { width: 22px; height: 22px; }
    .shop-top .shop-right { align-items: center; }
    .acct { position: relative; }
    .acct summary { list-style: none; display: flex; cursor: pointer; color: #0a0a0a; }
    .acct summary::-webkit-details-marker { display: none; }
    .acct summary svg { width: 22px; height: 22px; }
    .acct summary:hover, .acct[open] summary { color: #b89b6a; }
    .acct-menu { position: absolute; right: 0; top: calc(100% + 14px); z-index: 20; min-width: 200px; display: flex; flex-direction: column; padding: 8px 0; background: #fff; border: 1px solid #d8d3c8; box-shadow: 0 8px 24px rgba(0,0,0,0.08); }
    .acct-menu a, .acct-name { padding: 12px 20px; white-space: nowrap; }
    .acct-name { font-size: 11px; color: #6f6a60; border-bottom: 1px solid #d8d3c8; margin-bottom: 4px; }
    .acct-menu a:hover { background: #f0ede6; color: #0a0a0a; }

    .cart-msg { margin: -32px 0 32px; padding: 14px 18px; background: #0a0a0a; color: #fff; font-size: 13px; letter-spacing: 0.04em; }
    .cart-msg a { color: #b89b6a; }

    .filter-bar { display: flex; flex-wrap: wrap; align-items: flex-end; gap: 24px 40px; margin: 0 0 24px; }
    .filter-bar > div { min-width: 220px; }
    .filter-bar .search-field { flex: 1; min-width: 260px; }
    .filter-bar select, .filter-bar input[type="text"] { width: 100%; }
    .filter-clear { font-size: 12px; letter-spacing: 0.18em; text-transform: uppercase; color: #0a0a0a; padding-bottom: 14px; }
    .result-note { margin: 0 0 40px; font-size: 13px; letter-spacing: 0.04em; color: #6f6a60; }

    .product-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(260px, 1fr)); gap: 56px 32px; }
    .product-card { display: block; color: inherit; text-decoration: none; }
    .product-card img { display: block; width: 100%; aspect-ratio: 3 / 4; object-fit: cover; background: #fff; margin-bottom: 16px; transition: opacity 0.2s; }
    .product-card:hover img { opacity: 0.88; }
    .product-card a { color: inherit; text-decoration: none; }
    .pc-media { position: relative; overflow: hidden; margin-bottom: 16px; }
    .pc-media img { margin-bottom: 0; }
    .quick-add-form { margin: 0; }
    .quick-add { position: absolute; left: 12px; right: 12px; bottom: 12px; display: block; box-sizing: border-box; margin: 0; padding: 14px; background: #0a0a0a; color: #fff !important; border: 0; font: 500 12px 'DM Sans', sans-serif; letter-spacing: 0.2em; text-transform: uppercase; text-align: center; cursor: pointer; opacity: 0; transform: translateY(8px); transition: opacity 0.2s, transform 0.2s; }
    .quick-add:hover { background: #b89b6a; color: #fff; }
    .product-card:hover .quick-add, .quick-add:focus { opacity: 1; transform: none; }
    @media (hover: none) { .quick-add { opacity: 1; transform: none; } }
    .product-card p { margin: 0; }
    .pc-brand { font-size: 11px; letter-spacing: 0.18em; text-transform: uppercase; color: #6f6a60; }
    .pc-title { font-family: 'Cormorant Garamond', serif; font-size: 26px; line-height: 1.2; margin: 4px 0 !important; }
    .pc-price { font-size: 14px; }

    .sp { display: grid; grid-template-columns: 1fr 1fr; gap: 6vw; align-items: start; }
    .sp-image img { display: block; width: 100%; background: #fff; }
    .sp-info { padding-top: 40px; }
    .sp-crumb { margin: 0 0 24px; font-size: 12px; letter-spacing: 0.18em; text-transform: uppercase; color: #6f6a60; }
    .sp-crumb a { color: inherit; text-decoration: none; border-bottom: 1px solid currentColor; }
    .sp-title { margin: 0 0 8px; font-size: clamp(36px, 4vw, 56px); }
    .sp-bar { margin: 32px 0; padding: 22px 24px; background: #0a0a0a; color: #fff; font-size: 18px; letter-spacing: 0.05em; }
    .sp-desc h4 { margin: 0 0 16px; padding-top: 20px; border-top: 1px solid #d8d3c8; font-size: 12px; font-weight: 500; letter-spacing: 0.2em; text-transform: uppercase; }
    .sp-desc p { margin: 0; line-height: 1.8; white-space: pre-line; }

    .sp-buy { margin: 0 0 40px; }
    .sp-buy label { display: block; margin-bottom: 10px; font-size: 12px; letter-spacing: 0.2em; text-transform: uppercase; }
    .size-options { display: flex; flex-wrap: wrap; gap: 10px; margin-bottom: 24px; }
    .size-options input { position: absolute; opacity: 0; }
    .size-options label { display: inline-block; margin: 0; padding: 10px 16px; border: 1px solid #0a0a0a; font-size: 13px; letter-spacing: 0.08em; cursor: pointer; }
    .size-options input:checked + label { background: #0a0a0a; color: #fff; }
    .sp-buy button, .filter-bar button { padding: 16px 32px; background: #0a0a0a; color: #fff; border: 0; font-size: 12px; letter-spacing: 0.2em; text-transform: uppercase; cursor: pointer; }
    .sp-buy .qty-box { display: inline-flex; align-items: center; border: 1px solid #0a0a0a; margin-bottom: 24px; }
    .sp-buy .qty-btn { width: 40px; height: 40px; padding: 0; background: transparent; color: #0a0a0a; font-size: 18px; letter-spacing: 0; }
    .sp-buy .qty-input { width: 48px; height: 40px; border: 0; text-align: center; background: transparent; padding: 0; }
    .stock-note { margin: 0 0 20px; font-size: 12px; letter-spacing: 0.18em; text-transform: uppercase; }
    .stock-note.low { color: #b89b6a; }
    .stock-note.out { color: #a33a2f; }
    .sp-notify { margin: 0 0 40px; }
    .sp-notify p { margin: 0 0 14px; font-size: 14px; line-height: 1.6; }
    .sp-notify .row { display: flex; flex-wrap: wrap; gap: 12px; align-items: flex-end; }
    .sp-notify input[type="email"] { flex: 1; min-width: 220px; }
    .sp-notify button { padding: 16px 32px; background: #0a0a0a; color: #fff; border: 0; font-size: 12px; letter-spacing: 0.2em; text-transform: uppercase; cursor: pointer; }
    .sold-out-tag { position: absolute; top: 12px; left: 12px; padding: 6px 12px; background: #0a0a0a; color: #fff; font-size: 10px; letter-spacing: 0.2em; text-transform: uppercase; }
    .product-card.is-out img { opacity: 0.55; }
    .sp-rating { margin: 0; font-size: 14px; color: #6f6a60; }
    .sp-rating a { color: inherit; }
    .stars { color: #b89b6a; letter-spacing: 2px; font-size: 16px; }
    .sp-reviews { margin-top: 40px; }
    .sp-reviews h4 { margin: 0 0 16px; padding-top: 20px; border-top: 1px solid #d8d3c8; font-size: 12px; font-weight: 500; letter-spacing: 0.2em; text-transform: uppercase; }
    .review { padding: 16px 0; border-bottom: 1px solid #d8d3c8; }
    .review p { margin: 6px 0 0; line-height: 1.7; white-space: pre-line; }
    .review small { font-size: 12px; letter-spacing: 0.08em; color: #6f6a60; }
    @media (max-width: 800px) { .sp { grid-template-columns: 1fr; } }
    </style>
</head>
<body>
<div class="container">

    <div class="shop-top">
        <a href="products.php">Shop</a>
        <a class="top-logo" href="products.php">SHOPPN</a>
        <div class="shop-right">
            <a href="cart.php" class="cart-link" aria-label="Cart">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M6 7h12l-1 13H7L6 7z"/><path d="M9 7V6a3 3 0 0 1 6 0v1"/></svg>
                (<?= (int)$cartCount; ?>) &middot; GH&#8373; <?= number_format($cartTotal, 2); ?>
            </a>
            <?php if (is_logged_in()): ?>
                <details class="acct">
                    <summary aria-label="My account" title="My account">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 3.6-7 8-7s8 3 8 7"/></svg>
                    </summary>
                    <div class="acct-menu">
                        <span class="acct-name"><?= htmlspecialchars($_SESSION['customer_name'] ?? 'My account'); ?></span>
                        <a href="account/my_account.php">My Orders</a>
                        <a href="../logout.php">Logout</a>
                    </div>
                </details>
            <?php endif; ?>
        </div>
    </div>

    <?php if (!empty($_SESSION['cart_msg'])): ?>
        <div class="cart-msg"><?= $_SESSION['cart_msg']; ?></div>
        <?php unset($_SESSION['cart_msg']); ?>
    <?php endif; ?>

<?php if ($product): ?>

    <div class="sp">
        <div class="sp-image">
           <img src="../images/products/<?= htmlspecialchars(basename($product['product_image'])); ?>" alt="<?= htmlspecialchars($product['product_title']); ?>">
        </div>
        <div class="sp-info">
            <p class="sp-crumb">
                <a href="products.php">Shop</a> /
                <a href="products.php?cat=<?= (int)$product['product_cat']; ?>"><?= htmlspecialchars($product['cat_name']); ?></a> /
                <a href="products.php?brand=<?= (int)$product['product_brand']; ?>"><?= htmlspecialchars($product['brand_name']); ?></a>
            </p>
            <h1 class="sp-title"><?= htmlspecialchars($product['product_title']); ?></h1>
            <p class="sp-rating">
                <?php if ($ratingSummary['count'] > 0): ?>
                    <span class="stars"><?= stars($ratingSummary['avg']); ?></span>
                    <?= number_format($ratingSummary['avg'], 1); ?> / 5 &middot;
                    <a href="#reviews"><?= $ratingSummary['count']; ?> review<?= $ratingSummary['count'] === 1 ? '' : 's'; ?></a>
                <?php else: ?>
                    <span class="stars"><?= stars(0); ?></span> No reviews yet
                <?php endif; ?>
            </p>
            <div class="sp-bar">GH&#8373; <?= number_format($product['product_price'], 2); ?></div>

            <?php if ($stockStatus === 'out'): ?>
            <p class="stock-note out">Out of stock</p>
            <div class="sp-notify">
                <?php if ($alertSet): ?>
                    <p>We will email <strong><?= htmlspecialchars($alertEmail); ?></strong> as soon as this item is back in stock.</p>
                <?php else: ?>
                    <form method="post" action="../actions/stock_alert_action.php">
                        <input type="hidden" name="product_id" value="<?= (int)$product['product_id']; ?>">
                        <p>This item is sold out. Leave your email and we will let you know when it is restocked.</p>
                        <div class="row">
                            <input type="email" name="email" required placeholder="Your email" value="<?= htmlspecialchars($alertEmail); ?>">
                            <button type="submit">Notify me</button>
                        </div>
                    </form>
                <?php endif; ?>
            </div>
            <?php else: ?>
            <?php if ($stockStatus === 'low'): ?>
                <p class="stock-note low">Only <?= (int)$available; ?> left</p>
            <?php endif; ?>
            <form class="sp-buy" method="post" action="../actions/add_to_cart_action.php">
                <input type="hidden" name="pro_id" value="<?= (int)$product['product_id']; ?>">
                <?php if ($sizes): ?>
                    <label>Size</label>
                    <div class="size-options">
                        <?php foreach ($sizes as $i => $s): ?>
                            <input type="radio" name="size" id="size-<?= $i; ?>" value="<?= htmlspecialchars($s); ?>" required>
                            <label for="size-<?= $i; ?>"><?= htmlspecialchars($s); ?></label>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
                <label>Quantity</label>
                <div class="qty-box">
                    <button type="button" class="qty-btn" data-step="-1">&minus;</button>
                    <input type="text" class="qty-input" name="qty" value="1" inputmode="numeric" data-max="<?= (int)min(99, $available); ?>">
                    <button type="button" class="qty-btn" data-step="1">+</button>
                </div>
                <br>
                <button type="submit">Add to bag</button>
            </form>
            <?php endif; ?>

            <div class="sp-desc">
                <h4>Description</h4>
                <p><?= htmlspecialchars($product['product_desc']); ?></p>
            </div>

            <div class="sp-reviews" id="reviews">
                <h4>Reviews (<?= $ratingSummary['count']; ?>)</h4>
                <?php if (!$reviews): ?>
                    <p class="sp-rating">Be the first to review this item after you buy it.</p>
                <?php endif; ?>
                <?php foreach ($reviews as $rv): ?>
                    <div class="review">
                        <span class="stars"><?= stars($rv['rating']); ?></span>
                        <small>&nbsp;<?= htmlspecialchars($rv['customer_name']); ?> &middot; <?= htmlspecialchars(date('j M Y', strtotime($rv['created_at']))); ?></small>
                        <?php if ($rv['comment'] !== null && $rv['comment'] !== ''): ?>
                            <p><?= htmlspecialchars($rv['comment']); ?></p>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

<?php else: ?>

    <form class="filter-bar" method="get" action="products.php">
        <div>
            <select name="cat">
                <option value="0">All categories</option>
                <?php foreach ($categories as $c): ?>
                    <option value="<?= (int)$c['cat_id']; ?>" <?= $catId == $c['cat_id'] ? 'selected' : ''; ?>><?= htmlspecialchars($c['cat_name']); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <select name="brand">
                <option value="0">All brands</option>
                <?php foreach ($brands as $b): ?>
                    <option value="<?= (int)$b['brand_id']; ?>" <?= $brandId == $b['brand_id'] ? 'selected' : ''; ?>><?= htmlspecialchars($b['brand_name']); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="search-field">
            <input type="text" name="q" placeholder="Search products" value="<?= htmlspecialchars($q); ?>">
        </div>
        <button type="submit">Filter</button>
        <?php if ($filtered): ?><a class="filter-clear" href="products.php">Clear</a><?php endif; ?>
    </form>

    <?php if ($filtered): ?>
        <p class="result-note"><?= count($products); ?> result(s) found</p>
    <?php endif; ?>

    <div class="product-grid">
        <?php foreach ($products as $p): ?>
            <?php
                $pUrl  = 'products.php?pro_id=' . (int)$p['product_id'];
                $pOut  = StockController::isOutOfStock($p['product_qty'] ?? 0, $p['stock_threshold'] ?? 0);
            ?>
            <div class="product-card<?= $pOut ? ' is-out' : ''; ?>">
                <div class="pc-media">
                    <a href="<?= $pUrl; ?>">
                        <img
                            src="../images/products/<?= htmlspecialchars(basename($p['product_image'])); ?>"
                            alt="<?= htmlspecialchars($p['product_title']); ?>"
                        >
                    </a>
                    <?php if ($pOut): ?>
                        <span class="sold-out-tag">Sold out</span>
                        <a class="quick-add" href="<?= $pUrl; ?>">Notify me</a>
                    <?php elseif (sizes_for($p['cat_name'])): ?>
                        <a class="quick-add" href="<?= $pUrl; ?>">Choose size</a>
                    <?php else: ?>
                        <form class="quick-add-form" method="post" action="../actions/add_to_cart_action.php">
                            <input type="hidden" name="pro_id" value="<?= (int)$p['product_id']; ?>">
                            <input type="hidden" name="qty" value="1">
                            <input type="hidden" name="quick" value="<?= htmlspecialchars($_SERVER['QUERY_STRING'] ?? ''); ?>">
                            <button type="submit" class="quick-add">Add to bag</button>
                        </form>
                    <?php endif; ?>
                </div>
                <a class="pc-text" href="<?= $pUrl; ?>">
                    <p class="pc-brand"><?= htmlspecialchars($p['brand_name']); ?></p>
                    <p class="pc-title"><?= htmlspecialchars($p['product_title']); ?></p>
                    <p class="pc-price">GH&#8373; <?= number_format($p['product_price'], 2); ?></p>
                </a>
            </div>
        <?php endforeach; ?>
    </div>

<?php endif; ?>

</div>

<script>
// Close the account menu when clicking elsewhere or pressing Esc.
document.addEventListener('click', function (e) {
    document.querySelectorAll('details.acct[open]').forEach(function (d) {
        if (!d.contains(e.target)) d.removeAttribute('open');
    });
});
document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') document.querySelectorAll('details.acct[open]').forEach(function (d) { d.removeAttribute('open'); });
});

document.querySelectorAll('.qty-box').forEach(function (box) {
    var input = box.querySelector('.qty-input');
    box.querySelectorAll('.qty-btn').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var v = (parseInt(input.value, 10) || 1) + parseInt(btn.dataset.step, 10);
            input.value = Math.min(parseInt(input.dataset.max, 10) || 99, Math.max(1, v));
        });
    });
});
</script>

</body>
</html>