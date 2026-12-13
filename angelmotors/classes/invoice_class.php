<?php
/**
 * The AngelMotors invoice (white design with the logo). One design for both:
 *   - the email sent when Paystack confirms a payment (OrderNotifier), and
 *   - the invoice page the customer sees after paying (views/invoice.php).
 */

declare(strict_types=1);

final class Invoice
{
    /** The successful payment row for an order, if any. */
    public static function paidPayment(array $payments): ?array
    {
        foreach ($payments as $p) {
            if ($p['status'] === 'success') {
                return $p;
            }
        }
        return null;
    }

    /** "Thank you for your payment..." with the dispatch time. */
    public static function intro(array $o, ?array $paid): string
    {
        $slot = OrderAutomation::dispatchSlot($paid['paid_at'] ?? date('Y-m-d H:i:s'));
        $when = $slot ? OrderAutomation::describeSlot($slot) : null;
        return 'Thank you for your payment. Here is your invoice. '
            . ($o['fulfilment'] === 'delivery'
                ? 'Your order is now lined up for delivery' . ($when ? " and leaves our shop {$when}" : '') . ". We'll email and text you when it's on the way."
                : 'Your order is being prepared' . ($when ? " and will be ready for pickup {$when}" : '') . ". We'll email and text you when it's ready.");
    }

    /** Full invoice HTML for an order (for the web page). */
    public static function forOrder(array $o, bool $web = true): string
    {
        $orders = new Order();
        $paid = self::paidPayment($orders->payments((int) $o['id']));
        $link = absolute_url('views/order.php?n=' . rawurlencode($o['order_number']));
        return self::html($o, $orders->items((int) $o['id']), $paid, self::intro($o, $paid), $link, $web);
    }

    /** Invoice for a paid order, in the shared white layout (see sheet()). */
    public static function html(array $o, array $items, ?array $paid, string $intro, string $link, bool $web = false): string
    {
        $isDelivery = $o['fulfilment'] === 'delivery';
        $channel = match ($paid['channel'] ?? '') {
            'mobile_money' => 'Mobile Money',
            'card' => 'Card',
            'bank', 'bank_transfer' => 'Bank transfer',
            '' => 'Online',
            default => ucfirst(str_replace('_', ' ', (string) $paid['channel'])),
        };
        $rows = [];
        foreach ($items as $i) {
            $rows[] = [
                'name'  => (string) $i['product_name'],
                'sub'   => $i['sku'] ? 'Part no. ' . $i['sku'] : '',
                'price' => money($i['unit_price']),
                'qty'   => (int) $i['quantity'],
                'total' => money($i['line_total'] ?? ((float) $i['unit_price'] * (int) $i['quantity'])),
            ];
        }
        $address = implode(', ', array_filter([$o['delivery_address'] ?? '', $o['delivery_city'] ?? '']));
        $fee = $isDelivery ? ((float) $o['delivery_fee'] > 0 ? money($o['delivery_fee']) : 'Free') : 'Free';

        return self::sheet([
            'title'   => 'Invoice',
            'number'  => (string) $o['order_number'],
            'date'    => format_date($paid['paid_at'] ?? $o['created_at'], 'j/F/Y'),
            'bill_to' => [(string) $o['contact_name'], $isDelivery ? ($address ?: 'Delivery (map pin on file)') : 'Pickup at our Madina shop', (string) $o['contact_phone']],
            'due_label' => 'Total Paid',
            'due'     => money($o['total']),
            'items'   => $rows,
            'totals'  => [['Sub Total', money($o['subtotal'])], [$isDelivery ? 'Delivery' : 'Pickup', $fee]],
            'grand'   => money($o['total']),
            'payment' => ['Payment: Paystack (' . $channel . ')', 'Status: Paid', $paid ? 'Ref: ' . $paid['reference'] : ''],
            'note_head' => $isDelivery ? 'Delivery' : 'Pickup',
            'note'    => $intro,
            'link'    => [$link, 'View your order'],
            'terms'   => 'Unused parts can be returned within ' . (int) config('returns.days', 7) . ' days with this invoice. Warranty as stated on each part.',
        ], $web ? self::webExtras($o) : '', $web ? self::toolbar($o) : '');
    }

