<?php

declare(strict_types=1);

require_once __DIR__ . '/../../app/Cms/bootstrap.php';

header('Content-Type: application/json; charset=utf-8');

try {
    cms_csrf_token();
    cms_verify_csrf();
    $key = (string) ($_POST['key'] ?? '');
    $value = (string) ($_POST['value'] ?? '');
    cms_settings()->save($key, $value);
    echo json_encode(['ok' => true, 'message' => 'Сохранено'], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(http_response_code() >= 400 ? http_response_code() : 422);
    echo json_encode(['ok' => false, 'message' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
}
