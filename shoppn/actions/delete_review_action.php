<?php
require_once __DIR__ . "/../core/core.php";
require_once __DIR__ . "/../controllers/ReviewController.php";

require_admin();

$back = BASE_URL . "views/admin/reviews.php";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int)($_POST['review_id'] ?? 0);

    if ($id > 0 && (new ReviewController())->deleteReview($id)) {
        $_SESSION['success'] = 'Review deleted.';
    } else {
        $_SESSION['error'] = 'Could not delete review.';
    }

    $filter = (int)($_POST['filter_product'] ?? 0);
    if ($filter > 0) $back .= '?product_id=' . $filter;
}

header("Location: $back");
exit;
