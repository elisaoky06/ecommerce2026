<?php
/**
 * Bootstrap: include this at the top of every entry point
 * (pages in the project root, admin/, and actions/).
 *
 *   require_once __DIR__ . '/../settings/core.php';       // from root
 *   require_once __DIR__ . '/../settings/core.php';    // from a sub-folder
 */

declare(strict_types=1);

define('APP_ROOT', dirname(__DIR__));

/**
 * A writable folder for app files (login locks, logs, saved emails, ...): storage/<sub>.
 * Some servers (e.g. the school server) don't let PHP write into uploaded folders;
 * then the server's temp folder is used instead, so nothing silently stops working.
 */
function storage_dir(string $sub): string
{
    $dir = APP_ROOT . '/storage/' . $sub;
    if (!is_dir($dir)) {
        @mkdir($dir, 0775, true);
    }
    if (is_dir($dir) && is_writable($dir)) {
        return $dir;
    }
    $tmp = rtrim(sys_get_temp_dir(), '/\\') . '/angelmotors-' . substr(hash('sha256', APP_ROOT), 0, 12) . '/' . $sub;
    if (!is_dir($tmp)) {
        @mkdir($tmp, 0700, true);
    }
    return $tmp;
}

// ---------------------------------------------------------------------
// Config
// ---------------------------------------------------------------------
$configFile = APP_ROOT . '/settings/config.php';
if (!is_file($configFile)) {
    http_response_code(500);
    exit('Missing settings/config.php. Copy settings/config.sample.php to settings/config.php and fill it in.');
}
$GLOBALS['__config'] = require $configFile;

// Database login lives in settings/db_cred.php (school server or XAMPP, picked automatically).
// If that file is present it overrides the 'db' block in config.php.
if (is_file(APP_ROOT . '/settings/db_cred.php')) {
    require_once APP_ROOT . '/settings/db_cred.php';
    $GLOBALS['__config']['db'] = array_merge($GLOBALS['__config']['db'] ?? [], [
        'host' => DB_HOST,
        'name' => DB_NAME,
        'user' => DB_USER,
        'pass' => DB_PASS,
    ]);
}

// Paystack secret key lives in settings/paystack_cred.php (test or live key).
if (is_file(APP_ROOT . '/settings/paystack_cred.php')) {
    require_once APP_ROOT . '/settings/paystack_cred.php';
    if (defined('PAYSTACK_SECRET_KEY') && PAYSTACK_SECRET_KEY !== '') {
        $GLOBALS['__config']['paystack']['secret_key'] = trim(PAYSTACK_SECRET_KEY);
    }
}

// Email login lives in settings/mail_cred.php (Gmail + app password). When filled in,
// every email is really sent through Gmail with PHPMailer.
if (is_file(APP_ROOT . '/settings/mail_cred.php')) {
    require_once APP_ROOT . '/settings/mail_cred.php';
    // On XAMPP (localhost) emails stay in storage/mail/ unless MAIL_SEND_LOCALLY is true:
    // antivirus such as Avast's Mail Shield blocks Gmail's secure connection on this PC.
    $isLocal = PHP_SAPI === 'cli' || in_array(strtolower(explode(':', (string) ($_SERVER['HTTP_HOST'] ?? ''))[0]), ['localhost', '127.0.0.1', '::1'], true);
    $sendHere = !$isLocal || (defined('MAIL_SEND_LOCALLY') && MAIL_SEND_LOCALLY);
    if ($sendHere && defined('MAIL_USER') && MAIL_USER !== '' && defined('MAIL_PASS') && MAIL_PASS !== '') {
        $GLOBALS['__config']['mail'] = array_merge($GLOBALS['__config']['mail'] ?? [], [
            'driver' => 'smtp',
            'from'   => MAIL_USER,
            // The name people see in their inbox (the address itself stays the Gmail address).
            'from_name' => defined('MAIL_FROM_NAME') && MAIL_FROM_NAME !== '' ? MAIL_FROM_NAME : 'AngelMotors',
            'smtp'   => [
                'host'       => 'smtp.gmail.com',
                'port'       => 587,
                'encryption' => 'tls',
                'username'   => MAIL_USER,
                'password'   => str_replace(' ', '', MAIL_PASS),
            ],
        ]);
    }
}

/**
 * Read a config value with dot notation: config('db.host')
 */
function config(string $key, $default = null)
{
    $value = $GLOBALS['__config'];
    foreach (explode('.', $key) as $part) {
        if (!is_array($value) || !array_key_exists($part, $value)) {
            return $default;
        }
        $value = $value[$part];
    }
    return $value;
}

// ---------------------------------------------------------------------
// Errors and timezone
// ---------------------------------------------------------------------
date_default_timezone_set(config('app.timezone', 'Africa/Accra'));

if (config('env') === 'production') {
    error_reporting(E_ALL);
    ini_set('display_errors', '0');
    ini_set('log_errors', '1');
    ini_set('error_log', storage_dir('logs') . '/php-error.log');
} else {
    error_reporting(E_ALL);
    ini_set('display_errors', '1');
}

