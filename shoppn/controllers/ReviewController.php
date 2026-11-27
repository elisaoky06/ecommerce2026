<?php
require_once __DIR__ . '/../classes/ReviewClass.php';

class ReviewController {
    private $review;
    public function __construct() { $this->review = new ReviewClass(); }

    // Returns ['success' => bool, 'message' => string]
    public function addReview($product_id, $customer_id, $order_id, $rating, $comment) {
        if ($rating < 1 || $rating > 5) {
            return ['success' => false, 'message' => 'Choose a rating from 1 to 5.'];
        }
        if (!$this->review->canReview($customer_id, $order_id, $product_id)) {
            return ['success' => false, 'message' => 'You can only rate items from your paid orders.'];
        }
        if (!$this->review->addReview($product_id, $customer_id, $order_id, $rating, $comment)) {
            // The UNIQUE (order_id, product_id) key rejects a second review.
            return ['success' => false, 'message' => 'You have already rated this item for this order.'];
        }
        return ['success' => true, 'message' => 'Thank you for your review.'];
    }

    public function getReviewsForOrder($oid)       { return $this->review->getReviewsForOrder($oid); }
    public function getReviewsForProduct($pid)     { return $this->review->getReviewsForProduct($pid); }
    public function getRatingSummary($pid)         { return $this->review->getRatingSummary($pid); }
    public function getAllReviews($pid = 0)        { return $this->review->getAllReviews($pid); }
    public function getProductRatingStats()        { return $this->review->getProductRatingStats(); }
    public function deleteReview($rid)             { return $this->review->deleteReview($rid); }
}
