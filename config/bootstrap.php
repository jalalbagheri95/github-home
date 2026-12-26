<?php
declare(strict_types=1);

const APP_ROOT = __DIR__ . '/..';
const APP_VERSION = '1.0.1';

if (PHP_VERSION_ID < 80300) {
    http_response_code(500);
    exit('PHP 8.3 or newer is required.');
}

require_once APP_ROOT . '/config/database.php';
require_once APP_ROOT . '/config/logger.php';
require_once APP_ROOT . '/config/security.php';
require_once APP_ROOT . '/config/cache.php';
require_once APP_ROOT . '/config/github.php';
require_once APP_ROOT . '/config/updater.php';
require_once APP_ROOT . '/config/helpers.php';

Cache::boot();

$isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_name('gpa_session');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'domain' => '',
        'secure' => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    session_start();
}

ini_set('display_errors', '0');
ini_set('log_errors', '1');
ini_set('error_log', APP_ROOT . '/storage/logs/php-error.log');

$debugMode = false;
if (Database::configured() && Database::isInstalled()) {
    try {
        $debugMode = Database::getSetting('debug_mode', '0') === '1';
    } catch (Throwable $exception) {
        Logger::warning('Could not read debug setting.', ['error' => $exception->getMessage()]);
    }
}
// Keep error reporting enabled in both modes. Debug controls diagnostic detail, not
// whether important warnings and notices are recorded.
error_reporting(E_ALL);

if (!headers_sent()) {
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
    header("Content-Security-Policy: default-src 'self'; img-src 'self' https: data:; style-src 'self' 'unsafe-inline'; script-src 'self'; connect-src 'self'; form-action 'self'; base-uri 'self'; frame-ancestors 'self'; object-src 'none'");
    if ($isHttps) {
        header('Strict-Transport-Security: max-age=31536000');
    }
}

set_error_handler(static function (int $severity, string $message, string $file, int $line) use ($debugMode): bool {
    if (!(error_reporting() & $severity)) {
        return false;
    }
    $context = ['severity' => $severity];
    if ($debugMode) {
        $context += ['file' => $file, 'line' => $line, 'request' => (string)($_SERVER['REQUEST_URI'] ?? '')];
    }
    Logger::write('php', $message, $context);
    return false;
});

register_shutdown_function(static function (): void {
    $error = error_get_last();
    if ($error && in_array($error['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR, E_USER_ERROR], true)) {
        Logger::error('Fatal PHP error.', [
            'message' => $error['message'] ?? 'Unknown fatal error',
            'file' => $error['file'] ?? '',
            'line' => $error['line'] ?? 0,
        ]);
        if (!headers_sent()) {
            http_response_code(500);
            header('Content-Type: text/html; charset=UTF-8');
            if (function_exists('render_error_page')) {
                render_error_page(500);
            } else {
                echo '<!doctype html><html lang="en"><meta charset="utf-8"><title>500</title><h1>Server error</h1></html>';
            }
        }
    }
});
