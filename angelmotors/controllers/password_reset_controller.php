<?php
/*
 * AI Declaration
 * AI Usage: 30%
 * Reason: I understood the core concepts from the labs. AI was used to
 * help implement them correctly and efficiently.
 */
/**
 * Forgot-password flow: request a link by email, then set a new password.
 */

declare(strict_types=1);

final class PasswordResetController
{
    private PasswordReset $resets;

    public function __construct()
    {
        $this->resets = new PasswordReset();
    }

    /**
     * Send a reset link if the email belongs to an active account.
     * The caller always shows the same message, so nobody can use this
     * form to find out which emails have accounts.
     *
     * @return array{0: array, 1: ?string} [errors, dev-only link (log driver, development)]
     */
    public function request(array $in): array
    {
        $v = new Validator($in);
        $v->required('email', 'Email')->email('email');
        if ($v->fails()) {
            return [$v->errors(), null];
        }

        $ipHash = hash('sha256', (string) ($_SERVER['REMOTE_ADDR'] ?? ''));
        $user = (new User())->findByEmail($v->value('email'));
        if (!$user || (int) $user['is_active'] !== 1) {
            return [[], null];
        }
        if ($this->resets->tooMany((int) $user['id'], $ipHash)) {
            return [['email' => 'Too many reset requests. Please wait an hour, or contact us for help.'], null];
        }

        $token = $this->resets->create((int) $user['id'], $ipHash);
        $link = self::absoluteUrl('views/reset_password.php?token=' . $token);
        [$html, $text] = $this->emailBody($user['first_name'], $link);
        Mailer::send($user['email'], 'Reset your ' . config('app.name', 'AngelMotors') . ' password', $html, $text);

        // In local development emails are only saved to disk, so hand the link back for testing.
        $devLink = (Mailer::isLogOnly() && config('env') !== 'production') ? $link : null;
        return [[], $devLink];
    }

    /** @return array{0: bool, 1: array} [success, errors] */
    public function reset(array $in): array
    {
        $reset = $this->resets->findValid(input_str($in, 'token'));
        if (!$reset) {
            return [false, ['token' => 'This reset link is invalid or has expired. Please request a new one.']];
        }
        $v = new Validator($in);
        $v->required('password', 'New password')->password('password')
          ->required('password_confirm', 'Password confirmation')
          ->matches('password_confirm', 'password', 'Passwords do not match.');
        if ($v->fails()) {
            return [false, $v->errors()];
        }
        $this->resets->complete((int) $reset['id'], (int) $reset['user_id'], $v->value('password'));
        (new LoginThrottle($reset['email']))->clear();
        return [true, []];
    }

    /**
     * Full link including scheme and host (needed inside emails).
     * Live sites must set app.base_url to the full address (e.g. https://angelmotors.com):
     * trusting the browser's Host header would let an attacker make reset emails
     * point at their own site. Without it, only localhost links are built.
     */
    public static function absoluteUrl(string $path): string
    {
        $base = (string) config('app.base_url', '');
        if (preg_match('#^https?://#', $base)) {
            return rtrim($base, '/') . '/' . ltrim($path, '/');
        }
        if (config('env') === 'production') {
            error_log('Password reset: set app.base_url to the full https:// address of the site.');
        }
        return 'http://localhost' . url($path);
    }

    private function emailBody(string $firstName, string $link): array
    {
        $app = (string) config('app.name', 'AngelMotors');
        $mins = PasswordReset::LIFETIME_MINUTES;
        $name = e($firstName);
        $safeLink = e($link);
        $html = <<<HTML
<!doctype html><html><body style="margin:0;background:#F4F5F7;font-family:Arial,Helvetica,sans-serif;color:#1F2227">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr><td align="center" style="padding:32px 16px">
<table role="presentation" width="520" cellpadding="0" cellspacing="0" style="max-width:520px;background:#ffffff;overflow:hidden">
<tr><td style="background:#1F2227;padding:22px 28px;font-weight:800;font-size:20px;letter-spacing:.5px;color:#ffffff">ANGEL<span style="color:#E31E24">MOTORS</span></td></tr>
<tr><td style="padding:28px">
<p style="margin:0 0 12px;font-size:16px">Hi {$name},</p>
<p style="margin:0 0 20px;font-size:15px;line-height:1.6">We received a request to reset your {$app} password. Click the button below to choose a new one. This link works once and expires in {$mins} minutes.</p>
<p style="margin:0 0 24px"><a href="{$safeLink}" style="display:inline-block;background:#E31E24;color:#ffffff;text-decoration:none;font-weight:bold;padding:14px 26px">Reset my password</a></p>
<p style="margin:0 0 8px;font-size:13px;color:#6B7079">If the button doesn't work, copy this link into your browser:</p>
<p style="margin:0 0 20px;font-size:13px;word-break:break-all"><a href="{$safeLink}" style="color:#E31E24">{$safeLink}</a></p>
<p style="margin:0;font-size:13px;color:#6B7079">If you didn't ask for this, you can ignore this email. Your password won't change.</p>
</td></tr></table></td></tr></table></body></html>
HTML;
        $text = "Hi {$firstName},\n\nWe received a request to reset your {$app} password.\n"
              . "Open this link to choose a new one (works once, expires in {$mins} minutes):\n{$link}\n\n"
              . "If you didn't ask for this, you can ignore this email.";
        return [$html, $text];
    }
}
