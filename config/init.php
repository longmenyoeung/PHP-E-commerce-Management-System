<?php

/**
 * Application Initialization
 *
 * Prepares the plain PHP environment:
 * 1. Defines root path helpers and loads .env variables
 * 2. Registers an autoloader for classes/*.php
 * 3. Loads helper functions and configuration
 * 4. Starts the PHP session and configures error reporting
 */

define('BASE_PATH', dirname(__DIR__));

function base_path(string $path = ''): string
{
    if ($path === '') {
        return BASE_PATH;
    }
    return BASE_PATH . DIRECTORY_SEPARATOR . ltrim($path, '/\\');
}

function env_value(string $key, $default = null)
{
    if (isset($_ENV[$key])) {
        return $_ENV[$key];
    }
    $value = getenv($key);
    if ($value !== false) {
        return $value;
    }
    return $default;
}

// Load .env without overwriting system or terminal environment variables
$envFile = base_path('.env');
if (file_exists($envFile)) {
    $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        $line = trim($line);
        if ($line === '' || $line[0] === '#') {
            continue;
        }
        $parts = explode('=', $line, 2);
        $name = trim($parts[0]);
        $value = isset($parts[1]) ? trim(trim($parts[1]), "\"'") : '';
        if ($name !== '' && !isset($_ENV[$name]) && getenv($name) === false) {
            $_ENV[$name] = $value;
            putenv($name . '=' . $value);
        }
    }
}

// Simple OOP PHP autoloader for classes/*.php
spl_autoload_register(function (string $className): void {
    $file = base_path('classes/' . $className . '.php');
    if (file_exists($file)) {
        require_once $file;
    }
});

require_once base_path('includes/helpers.php');

if (PHP_SAPI !== 'cli' && session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (setting('app.debug', true)) {
    ini_set('display_errors', '1');
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', '0');
    error_reporting(0);
}
