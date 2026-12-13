<?php
/**
 * Photos stored in the database (table am_media).
 *
 * Used automatically when the server won't let PHP write into uploads/ (e.g. the school
 * server, where folders uploaded with FileZilla are read-only for the website).
 * The saved path looks like "views/media.php?k=<token>", so every page shows it with url()
 * exactly like a normal file path.
 */

declare(strict_types=1);

final class Media
{
    public const PREFIX = 'views/media.php?k=';

    /** Creates the table the first time it is needed (no phpMyAdmin step). */
    private static function ensureTable(): void
    {
        static $done = false;
        if ($done) {
            return;
        }
        Database::connection()->exec(
            'CREATE TABLE IF NOT EXISTS am_media (
                id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                token      CHAR(32) NOT NULL UNIQUE,
                mime       VARCHAR(40) NOT NULL,
                data       MEDIUMBLOB NOT NULL,
                created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );
        $done = true;
    }

    /** Saves the file's bytes; returns the path to store (e.g. in am_team_members.photo_path). */
    public static function store(string $tmpFile, string $mime): string
    {
        self::ensureTable();
        $bytes = file_get_contents($tmpFile);
        if ($bytes === false || $bytes === '') {
            throw new RuntimeException('The image could not be read. Please try again.');
        }
        $token = bin2hex(random_bytes(16));
        $stmt = Database::connection()->prepare('INSERT INTO am_media (token, mime, data) VALUES (?, ?, ?)');
        $stmt->bindValue(1, $token);
        $stmt->bindValue(2, $mime);
        $stmt->bindValue(3, $bytes, PDO::PARAM_LOB);
        $stmt->execute();
        return self::PREFIX . $token;
    }

    public static function isMediaPath(string $path): bool
    {
        return str_starts_with($path, self::PREFIX);
    }

    /** @return array{mime: string, data: string, created_at: string}|null */
    public static function find(string $token): ?array
    {
        if (!preg_match('/^[a-f0-9]{32}$/', $token)) {
            return null;
        }
        self::ensureTable();
        $stmt = Database::connection()->prepare('SELECT mime, data, created_at FROM am_media WHERE token = ?');
        $stmt->execute([$token]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public static function delete(string $path): void
    {
        if (!self::isMediaPath($path)) {
            return;
        }
        self::ensureTable();
        Database::connection()->prepare('DELETE FROM am_media WHERE token = ?')
            ->execute([substr($path, strlen(self::PREFIX))]);
    }
}
