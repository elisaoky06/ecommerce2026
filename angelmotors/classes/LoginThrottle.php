<?php
/**
 * Slows down password guessing: after MAX_ATTEMPTS failed logins for the
 * same email from the same IP, further attempts are refused for
 * LOCK_SECONDS. Keyed on email + IP so an attacker cannot lock a real
 * customer out from everywhere.
 *
 * Stored as small files in storage/cache/throttle (no extra DB table,
 * works on any shared host).
 */

declare(strict_types=1);

final class LoginThrottle
{
    private const MAX_ATTEMPTS = 5;
    private const LOCK_SECONDS = 900; // 15 minutes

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
        $data = $this->read();
        if ($data['attempts'] < self::MAX_ATTEMPTS) {
            return 0;
        }
        return max(0, self::LOCK_SECONDS - (time() - $data['first']));
    }

    public function recordFailure(): void
    {
        $data = $this->read();
        if (time() - $data['first'] >= self::LOCK_SECONDS) {
            $data = ['attempts' => 0, 'first' => time()];
        }
        $data['attempts']++;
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
        return is_array($data) ? $data + ['attempts' => 0, 'first' => time()] : ['attempts' => 0, 'first' => time()];
    }
}
