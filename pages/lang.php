<?php
$locale = (string) ($routeParams['locale'] ?? 'en');
set_locale($locale);

$referer = $_SERVER['HTTP_REFERER'] ?? '';
if ($referer !== '') {
    $refHost = parse_url($referer, PHP_URL_HOST);
    $curHost = $_SERVER['HTTP_HOST'] ?? '';
    $curHostOnly = explode(':', $curHost)[0];
    if ($refHost === null || $refHost === $curHost || $refHost === $curHostOnly) {
        if (!headers_sent()) {
            http_response_code(302);
            header('Location: ' . $referer);
        }
        if (PHP_SAPI !== 'cli') {
            exit;
        }
        return;
    }
}

redirect_to('/');
