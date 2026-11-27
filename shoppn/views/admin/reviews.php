<?php
require_once __DIR__ . "/../../core/core.php";
require_admin();
require_once __DIR__ . "/../../controllers/ReviewController.php";
require_once __DIR__ . "/../../controllers/ProductController.php";

$controller = new ReviewController();
$productId  = (int)($_GET['product_id'] ?? 0);
$reviews    = $controller->getAllReviews($productId);
$stats      = $controller->getProductRatingStats();
$products   = (new ProductController())->getAllProducts();

if ($productId > 0) {
    $stats = array_values(array_filter($stats, function ($s) use ($productId) { return (int)$s['product_id'] === $productId; }));
}

function stars($n) { $n = (int)round($n); return str_repeat('★', $n) . str_repeat('☆', 5 - $n); }
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="stylesheet" href="../../css/style.css">
    <title>Reviews</title>
    <style>
    .stars { color: #b89b6a; letter-spacing: 2px; white-space: nowrap; }
    .rv-filter { display: flex; gap: 16px; align-items: flex-end; margin-bottom: 40px; }
    .rv-filter select { min-width: 260px; }
    .rv-comment { max-width: 420px; white-space: pre-line; }
    .admin-main h3 { margin-top: 48px; }
    </style>
</head>
<body>
<div class="admin-wrap">
<?php include __DIR__ . '/../layout/sidebar.php'; ?>
<main class="admin-main">

    <h2>Reviews</h2>

    <?php if (!empty($_SESSION['success'])): ?>
        <p style="color:green;"><?= htmlspecialchars($_SESSION['success']); ?></p>
        <?php unset($_SESSION['success']); ?>
    <?php endif; ?>

    <?php if (!empty($_SESSION['error'])): ?>
        <p style="color:red;"><?= htmlspecialchars($_SESSION['error']); ?></p>
        <?php unset($_SESSION['error']); ?>
    <?php endif; ?>

    <form method="GET" class="rv-filter">
        <select name="product_id">
            <option value="0">All products</option>
            <?php foreach ($products as $p): ?>
                <option value="<?= (int)$p['product_id']; ?>" <?= $productId === (int)$p['product_id'] ? 'selected' : ''; ?>>
                    <?= htmlspecialchars($p['product_title']); ?>
                </option>
            <?php endforeach; ?>
        </select>
        <button type="submit">Filter</button>
        <?php if ($productId > 0): ?><a href="reviews.php"><button type="button">Clear</button></a><?php endif; ?>
    </form>

    <h3>Ratings by product</h3>
    <?php if (!$stats): ?>
        <p>No ratings yet.</p>
    <?php else: ?>
        <table border="1" cellpadding="6">
            <tr><th>Product</th><th>Average</th><th>Reviews</th></tr>
            <?php foreach ($stats as $s): ?>
                <tr>
                    <td><a href="reviews.php?product_id=<?= (int)$s['product_id']; ?>" style="color:inherit;"><?= htmlspecialchars($s['product_title']); ?></a></td>
                    <td><span class="stars"><?= stars($s['avg_rating']); ?></span> <?= number_format($s['avg_rating'], 1); ?></td>
                    <td><?= (int)$s['review_count']; ?></td>
                </tr>
            <?php endforeach; ?>
        </table>
    <?php endif; ?>

    <h3>All reviews</h3>
    <?php if (!$reviews): ?>
        <p>No reviews<?= $productId > 0 ? ' for this product' : ''; ?>.</p>
    <?php else: ?>
        <table border="1" cellpadding="6">
            <tr><th>Product</th><th>Customer</th><th>Rating</th><th>Comment</th><th>Date</th><th></th></tr>
            <?php foreach ($reviews as $r): ?>
                <tr>
                    <td><?= htmlspecialchars($r['product_title']); ?></td>
                    <td><?= htmlspecialchars($r['customer_name']); ?><br><small><?= htmlspecialchars($r['customer_email']); ?></small></td>
                    <td><span class="stars"><?= stars($r['rating']); ?></span></td>
                    <td class="rv-comment"><?= htmlspecialchars($r['comment'] ?? ''); ?></td>
                    <td><?= htmlspecialchars(date('j M Y, H:i', strtotime($r['created_at']))); ?></td>
                    <td>
                        <button type="button"
                            onclick="askDelete(<?= (int)$r['review_id']; ?>, <?= htmlspecialchars(json_encode($r['customer_name'] . ' on ' . $r['product_title']), ENT_QUOTES); ?>)">Delete</button>
                    </td>
                </tr>
            <?php endforeach; ?>
        </table>
    <?php endif; ?>

    <dialog id="deleteBox">
        <form method="POST" action="../../actions/delete_review_action.php">
            <p id="deleteMsg"></p>
            <input type="hidden" name="review_id" id="deleteId">
            <input type="hidden" name="filter_product" value="<?= $productId; ?>">
            <button type="submit">Yes, delete</button>
            <button type="button" onclick="document.getElementById('deleteBox').close()">No</button>
        </form>
    </dialog>

</main>
</div>

    <script>
    function askDelete(id, name) {
        document.getElementById('deleteId').value = id;
        document.getElementById('deleteMsg').textContent = 'Delete the review by ' + name + '?';
        document.getElementById('deleteBox').showModal();
    }
    </script>

</body>
</html>
