<?php
require_once __DIR__ . '/../classes/CartClass.php';
require_once __DIR__ . '/../functions/mail_functions.php';
require_once __DIR__ . '/StockController.php';

class CartController {
    // Stored lowercase in orders.order_status; shown with ucfirst().
    const ORDER_STATUSES = ['pending', 'paid', 'processing', 'shipped', 'delivered'];
    // Every status after payment counts as "paid" (for invoices and reviews).
    const PAID_STATUSES  = ['paid', 'processing', 'shipped', 'delivered'];

    public static function isPaidStatus($status) { return in_array(strtolower((string)$status), self::PAID_STATUSES, true); }

    private $cart;
    public function __construct() { $this->cart = new CartClass(); }

    public function isInCart($pid, $ip)                  { return $this->cart->isInCart($pid, $ip); }
    public function addToCart($pid, $qty, $ip, $cid = null, $size = null) {
        return $this->cart->addToCart($pid, $qty, $ip, $cid, $size);
    }
    public function getCartItems($ip)                    { return $this->cart->getCartItems($ip); }
    public function getCartCount($ip)                    { return $this->cart->getCartCount($ip); }
    public function getCartTotal($ip)                    { return $this->cart->getCartTotal($ip); }
    public function removeFromCart($pid, $ip)            { return $this->cart->removeFromCart($pid, $ip); }
    public function updateQty($pid, $qty, $ip)           { return $this->cart->updateQty($pid, $qty, $ip); }

    public function processPayment($cid, $ip, $ref, $amount, $delivery = []) { return $this->cart->processPayment($cid, $ip, $ref, $amount, $delivery); }
    public function getOrderById($oid)                   { return $this->cart->getOrderById($oid); }
    public function getOrderIdByReference($ref)          { return $this->cart->getOrderIdByReference($ref); }
    public function getOrdersByCustomer($cid)            { return $this->cart->getOrdersByCustomer($cid); }
    public function getAllOrders()                       { return $this->cart->getAllOrders(); }

    public function updateOrderStatus($oid, $status) {
        $status = strtolower(trim((string)$status));
        if ($oid < 1 || !in_array($status, self::ORDER_STATUSES, true)) return false;
        return $this->cart->updateOrderStatus($oid, $status);
    }

    // Shared by actions/process_payment_action.php (browser callback) and
    // actions/paystack_webhook.php. Call it only after Paystack has confirmed
    // the charge succeeded. $amount_pesewas is Paystack's data.amount.
    //
    // Returns ['order_id' => int, 'created' => bool], or false if no order could be made.
    // Safe to call twice for the same reference: the second call returns the existing order.
    public function completePaidOrder($customer_id, $ip, $reference, $amount_pesewas, $currency, $delivery = []) {
        $existing = $this->cart->getOrderIdByReference($reference);
        if ($existing) return ['order_id' => $existing, 'created' => false];

        if (strtoupper((string)$currency) !== 'GHS') {
            shoppn_log("Payment $reference rejected: currency $currency");
            return false;
        }

        $expected = (int) round($this->cart->getCartTotal($ip) * 100);
        if ($expected <= 0 || (int)$amount_pesewas !== $expected) {
            // The cart may have just been cleared by a parallel request for the same reference.
            $existing = $this->cart->getOrderIdByReference($reference);
            if ($existing) return ['order_id' => $existing, 'created' => false];
            shoppn_log("Payment $reference: amount $amount_pesewas does not match cart total $expected");
            return false;
        }

        $order_id = $this->cart->processPayment($customer_id, $ip, $reference, $expected / 100, $delivery);
        if (!$order_id) {
            $existing = $this->cart->getOrderIdByReference($reference);
            return $existing ? ['order_id' => $existing, 'created' => false] : false;
        }

        // The order is already committed; email failures are logged and ignored.
        $this->sendInvoice($order_id);
        $this->sendReviewRequest($order_id);
        $this->sendLowStockAlert($order_id);

        return ['order_id' => $order_id, 'created' => true];
    }

    public function sendReviewRequest($order_id) {
        try {
            return send_review_request_email($this->cart->getOrderById($order_id));
        } catch (Throwable $e) {
            shoppn_log("sendReviewRequest($order_id): " . $e->getMessage());
            return false;
        }
    }

    public function sendLowStockAlert($order_id) {
        try {
            return (new StockController())->alertLowStockAfterOrder($this->cart->getOrderById($order_id));
        } catch (Throwable $e) {
            shoppn_log("sendLowStockAlert($order_id): " . $e->getMessage());
            return 0;
        }
    }

    // Emails the customer when their order is marked shipped or delivered.
    public function sendStatusEmail($order_id, $status) {
        try {
            return send_order_status_email($this->cart->getOrderById($order_id), $status);
        } catch (Throwable $e) {
            shoppn_log("sendStatusEmail($order_id, $status): " . $e->getMessage());
            return false;
        }
    }

    public function sendInvoice($order_id) {
        try {
            return send_invoice_email($this->cart->getOrderById($order_id));
        } catch (Throwable $e) {
            shoppn_log("sendInvoice($order_id): " . $e->getMessage());
            return false;
        }
    }
}
