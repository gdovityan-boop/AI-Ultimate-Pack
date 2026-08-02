<?php

declare(strict_types=1);

require_once __DIR__ . '/../../app/Cms/bootstrap.php';

header('Content-Type: application/json; charset=utf-8');

try {
    cms_csrf_token();
    cms_verify_csrf();
    $key = (string) ($_POST['key'] ?? '');
    if (!isset(\App\Cms\SiteSettings::FIELDS[$key]) || \App\Cms\SiteSettings::FIELDS[$key]['type'] !== 'image') {
        throw new RuntimeException('Некорректное поле загрузки.');
    }
    if (!isset($_FILES['file']) || $_FILES['file']['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Файл не загружен.');
    }
    if ($_FILES['file']['size'] > 2 * 1024 * 1024) {
        throw new RuntimeException('Максимальный размер файла — 2 МБ.');
    }
    $tmp = (string) $_FILES['file']['tmp_name'];
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($tmp);
    $allowed = ['image/png' => 'png', 'image/jpeg' => 'jpg', 'image/webp' => 'webp', 'image/gif' => 'gif', 'image/x-icon' => 'ico', 'image/svg+xml' => 'svg'];
    if (!isset($allowed[$mime])) {
        throw new RuntimeException('Недопустимый тип файла.');
    }
    if ($mime !== 'image/svg+xml' && getimagesize($tmp) === false) {
        throw new RuntimeException('Файл не является изображением.');
    }
    $uploadDir = __DIR__ . '/../../public/uploads/site-settings';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0775, true);
    }
    $filename = $key . '-' . bin2hex(random_bytes(8)) . '.' . $allowed[$mime];
    $target = $uploadDir . '/' . $filename;
    if (!move_uploaded_file($tmp, $target)) {
        throw new RuntimeException('Не удалось сохранить файл.');
    }
    $path = '/public/uploads/site-settings/' . $filename;
    cms_settings()->save($key, $path);
    echo json_encode(['ok' => true, 'message' => 'Файл загружен', 'path' => $path], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(422);
    echo json_encode(['ok' => false, 'message' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
}
