<?php

declare(strict_types=1);

namespace DarkTech\CustomGallery\Admin\Metabox;

use DarkTech\CustomGallery\Domain\Gallery\GalleryService;
use DarkTech\CustomGallery\Support\PluginEnvironment;

final class MetaboxAssets
{
    private const STYLE_HANDLE = 'darktech-gallery-admin';
    private const SCRIPT_HANDLE = 'darktech-gallery-admin-gallery';

    public function __construct(
        private PluginEnvironment $environment,
        private GalleryService $galleryService
    ) {
        add_action('admin_enqueue_scripts', array($this, 'enqueue'));
    }

    public function enqueue(string $hook): void
    {
        if (! in_array($hook, array('post.php', 'post-new.php'), true)) {
            return;
        }

        $screen = get_current_screen();
        $enabledPostTypes = $this->galleryService->getAllEnabledPostTypes();

        if (
            ! $screen instanceof \WP_Screen
            || $enabledPostTypes === array()
            || ! in_array((string) $screen->post_type, $enabledPostTypes, true)
        ) {
            return;
        }

        wp_enqueue_media();
        wp_enqueue_script('jquery-ui-sortable');

        wp_enqueue_style(
            self::STYLE_HANDLE,
            $this->environment->assetUrl('assets/css/admin.css'),
            array(),
            $this->environment->version()
        );

        wp_enqueue_script(
            self::SCRIPT_HANDLE,
            $this->environment->assetUrl('assets/js/admin-gallery.js'),
            array('jquery', 'jquery-ui-sortable'),
            $this->environment->version(),
            true
        );

        wp_localize_script(
            self::SCRIPT_HANDLE,
            'darktechGallery',
            array(
                'mediaTitle' => __('Выберите изображения для галереи', 'darktech-custom-gallery'),
                'mediaButton' => __('Добавить в галерею', 'darktech-custom-gallery'),
                'removeConfirm' => __('Удалить изображение из галереи?', 'darktech-custom-gallery'),
            )
        );
    }
}
