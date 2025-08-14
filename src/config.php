<?php
declare(strict_types=1);

/**
 * Global config/bootstrap.
 * - Loads environment from .env (simple parser)
 * - Configures secure session cookies
 * - Starts the session
 * - Defines helper constants
 */

$root = dirname(__DIR__);
define('BASE_PATH', $root);

function env(string $key, ?string $default = null): ?string {
    static $loaded = false, $env = [];
    if (!$loaded) {
        $envFile = BASE_PATH . '/.env';
        if (file_exists($envFile)) {
            $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
            foreach ($lines as $line) {
                if (strpos(trim($line), '#') === 0) continue;
                $parts = explode('=', $line, 2);
                if (count($parts) === 2) {
                    $env[trim($parts[0])] = trim($parts[1]);
                }
            }
        }
        $loaded = true;
    }
    return $env[$key] ?? $default;
}

date_default_timezone_set('UTC');

// Configure secure session cookies
$secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/',
    'domain' => '',
    'secure' => $secure,
    'httponly' => true,
    'samesite' => 'Lax',
]);
ini_set('session.use_strict_mode', '1');
session_name('APPSESSID');
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Simple error logging to storage/logs/app.log
ini_set('log_errors', '1');
ini_set('error_log', BASE_PATH . '/storage/logs/app.log');
if (env('APP_ENV', 'local') !== 'production') {
    error_reporting(E_ALL);
    ini_set('display_errors', '1');
} else {
    error_reporting(E_ALL & ~E_DEPRECATED & ~E_STRICT);
    ini_set('display_errors', '0');
}
