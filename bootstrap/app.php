<?php

/**
 * Step 1: Bootstrap File
 *
 * This file prepares everything before your app handles a page request:
 * 1. Loads classes automatically (so you don't need 30 require_once lines)
 * 2. Reads settings from the .env file
 * 3. Starts the PHP session (used for login and shopping cart)
 * 4. Turns on error messages while developing locally
 */

// 1. Load Composer autoloader if present, plus a simple PHP autoloader
$vendorAutoload = dirname(__DIR__) . '/vendor/autoload.php';
if (file_exists($vendorAutoload)) {
    require_once $vendorAutoload;
} else {
    // Simple autoloader: turns "App\Core\Router" into "app/Core/Router.php"
    spl_autoload_register(function ($className) {
        $prefix = 'App\\';
        if (strpos($className, $prefix) === 0) {
            $relativePath = substr($className, strlen($prefix));
            $file = dirname(__DIR__) . '/app/' . str_replace('\\', '/', $relativePath) . '.php';
            if (file_exists($file)) {
                require_once $file;
            }
        }
    });
    require_once dirname(__DIR__) . '/app/Helpers/functions.php';
    require_once dirname(__DIR__) . '/app/Helpers/response.php';
}

// 2. Read the .env file line by line
$envFile = dirname(__DIR__) . '/.env';
if (file_exists($envFile)) {
    $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        $line = trim($line);

        // Skip empty lines or comments starting with #
        if ($line === '' || $line[0] === '#') {
            continue;
        }

        // Split "KEY=VALUE" into two parts
        $parts = explode('=', $line, 2);
        $name = trim($parts[0]);
        $value = isset($parts[1]) ? trim($parts[1]) : '';
        $value = trim($value, "\"'");

        if ($name !== '' && !isset($_ENV[$name]) && getenv($name) === false) {
            $_ENV[$name] = $value;
            putenv($name . '=' . $value);
        }
    }
}

// 3. Start PHP session so we can remember logged-in users and flash messages
if (PHP_SAPI !== 'cli' && session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 4. Show errors when APP_DEBUG=true (great for learning and debugging in Laragon)
if (config('app.debug', true)) {
    ini_set('display_errors', '1');
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', '0');
    error_reporting(0);
}