    /**
     * The shared white invoice/receipt layout: AngelMotors logo + big title, Bill To / Total,
     * a ruled item table, totals, payment method, contact, signature and terms.
     * Tables + inline styles only, so it looks the same in Gmail, Outlook and phone mail apps,
     * and on the web page (which adds $head styles and a $toolbar above the sheet).
     *
     * @param array{title:string,number:string,date:string,bill_to:list<string>,due_label:string,due:string,
     *              items:list<array{name:string,sub:string,price:string,qty:int,total:string}>,
     *              totals:list<array{0:string,1:string}>,grand:string,payment:list<string>,
     *              note_head:string,note:string,link:array{0:string,1:string},terms:string} $d
     */
    public static function sheet(array $d, string $head = '', string $toolbar = ''): string
    {
        $e = fn ($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
        $f = "font-family:'Lato','Segoe UI',Arial,Helvetica,sans-serif;";
        $ink = 'color:#1A1A1A;';
        $grey = 'color:#6B6B6B;';
        $line = '#1A1A1A';
        $thin = '#D6D6D6';
        $logo = absolute_url('images/email/logo.png');
        $site = parse_url(absolute_url(''), PHP_URL_HOST) ?: '';
        $label = $f . $ink . 'font-size:13px;font-weight:700;';
        $small = $f . $grey . 'font-size:11.5px;line-height:1.6;';

        // Item rows, padded with empty ruled rows like a printed invoice.
        $cell = fn (string $style, string $html, bool $border = true) => '<td style="' . $f . $ink . 'font-size:12.5px;padding:12px 10px;border-bottom:1px solid ' . $thin . ';' . ($border ? 'border-left:1.5px solid ' . $line . ';' : '') . $style . '">' . $html . '</td>';
        $rows = '';
        $items = $d['items'];
        while (count($items) < 4) {
            $items[] = null;
        }
        foreach ($items as $i) {
            $rows .= '<tr>'
                . $cell('padding-left:0;', $i ? '<div style="font-weight:700">' . $e($i['name']) . '</div>' . ($i['sub'] !== '' ? '<div style="' . $grey . 'font-size:11px;margin-top:2px">' . $e($i['sub']) . '</div>' : '') : '&nbsp;<br>&nbsp;', false)
                . $cell('white-space:nowrap;', $i ? $e($i['price']) : '')
                . $cell('text-align:center;', $i ? (string) $i['qty'] : '')
                . $cell('text-align:right;padding-right:0;white-space:nowrap;', $i ? $e($i['total']) : '')
                . '</tr>';
        }
        $totals = '';
        foreach ($d['totals'] as [$k, $v]) {
            $totals .= '<tr><td style="' . $f . $ink . 'font-size:12px;padding:5px 0">' . $e($k) . '</td><td style="' . $f . $ink . 'font-size:12px;padding:5px 0;text-align:right;white-space:nowrap">' . $e($v) . '</td></tr>';
        }
        $pay = implode('<br>', array_map($e, array_filter($d['payment'])));
        $bill = '<div style="' . $f . $ink . 'font-size:15px;font-weight:700;margin:3px 0 2px">' . $e($d['bill_to'][0]) . '</div>'
            . '<div style="' . $small . '">' . implode('<br>', array_map($e, array_filter(array_slice($d['bill_to'], 1)))) . '</div>';

        return '<!doctype html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width">'
            . '<meta name="color-scheme" content="light only"><meta name="supported-color-schemes" content="light">'
            . $head . '</head>'
            . '<body style="margin:0;padding:0;background:#ECECEC">'
            . $toolbar
            . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#ECECEC"><tr><td align="center" class="inv-wrap" style="padding:28px 12px">'
            . '<table role="presentation" class="inv-sheet" width="640" cellpadding="0" cellspacing="0" style="max-width:640px;width:100%;background:#FFFFFF;box-shadow:0 10px 30px rgba(0,0,0,.18)"><tr><td style="padding:44px 40px 36px">'

            // Logo + title
            . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr>'
            . '<td valign="top" style="padding-top:8px"><img src="' . $e($logo) . '" width="230" alt="AngelMotors" style="display:block;width:230px;max-width:100%;height:auto;border:0"></td>'
            . '<td valign="top" align="right" style="width:46%">'
            .   '<table role="presentation" cellpadding="0" cellspacing="0" style="margin-left:auto"><tr><td>'
            .   '<div style="' . $f . $ink . 'font-size:42px;font-weight:700;letter-spacing:.08em;line-height:1">' . $e($d['title']) . '</div>'
            .   '<table role="presentation" cellpadding="0" cellspacing="0" style="margin-top:8px">'
            .   '<tr><td style="' . $label . 'font-size:12px;padding-right:16px">' . $e($d['title']) . '#</td><td style="' . $f . $grey . 'font-size:12px">' . $e($d['number']) . '</td></tr>'
            .   '<tr><td style="' . $label . 'font-size:12px;padding-right:16px">Date:</td><td style="' . $f . $grey . 'font-size:12px">' . $e($d['date']) . '</td></tr>'
            .   '</table></td></tr></table>'
            . '</td></tr></table>'

            // Bill to + total
            . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin-top:40px"><tr>'
            . '<td valign="top"><div style="' . $f . $ink . 'font-size:12.5px">Bill To:</div>' . $bill . '</td>'
            . '<td valign="top" style="width:46%;padding-left:20px"><div style="' . $f . $ink . 'font-size:12.5px">' . $e($d['due_label']) . ':</div>'
            .   '<div style="' . $f . $ink . 'font-size:17px;font-weight:700;margin-top:3px">' . $e($d['due']) . '</div></td>'
            . '</tr></table>'

            // Items
            . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin-top:38px;border-collapse:collapse">'
            . '<tr>'
            .   '<td style="' . $label . 'padding:0 10px 10px 0;border-bottom:2px solid ' . $line . '">ITEM DESCRIPTION</td>'
            .   '<td style="' . $label . 'padding:0 10px 10px;border-bottom:2px solid ' . $line . ';width:17%">PRICE</td>'
            .   '<td style="' . $label . 'padding:0 10px 10px;border-bottom:2px solid ' . $line . ';width:9%;text-align:center">QTY</td>'
            .   '<td style="' . $label . 'padding:0 0 10px 10px;border-bottom:2px solid ' . $line . ';width:19%;text-align:right">TOTAL</td>'
            . '</tr>' . $rows
            . '<tr><td colspan="4" style="border-top:1.5px solid ' . $line . ';font-size:0;line-height:0">&nbsp;</td></tr>'
            . '</table>'

            // Payment (left) + totals (right)
            . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin-top:8px"><tr>'
            . '<td valign="bottom" style="padding-right:20px">'
            .   '<div style="' . $label . 'margin-bottom:4px">Payment Method</div><div style="' . $small . '">' . $pay . '</div>'
            . '</td>'
            . '<td valign="top" style="width:46%">'
            .   '<table role="presentation" width="100%" cellpadding="0" cellspacing="0">' . $totals
            .   '<tr><td colspan="2" style="border-top:1.5px solid ' . $line . ';padding:0;font-size:0;line-height:0;height:10px">&nbsp;</td></tr>'
            .   '<tr><td style="' . $label . 'font-size:14px">Grand Total</td><td style="' . $label . 'font-size:14px;text-align:right;white-space:nowrap">' . $e($d['grand']) . '</td></tr>'
            .   '</table>'
            . '</td></tr></table>'

            // Note (delivery / service details)
            . '<div style="margin-top:26px"><div style="' . $label . 'margin-bottom:4px">' . $e($d['note_head']) . '</div>'
            . '<div style="' . $small . '">' . $e($d['note']) . ' <a href="' . $e($d['link'][0]) . '" style="color:#C8102E;font-weight:700;text-decoration:underline">' . $e($d['link'][1]) . '</a></div></div>'

            // Contact (left) + signature (right)
            . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin-top:22px"><tr>'
            . '<td valign="bottom" style="padding-right:20px">'
            .   '<div style="' . $label . 'margin-bottom:4px">Contact</div><div style="' . $small . '">'
            .   $e((string) config('business.address', '')) . '<br>' . $e((string) config('business.phone', '')) . ' | ' . $e((string) config('business.email', ''))
            .   ($site !== '' ? '<br><strong style="' . $ink . '">' . $e($site) . '</strong>' : '') . '</div>'
            . '</td>'
            . '<td valign="bottom" align="right" style="width:46%;text-align:right">'
            .   '<div style="font-family:\'Brush Script MT\',\'Segoe Script\',\'Lucida Handwriting\',cursive;font-size:30px;line-height:1;' . $ink . '">AngelMotors</div>'
            .   '<div style="' . $f . $ink . 'font-size:13px;font-weight:700;margin-top:6px">AngelMotors Team</div>'
            .   '<div style="' . $f . $grey . 'font-size:11.5px">Manager</div>'
            . '</td></tr></table>'

            // Terms
            . '<div style="margin-top:26px"><div style="' . $label . 'margin-bottom:4px">Terms &amp; Conditions</div>'
            . '<div style="' . $small . '">' . $e($d['terms']) . '</div></div>'

            . '</td></tr></table></td></tr></table></body></html>';
    }

    /** Page-only styles: the toolbar is not printed and the sheet prints edge to edge. */
    private static function webExtras(array $o): string
    {
        return self::webStyles('Invoice ' . $o['order_number']);
    }

    /** Title, font and toolbar styles for the invoice and receipt pages. */
    public static function webStyles(string $title): string
    {
        return '<title>' . htmlspecialchars($title, ENT_QUOTES, 'UTF-8') . ' | AngelMotors</title>'
            . '<link href="https://fonts.googleapis.com/css2?family=Lato:wght@400;700&display=swap" rel="stylesheet">'
            . '<style>'
            . '*{-webkit-print-color-adjust:exact;print-color-adjust:exact}'
            . '.inv-bar{font-family:"Segoe UI",Arial,sans-serif;background:#1F2122;color:#fff;padding:14px 20px;display:flex;flex-wrap:wrap;gap:10px 18px;align-items:center;justify-content:center}'
            . '.inv-bar a,.inv-bar button{font:inherit;font-size:14px;font-weight:600;color:#fff;background:none;border:1.5px solid rgba(255,255,255,.5);padding:9px 16px;text-decoration:none;cursor:pointer}'
            . '.inv-bar button{background:#E31E24;border-color:#E31E24}'
            . '.inv-bar a:hover{border-color:#fff}'
            . '.inv-ok{font-family:"Segoe UI",Arial,sans-serif;background:#1E6B34;color:#fff;text-align:center;padding:12px 16px;font-size:15px}'
            . '@media print{.inv-bar,.inv-ok{display:none}@page{margin:0}body,.inv-wrap{background:#fff!important;padding:0!important}.inv-sheet{box-shadow:none!important}}'
            . '</style>';
    }

    private static function toolbar(array $o): string
    {
        $e = fn ($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
        $just = !empty($_GET['paid']);
        $isOwner = (int) ($o['user_id'] ?? 0) === (int) Auth::id(); // admins viewing someone else's invoice
        return ($just ? '<div class="inv-ok" role="status">&#10003; Payment received. Thank you! A copy of this invoice was sent to ' . $e($o['contact_email']) . '.</div>' : '')
            . '<div class="inv-bar">'
            . ($isOwner
                ? '<a href="' . $e(url('views/order.php?n=' . rawurlencode((string) $o['order_number']))) . '">&larr; Track my order</a>'
                : '<a href="' . $e(url('views/admin/admin_order.php?id=' . (int) $o['id'])) . '">&larr; Back to order</a>')
            . '<button type="button" onclick="window.print()">Print / Save as PDF</button>'
            . '<a href="' . $e(url('views/shop.php')) . '">Continue shopping</a>'
            . '</div>';
    }
}
