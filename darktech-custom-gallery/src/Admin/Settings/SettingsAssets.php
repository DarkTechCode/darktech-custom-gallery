<?php

declare(strict_types=1);

namespace DarkTech\CustomGallery\Admin\Settings;

use DarkTech\CustomGallery\Support\PluginEnvironment;

final class SettingsAssets
{
    private const STYLE_HANDLE = 'darktech-gallery-admin';
    private const SCRIPT_HANDLE = 'darktech-gallery-admin-settings';

    public function __construct(
        private PluginEnvironment $environment,
        private PostTypeProvider $postTypeProvider
    ) {
        add_action('admin_enqueue_scripts', array($this, 'enqueue'));
    }

    public function enqueue(string $hook): void
    {
        if ($hook !== 'settings_page_' . SettingsPage::PAGE_SLUG) {
            return;
        }

        wp_enqueue_style(
            self::STYLE_HANDLE,
            $this->environment->assetUrl('assets/css/admin.css'),
            array(),
            $this->environment->version()
        );

        wp_enqueue_script(
            self::SCRIPT_HANDLE,
            $this->environment->assetUrl('assets/js/admin-settings.js'),
            array('jquery'),
            $this->environment->version(),
            true
        );

        wp_localize_script(
            self::SCRIPT_HANDLE,
            'darktechGallerySettings',
            array(
                'postTypes' => $this->postTypeProvider->getScriptPostTypes(),
                'defaultPostTypes' => $this->postTypeProvider->getDefaultPostTypes(),
                'messages' => array(
                    'nameRequired' => __('Пожалуйста, введите название галереи.', 'darktech-custom-gallery'),
                    'invalidSlug' => __('Slug может содержать только строчные латинские буквы, цифры и дефисы.', 'darktech-custom-gallery'),
                    'duplicateSlug' => __('Галерея с таким slug уже существует. Используйте другой slug.', 'darktech-custom-gallery'),
                    'cannotDeleteLast' => __('Нельзя удалить последнюю галерею. Должна остаться хотя бы одна.', 'darktech-custom-gallery'),
                    'deleteConfirm' => __('Вы уверены, что хотите удалить эту галерею? Связанные изображения в постах останутся в meta, но метабокс для галереи исчезнет.', 'darktech-custom-gallery'),
                    'galleryAdded' => __('Галерея добавлена. Не забудьте сохранить настройки.', 'darktech-custom-gallery'),
                    'galleryRemoved' => __('Галерея удалена. Не забудьте сохранить настройки.', 'darktech-custom-gallery'),
                    'slugHelp' => __('Только строчные латинские буквы, цифры и дефисы', 'darktech-custom-gallery'),
                    'slugDuplicateHelp' => __('Этот slug уже используется', 'darktech-custom-gallery'),
                    'allNamesRequired' => __('Все галереи должны иметь название.', 'darktech-custom-gallery'),
                    'allSlugsRequired' => __('Все галереи должны иметь slug.', 'darktech-custom-gallery'),
                ),
            )
        );
    }
}
