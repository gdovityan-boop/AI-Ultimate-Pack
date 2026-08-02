<?php

declare(strict_types=1);

namespace App\Cms;

use PDO;
use RuntimeException;

final class SiteSettings
{
    public const GROUPS = [
        'general' => 'Общие настройки',
        'contacts' => 'Контактные данные',
        'social' => 'Социальные сети',
        'branding' => 'Логотип и иконки',
        'seo' => 'SEO',
        'analytics' => 'Аналитика',
        'legal' => 'Реквизиты',
        'footer' => 'Подвал сайта',
        'header' => 'Шапка сайта',
    ];

    public const FIELDS = [
        'site_name' => ['group' => 'general', 'label' => 'Название сайта', 'type' => 'text', 'required' => true],
        'short_description' => ['group' => 'general', 'label' => 'Краткое описание', 'type' => 'textarea'],
        'full_description' => ['group' => 'general', 'label' => 'Полное описание', 'type' => 'textarea'],
        'phone' => ['group' => 'contacts', 'label' => 'Телефон', 'type' => 'tel'],
        'phone_extra' => ['group' => 'contacts', 'label' => 'Дополнительный телефон', 'type' => 'tel'],
        'email' => ['group' => 'contacts', 'label' => 'Email', 'type' => 'email'],
        'address' => ['group' => 'contacts', 'label' => 'Адрес', 'type' => 'textarea'],
        'city' => ['group' => 'contacts', 'label' => 'Город', 'type' => 'text'],
        'working_hours' => ['group' => 'contacts', 'label' => 'Часы работы', 'type' => 'textarea'],
        'map_coordinates' => ['group' => 'contacts', 'label' => 'Координаты карты', 'type' => 'text', 'pattern' => '/^-?\d{1,3}(\.\d+)?,\s*-?\d{1,3}(\.\d+)?$/'],
        'telegram' => ['group' => 'social', 'label' => 'Telegram', 'type' => 'url'],
        'whatsapp' => ['group' => 'social', 'label' => 'WhatsApp', 'type' => 'url'],
        'vk' => ['group' => 'social', 'label' => 'VK', 'type' => 'url'],
        'instagram' => ['group' => 'social', 'label' => 'Instagram', 'type' => 'url'],
        'youtube' => ['group' => 'social', 'label' => 'YouTube', 'type' => 'url'],
        'tiktok' => ['group' => 'social', 'label' => 'TikTok', 'type' => 'url'],
        'logo' => ['group' => 'branding', 'label' => 'Загрузка логотипа', 'type' => 'image'],
        'logo_dark' => ['group' => 'branding', 'label' => 'Темный логотип', 'type' => 'image'],
        'logo_light' => ['group' => 'branding', 'label' => 'Светлый логотип', 'type' => 'image'],
        'favicon' => ['group' => 'branding', 'label' => 'Favicon', 'type' => 'image'],
        'apple_touch_icon' => ['group' => 'branding', 'label' => 'Apple Touch Icon', 'type' => 'image'],
        'og_image' => ['group' => 'branding', 'label' => 'Open Graph Image', 'type' => 'image'],
        'seo_title' => ['group' => 'seo', 'label' => 'Title', 'type' => 'text'],
        'seo_description' => ['group' => 'seo', 'label' => 'Description', 'type' => 'textarea'],
        'seo_keywords' => ['group' => 'seo', 'label' => 'Keywords', 'type' => 'text'],
        'og_title' => ['group' => 'seo', 'label' => 'OG Title', 'type' => 'text'],
        'og_description' => ['group' => 'seo', 'label' => 'OG Description', 'type' => 'textarea'],
        'canonical' => ['group' => 'seo', 'label' => 'Canonical', 'type' => 'url'],
        'robots' => ['group' => 'seo', 'label' => 'Robots', 'type' => 'text'],
        'google_analytics' => ['group' => 'analytics', 'label' => 'Google Analytics', 'type' => 'textarea'],
        'yandex_metrika' => ['group' => 'analytics', 'label' => 'Яндекс Метрика', 'type' => 'textarea'],
        'pixels' => ['group' => 'analytics', 'label' => 'Пиксели', 'type' => 'textarea'],
        'head_html' => ['group' => 'analytics', 'label' => 'Произвольный HTML в HEAD', 'type' => 'textarea'],
        'body_html' => ['group' => 'analytics', 'label' => 'Произвольный HTML перед </body>', 'type' => 'textarea'],
        'inn' => ['group' => 'legal', 'label' => 'ИНН', 'type' => 'text', 'pattern' => '/^(?:\d{10}|\d{12})$/'],
        'ogrn' => ['group' => 'legal', 'label' => 'ОГРН', 'type' => 'text', 'pattern' => '/^(?:\d{13}|\d{15})$/'],
        'organization_name' => ['group' => 'legal', 'label' => 'Наименование организации', 'type' => 'text'],
        'legal_address' => ['group' => 'legal', 'label' => 'Юридический адрес', 'type' => 'textarea'],
        'footer_text' => ['group' => 'footer', 'label' => 'Текст подвала сайта', 'type' => 'textarea'],
        'header_notice' => ['group' => 'header', 'label' => 'Сообщение в шапке сайта', 'type' => 'textarea'],
    ];

    public function __construct(private PDO $pdo) {}

    public function all(): array
    {
        $stmt = $this->pdo->query('SELECT setting_key, setting_value FROM site_settings');
        return $stmt->fetchAll(PDO::FETCH_KEY_PAIR) ?: [];
    }

    public function save(string $key, string $value, string $actor = 'admin'): void
    {
        $this->assertKnownField($key);
        $old = $this->all()[$key] ?? null;
        $this->validate($key, $value);
        $stmt = $this->pdo->prepare('INSERT INTO site_settings(setting_key, setting_value, updated_at) VALUES(:key, :value, CURRENT_TIMESTAMP) ON CONFLICT(setting_key) DO UPDATE SET setting_value = excluded.setting_value, updated_at = CURRENT_TIMESTAMP');
        $stmt->execute(['key' => $key, 'value' => $value]);
        $log = $this->pdo->prepare('INSERT INTO site_settings_history(setting_key, old_value, new_value, actor, created_at) VALUES(:key, :old, :new, :actor, CURRENT_TIMESTAMP)');
        $log->execute(['key' => $key, 'old' => $old, 'new' => $value, 'actor' => $actor]);
    }

    public function history(int $limit = 100): array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM site_settings_history ORDER BY id DESC LIMIT :limit');
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    private function assertKnownField(string $key): void
    {
        if (!isset(self::FIELDS[$key])) {
            throw new RuntimeException('Неизвестное поле настроек.');
        }
    }

    private function validate(string $key, string $value): void
    {
        $field = self::FIELDS[$key];
        if (($field['required'] ?? false) && trim($value) === '') {
            throw new RuntimeException('Поле обязательно для заполнения.');
        }
        if ($value !== '' && $field['type'] === 'email' && filter_var($value, FILTER_VALIDATE_EMAIL) === false) {
            throw new RuntimeException('Некорректный email.');
        }
        if ($value !== '' && $field['type'] === 'url' && filter_var($value, FILTER_VALIDATE_URL) === false) {
            throw new RuntimeException('Некорректный URL.');
        }
        if ($value !== '' && isset($field['pattern']) && preg_match($field['pattern'], $value) !== 1) {
            throw new RuntimeException('Значение не соответствует формату.');
        }
    }
}