// ---------------------------------------------------------------------
// Base URL (no trailing slash). Auto-detected unless set in config.
// ---------------------------------------------------------------------
function detect_base_path(): string
{
    // Preferred: compare the requested URL path with the script's file path. This also works
    // for per-user folders such as /~elisa.okyere/angelmotors on the school server, where
    // the app is not inside DOCUMENT_ROOT.
    $scriptName = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? ''));
    $scriptFile = realpath((string) ($_SERVER['SCRIPT_FILENAME'] ?? '')) ?: '';
    $root = realpath(APP_ROOT) ?: APP_ROOT;
    $scriptFile = str_replace('\\', '/', $scriptFile);
    $root = rtrim(str_replace('\\', '/', $root), '/');
    if ($scriptName !== '' && $scriptFile !== '' && stripos($scriptFile, $root . '/') === 0) {
        $relative = substr($scriptFile, strlen($root));           // e.g. "/views/login.php"
        $len = strlen($relative);
        if (strcasecmp(substr($scriptName, -$len), $relative) === 0) {
            return rtrim(substr($scriptName, 0, -$len), '/');   // e.g. "/~elisa.okyere/angelmotors"
        }
    }

    // Fallback: the app folder's position inside DOCUMENT_ROOT.
    $docRoot = realpath($_SERVER['DOCUMENT_ROOT'] ?? '') ?: '';
    $appRoot = realpath(APP_ROOT) ?: APP_ROOT;
    $docRoot = rtrim(str_replace('\\', '/', $docRoot), '/');
    $appRoot = rtrim(str_replace('\\', '/', $appRoot), '/');

    if ($docRoot !== '' && stripos($appRoot, $docRoot) === 0) {
        return substr($appRoot, strlen($docRoot)); // "" or "/angelmotors"
    }
    return '';
}

$configuredBase = rtrim((string) config('app.base_url', ''), '/');
define('BASE_URL', $configuredBase !== '' ? $configuredBase : detect_base_path());

// ---------------------------------------------------------------------
// Session (hardened cookie settings)
// ---------------------------------------------------------------------
if (session_status() === PHP_SESSION_NONE) {
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
          || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');

    session_name('AMSESSID');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => (BASE_URL === '' || preg_match('#^https?://#', BASE_URL)) ? '/' : BASE_URL . '/',
        'secure'   => $https,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    ini_set('session.use_strict_mode', '1');
    session_start();
}

// ---------------------------------------------------------------------
// Autoload models from classes/ and controllers from controllers/:
//   class Product        -> classes/product_class.php
//   class ShopController -> controllers/shop_controller.php
//   class Database       -> settings/db_class.php
// ---------------------------------------------------------------------
spl_autoload_register(function (string $class): void {
    $snake = strtolower((string) preg_replace('/(?<!^)[A-Z]/', '_$0', $class));
    if ($class === 'Database') {
        $file = APP_ROOT . '/settings/db_class.php';
    } elseif (str_ends_with($class, 'Controller')) {
        $file = APP_ROOT . '/controllers/' . substr($snake, 0, -strlen('_controller')) . '_controller.php';
    } else {
        $file = APP_ROOT . '/classes/' . $snake . '_class.php';
    }
    if (is_file($file)) {
        require_once $file;
    }
});

require_once APP_ROOT . '/settings/helpers.php';
require_once APP_ROOT . '/settings/icons.php';

// Move paid orders to "out for delivery" / "ready for pickup" at their dispatch time
// (checked at most once a minute on normal page visits; see classes/order_automation_class.php).
if (PHP_SAPI !== 'cli') {
    OrderAutomation::tick();
}

// ---------------------------------------------------------------------
// Login gate: guests are sent to the login page first (they can switch
// to "Create an account" from there). Turn off with
// 'app' => ['require_login' => false] in config.php to let guests browse.
// ---------------------------------------------------------------------
const PUBLIC_SCRIPTS = [
    'views/login.php', 'views/register.php', 'views/forgot_password.php', 'views/reset_password.php',
    'actions/login_action.php', 'actions/register_action.php', 'actions/logout_action.php',
    'actions/forgot_password_action.php', 'actions/reset_password_action.php',
    'actions/paystack_webhook_action.php', // called by Paystack's server, which has no login
    'views/media.php', // photos kept in the database (same as files in uploads/, which are public too)
];

function login_gate_enabled(): bool
{
    return (bool) config('app.require_login', true);
}

(function (): void {
    if (PHP_SAPI === 'cli' || !login_gate_enabled() || Auth::check()) {
        return;
    }
    $script = str_replace(DIRECTORY_SEPARATOR, '/', (string) realpath($_SERVER['SCRIPT_FILENAME'] ?? ''));
    $root = str_replace(DIRECTORY_SEPARATOR, '/', (string) realpath(APP_ROOT));
    $relative = ltrim(substr($script, strlen($root)), '/');
    if (in_array($relative, PUBLIC_SCRIPTS, true)) {
        return;
    }
    // Remember where they were going (not for the homepage) so login can return them there.
    $target = current_relative_url();
    if ($target !== '' && $target !== 'index.php' && ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET') {
        $_SESSION['_intended'] = $target;
    }
    if (str_contains((string) ($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json')) {
        http_response_code(401);
        header('Content-Type: application/json');
        exit(json_encode(['ok' => false, 'message' => 'Please log in to continue.']));
    }
    redirect('views/login.php');
})();
