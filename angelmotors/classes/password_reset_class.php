<?php
/*
 * AI Declaration
 * AI Usage: 30%
 * Reason: I understood the core concepts from the labs. AI was used to
 * help implement them correctly and efficiently.
 */
/**
 * "Forgot password" tokens. The raw token only ever exists in the email link;
 * the database stores its SHA-256 hash. Tokens expire after 60 minutes and
 * are single-use. Requests are rate-limited per account and per IP.
 */

declare(strict_types=1);

final class PasswordReset extends Model
{
    public const LIFETIME_MINUTES = 60;
    private const MAX_PER_HOUR = 3;

    /** Too many reset emails requested recently for this account or IP? */
    public function tooMany(?int $userId, string $ipHash): bool
    {
        $row = $this->fetchOne(
            'SELECT
                (SELECT COUNT(*) FROM am_password_resets WHERE user_id = ? AND created_at > (NOW() - INTERVAL 1 HOUR)) AS by_user,
                (SELECT COUNT(*) FROM am_password_resets WHERE ip_hash = ? AND created_at > (NOW() - INTERVAL 1 HOUR)) AS by_ip',
            [(int) $userId, $ipHash]
        );
        return (int) $row['by_user'] >= self::MAX_PER_HOUR || (int) $row['by_ip'] >= self::MAX_PER_HOUR * 3;
    }

    /** Create a token for a user and return the raw value (to put in the link). Older unused tokens stop working. */
    public function create(int $userId, string $ipHash): string
    {
        $token = bin2hex(random_bytes(32));
        $this->run('UPDATE am_password_resets SET used_at = NOW() WHERE user_id = ? AND used_at IS NULL', [$userId]);
        $this->run(
            'INSERT INTO am_password_resets (user_id, token_hash, expires_at, ip_hash) VALUES (?, ?, NOW() + INTERVAL ' . self::LIFETIME_MINUTES . ' MINUTE, ?)',
            [$userId, hash('sha256', $token), $ipHash]
        );
        return $token;
    }

    /** The valid (unused, unexpired) reset row for a raw token, with the user's email/name. */
    public function findValid(string $token): ?array
    {
        if (!preg_match('/^[a-f0-9]{64}$/', $token)) {
            return null;
        }
        return $this->fetchOne(
            'SELECT r.id, r.user_id, u.email, u.first_name
               FROM am_password_resets r JOIN am_users u ON u.id = r.user_id AND u.is_active = 1
              WHERE r.token_hash = ? AND r.used_at IS NULL AND r.expires_at > NOW()',
            [hash('sha256', $token)]
        );
    }

    /** Set the new password and use up every outstanding token for that user. */
    public function complete(int $resetId, int $userId, string $newPassword): void
    {
        $this->db->beginTransaction();
        try {
            $this->run('UPDATE am_users SET password_hash = ? WHERE id = ?', [password_hash($newPassword, PASSWORD_DEFAULT), $userId]);
            $this->run('UPDATE am_password_resets SET used_at = NOW() WHERE user_id = ? AND used_at IS NULL', [$userId]);
            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }
}
