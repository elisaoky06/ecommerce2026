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
/** url('views/shop.php') -> "/angelmotors/shop.php" locally, "/shop.php" in production */
function url(string $path = ''): string
{
    return BASE_URL . '/' . ltrim($path, '/');
}

/**
 * Full address of a page, e.g. for Paystack's return link.
 * Uses app.base_url when it is a full https:// address; otherwise the current host.
 */
function absolute_url(string $path = ''): string
{
    if (preg_match('#^https?://#', BASE_URL)) {
        return url($path);
    }
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    $host = (string) ($_SERVER['HTTP_HOST'] ?? 'localhost');
    if (!preg_match('/^[A-Za-z0-9.-]+(:\d+)?$/', $host)) {
        $host = 'localhost';
    }
    return ($https ? 'https://' : 'http://') . $host . url($path);
}

/** asset('css/app.css') -> cache-busted URL to css/app.css (also js/, images/, fonts/) */
function asset(string $path): string
{
    $file = APP_ROOT . '/' . ltrim($path, '/');
    $version = is_file($file) ? (string) filemtime($file) : '1';
    return url(ltrim($path, '/')) . '?v=' . $version;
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

/** Validation failed: say what is wrong in the banner too (the field may be off-screen). */
function flash_errors(array $errors): void
{
    $messages = array_values(array_unique(array_map('strval', $errors)));
    $text = 'Please fix: ' . implode(' ', array_slice($messages, 0, 3));
    if (count($messages) > 3) {
        $text .= ' (and ' . (count($messages) - 3) . ' more, highlighted below)';
    }
    flash('error', $text);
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

/** The current request as a path relative to BASE_URL, e.g. "views/shop.php?page=2". */
function current_relative_url(): string
{
    $uri = (string) ($_SERVER['REQUEST_URI'] ?? '/');
    $path = rawurldecode((string) (parse_url($uri, PHP_URL_PATH) ?? '/')); // "%7E" -> "~"
    $query = (string) (parse_url($uri, PHP_URL_QUERY) ?? '');
    $base = rawurldecode(parse_url(BASE_URL, PHP_URL_PATH) ?: '');

    if ($base === '' || stripos($path, $base . '/') === 0 || strcasecmp($path, $base) === 0) {
        $relative = ltrim(substr($path, strlen($base)), '/');
    } else {
        // Could not match the base path: use the running script's location inside the app.
        $script = str_replace('\\', '/', (string) realpath((string) ($_SERVER['SCRIPT_FILENAME'] ?? '')));
        $root = str_replace('\\', '/', (string) realpath(APP_ROOT));
        $relative = ($script !== '' && stripos($script, $root . '/') === 0) ? substr($script, strlen($root) + 1) : '';
    }
    return $relative . ($query !== '' && $relative !== '' ? '?' . $query : '');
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

/** Delivery pricing from settings/config.php ('shop' => ['delivery' => [...]]), with defaults. */
function delivery_rates(): array
{
    $d = (array) config('shop.delivery', []);
    return [
        'base_fee'    => (float) ($d['base_fee'] ?? 20),
        'base_km'     => (float) ($d['base_km'] ?? 3),
        'per_km'      => (float) ($d['per_km'] ?? 4),
        'road_factor' => (float) ($d['road_factor'] ?? 1.3),
        'max_km'      => (float) ($d['max_km'] ?? 0),
    ];
}

/**
 * Estimated road distance in km from the shop to a point: straight-line
 * (haversine) distance times a road factor, since roads are not straight.
 */
function delivery_distance_km(float $lat, float $lng): float
{
    $shop = shop_location();
    $dLat = deg2rad($lat - $shop['lat']);
    $dLng = deg2rad($lng - $shop['lng']);
    $a = sin($dLat / 2) ** 2 + cos(deg2rad($shop['lat'])) * cos(deg2rad($lat)) * sin($dLng / 2) ** 2;
    $straight = 2 * 6371.0 * asin(min(1.0, sqrt($a)));
    return round($straight * delivery_rates()['road_factor'], 1);
}

/** Fee in GHS: base_fee covers the first base_km, then per_km for each extra km, rounded up to a whole cedi. */
function delivery_fee_for_km(float $km): float
{
    $r = delivery_rates();
    return (float) ceil($r['base_fee'] + max(0.0, $km - $r['base_km']) * $r['per_km']);
}

/** Short wording of the pricing, for the product page and FAQ. */
function delivery_rates_text(): string
{
    $r = delivery_rates();
    return money($r['base_fee']) . ' for the first ' . (0 + $r['base_km']) . ' km from our shop, then '
        . money($r['per_km']) . ' per extra km';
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
