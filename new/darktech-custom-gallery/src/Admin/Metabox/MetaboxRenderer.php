<?php

declare(strict_types=1);

namespace DarkTech\CustomGallery\Admin\Metabox;

use DarkTech\CustomGallery\Domain\Gallery\GalleryService;

final class MetaboxRenderer
{
    public function __construct(
        private GalleryService $galleryService
    ) {
    }

    /**
     * @param array{args?: array{gallery?: array{id: string, name: string, slug: string, post_types: list<string>}}} $metabox
     */
    public function render(\WP_Post $post, array $metabox): void
    {
        $gallery = $metabox['args']['gallery'] ?? null;

        if (! is_array($gallery)) {
            return;
        }

        $gallerySlug = sanitize_key((string) ($gallery['slug'] ?? ''));

        if ($gallerySlug === '') {
            return;
        }

        $imageIds = $this->galleryService->getGalleryImages((int) $post->ID, $gallerySlug);
        ?>
        <div class="darktech-gallery-metabox" data-gallery-slug="<?php echo esc_attr($gallerySlug); ?>">
            <?php wp_nonce_field('darktech_gallery_save_' . $gallerySlug, 'darktech_gallery_nonce_' . $gallerySlug); ?>

            <div class="darktech-gallery-controls">
                <button type="button" class="button button-primary darktech-add-images-btn">
                    <?php echo esc_html__('Добавить изображения', 'darktech-custom-gallery'); ?>
                </button>
                <p class="description"><?php echo esc_html__('Выберите изображения из медиабиблиотеки для этой галереи.', 'darktech-custom-gallery'); ?></p>
            </div>

            <div class="darktech-gallery-preview">
                <?php foreach ($imageIds as $imageId) : ?>
                    <?php $this->renderPreviewItem($imageId); ?>
                <?php endforeach; ?>
            </div>

            <input
                type="hidden"
                name="darktech_gallery_images[<?php echo esc_attr($gallerySlug); ?>]"
                class="darktech-gallery-images-input"
                value="<?php echo esc_attr((string) wp_json_encode($imageIds)); ?>"
            />
        </div>
        <?php
    }

    private function renderPreviewItem(int $imageId): void
    {
        $imageUrl = wp_get_attachment_image_url($imageId, 'thumbnail');
        $alt = get_post_meta($imageId, '_wp_attachment_image_alt', true);

        if (! is_string($imageUrl) || $imageUrl === '') {
            return;
        }
        ?>
        <div class="darktech-gallery-image-item" data-image-id="<?php echo esc_attr((string) $imageId); ?>">
            <img src="<?php echo esc_url($imageUrl); ?>" alt="<?php echo esc_attr((string) $alt); ?>" />
            <button type="button" class="darktech-remove-image-btn" title="<?php echo esc_attr__('Удалить', 'darktech-custom-gallery'); ?>">
                <span class="dashicons dashicons-no-alt"></span>
            </button>
        </div>
        <?php
    }
}
