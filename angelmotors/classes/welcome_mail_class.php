<?php
/**
 * Welcome email for new accounts: customers who register, and technicians the admin creates.
 * Never includes a password.
 */

declare(strict_types=1);

final class WelcomeMail
{
    public static function send(string $email, string $firstName, string $role = 'customer'): bool
    {
        $app = (string) config('app.name', 'AngelMotors');
        $login = absolute_url('views/login.php');
        $isTech = $role === 'technician';

        $subject = $isTech ? "Your {$app} technician account" : "Welcome to {$app}, {$firstName}!";
        $lines = $isTech
            ? [
                "{$app} has created a technician account for you.",
                'Log in with this email address and the password the workshop gave you. You will land on My jobs, where you accept bookings, start a service and mark it done and paid.',
                'Tip: change your password after your first login using "Forgot password" on the login page.',
            ]
            : [
                "Thanks for creating your {$app} account. You can now:",
                '• shop genuine parts that fit your car, paid with Mobile Money or card;',
                '• book a service at our Madina workshop and follow it step by step;',
                '• track your orders and keep your vehicles in My garage.',
            ];
        $button = $isTech ? 'Open My jobs' : 'Log in to ' . $app;

        $name = e($firstName);
        $body = '';
        foreach ($lines as $line) {
            $body .= '<p style="margin:0 0 10px;font-size:15px;line-height:1.6">' . e($line) . '</p>';
        }
        $link = e($login);
        $phone = e((string) config('business.phone', ''));
        $address = e((string) config('business.address', ''));

        $html = <<<HTML
<!doctype html><html><head><meta charset="utf-8"></head><body style="margin:0;background:#F4F5F7;font-family:Arial,Helvetica,sans-serif;color:#1F2227">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr><td align="center" style="padding:32px 16px">
<table role="presentation" width="520" cellpadding="0" cellspacing="0" style="max-width:520px;background:#ffffff;overflow:hidden">
<tr><td style="background:#1F2227;padding:22px 28px;font-weight:800;font-size:20px;letter-spacing:.5px;color:#ffffff">ANGEL<span style="color:#E31E24">MOTORS</span></td></tr>
<tr><td style="padding:28px">
<p style="margin:0 0 14px;font-size:16px">Hi {$name},</p>
{$body}
<p style="margin:18px 0 24px"><a href="{$link}" style="display:inline-block;background:#E31E24;color:#ffffff;text-decoration:none;font-weight:bold;padding:14px 26px">{$button}</a></p>
<p style="margin:0;font-size:13px;color:#6B7079">Questions? Call us on {$phone} or visit {$address}.</p>
</td></tr></table></td></tr></table></body></html>
HTML;
        $text = "Hi {$firstName},\n\n" . implode("\n", $lines) . "\n\n{$button}: {$login}\n";

        return Mailer::send($email, $subject, $html, $text);
    }
}
