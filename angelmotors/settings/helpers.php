<?php
/**
 * Global helper functions: escaping, URLs, redirects, CSRF, flash messages.
 * Loaded by settings/core.php.
 */

declare(strict_types=1);

// ---------------------------------------------------------------------
// Output escaping
// ---------------------------------------------------------------------
function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

// ---------------------------------------------------------------------
// URLs
// ---------------------------------------------------------------------
/** url('shop.php') -> "/angelmotors/shop.php" locally, "/shop.php" in production */
function url(string $path = ''): string
{
    return BASE_URL . '/' . ltrim($path, '/');
}

/** asset('css/app.css') -> cache-busted URL to assets/css/app.css */
function asset(string $path): string
{
    $file = APP_ROOT . '/assets/' . ltrim($path, '/');
    $version = is_file($file) ? (string) filemtime($file) : '1';
    return url('assets/' . ltrim($path, '/')) . '?v=' . $version;
}

function redirect(string $path): void
{
    header('Location: ' . (preg_match('#^https?://#', $path) ? $path : url($path)));
    exit;
}

function money($amount): string
{
    return config('app.currency', 'GHS') . ' ' . number_format((float) $amount, 2);
}

// ---------------------------------------------------------------------
// CSRF
// ---------------------------------------------------------------------
function csrf_token(): string
{
    if (empty($_SESSION['_csrf'])) {
        $_SESSION['_csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['_csrf'];
}

/** Echo inside every <form method="post"> */
function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}

/** Call at the top of every POST action. Stops the request if the token is wrong. */
function csrf_verify(): void
{
    $sent = $_POST['_csrf'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    if (!is_string($sent) || empty($_SESSION['_csrf']) || !hash_equals($_SESSION['_csrf'], $sent)) {
        http_response_code(403); // 419 is non-standard; Apache rewrites it to 500
        exit('Your session expired or the form was invalid. Go back, refresh the page and try again.');
    }
}

function require_post(): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
        http_response_code(405);
        exit('Method not allowed.');
    }
}

// ---------------------------------------------------------------------
// Flash messages (shown once on the next page load)
// ---------------------------------------------------------------------
function flash(string $type, string $message): void
{
    $_SESSION['_flash'][] = ['type' => $type, 'message' => $message];
}

function get_flashes(): array
{
    $messages = $_SESSION['_flash'] ?? [];
    unset($_SESSION['_flash']);
    return $messages;
}

// Keep submitted values so a form can be refilled after a validation error.
function old(string $key, string $default = ''): string
{
    return (string) ($_SESSION['_old'][$key] ?? $default);
}

function remember_input(array $data): void
{
    unset($data['_csrf'], $data['password'], $data['password_confirm']);
    $_SESSION['_old'] = $data;
}

function clear_old_input(): void
{
    unset($_SESSION['_old']);
}

// Validation errors carried to the next page load: ['field' => 'message']
function set_errors(array $errors): void
{
    $_SESSION['_errors'] = $errors;
}

function take_errors(): array
{
    $errors = $_SESSION['_errors'] ?? [];
    unset($_SESSION['_errors']);
    return $errors;
}

function field_error(array $errors, string $key): string
{
    return isset($errors[$key]) ? '<p class="field-error">' . e($errors[$key]) . '</p>' : '';
}

// ---------------------------------------------------------------------
// Request input
// ---------------------------------------------------------------------
/** Read a scalar string from an input array (arrays and missing keys become ''). */
function input_str(array $source, string $key): string
{
    $value = $source[$key] ?? '';
    return is_scalar($value) ? trim((string) $value) : '';
}

/** Read a positive integer from an input array, or 0. */
function input_int(array $source, string $key): int
{
    $value = filter_var($source[$key] ?? null, FILTER_VALIDATE_INT);
    return ($value !== false && $value > 0) ? $value : 0;
}

/** Read a list of positive integers (e.g. brand[]=1&brand[]=5). */
function input_int_list(array $source, string $key): array
{
    $values = $source[$key] ?? [];
    $values = is_array($values) ? $values : [$values];
    $ints = [];
    foreach ($values as $v) {
        $i = filter_var($v, FILTER_VALIDATE_INT);
        if ($i !== false && $i > 0) {
            $ints[$i] = $i;
        }
    }
    return array_values($ints);
}

