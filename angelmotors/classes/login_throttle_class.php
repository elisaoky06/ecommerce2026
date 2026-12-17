<?php
/*
 * AI Declaration
 * AI Usage: 30%
 * Reason: I understood the core concepts from the labs. AI was used to
 * help implement them correctly and efficiently.
 */
/**
 * Slows down password guessing: after 3 wrong passwords for the same email
 * from the same IP, login is refused for 10 minutes (counted from the last
 * wrong try). Keyed on email + IP so an attacker cannot lock a real
 * customer out from everywhere.
 *
 * Stored as small files in storage/cache/throttle (no extra DB table,
 * works on any shared host).
 */

declare(strict_types=1);

final class LoginThrottle
{
    public const MAX_ATTEMPTS = 3;
    public const LOCK_SECONDS = 600; // 10 minutes

    private string $file;

    public function __construct(string $email)
    {
        $dir = APP_ROOT . '/storage/cache/throttle';
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        $key = hash('sha256', strtolower(trim($email)) . '|' . ($_SERVER['REMOTE_ADDR'] ?? ''));
        $this->file = $dir . '/' . $key . '.json';
    }

    public function isLocked(): bool
    {
        return $this->secondsRemaining() > 0;
    }

    public function secondsRemaining(): int
    {
        return max(0, $this->read()['locked_until'] - time());
    }

    /** Wrong tries left before the lock. */
    public function attemptsLeft(): int
    {
        return max(0, self::MAX_ATTEMPTS - $this->read()['attempts']);
    }

    public function recordFailure(): void
    {
        $data = $this->read();
        $data['attempts']++;
        if ($data['attempts'] >= self::MAX_ATTEMPTS) {
            $data['locked_until'] = time() + self::LOCK_SECONDS;
        }
        @file_put_contents($this->file, json_encode($data), LOCK_EX);
    }

    public function clear(): void
    {
        if (is_file($this->file)) {
            @unlink($this->file);
        }
    }

    private function read(): array
    {
        $data = is_file($this->file) ? json_decode((string) file_get_contents($this->file), true) : null;
        $data = is_array($data) ? $data : [];
        $data = ['attempts' => (int) ($data['attempts'] ?? 0), 'locked_until' => (int) ($data['locked_until'] ?? 0)];
        // Once a lock has run out, the customer gets a fresh set of 3 tries.
        if ($data['locked_until'] > 0 && $data['locked_until'] <= time()) {
            $data = ['attempts' => 0, 'locked_until' => 0];
        }
        return $data;
    }
}
