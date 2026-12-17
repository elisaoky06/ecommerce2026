<?php
/*
 * AI Declaration
 * AI Usage: 30%
 * Reason: I understood the core concepts from the labs. AI was used to
 * help implement them correctly and efficiently.
 */
/**
 * Session-based authentication and role checks.
 *
 * Only the user id is kept in the session. The user row (including role
 * and is_active) is re-read from the database on every request, so
 * demoting or disabling an account takes effect immediately.
 */

declare(strict_types=1);

final class Auth
{
    private static ?array $user = null;
    private static bool $loaded = false;

    public static function user(): ?array
    {
        if (!self::$loaded) {
            self::$loaded = true;
            $id = (int) ($_SESSION['user_id'] ?? 0);
            if ($id > 0) {
                $user = (new User())->findById($id);
                if ($user && (int) $user['is_active'] === 1) {
                    self::$user = $user;
                } else {
                    unset($_SESSION['user_id']);
                }
            }
        }
        return self::$user;
    }

    public static function check(): bool
    {
        return self::user() !== null;
    }

    public static function id(): ?int
    {
        $user = self::user();
        return $user ? (int) $user['id'] : null;
    }

    public static function isAdmin(): bool
    {
        return (self::user()['role'] ?? '') === 'admin';
    }

    public static function isTechnician(): bool
    {
        return (self::user()['role'] ?? '') === 'technician';
    }

    /** Where each role lands after logging in. */
    public static function homeFor(?array $user = null): string
    {
        return match ($user['role'] ?? (self::user()['role'] ?? '')) {
            'admin'      => 'views/admin/admin_dashboard.php',
            'technician' => 'views/technician/tech_dashboard.php',
            default      => 'index.php',
        };
    }

    public static function login(array $user): void
    {
        $guestCart = $_SESSION['cart_key'] ?? null;

        session_regenerate_id(true);           // stop session fixation
        unset($_SESSION['_csrf'], $_SESSION['cart_key']); // new token for the new privilege level
        $_SESSION['user_id'] = (int) $user['id'];
        self::$user = $user;
        self::$loaded = true;

        if (is_string($guestCart) && $guestCart !== '') {
            (new Cart())->mergeGuestInto((int) $user['id'], $guestCart);
        }
    }

    public static function logout(): void
    {
        $_SESSION = [];
        session_regenerate_id(true);
        self::$user = null;
        self::$loaded = true;
    }

    /** Send guests to the login page, then back here after they log in. */
    public static function requireLogin(): void
    {
        if (!self::check()) {
            $_SESSION['_intended'] = current_relative_url();
            flash('info', 'Please log in to continue.');
            redirect('views/login.php');
        }
    }

    /** Admin pages: guests go to login; logged-in customers get 403. */
    public static function requireAdmin(): void
    {
        self::requireLogin();
        if (!self::isAdmin()) {
            http_response_code(403);
            view('errors/403');
            exit;
        }
    }

    /** Technician pages: guests go to login; other accounts get 403. */
    public static function requireTechnician(): void
    {
        self::requireLogin();
        if (!self::isTechnician()) {
            http_response_code(403);
            view('errors/403');
            exit;
        }
    }

    /** Where to go after login: the page the user was trying to reach, or $default. */
    public static function pullIntended(string $default): string
    {
        $intended = (string) ($_SESSION['_intended'] ?? '');
        unset($_SESSION['_intended']);
        return safe_relative_path($intended, $default);
    }
}
