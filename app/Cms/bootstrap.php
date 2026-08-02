<?php

declare(strict_types=1);

use App\Cms\SiteSettings;

require_once __DIR__ . '/SiteSettings.php';

function cms_db(): PDO
{
    $dir = dirname(__DIR__, 2) . '/database';
    if (!is_dir($dir)) {
        mkdir($dir, 0775, true);
    }
    $pdo = new PDO('sqlite:' . $dir . '/cms.sqlite');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->exec(file_get_contents($dir . '/schema.sql'));
    return $pdo;
}

function cms_settings(): SiteSettings
{
    return new SiteSettings(cms_db());
}

function cms_csrf_token(): string
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }
    $_SESSION['csrf_token'] ??= bin2hex(random_bytes(32));
    return $_SESSION['csrf_token'];
}

function cms_verify_csrf(): void
{
    if (!hash_equals($_SESSION['csrf_token'] ?? '', $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '')) {
        http_response_code(419);
        throw new RuntimeException('CSRF token mismatch.');
    }
}
