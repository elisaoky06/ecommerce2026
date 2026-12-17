<?php
/*
 * AI Declaration
 * AI Usage: 30%
 * Reason: I understood the core concepts from the labs. AI was used to
 * help implement them correctly and efficiently.
 */
/**
 * Moves paid orders along without staff clicking anything.
 *
 *  1. Paystack confirms payment  -> order "paid" + "processing" (lined up), invoice email + SMS
 *     (done in PaymentController::confirm, which calls afterPayment()).
 *  2. At the next dispatch time after payment (config 'orders' => dispatch_times / dispatch_days /
 *     prep_minutes), the order becomes "out_for_delivery" (delivery) or "ready_for_pickup" (pickup),
 *     and the customer gets an email + SMS.
 *
 * Step 2 runs from tick(), which core.php calls on normal page visits (at most once a minute),
 * so no cron job is needed. Staff can still change any status by hand; customers are notified
 * the same way.
 */

declare(strict_types=1);

final class OrderAutomation
{
    /** Called once when a Paystack payment is confirmed. */
    public static function afterPayment(int $orderId): void
    {
        try {
            (new OrderNotifier())->notify($orderId, 'paid');
        } catch (Throwable $e) {
            error_log('Order notification failed for order ' . $orderId . ': ' . $e->getMessage());
        }
    }

    /** Called after staff change an order's status or payment by hand. */
    public static function afterStaffUpdate(int $orderId, array $before, string $status, string $payment): void
    {
        try {
            $n = new OrderNotifier();
            if ($payment === 'paid' && $before['payment_status'] !== 'paid') {
                $n->notify($orderId, 'paid');
            }
            if ($status !== $before['status'] && in_array($status, ['out_for_delivery', 'ready_for_pickup'], true)) {
                $n->notify($orderId, $status);
            }
        } catch (Throwable $e) {
            error_log('Order notification failed for order ' . $orderId . ': ' . $e->getMessage());
        }
    }

    /** Runs dispatch at most once a minute (called from core.php on page visits). */
    public static function tick(): void
    {
        if (!config('orders.auto_dispatch', true)) {
            return;
        }
        $stamp = APP_ROOT . '/storage/cache/order-automation.lock';
        if (is_file($stamp) && time() - (int) filemtime($stamp) < 60) {
            return;
        }
        $fh = @fopen($stamp, 'c');
        if (!$fh || !flock($fh, LOCK_EX | LOCK_NB)) {
            return; // another visitor is running it right now
        }
        @touch($stamp);
        try {
            self::dispatchDue();
        } catch (Throwable $e) {
            error_log('Order automation: ' . $e->getMessage());
        } finally {
            flock($fh, LOCK_UN);
            fclose($fh);
        }
    }

    /** Move every paid order whose dispatch time has come. Returns how many were moved. */
    public static function dispatchDue(): int
    {
        $db = Database::connection();
        // Only orders paid online through this automation (their invoice was sent),
        // still "processing", and not dispatched before.
        $rows = $db->query(
            "SELECT o.id, o.fulfilment,
                    (SELECT MAX(p.paid_at) FROM am_payments p WHERE p.order_id = o.id AND p.status = 'success') AS paid_at
               FROM am_orders o
              WHERE o.status = 'processing' AND o.payment_status = 'paid'
                AND EXISTS (SELECT 1 FROM am_order_notifications n WHERE n.order_id = o.id AND n.kind = 'paid')
                AND NOT EXISTS (SELECT 1 FROM am_order_notifications n WHERE n.order_id = o.id AND n.kind IN ('out_for_delivery', 'ready_for_pickup'))"
        )->fetchAll();

        $moved = 0;
        $now = new DateTimeImmutable();
        foreach ($rows as $r) {
            $slot = self::dispatchSlot($r['paid_at'] ?: 'now');
            if (!$slot || $slot > $now) {
                continue;
            }
            $status = $r['fulfilment'] === 'delivery' ? 'out_for_delivery' : 'ready_for_pickup';
            $stmt = $db->prepare("UPDATE am_orders SET status = ? WHERE id = ? AND status = 'processing'");
            $stmt->execute([$status, (int) $r['id']]);
            if ($stmt->rowCount() === 1) {
                (new OrderNotifier())->notify((int) $r['id'], $status);
                $moved++;
            }
        }
        return $moved;
    }

    /**
     * The first dispatch time at least prep_minutes after payment, on a dispatch day.
     * Defaults: 10:00 and 15:00, Monday to Saturday, 60 minutes to prepare.
     */
    public static function dispatchSlot(string $paidAt): ?DateTimeImmutable
    {
        $times = (array) config('orders.dispatch_times', ['10:00', '15:00']);
        sort($times);
        $days = array_map('intval', (array) config('orders.dispatch_days', [1, 2, 3, 4, 5, 6]));
        $ready = (new DateTimeImmutable($paidAt))->modify('+' . (int) config('orders.prep_minutes', 60) . ' minutes');

        for ($d = 0; $d < 14; $d++) {
            $day = $ready->setTime(0, 0)->modify("+{$d} days");
            if (!in_array((int) $day->format('N'), $days, true)) {
                continue;
            }
            foreach ($times as $t) {
                [$h, $m] = array_map('intval', explode(':', (string) $t) + [1 => 0]);
                $slot = $day->setTime($h, $m);
                if ($slot >= $ready) {
                    return $slot;
                }
            }
        }
        return null;
    }

    /** "today at 15:00", "tomorrow at 10:00", "on Monday 8 Dec at 10:00" */
    public static function describeSlot(DateTimeImmutable $slot): string
    {
        $today = new DateTimeImmutable('today');
        $diff = (int) $today->diff($slot->setTime(0, 0))->format('%r%a');
        $time = $slot->format('H:i');
        return match ($diff) {
            0 => "today at {$time}",
            1 => "tomorrow at {$time}",
            default => 'on ' . $slot->format('l j M') . " at {$time}",
        };
    }
}
