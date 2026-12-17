<?php
/*
 * AI Declaration
 * AI Usage: 30%
 * Reason: I understood the core concepts from the labs. AI was used to
 * help implement them correctly and efficiently.
 */
/**
 * Sends text messages. Two drivers, set in config.php:
 *
 *   'sms' => ['driver' => 'log']      // default: save each SMS as a text file in storage/sms/
 *   'sms' => ['driver' => 'arkesel',  // real SMS through Arkesel (arkesel.com, Ghana)
 *             'api_key' => '...', 'sender' => 'AngelMotors']
 *
 * The sender name must be registered (approved) in your Arkesel account, max 11 characters.
 */

declare(strict_types=1);

final class Sms
{
    /** Returns true if the message was sent (or saved, for the log driver). */
    public static function send(string $phone, string $message): bool
    {
        $to = self::normalise($phone);
        if ($to === null) {
            return false;
        }

        if (config('sms.driver', 'log') === 'arkesel' && config('sms.api_key')) {
            $ch = curl_init('https://sms.arkesel.com/api/v2/sms/send');
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT        => 15,
                CURLOPT_POST           => true,
                CURLOPT_HTTPHEADER     => ['api-key: ' . config('sms.api_key'), 'Content-Type: application/json'],
                CURLOPT_POSTFIELDS     => json_encode([
                    'sender'     => substr((string) config('sms.sender', 'AngelMotors'), 0, 11),
                    'message'    => $message,
                    'recipients' => [$to],
                ]),
            ]);
            $body = curl_exec($ch);
            $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            $ok = $code >= 200 && $code < 300 && (json_decode((string) $body, true)['status'] ?? '') === 'success';
            if (!$ok) {
                error_log("SMS to {$to} failed (HTTP {$code}): " . substr((string) $body, 0, 300));
            }
            return $ok;
        }

        // Log driver: write the SMS to storage/sms/ for local testing.
        $dir = APP_ROOT . '/storage/sms';
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        $file = $dir . '/' . date('Ymd-His') . '-' . bin2hex(random_bytes(3)) . '.txt';
        return @file_put_contents($file, "To: +{$to}\n\n{$message}\n") !== false;
    }

    /** Ghana numbers to international format: 024 123 4567 / +233 24... -> 233241234567 */
    public static function normalise(string $phone): ?string
    {
        $digits = preg_replace('/\D/', '', $phone);
        if (preg_match('/^0(\d{9})$/', $digits, $m)) {
            return '233' . $m[1];
        }
        if (preg_match('/^233\d{9}$/', $digits)) {
            return $digits;
        }
        return strlen($digits) >= 10 ? $digits : null;
    }
}
