<?php

/**
 * Plain PHP Global Helper Functions
 */

function setting(string $key, $default = null)
{
    static $settings = null;
    if ($settings === null) {
        $settings = require base_path('config/settings.php');
    }

    $parts = explode('.', $key);
    $current = $settings;
    foreach ($parts as $part) {
        if (!is_array($current) || !array_key_exists($part, $current)) {
            return $default;
        }
        $current = $current[$part];
    }

    return $current;
}

function url(string $path = ''): string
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

function asset(string $path): string
{
    return url('assets/' . ltrim($path, '/'));
}

function upload_url(?string $path): string
{
    if (empty($path)) {
        return asset('images/placeholder-product.svg');
    }
    if (strpos($path, 'http://') === 0 || strpos($path, 'https://') === 0) {
        return $path;
    }
    return url(ltrim($path, '/'));
}

function e($value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
}

function money($amount): string
{
    $symbol = setting('app.currency', '$');
    return $symbol . number_format((float) $amount, 2);
}

function slugify(string $text): string
{
    $text = strtolower(trim($text));
    $text = preg_replace('/[^a-z0-9]+/', '-', $text);
    $text = trim((string) $text, '-');
    return $text !== '' ? $text : 'item-' . time();
}

function request_method(): string
{
    return strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
}

function request_path(): string
{
    $uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
    if ($uri === false || $uri === null) {
        $uri = '/';
    }

    $scriptFolder = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
    if ($scriptFolder !== '/' && $scriptFolder !== '.' && $scriptFolder !== '\\') {
        if (strpos($uri, $scriptFolder) === 0) {
            $uri = substr($uri, strlen($scriptFolder));
        }
    }

    $uri = '/' . trim($uri, '/');
    return $uri === '' ? '/' : $uri;
}

function post_value(string $key, $default = '')
{
    if (isset($_POST[$key])) {
        return is_string($_POST[$key]) ? trim($_POST[$key]) : $_POST[$key];
    }
    return $default;
}

function get_value(string $key, $default = '')
{
    if (isset($_GET[$key])) {
        return is_string($_GET[$key]) ? trim($_GET[$key]) : $_GET[$key];
    }
    return $default;
}

function redirect_to(string $path, int $status = 302): void
{
    if (!headers_sent()) {
        http_response_code($status);
        header('Location: ' . url($path));
    }
    if (PHP_SAPI !== 'cli') {
        exit;
    }
}

function redirect_back(string $fallback = '/'): void
{
    $target = !empty($_SERVER['HTTP_REFERER']) ? $_SERVER['HTTP_REFERER'] : url($fallback);
    if (!headers_sent()) {
        http_response_code(302);
        header('Location: ' . $target);
    }
    if (PHP_SAPI !== 'cli') {
        exit;
    }
}

function send_download(string $content, string $filename, string $contentType = 'text/csv; charset=UTF-8'): void
{
    $safeName = preg_replace('/[^A-Za-z0-9._-]/', '_', $filename) ?: 'export.csv';
    if (!headers_sent()) {
        http_response_code(200);
        header('Content-Type: ' . $contentType);
        header('Content-Disposition: attachment; filename="' . $safeName . '"');
        header('Cache-Control: no-store, no-cache, must-revalidate');
    }
    echo $content;
    if (PHP_SAPI !== 'cli') {
        exit;
    }
}

