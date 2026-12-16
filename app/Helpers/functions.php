<?php

/**
 * Global Helper Functions
 *
 * Simple shortcut functions that we can call anywhere in controllers or views.
 */

// Build a file path starting from the project root folder
function base_path($path = '')
{
    $root = dirname(__DIR__, 2);
    if ($path === '') {
        return $root;
    }
    return $root . DIRECTORY_SEPARATOR . ltrim($path, '/\\');
}

// Read a value from the .env file (with a fallback default)
function env($key, $default = null)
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

// Read a setting from the config/ folder, e.g. config('app.name')
function config($key, $default = null)
{
    static $configs = [];

    $parts = explode('.', $key);
    $fileName = $parts[0];

    if (!isset($configs[$fileName])) {
        $filePath = base_path('config/' . $fileName . '.php');
        if (file_exists($filePath)) {
            $configs[$fileName] = require $filePath;
        } else {
            $configs[$fileName] = [];
        }
    }

    if (count($parts) === 1) {
        return $configs[$fileName];
    }

    if (isset($parts[1]) && array_key_exists($parts[1], $configs[$fileName])) {
        return $configs[$fileName][$parts[1]];
    }

    return $default;
}

// Build a full URL that works in Laragon whether you use /public or a virtual host
function url($path = '')
{
    $scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
    $folder = rtrim(dirname($scriptName), '/');
    if ($folder === '.' || $folder === '\\') {
        $folder = '';
    }

    $cleanPath = ltrim($path, '/');
    if ($cleanPath === '') {
        return $folder === '' ? '/' : $folder . '/';
    }

    return $folder . '/' . $cleanPath;
}

// Build a URL to CSS, JS, or images inside public/assets/
function asset($path)
{
    return url('assets/' . ltrim($path, '/'));
}

// Build a URL to a product image (or a default placeholder if none)
function upload_url($path)
{
    if (empty($path)) {
        return asset('images/placeholder-product.svg');
    }
    if (strpos($path, 'http://') === 0 || strpos($path, 'https://') === 0) {
        return $path;
    }
    return url(ltrim($path, '/'));
}

// Escape HTML characters so users cannot inject malicious <script> tags (XSS protection)
function e($value)
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
}

// Format a number as currency, e.g. 19.5 -> "$19.50"
function money($amount)
{
    $symbol = config('app.currency', '$');
    return $symbol . number_format((float) $amount, 2);
}

// Turn a product title like "Wireless Headphones!" into a URL slug "wireless-headphones"
function slugify($text)
{
    $text = strtolower(trim($text));
    $text = preg_replace('/[^a-z0-9]+/', '-', $text);
    $text = trim((string) $text, '-');
    return $text !== '' ? $text : 'item-' . time();
}

// Generate and store a secret CSRF token in the session to protect HTML forms
function csrf_token()
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    if (empty($_SESSION['_csrf_token'])) {
        $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['_csrf_token'];
}

// Print a hidden <input> containing the CSRF token inside a <form>
function csrf_field()
{
    return '<input type="hidden" name="_token" value="' . e(csrf_token()) . '">';
}

// Check whether the submitted form token matches the session token
function verify_csrf($token)
{
    if (empty($token) || empty($_SESSION['_csrf_token'])) {
        return false;
    }
    return hash_equals($_SESSION['_csrf_token'], $token);
}

// Store or read a one-time message in $_SESSION (disappears after showing once)
function flash($key, $value = null)
{
    if ($value !== null) {
        $_SESSION['_flash'][$key] = $value;
        return null;
    }

    $message = $_SESSION['_flash'][$key] ?? null;
    unset($_SESSION['_flash'][$key]);
    return $message;
}

// Get previously typed form input if validation failed
function old($key, $default = '')
{
    return e($_SESSION['_old'][$key] ?? $default);
}

function set_old_input($data)
{
    unset($data['password'], $data['password_confirmation'], $data['_token']);
    $_SESSION['_old'] = $data;
}

function clear_old_input()
{
    unset($_SESSION['_old']);
}

// Authentication helper functions
function auth_user()
{
    return $_SESSION['user'] ?? null;
}

function is_logged_in()
{
    return auth_user() !== null;
}

function is_admin()
{
    $user = auth_user();
    return $user !== null && ($user['role'] ?? '') === 'admin';
}

// Map order/payment statuses to CSS badge classes
function status_badge_class($status)
{
    $map = [
        'delivered' => 'tag-success',
        'paid' => 'tag-success',
        'processing' => 'tag-info',
        'shipped' => 'tag-info',
        'pending' => 'tag-warning',
        'unpaid' => 'tag-warning',
        'cancelled' => 'tag-danger',
        'refunded' => 'tag-danger',
    ];

    return $map[strtolower((string) $status)] ?? '';
}

// Internationalization (i18n) helpers for English ('en') and Khmer ('km')
function current_locale(): string
{
    $allowed = ['en', 'km'];
    $locale = $_SESSION['locale'] ?? ($_COOKIE['locale'] ?? 'en');
    return in_array($locale, $allowed, true) ? $locale : 'en';
}

function set_locale(string $locale): void
{
    $allowed = ['en', 'km'];
    $target = in_array($locale, $allowed, true) ? $locale : 'en';
    $_SESSION['locale'] = $target;

    if (PHP_SAPI !== 'cli' && !headers_sent()) {
        setcookie('locale', $target, [
            'expires' => time() + (86400 * 365),
            'path' => '/',
            'samesite' => 'Lax',
        ]);
    }
}

function __(string $key, array $replace = []): string
{
    static $dictionaries = [];

    $locale = current_locale();
    foreach ([$locale, 'en'] as $lang) {
        if (!isset($dictionaries[$lang])) {
            $path = base_path("resources/lang/{$lang}.php");
            $dictionaries[$lang] = file_exists($path) ? (require $path) : [];
        }
    }

    $text = $dictionaries[$locale][$key] ?? $dictionaries['en'][$key] ?? $key;
    foreach ($replace as $name => $val) {
        $text = str_replace(':' . $name, (string) $val, $text);
    }

    return $text;
}

function e__(string $key, array $replace = []): string
{
    return e(__($key, $replace));
}

function translate_status(string $status): string
{
    $norm = strtolower(trim($status));
    $key = 'status.' . $norm;
    $translated = __($key);
    return $translated !== $key ? $translated : ucfirst($status);
}

// Save an error message to storage/logs/app.log
function app_log($message, $level = 'ERROR')
{
    $logFile = base_path('storage/logs/app.log');
    $line = '[' . date('Y-m-d H:i:s') . '] [' . $level . '] ' . $message . PHP_EOL;
    @file_put_contents($logFile, $line, FILE_APPEND);
}
