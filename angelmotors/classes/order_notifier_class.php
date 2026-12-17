<?php
/*
 * AI Declaration
 * AI Usage: 30%
 * Reason: I understood the core concepts from the labs. AI was used to
 * help implement them correctly and efficiently.
 */

/**
 * Automatic customer messages for orders:
 *   paid              -> email with the invoice + SMS "payment received"
 *   out_for_delivery  -> email + SMS "on its way"
 *   ready_for_pickup  -> email + SMS "ready to collect"
 *
 * Each message is recorded in order_notifications, so it is sent only once
 * even if Paystack's webhook and the customer's return page both confirm
 * the same payment, or staff change the status again later.
 */

declare(strict_types=1);

final class OrderNotifier extends Model
{
    public const KINDS = ['paid', 'out_for_delivery', 'ready_for_pickup'];

    /** Send every message for this order and event that hasn't been sent yet. */
    public function notify(int $orderId, string $kind): void
    {
        if (!in_array($kind, self::KINDS, true)) {
            return;
        }
        $orders = new Order();
        $order = $orders->find($orderId);
        if (!$order) {
            return;
        }
        $items = $orders->items($orderId);

        if ($order['contact_email'] !== '' && $this->claim($orderId, $kind, 'email', $order['contact_email'])) {
            [$subject, $html, $text] = $this->email($kind, $order, $items, $orders->payments($orderId));
            $this->markSent($orderId, $kind, 'email', Mailer::send($order['contact_email'], $subject, $html, $text));
        }
        if ($order['contact_phone'] !== '' && $this->claim($orderId, $kind, 'sms', $order['contact_phone'])) {
            $this->markSent($orderId, $kind, 'sms', Sms::send($order['contact_phone'], $this->sms($kind, $order)));
        }
    }

    /** Messages already recorded for an order (admin order page). */
    public function forOrder(int $orderId): array
    {
        return $this->fetchAll('SELECT * FROM am_order_notifications WHERE order_id = ? ORDER BY created_at, id', [$orderId]);
    }

    public function hasSent(int $orderId, string $kind): bool
    {
        return (bool) $this->fetchOne('SELECT 1 FROM am_order_notifications WHERE order_id = ? AND kind = ? LIMIT 1', [$orderId, $kind]);
    }

    // ------------------------------------------------------------------

    /** Reserve the message; false if it was already sent (or is being sent) once. */
    private function claim(int $orderId, string $kind, string $channel, string $recipient): bool
    {
        return $this->run(
            'INSERT IGNORE INTO am_order_notifications (order_id, kind, channel, recipient) VALUES (?, ?, ?, ?)',
            [$orderId, $kind, $channel, substr($recipient, 0, 190)]
        )->rowCount() === 1;
    }

    private function markSent(int $orderId, string $kind, string $channel, bool $ok): void
    {
        $this->run('UPDATE am_order_notifications SET sent = ? WHERE order_id = ? AND kind = ? AND channel = ?', [$ok ? 1 : 0, $orderId, $kind, $channel]);
    }

    private function sms(string $kind, array $o): string
    {
        $app = (string) config('app.name', 'AngelMotors');
        $num = $o['order_number'];
        $phone = (string) config('business.phone', '');
        return match ($kind) {
            'paid' => "{$app}: Payment of " . money($o['total']) . " received for order {$num}. Your invoice has been emailed to you. We'll text you when your order is "
                . ($o['fulfilment'] === 'delivery' ? 'on its way.' : 'ready for pickup.'),
            'out_for_delivery' => "{$app}: Your order {$num} is out for delivery today. Our rider will call you before arriving. Questions? {$phone}",
            'ready_for_pickup' => "{$app}: Your order {$num} is ready for pickup at " . config('business.address', 'our shop') . ". Mon-Sat 8:00-17:00. Bring your order number.",
        };
    }

