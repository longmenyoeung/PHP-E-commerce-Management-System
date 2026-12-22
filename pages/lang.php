<?php
$locale = (string) ($pageParams['locale'] ?? 'en');
setLang($locale);

$safeBack = safeLocalReferer();
if ($safeBack !== null) {
    if (!headers_sent()) {
        http_response_code(302);
        header('Location: ' . $safeBack);
    }
    if (PHP_SAPI !== 'cli') {
        exit;
    }
    return;
}

redirectTo('/');