// CSRF token helpers
function csrf_token(): string
{
    if (PHP_SAPI !== 'cli' && session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    if (empty($_SESSION['_csrf_token'])) {
        $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['_csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf_request(): bool
{
    $token = $_POST['_token'] ?? ($_GET['_token'] ?? '');
    if (empty($token) || empty($_SESSION['_csrf_token'])) {
        flash('error', __('msg.csrf_invalid'));
        return false;
    }
    if (!hash_equals($_SESSION['_csrf_token'], (string) $token)) {
        flash('error', __('msg.csrf_invalid'));
        return false;
    }
    return true;
}

// Flash & old form input helpers
function flash(string $key, $value = null)
{
    if ($value !== null) {
        $_SESSION['_flash'][$key] = $value;
        return null;
    }

    $message = $_SESSION['_flash'][$key] ?? null;
    unset($_SESSION['_flash'][$key]);
    return $message;
}

function old(string $key, $default = ''): string
{
    return e($_SESSION['_old'][$key] ?? $default);
}

function set_old_input(array $data): void
{
    unset($data['password'], $data['password_confirmation'], $data['_token']);
    $_SESSION['_old'] = $data;
}

function clear_old_input(): void
{
    unset($_SESSION['_old']);
}

// Auth shortcuts
function auth_user(): ?array
{
    return Auth::user();
}

function is_logged_in(): bool
{
    return Auth::check();
}

function is_admin(): bool
{
    return Auth::isAdmin();
}

function status_badge_class(string $status): string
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

    return $map[strtolower($status)] ?? '';
}

// i18n shortcuts
function current_locale(): string
{
    return Language::current();
}

function set_locale(string $locale): void
{
    Language::set($locale);
}

function __(string $key, array $replace = []): string
{
    return Language::get($key, $replace);
}

function e__(string $key, array $replace = []): string
{
    return e(Language::get($key, $replace));
}

function translate_status(string $status): string
{
    return Language::status($status);
}

// View & layout renderer
function render_page(string $pageFile, array $data = [], ?string $layout = 'app'): void
{
    $fullPage = base_path('pages/' . $pageFile . '.php');
    if (!file_exists($fullPage)) {
        throw new RuntimeException('Page not found: ' . $fullPage);
    }

    extract($data, EXTR_SKIP);

    if ($layout === 'admin') {
        require base_path('includes/admin_header.php');
        require $fullPage;
        require base_path('includes/admin_footer.php');
        clear_old_input();
        return;
    }

    if ($layout === 'app') {
        require base_path('includes/header.php');
        require $fullPage;
        require base_path('includes/footer.php');
        clear_old_input();
        return;
    }

    require $fullPage;
    clear_old_input();
}

// Route matcher (used by public/index.php and tests)
function dispatch_route(string $method, string $path): int
{
    $routes = [
        ['GET',  '#^/$#',                              'home',                  []],
        ['GET',  '#^/lang/([a-zA-Z]{2})$#',            'lang',                  ['locale']],
        ['GET',  '#^/products$#',                      'products',              []],
        ['GET',  '#^/products/([^/]+)$#',              'product_detail',        ['slug']],
        ['GET',  '#^/categories/([^/]+)$#',            'products',              ['categorySlug']],

        ['GET',  '#^/cart$#',                          'cart',                  []],
        ['POST', '#^/cart/add$#',                      'cart',                  ['cartAction' => 'add']],
        ['POST', '#^/cart/update$#',                   'cart',                  ['cartAction' => 'update']],
        ['POST', '#^/cart/remove$#',                   'cart',                  ['cartAction' => 'remove']],
        ['POST', '#^/cart/clear$#',                    'cart',                  ['cartAction' => 'clear']],

        ['GET',  '#^/login$#',                         'login',                 []],
        ['POST', '#^/login$#',                         'login',                 []],
        ['GET',  '#^/register$#',                      'register',              []],
        ['POST', '#^/register$#',                      'register',              []],
        ['POST', '#^/logout$#',                        'logout',                []],

        ['GET',  '#^/checkout$#',                      'checkout',              []],
        ['POST', '#^/checkout$#',                      'checkout',              []],
        ['GET',  '#^/orders$#',                        'orders',                []],
        ['GET',  '#^/orders/(\d+)$#',                  'order_detail',          ['orderId']],

        ['GET',  '#^/admin$#',                         'admin/dashboard',       []],
        ['GET',  '#^/admin/products$#',                'admin/products',        []],
        ['GET',  '#^/admin/products/create$#',         'admin/product_form',    []],
        ['POST', '#^/admin/products$#',                'admin/product_form',    ['productAction' => 'store']],
        ['GET',  '#^/admin/products/(\d+)/edit$#',     'admin/product_form',    ['productId']],
        ['POST', '#^/admin/products/(\d+)/update$#',   'admin/product_form',    ['productId', 'productAction' => 'update']],
        ['POST', '#^/admin/products/(\d+)/delete$#',   'admin/products',        ['deleteId']],

        ['GET',  '#^/admin/categories$#',              'admin/categories',      []],
        ['POST', '#^/admin/categories$#',              'admin/categories',      ['catAction' => 'store']],
        ['POST', '#^/admin/categories/(\d+)/update$#', 'admin/categories',      ['catId', 'catAction' => 'update']],
        ['POST', '#^/admin/categories/(\d+)/delete$#', 'admin/categories',      ['catId', 'catAction' => 'delete']],

        ['GET',  '#^/admin/orders$#',                  'admin/orders',          []],
        ['GET',  '#^/admin/orders/(\d+)$#',            'admin/order_detail',    ['orderId']],
        ['POST', '#^/admin/orders/(\d+)/status$#',     'admin/order_detail',    ['orderId', 'orderAction' => 'updateStatus']],

        ['GET',  '#^/admin/users$#',                   'admin/users',           []],
        ['POST', '#^/admin/users/(\d+)/update$#',      'admin/users',           ['userId']],

        ['GET',  '#^/admin/suppliers$#',               'admin/suppliers',       []],
        ['POST', '#^/admin/suppliers$#',               'admin/suppliers',       ['supAction' => 'store']],
        ['POST', '#^/admin/suppliers/(\d+)/update$#',  'admin/suppliers',       ['supId', 'supAction' => 'update']],
        ['POST', '#^/admin/suppliers/(\d+)/delete$#',  'admin/suppliers',       ['supId', 'supAction' => 'delete']],

        ['GET',  '#^/admin/stock$#',                   'admin/stock',           []],
        ['POST', '#^/admin/stock$#',                   'admin/stock',           ['stockAction' => 'store']],

        ['GET',  '#^/admin/expenses$#',                'admin/expenses',        []],
        ['POST', '#^/admin/expenses$#',                'admin/expenses',        ['expAction' => 'store']],
        ['POST', '#^/admin/expenses/(\d+)/delete$#',   'admin/expenses',        ['expId', 'expAction' => 'delete']],

        ['GET',  '#^/admin/income$#',                  'admin/income',          []],
        ['GET',  '#^/admin/income/export$#',           'admin/income',          ['exportCsv' => true]],
    ];

    foreach ($routes as [$routeMethod, $pattern, $page, $paramSpec]) {
        if ($routeMethod !== $method) {
            continue;
        }
        if (preg_match($pattern, $path, $matches)) {
            $routeParams = [];
            $captureIdx = 1;
            foreach ($paramSpec as $key => $val) {
                if (is_int($key)) {
                    $routeParams[$val] = $matches[$captureIdx++] ?? null;
                } else {
                    $routeParams[$key] = $val;
                }
            }
            require base_path('pages/' . $page . '.php');
            return http_response_code() ?: 200;
        }
    }

    http_response_code(404);
    render_page('404', ['title' => '404', 'path' => $path], 'app');
    return 404;
}

function app_log(string $message, string $level = 'ERROR'): void
{
    $logFile = base_path('storage/logs/app.log');
    $line = '[' . date('Y-m-d H:i:s') . '] [' . $level . '] ' . $message . PHP_EOL;
    @file_put_contents($logFile, $line, FILE_APPEND);
}
