<?php
/*
 * AI Declaration
 * AI Usage: 30%
 * Reason: I understood the core concepts from the labs. AI was used to
 * help implement them correctly and efficiently.
 */
/**
 * PDO connection (one per request). All queries use prepared statements.
 */

declare(strict_types=1);

final class Database
{
    private static ?PDO $pdo = null;

    public static function connection(): PDO
    {
        if (self::$pdo === null) {
            $dsn = sprintf(
                'mysql:host=%s;port=%d;dbname=%s;charset=%s',
                config('db.host'),
                (int) config('db.port', 3306),
                config('db.name'),
                config('db.charset', 'utf8mb4')
            );

            try {
                self::$pdo = new PDO($dsn, config('db.user'), config('db.pass'), [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES   => false,
                ]);
                // Keep MySQL timestamps in line with PHP (Accra is UTC+0, no DST).
                self::$pdo->exec("SET time_zone = '+00:00'");
            } catch (PDOException $e) {
                error_log('DB connection failed: ' . $e->getMessage());
                http_response_code(500);
                exit(config('env') === 'production'
                    ? 'We are having technical trouble. Please try again shortly.'
                    : 'Database connection failed: ' . $e->getMessage());
            }
        }
        return self::$pdo;
    }
}
