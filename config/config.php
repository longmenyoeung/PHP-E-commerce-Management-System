<?php

/**
 * Plain PHP Configuration & Startup
 *
 * Defines database/store constants, registers the classes/ autoloader,
 * configures secure sessions and HTTP security headers, and loads helpers.
 */

define('ROOT_PATH', dirname(__DIR__));

function rootPath(string $path = ''): string
{
    if ($path === '') {
        return ROOT_PATH;
    }
    return ROOT_PATH . DIRECTORY_SEPARATOR . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, ltrim($path, '/\\'));
}

function readEnv(string $key, $default = '')
{
    if (isset($_ENV[$key])) {
        return $_ENV[$key];
    }
    $value = getenv($key);
    return $value !== false ? $value : $default;
}

// Optional .env loader for local/cloud overrides (does not overwrite existing env vars)
$envPath = rootPath('.env');
if (file_exists($envPath)) {
    foreach (file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        $line = trim($line);
        if ($line === '' || $line[0] === '#') {
            continue;
        }
        $parts = explode('=', $line, 2);
        $k = trim($parts[0]);
        $v = isset($parts[1]) ? trim(trim($parts[1]), "\"'") : '';
        if ($k !== '' && !isset($_ENV[$k]) && getenv($k) === false) {
            $_ENV[$k] = $v;
            putenv($k . '=' . $v);
        }
    }
}

// Application constants
define('APP_NAME', (string) readEnv('APP_NAME', 'ShopLite E-Commerce'));
define('APP_ENV', (string) readEnv('APP_ENV', 'local'));
define('APP_DEBUG', filter_var(readEnv('APP_DEBUG', APP_ENV !== 'production'), FILTER_VALIDATE_BOOLEAN));
define('APP_URL', (string) readEnv('APP_URL', 'http://localhost'));
define('APP_CURRENCY', '$');
define('TAX_RATE', 0.08);
define('SHIPPING_FEE', 9.99);
define('FREE_SHIPPING_THRESHOLD', 100.00);

// MySQL database constants
define('DB_DRIVER', (string) readEnv('DB_CONNECTION', 'mysql'));
define('DB_HOST', (string) readEnv('DB_HOST', '127.0.0.1'));
define('DB_PORT', (string) readEnv('DB_PORT', '3306'));
define('DB_NAME', (string) readEnv('DB_DATABASE', 'ecommerce_db'));
define('DB_USER', (string) readEnv('DB_USERNAME', 'root'));
define('DB_PASS', (string) readEnv('DB_PASSWORD', ''));
define('DB_CHARSET', 'utf8mb4');

// Autoload classes from classes/*.php
spl_autoload_register(function (string $className): void {
    $safeName = basename(str_replace('\\', '/', $className));
    $classFile = rootPath('classes/' . $safeName . '.php');
    if (file_exists($classFile)) {
        require_once $classFile;
    }
});

require_once rootPath('includes/helpers.php');

// Start hardened session and send HTTP security headers for web requests
if (PHP_SAPI !== 'cli') {
    if (session_status() === PHP_SESSION_NONE) {
        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        ini_set('session.cookie_httponly', '1');

        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/',
            'secure' => isHttpsRequest(),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();
    }

    sendSecurityHeaders();
}

if (APP_DEBUG) {
    ini_set('display_errors', '1');
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', '0');
    error_reporting(E_ALL & ~E_DEPRECATED & ~E_NOTICE);
    ini_set('log_errors', '1');
}
