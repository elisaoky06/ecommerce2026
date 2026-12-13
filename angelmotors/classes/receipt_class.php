<?php
/**
 * Service receipt for a completed, paid booking, in the same white design as the
 * order invoice (Invoice::sheet). Used for:
 *   - the receipt email when a technician marks the job done and paid (BookingNotifier), and
 *   - the receipt page the customer can open from their booking (views/receipt.php).
 * $b is a row from Booking::findForTechnician() (service, customer and technician names included).
 */

declare(strict_types=1);

final class Receipt
{
    public static function html(array $b, bool $web = false): string
    {
        $method = match ((string) $b['payment_method']) {
            'mobile_money' => 'Mobile Money',
            'card' => 'Card',
            'cash' => 'Cash',
            default => ucwords(str_replace('_', ' ', (string) $b['payment_method'])) ?: 'Paid',
        };
        $first = trim(explode(' ', (string) $b['customer'])[0]) ?: 'there';
        $amount = money($b['amount_paid']);

        return Invoice::sheet([
            'title'   => 'Receipt',
            'number'  => (string) $b['booking_ref'],
            'date'    => format_date($b['paid_at'] ?: $b['booking_date'], 'j/F/Y'),
            'bill_to' => [(string) $b['customer'], (string) (($b['vehicle_label'] ?? '') ?: ''), (string) ($b['customer_phone'] ?? '')],
            'due_label' => 'Total Paid',
            'due'     => $amount,
            'items'   => [[
                'name'  => (string) $b['service_name'],
                'sub'   => 'Service on ' . format_date($b['booking_date'], 'j M Y') . ', ' . Schedule::label((string) $b['time_slot'])
                    . ($b['technician_name'] ? ' · Technician: ' . $b['technician_name'] : ''),
                'price' => $amount,
                'qty'   => 1,
                'total' => $amount,
            ]],
            'totals'  => [['Sub Total', $amount]],
            'grand'   => $amount,
            'payment' => ['Payment: ' . $method, 'Status: Paid'],
            'note_head' => 'Service',
            'note'    => 'Thank you, ' . $first . '. Your ' . $b['service_name'] . ' is complete'
                . ($b['technician_name'] ? ', done by ' . $b['technician_name'] : '') . '. We hope to see you again soon.',
            'link'    => [absolute_url('views/booking.php?ref=' . rawurlencode((string) $b['booking_ref'])), 'View your booking'],
            'terms'   => 'Please keep this receipt. Bring it with you if anything about this service needs attention.',
        ], $web ? Invoice::webStyles('Receipt ' . $b['booking_ref']) : '', $web ? self::toolbar($b) : '');
    }

    private static function toolbar(array $b): string
    {
        $e = fn ($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
        return '<div class="inv-bar">'
            . '<a href="' . $e(url('views/booking.php?ref=' . rawurlencode((string) $b['booking_ref']))) . '">&larr; Back to my booking</a>'
            . '<button type="button" onclick="window.print()">Print / Save as PDF</button>'
            . '<a href="' . $e(url('views/book_service.php')) . '">Book another service</a>'
            . '</div>';
    }
}
