<?php
/**
 * Sends email. Pick a driver in config.php:
 *
 *   'mail' => ['driver' => 'log']   // default: save each email as an HTML file in storage/mail/
 *                                    // (XAMPP has no mail server, so this is how you test locally)
 *   'mail' => ['driver' => 'smtp']  // PHPMailer over SMTP (libs/PHPMailer): use this live.
 *                                    // Fill in mail.smtp: host, port, username, password, encryption.
 *   'mail' => ['driver' => 'mail']  // PHPMailer using PHP mail() (fallback if SMTP is not possible)
 *
 * 'from' and 'from_name' set the sender; they default to business.email / app.name.
 * With SMTP, 'from' should be the same mailbox as the SMTP username (or a domain it may send for).
 */

declare(strict_types=1);

use PHPMailer\PHPMailer\PHPMailer;

require_once APP_ROOT . '/libs/PHPMailer/src/Exception.php';
require_once APP_ROOT . '/libs/PHPMailer/src/PHPMailer.php';
require_once APP_ROOT . '/libs/PHPMailer/src/SMTP.php';

final class Mailer
{
    /**
     * Returns true if the message was sent (or saved, for the log driver).
     * Never throws: a mail problem must not break checkout or sign-up. Failures go to the PHP error log.
     */
    public static function send(string $to, string $subject, string $html, string $text): bool
    {
        $driver = (string) config('mail.driver', 'log');
        if ($driver === 'log') {
            return self::log($to, $subject, $html);
        }

        $fromEmail = (string) config('mail.from', config('business.email', 'no-reply@localhost'));
        $fromName = (string) config('mail.from_name', config('app.name', 'AngelMotors'));

        try {
            $mail = new PHPMailer(true);
            $mail->CharSet = PHPMailer::CHARSET_UTF8;

            if ($driver === 'smtp') {
                $smtp = (array) config('mail.smtp', []);
                $mail->isSMTP();
                $mail->Host = (string) ($smtp['host'] ?? 'localhost');
                $mail->Port = (int) ($smtp['port'] ?? 465);
                $mail->Timeout = (int) ($smtp['timeout'] ?? 10);
                $mail->getSMTPInstance()->Timelimit = 20; // never let a mail problem freeze the page for minutes
                $username = (string) ($smtp['username'] ?? '');
                if ($username !== '') {
                    $mail->SMTPAuth = true;
                    $mail->Username = $username;
                    $mail->Password = (string) ($smtp['password'] ?? '');
                }
                $encryption = strtolower((string) ($smtp['encryption'] ?? 'ssl'));
                if ($encryption === 'ssl') {
                    $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;      // usually port 465
                } elseif ($encryption === 'tls') {
                    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;   // usually port 587
                } else {
                    $mail->SMTPSecure = '';
                    $mail->SMTPAutoTLS = false;
                }
            } else {
                $mail->isMail();
            }

            $mail->setFrom($fromEmail, $fromName);
            // Replies go to the shop email, unless that is still a placeholder (then to the sender).
            $replyTo = (string) config('business.email', '');
            if ($replyTo === '' || preg_match('/\.(example|test|invalid|localhost)$/i', $replyTo)) {
                $replyTo = $fromEmail;
            }
            $mail->addReplyTo($replyTo, $fromName);
            $mail->addAddress($to);
            $mail->isHTML(true);
            $mail->Subject = $subject;
            $mail->Body = $html;
            $mail->AltBody = $text;
            return $mail->send();
        } catch (Throwable $e) {
            error_log('AngelMotors email "' . $subject . '" to ' . $to . ' failed: ' . $e->getMessage());
            return false;
        }
    }

    /** Is the app only saving emails to disk (local development)? */
    public static function isLogOnly(): bool
    {
        return config('mail.driver', 'log') === 'log';
    }

    /** Log driver: write the email to storage/mail/ for local testing. */
    private static function log(string $to, string $subject, string $html): bool
    {
        $dir = storage_dir('mail');
        $file = $dir . '/' . date('Ymd-His') . '-' . bin2hex(random_bytes(3)) . '.html';
        $saved = "<!-- To: {$to} | Subject: {$subject} -->\n" . $html;
        return @file_put_contents($file, $saved) !== false;
    }
}
