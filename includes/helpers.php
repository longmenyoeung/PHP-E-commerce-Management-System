<?php

/**
 * Plain PHP Helper Functions
 */

function siteUrl(string $path = ''): string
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

function assetUrl(string $path): string
{
    return siteUrl('assets/' . ltrim($path, '/'));
}

function uploadUrl(?string $path): string
{
    if (empty($path)) {
        return assetUrl('images/placeholder-product.svg');
    }
    $clean = trim((string) $path);
    if (strpos($clean, 'http://') === 0 || strpos($clean, 'https://') === 0) {
        return $clean;
    }
    return siteUrl(ltrim(str_replace('..', '', $clean), '/'));
}

function e($value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
}

function formatMoney($amount): string
{
    return APP_CURRENCY . number_format((float) $amount, 2);
}

function makeSlug(string $text): string
{
    $text = strtolower(trim($text));
    $text = preg_replace('/[^a-z0-9]+/', '-', $text);
    $text = trim((string) $text, '-');
    return $text !== '' ? $text : 'item-' . time();
}

function requestMethod(): string
{
    return strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
}

function requestPath(): string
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

function postParam(string $key, $default = '')
{
    if (isset($_POST[$key])) {
        return is_string($_POST[$key]) ? trim($_POST[$key]) : $_POST[$key];
    }
    return $default;
}

function getParam(string $key, $default = '')
{
    if (isset($_GET[$key])) {
        return is_string($_GET[$key]) ? trim($_GET[$key]) : $_GET[$key];
    }
    return $default;
}

function redirectTo(string $path, int $status = 302): void
{
    $target = str_replace(["\r", "\n"], '', siteUrl($path));
    if (!headers_sent()) {
        http_response_code($status);
        header('Location: ' . $target);
    }
    if (PHP_SAPI !== 'cli') {
        exit;
    }
}

function isHttpsRequest(): bool
{
    if (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off') {
        return true;
    }
    if (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && strtolower((string) $_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https') {
        return true;
    }
    return (int) ($_SERVER['SERVER_PORT'] ?? 0) === 443;
}

function sendSecurityHeaders(): void
{
    if (headers_sent()) {
        return;
    }
    header_remove('X-Powered-By');
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
    header("Content-Security-Policy: default-src 'self'; script-src 'self' 'unsafe-inline'; style-src 'self' 'unsafe-inline'; img-src 'self' data:; font-src 'self'; object-src 'none'; base-uri 'self'; form-action 'self'; frame-ancestors 'self'");
}

function safeLocalReferer(): ?string
{
    $referer = trim((string) ($_SERVER['HTTP_REFERER'] ?? ''));
    $referer = str_replace(["\r", "\n", "\0"], '', $referer);
    if ($referer === '') {
        return null;
    }

    $parts = parse_url($referer);
    if ($parts === false) {
        return null;
    }

    if (!empty($parts['scheme']) && !in_array(strtolower($parts['scheme']), ['http', 'https'], true)) {
        return null;
    }

    if (!empty($parts['host'])) {
        $refHost = strtolower($parts['host']);
        $curHostHeader = strtolower((string) ($_SERVER['HTTP_HOST'] ?? $_SERVER['SERVER_NAME'] ?? ''));
        $curHostOnly = explode(':', $curHostHeader)[0];
        if ($curHostOnly === '' || ($refHost !== $curHostOnly && $refHost !== $curHostHeader)) {
            return null;
        }
    }

    $path = $parts['path'] ?? '/';
    if ($path === '' || $path[0] !== '/' || (isset($path[1]) && $path[1] === '/')) {
        return null;
    }

    return $path . (!empty($parts['query']) ? '?' . $parts['query'] : '');
}

function redirectBack(string $fallback = '/'): void
{
    $safeReferer = safeLocalReferer();
    $target = $safeReferer !== null ? $safeReferer : str_replace(["\r", "\n"], '', siteUrl($fallback));
    if (!headers_sent()) {
        http_response_code(302);
        header('Location: ' . $target);
    }
    if (PHP_SAPI !== 'cli') {
        exit;
    }
}

function downloadCsv(string $content, string $filename): void
{
    $safeName = preg_replace('/[^A-Za-z0-9._-]/', '_', $filename) ?: 'export.csv';
    if (!headers_sent()) {
        http_response_code(200);
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="' . $safeName . '"');
        header('Cache-Control: no-store, no-cache, must-revalidate');
    }
    echo $content;
    if (PHP_SAPI !== 'cli') {
        exit;
    }
}

// CSRF protection helpers
function csrfToken(): string
{
    if (PHP_SAPI !== 'cli' && session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    if (empty($_SESSION['_csrf_token'])) {
        $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['_csrf_token'];
}

function csrfInput(): string
{
    return '<input type="hidden" name="_token" value="' . e(csrfToken()) . '">';
}

function verifyCsrf(): bool
{
    if (requestMethod() !== 'POST') {
        setFlash('error', lang('msg.csrf_invalid'));
        return false;
    }

    $token = $_POST['_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    if (empty($token) || empty($_SESSION['_csrf_token'])) {
        setFlash('error', lang('msg.csrf_invalid'));
        return false;
    }
    if (!hash_equals($_SESSION['_csrf_token'], (string) $token)) {
        setFlash('error', lang('msg.csrf_invalid'));
        return false;
    }
    return true;
}

// Session message & old form input helpers
function setFlash(string $key, $value): void
{
    $_SESSION['_flash'][$key] = $value;
}

function getFlash(string $key)
{
    $message = $_SESSION['_flash'][$key] ?? null;
    unset($_SESSION['_flash'][$key]);
    return $message;
}

function oldInput(string $key, $default = ''): string
{
    return e($_SESSION['_old'][$key] ?? $default);
}

function saveOldInput(array $data): void
{
    unset($data['password'], $data['password_confirmation'], $data['_token']);
    $_SESSION['_old'] = $data;
}

function clearOldInput(): void
{
    unset($_SESSION['_old']);
}

// Auth state helpers
function currentUser(): ?array
{
    return Auth::user();
}

function isLoggedIn(): bool
{
    return Auth::check();
}

function isAdmin(): bool
{
    return Auth::isAdmin();
}

function statusBadgeClass(string $status): string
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

// Language helpers (EN / KM)
function currentLang(): string
{
    return Language::current();
}

function setLang(string $locale): void
{
    Language::set($locale);
}

function lang(string $key, array $replace = []): string
{
    return Language::get($key, $replace);
}

function elang(string $key, array $replace = []): string
{
    return e(Language::get($key, $replace));
}

function statusText(string $status): string
{
    return Language::status($status);
}

function renderPage(string $pageFile, array $data = [], ?string $layout = 'app'): void
{
    $fullPage = rootPath('pages/' . $pageFile . '.php');
    if (!file_exists($fullPage)) {
        throw new RuntimeException('Page not found: ' . $fullPage);
    }

    extract($data, EXTR_SKIP);

    if ($layout === 'admin') {
        require rootPath('includes/admin_header.php');
        require $fullPage;
        require rootPath('includes/admin_footer.php');
        clearOldInput();
        return;
    }

    if ($layout === 'app') {
        require rootPath('includes/header.php');
        require $fullPage;
        require rootPath('includes/footer.php');
        clearOldInput();
        return;
    }

    require $fullPage;
    clearOldInput();
}

function writeLog(string $message, string $level = 'ERROR'): void
{
    $logFile = rootPath('storage/logs/app.log');
    $line = '[' . date('Y-m-d H:i:s') . '] [' . $level . '] ' . $message . PHP_EOL;
    @file_put_contents($logFile, $line, FILE_APPEND);
}
