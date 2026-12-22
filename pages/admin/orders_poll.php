<?php
if (!Auth::checkActiveAdmin()) {
    if (!headers_sent()) {
        http_response_code(403);
        header('Content-Type: application/json; charset=UTF-8');
        header('Cache-Control: no-store');
    }
    echo json_encode(['ok' => false]);
    return;
}

if (!headers_sent()) {
    http_response_code(200);
    header('Content-Type: application/json; charset=UTF-8');
    header('Cache-Control: no-store, no-cache, must-revalidate');
}

echo json_encode(Order::openAlertSummary(), JSON_UNESCAPED_UNICODE);