/** url() plus a query string, dropping empty values. */
function query_url(string $path, array $params = []): string
{
    $params = array_filter($params, fn ($v) => $v !== null && $v !== '' && $v !== [] && $v !== 0);
    return url($path) . ($params ? '?' . http_build_query($params) : '');
}

/** The current request as a path relative to BASE_URL, e.g. "shop.php?page=2". */
function current_relative_url(): string
{
    $uri = (string) ($_SERVER['REQUEST_URI'] ?? '/');
    $base = parse_url(BASE_URL, PHP_URL_PATH) ?: '';
    if ($base !== '' && str_starts_with($uri, $base)) {
        $uri = substr($uri, strlen($base));
    }
    return ltrim($uri, '/');
}

/**
 * Accept a user-supplied return path only if it stays inside this site.
 * Blocks "//evil.com", "https://...", "\\evil", and control characters.
 */
function safe_relative_path(string $path, string $default = ''): string
{
    $path = ltrim(trim($path), '/');
    if ($path === '' || preg_match('#^[a-z][a-z0-9+.-]*:|^[/\\\\]|\\\\|[\x00-\x1f]#i', $path)) {
        return $default;
    }
    return $path;
}

// ---------------------------------------------------------------------
// Views
// ---------------------------------------------------------------------
/** Render views/<name>.php with $data extracted into local variables. */
function view(string $name, array $data = []): void
{
    $file = APP_ROOT . '/views/' . $name . '.php';
    if (!is_file($file)) {
        throw new RuntimeException("View not found: {$name}");
    }
    extract($data, EXTR_SKIP);
    require $file;
}

/** Status pill: <span class="status status--in_progress">In progress</span> */
function status_badge(string $status): string
{
    $label = ucfirst(str_replace('_', ' ', $status));
    return '<span class="status status--' . e($status) . '">' . e($label) . '</span>';
}

/** Star rating drawn as two layers: grey stars with red stars clipped to the rating width. */
function stars(float $rating, string $class = ''): string
{
    $pct = max(0, min(100, $rating / 5 * 100));
    $row = str_repeat(icon('star'), 5);
    return '<span class="stars ' . e($class) . '" role="img" aria-label="' . e(number_format($rating, 1)) . ' out of 5 stars">'
         . '<span class="stars__base">' . $row . '</span>'
         . '<span class="stars__fill" style="width:' . round($pct, 1) . '%">' . $row . '</span></span>';
}

/** ['label' => 'In stock', 'class' => 'in'] based on stock and reorder level. */
function stock_status(array $product): array
{
    $qty = (int) $product['stock_qty'];
    if ($qty <= 0) {
        return ['label' => 'Out of stock', 'class' => 'out'];
    }
    if ($qty <= (int) $product['low_stock_threshold']) {
        return ['label' => "Only {$qty} left", 'class' => 'low'];
    }
    return ['label' => 'In stock', 'class' => 'in'];
}

/** JSON that is safe to place inside a <script> tag. */
function json_for_script($data): string
{
    return (string) json_encode($data, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE);
}

/**
 * The shop's map location. Set 'business' => ['map' => ['lat' => .., 'lng' => .., 'zoom' => ..]]
 * in settings/config.php. The default is a approximate point in central Madina.
 */
function shop_location(): array
{
    $map = (array) config('business.map', []);
    return [
        'lat'  => (float) ($map['lat'] ?? 5.6772),
        'lng'  => (float) ($map['lng'] ?? -0.1713),
        'zoom' => (int) ($map['zoom'] ?? 16),
    ];
}

/** Google Maps directions link to the shop (opens the app on phones). */
function directions_url(): string
{
    $loc = shop_location();
    return 'https://www.google.com/maps/dir/?api=1&destination=' . $loc['lat'] . ',' . $loc['lng'];
}

function format_date(?string $date, string $format = 'j M Y'): string
{
    return $date ? date($format, strtotime($date)) : '';
}

function slugify(string $text): string
{
    $text = strtolower(trim($text));
    $text = preg_replace('/[^a-z0-9]+/', '-', $text) ?? '';
    return trim($text, '-');
}