    /** @return array{0: string, 1: string, 2: string} subject, html, text */
    private function email(string $kind, array $o, array $items, array $payments): array
    {
        $app = (string) config('app.name', 'AngelMotors');
        $e = fn ($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
        $name = trim(explode(' ', (string) $o['contact_name'])[0] ?? '') ?: 'there';
        $link = absolute_url('views/order.php?n=' . rawurlencode($o['order_number']));
        $isDelivery = $o['fulfilment'] === 'delivery';
        $address = implode(', ', array_filter([$o['delivery_address'], $o['delivery_city'], $o['delivery_region']]));

        if ($kind === 'paid') {
            $paid = null;
            foreach ($payments as $p) {
                if ($p['status'] === 'success') { $paid = $p; break; }
            }
            $slot = OrderAutomation::dispatchSlot($paid['paid_at'] ?? date('Y-m-d H:i:s'));
            $when = $slot ? OrderAutomation::describeSlot($slot) : null;
            $subject = "Invoice for order {$o['order_number']} (paid)";
            $intro = "Thank you for your payment. Here is your invoice. "
                . ($isDelivery
                    ? 'Your order is now lined up for delivery' . ($when ? " and leaves our shop {$when}" : '') . '. We\'ll email and text you when it\'s on the way.'
                    : 'Your order is being prepared' . ($when ? " and will be ready for pickup {$when}" : '') . '. We\'ll email and text you when it\'s ready.');

            $rows = '';
            $textRows = '';
            foreach ($items as $i) {
                $rows .= '<tr><td style="padding:8px 0;border-bottom:1px solid #eee">' . $e($i['product_name']) . '<br><span style="color:#6B7079;font-size:12px">' . $e($i['sku']) . '</span></td>'
                    . '<td style="padding:8px 0;border-bottom:1px solid #eee;text-align:center">' . (int) $i['quantity'] . '</td>'
                    . '<td style="padding:8px 0;border-bottom:1px solid #eee;text-align:right">' . $e(money($i['unit_price'])) . '</td>'
                    . '<td style="padding:8px 0;border-bottom:1px solid #eee;text-align:right">' . $e(money($i['line_total'])) . '</td></tr>';
                $textRows .= "- {$i['product_name']} x {$i['quantity']}: " . money($i['line_total']) . "\n";
            }
            $delivery = (float) $o['delivery_fee'] > 0 ? money($o['delivery_fee']) : 'Free';
            $paidLine = $paid
                ? 'Paid ' . format_date($paid['paid_at'], 'j M Y, H:i') . ' via Paystack' . ($paid['channel'] ? ' (' . ($paid['channel'] === 'mobile_money' ? 'Mobile Money' : ucfirst((string) $paid['channel'])) . ')' : '') . ' · Ref ' . $paid['reference']
                : 'Paid';

            $body = '<table role="presentation" width="100%" style="font-size:14px;margin:0 0 18px"><tr>'
                . '<td style="vertical-align:top"><strong>Invoice no.</strong> ' . $e($o['order_number']) . '<br><strong>Order date</strong> ' . $e(format_date($o['created_at'])) . '</td>'
                . '<td style="vertical-align:top;text-align:right"><strong>Billed to</strong><br>' . $e($o['contact_name']) . '<br>' . $e($o['contact_phone']) . '<br>' . $e($o['contact_email']) . '</td></tr></table>'
                . '<table role="presentation" width="100%" style="font-size:14px;border-collapse:collapse"><tr style="color:#6B7079;font-size:12px;text-transform:uppercase;letter-spacing:.04em">'
                . '<th align="left" style="padding:0 0 6px;border-bottom:2px solid #111">Item</th><th style="padding:0 0 6px;border-bottom:2px solid #111">Qty</th><th align="right" style="padding:0 0 6px;border-bottom:2px solid #111">Price</th><th align="right" style="padding:0 0 6px;border-bottom:2px solid #111">Total</th></tr>'
                . $rows
                . '<tr><td colspan="3" style="padding:10px 0 2px;text-align:right">Subtotal</td><td style="padding:10px 0 2px;text-align:right">' . $e(money($o['subtotal'])) . '</td></tr>'
                . '<tr><td colspan="3" style="padding:2px 0;text-align:right">' . ($isDelivery ? 'Delivery' : 'Pickup') . '</td><td style="padding:2px 0;text-align:right">' . $e($isDelivery ? $delivery : 'Free') . '</td></tr>'
                . '<tr><td colspan="3" style="padding:8px 0;text-align:right;font-weight:bold;font-size:16px">Total paid</td><td style="padding:8px 0;text-align:right;font-weight:bold;font-size:16px">' . $e(money($o['total'])) . '</td></tr></table>'
                . '<p style="margin:12px 0 0;padding:10px 12px;background:#EAF7EE;color:#1E6B34;font-size:13px"><strong>PAID</strong> · ' . $e($paidLine) . '</p>'
                . '<p style="margin:16px 0 0;font-size:13px;color:#6B7079">' . ($isDelivery ? 'Deliver to: ' . $e($address ?: 'your map pin') . ($o['delivery_landmark'] ? ' (' . $e($o['delivery_landmark']) . ')' : '') : 'Pickup at: ' . $e(config('business.address', ''))) . '</p>';
            $text = "Hi {$name},\n\n{$intro}\n\nInvoice {$o['order_number']}\n{$textRows}Subtotal: " . money($o['subtotal']) . "\n"
                . ($isDelivery ? "Delivery: {$delivery}\n" : '') . 'Total paid: ' . money($o['total']) . "\n{$paidLine}\n\nView your order: {$link}\n";
        } elseif ($kind === 'out_for_delivery') {
            $subject = "Your order {$o['order_number']} is on its way";
            $intro = 'Good news: your order has left our shop and is out for delivery today. Our rider will call you on ' . $o['contact_phone'] . ' before arriving.';
            $body = '<p style="margin:0;font-size:14px;color:#6B7079">Delivering to: ' . $e($address ?: 'your map pin') . ($o['delivery_landmark'] ? ' (' . $e($o['delivery_landmark']) . ')' : '') . '</p>';
            $text = "Hi {$name},\n\n{$intro}\n\nDelivering to: " . ($address ?: 'your map pin') . "\n\nTrack your order: {$link}\n";
        } else {
            $subject = "Your order {$o['order_number']} is ready for pickup";
            $intro = 'Your order is packed and ready to collect. Please bring your order number (' . $o['order_number'] . ').';
            $body = '<p style="margin:0;font-size:14px;color:#6B7079">Pickup at: ' . $e(config('business.address', '')) . '<br>Mon–Sat 8:00–17:00</p>';
            $text = "Hi {$name},\n\n{$intro}\n\nPickup at: " . config('business.address', '') . "\nMon-Sat 8:00-17:00\n\nView your order: {$link}\n";
        }

        $contact = implode(' · ', array_filter([config('business.phone'), config('business.email'), config('business.address')]));
        $html = '<!doctype html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width"></head><body style="margin:0;background:#F4F5F7;font-family:Arial,Helvetica,sans-serif;color:#111">'
            . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr><td align="center" style="padding:28px 12px">'
            . '<table role="presentation" width="600" cellpadding="0" cellspacing="0" style="max-width:600px;width:100%;background:#fff">'
            . '<tr><td style="padding:22px 28px;background:#111;color:#fff;font-size:20px;letter-spacing:.04em">' . $e(strtolower($app)) . '</td></tr>'
            . '<tr><td style="padding:28px">'
            . '<p style="margin:0 0 6px;font-size:13px;color:#E31E24;text-transform:uppercase;letter-spacing:.08em">' . $e($kind === 'paid' ? 'Invoice' : 'Order update') . '</p>'
            . '<h1 style="margin:0 0 14px;font-size:22px">' . $e($subject) . '</h1>'
            . '<p style="margin:0 0 20px;font-size:15px;line-height:1.6">Hi ' . $e($name) . ', ' . $e(lcfirst($intro)) . '</p>'
            . $body
            . '<p style="margin:24px 0 0"><a href="' . $e($link) . '" style="display:inline-block;background:#E31E24;color:#fff;text-decoration:none;font-weight:bold;padding:13px 24px">View your order</a></p>'
            . '</td></tr><tr><td style="padding:18px 28px;background:#FAFAFA;font-size:12px;color:#6B7079">' . $e($app) . ' · ' . $e($contact) . '</td></tr>'
            . '</table></td></tr></table></body></html>';

        return [$subject, $html, $text];
    }
}
