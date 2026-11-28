<?php
/**
 * Sends email. Two drivers, set in config.php:
 *
 *   'mail' => ['driver' => 'log']   // default: save each email as an HTML file in storage/mail/
 *                                    // (XAMPP has no mail server, so this is how you test locally)
 *   'mail' => ['driver' => 'mail']  // PHP mail(): works on most shared hosting (cPanel)
 *
 * 'from' and 'from_name' set the sender; they default to business.email / app.name.
 */

declare(strict_types=1);

final class Mailer
{
    /** Returns true if the message was sent (or saved, for the log driver). */
    public static function send(string $to, string $subject, string $html, string $text): bool
    {
        $fromEmail = (string) config('mail.from', config('business.email', 'no-reply@localhost'));
        $fromName = (string) config('mail.from_name', config('app.name', 'AngelMotors'));

        if (config('mail.driver', 'log') === 'mail') {
            $boundary = 'am-' . bin2hex(random_bytes(8));
            $headers = implode("\r\n", [
                'From: ' . self::encode($fromName) . " <{$fromEmail}>",
                "Reply-To: {$fromEmail}",
                'MIME-Version: 1.0',
                "Content-Type: multipart/alternative; boundary=\"{$boundary}\"",
            ]);
            $body = "--{$boundary}\r\nContent-Type: text/plain; charset=UTF-8\r\n\r\n{$text}\r\n"
                  . "--{$boundary}\r\nContent-Type: text/html; charset=UTF-8\r\n\r\n{$html}\r\n--{$boundary}--";
            return @mail($to, self::encode($subject), $body, $headers);
        }

        // Log driver: write the email to storage/mail/ for local testing.
        $dir = APP_ROOT . '/storage/mail';
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        $file = $dir . '/' . date('Ymd-His') . '-' . bin2hex(random_bytes(3)) . '.html';
        $saved = "<!-- To: {$to} | Subject: {$subject} -->\n" . $html;
        return @file_put_contents($file, $saved) !== false;
    }

    /** Is the app only saving emails to disk (local development)? */
    public static function isLogOnly(): bool
    {
        return config('mail.driver', 'log') !== 'mail';
    }

    private static function encode(string $value): string
    {
        return preg_match('/[^\x20-\x7E]/', $value) ? '=?UTF-8?B?' . base64_encode($value) . '?=' : $value;
    }
}
