<?php

declare(strict_types=1);

use App\Cms\SiteSettings;

require_once __DIR__ . '/../../app/Cms/bootstrap.php';

$settings = cms_settings();
$values = $settings->all();
$token = cms_csrf_token();
$history = $settings->history(30);

function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
?>
<!doctype html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Настройки сайта</title>
    <link rel="stylesheet" href="/public/assets/css/site-settings.css">
</head>
<body>
<main class="settings-page" data-csrf="<?= e($token) ?>">
    <header class="settings-hero">
        <div>
            <p class="eyebrow">CMS</p>
            <h1>Настройки сайта</h1>
            <p>Единое хранилище контента, контактов, SEO, аналитики и брендинга.</p>
        </div>
        <div id="flash" class="flash" role="status" aria-live="polite"></div>
    </header>

    <nav class="settings-tabs" aria-label="Разделы настроек">
        <?php foreach (SiteSettings::GROUPS as $groupKey => $groupTitle): ?>
            <a href="#group-<?= e($groupKey) ?>"><?= e($groupTitle) ?></a>
        <?php endforeach; ?>
    </nav>

    <form id="settings-form" class="settings-grid" enctype="multipart/form-data">
        <input type="hidden" name="csrf_token" value="<?= e($token) ?>">
        <?php foreach (SiteSettings::GROUPS as $groupKey => $groupTitle): ?>
            <section class="settings-card" id="group-<?= e($groupKey) ?>">
                <h2><?= e($groupTitle) ?></h2>
                <?php foreach (SiteSettings::FIELDS as $key => $field): ?>
                    <?php if ($field['group'] !== $groupKey) { continue; } ?>
                    <label class="field" data-key="<?= e($key) ?>">
                        <span><?= e($field['label']) ?></span>
                        <?php if ($field['type'] === 'textarea'): ?>
                            <textarea name="<?= e($key) ?>" rows="4"><?= e($values[$key] ?? '') ?></textarea>
                        <?php elseif ($field['type'] === 'image'): ?>
                            <input type="file" name="<?= e($key) ?>" accept="image/png,image/jpeg,image/webp,image/gif,image/x-icon,image/svg+xml">
                            <input type="hidden" name="<?= e($key) ?>" value="<?= e($values[$key] ?? '') ?>">
                            <img class="preview" src="<?= e($values[$key] ?? '') ?>" alt="Предпросмотр <?= e($field['label']) ?>" <?= empty($values[$key]) ? 'hidden' : '' ?>>
                        <?php else: ?>
                            <input type="<?= e($field['type']) ?>" name="<?= e($key) ?>" value="<?= e($values[$key] ?? '') ?>" <?= !empty($field['required']) ? 'required' : '' ?>>
                        <?php endif; ?>
                        <small class="field-status"></small>
                    </label>
                <?php endforeach; ?>
            </section>
        <?php endforeach; ?>
    </form>

    <section class="settings-card history-card">
        <h2>История изменений</h2>
        <div class="history-list">
            <?php foreach ($history as $item): ?>
                <article>
                    <strong><?= e((string) $item['setting_key']) ?></strong>
                    <span><?= e((string) $item['created_at']) ?> · <?= e((string) $item['actor']) ?></span>
                </article>
            <?php endforeach; ?>
        </div>
    </section>
</main>
<script src="/public/assets/js/site-settings.js" defer></script>
</body>
</html>
