<?php
/*
 * AI Declaration
 * AI Usage: 30%
 * Reason: I understood the core concepts from the labs. AI was used to
 * help implement them correctly and efficiently.
 */
/**
 * Customer emails/SMS for service bookings, sent when a technician
 * accepts the job ("confirmed") and when they mark it done and paid ("completed").
 */

declare(strict_types=1);

final class BookingNotifier
{
    public static function send(int $bookingId, string $event): void
    {
        try {
            $b = (new Booking())->findForTechnician($bookingId);
            if (!$b) {
                return;
            }
            $app = (string) config('app.name', 'AngelMotors');
            $when = format_date($b['booking_date'], 'l j M') . ' at ' . Schedule::label($b['time_slot']);
            $link = absolute_url('views/booking.php?ref=' . rawurlencode($b['booking_ref']));
            $first = trim(explode(' ', (string) $b['customer'])[0]) ?: 'there';

            if ($event === 'confirmed') {
                $subject = "Booking {$b['booking_ref']} confirmed";
                $lines = ["Your {$b['service_name']} booking is confirmed for {$when}.", "Your technician is {$b['technician_name']}.", 'Address: ' . config('business.address', '')];
                $sms = "{$app}: Booking {$b['booking_ref']} confirmed for {$when}. Your technician is {$b['technician_name']}. See you then!";
            } elseif ($event === 'completed') {
                $method = ucwords(str_replace('_', ' ', (string) $b['payment_method']));
                $subject = "Receipt for booking {$b['booking_ref']}";
                $lines = ["Your {$b['service_name']} is complete. Thank you for choosing {$app}!", 'Paid: ' . money($b['amount_paid']) . " ({$method}) on " . format_date($b['paid_at'], 'j M Y, H:i') . '.', "Vehicle: {$b['vehicle_label']}", "Technician: {$b['technician_name']}"];
                $sms = "{$app}: Your {$b['service_name']} ({$b['booking_ref']}) is done. Paid " . money($b['amount_paid']) . '. Thank you!';
            } else {
                return;
            }

            $e = fn ($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
            $items = implode('', array_map(fn ($l) => '<p style="margin:0 0 10px;font-size:15px;line-height:1.6">' . $e($l) . '</p>', $lines));
            $html = '<!doctype html><html><head><meta charset="utf-8"></head><body style="margin:0;background:#F4F5F7;font-family:Arial,Helvetica,sans-serif;color:#111">'
                . '<table role="presentation" width="100%"><tr><td align="center" style="padding:28px 12px"><table role="presentation" width="600" style="max-width:600px;width:100%;background:#fff">'
                . '<tr><td style="padding:22px 28px;background:#111;color:#fff;font-size:20px">' . $e(strtolower($app)) . '</td></tr>'
                . '<tr><td style="padding:28px"><h1 style="margin:0 0 14px;font-size:22px">' . $e($subject) . '</h1><p style="margin:0 0 10px;font-size:15px">Hi ' . $e($first) . ',</p>' . $items
                . '<p style="margin:20px 0 0"><a href="' . $e($link) . '" style="display:inline-block;background:#E31E24;color:#fff;text-decoration:none;font-weight:bold;padding:13px 24px">View your booking</a></p></td></tr>'
                . '</table></td></tr></table></body></html>';
            $text = "Hi {$first},\n\n" . implode("\n", $lines) . "\n\nView your booking: {$link}\n";

            if ($b['customer_email']) {
                Mailer::send($b['customer_email'], $subject, $html, $text);
            }
            if ($b['customer_phone']) {
                Sms::send($b['customer_phone'], $sms);
            }
        } catch (Throwable $e) {
            error_log("Booking notification ({$event}) failed for booking {$bookingId}: " . $e->getMessage());
        }
    }
}
