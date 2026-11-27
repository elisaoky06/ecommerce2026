<?php
require_once __DIR__ . '/../classes/StockClass.php';
require_once __DIR__ . '/../functions/mail_functions.php';

class StockController
{
    // "Running low" warning when this many units (or fewer) are left above the threshold.
    const LOW_STOCK_MARGIN = 5;

    private $stock;
    public function __construct() { $this->stock = new StockClass(); }

    public static function isOutOfStock($qty, $threshold) { return (int)$qty <= (int)$threshold; }
    public static function available($qty, $threshold)    { return max(0, (int)$qty - (int)$threshold); }

    // 'out', 'low' or 'in'
    public static function status($qty, $threshold)
    {
        $left = (int)$qty - (int)$threshold;
        if ($left <= 0) return 'out';
        if ($left <= self::LOW_STOCK_MARGIN) return 'low';
        return 'in';
    }

    public function getStockList()               { return $this->stock->getStockList(); }
    public function getStock($pid)               { return $this->stock->getStock($pid); }
    public function getAvailable($pid)           { return $this->stock->getAvailable($pid); }
    public function getCartStockProblems($ip)    { return $this->stock->getCartStockProblems($ip); }
    public function hasPendingAlert($pid, $email){ return $this->stock->hasPendingAlert($pid, $email); }
    public function getPendingAlerts($pid)       { return $this->stock->getPendingAlerts($pid); }

    public function addAlert($pid, $email, $cid = null)
    {
        if ($pid < 1 || !filter_var($email, FILTER_VALIDATE_EMAIL)) return false;
        return $this->stock->addAlert($pid, strtolower(trim($email)), $cid);
    }

    // Saves stock level and threshold.
    // Returns ['ok' => bool, 'back_in_stock' => bool, 'waiting' => int].
    public function updateStock($pid, $qty, $threshold)
    {
        $qty       = max(0, (int)$qty);
        $threshold = max(0, (int)$threshold);

        $before = $this->stock->getStock($pid);
        if (!$before || !$this->stock->setStock($pid, $qty, $threshold)) {
            return ['ok' => false, 'back_in_stock' => false, 'waiting' => 0];
        }

        $inStockNow = !self::isOutOfStock($qty, $threshold);
        $waiting    = $inStockNow ? count($this->stock->getPendingAlerts($pid)) : 0;

        return [
            'ok'            => true,
            'back_in_stock' => $inStockNow && self::isOutOfStock($before['product_qty'], $before['stock_threshold']),
            'waiting'       => $waiting,
        ];
    }

    // Emails everyone waiting for this product, if it is in stock. Returns the number sent.
    public function notifyRestock($pid)
    {
        $p = $this->stock->getStock($pid);
        if (!$p || self::isOutOfStock($p['product_qty'], $p['stock_threshold'])) return 0;

        $sent = 0;
        foreach ($this->stock->getPendingAlerts($pid) as $a) {
            try {
                if (send_back_in_stock_email($a['email'], $a['customer_name'] ?? '', $p)) {
                    $this->stock->markAlertNotified($a['alert_id']);
                    $sent++;
                }
            } catch (Throwable $e) {
                shoppn_log("notifyRestock($pid, {$a['email']}): " . $e->getMessage());
            }
        }
        return $sent;
    }

    // After a sale: email admins about items that just became "running low" or "out of stock".
    // $rows = CartController::getOrderById($order_id). Returns the number of items reported.
    public function alertLowStockAfterOrder(array $rows)
    {
        $items = [];
        foreach ($rows as $r) {
            $p = $this->stock->getStock((int)$r['product_id']);
            if (!$p) continue;
            $after  = self::status($p['product_qty'], $p['stock_threshold']);
            $before = self::status((int)$p['product_qty'] + (int)$r['qty'], $p['stock_threshold']);
            // Only report when this sale moved the item into a worse state, so admins aren't emailed on every sale.
            if ($after !== 'in' && $after !== $before) {
                $items[] = $p + ['status' => $after];
            }
        }
        if (!$items) return 0;

        foreach ($this->stock->getAdmins() as $a) {
            try {
                send_low_stock_email($a['customer_email'], $a['customer_name'], $items);
            } catch (Throwable $e) {
                shoppn_log('alertLowStockAfterOrder: ' . $e->getMessage());
            }
        }
        return count($items);
    }

    public function getRevenueSummary($from = null, $to = null)          { return $this->stock->getRevenueSummary($from, $to); }
    public function getMonthlyRevenue($from = null, $to = null)          { return $this->stock->getMonthlyRevenue($from, $to); }
    public function getRevenueByProduct($from = null, $to = null, $n = 10){ return $this->stock->getRevenueByProduct($from, $to, $n); }
    public function getInventoryValue()                                  { return $this->stock->getInventoryValue(); }
}
