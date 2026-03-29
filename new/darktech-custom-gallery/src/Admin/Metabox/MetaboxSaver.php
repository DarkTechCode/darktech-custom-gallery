<?php

declare(strict_types=1);

namespace DarkTech\CustomGallery\Admin\Metabox;

use DarkTech\CustomGallery\Domain\Gallery\GalleryService;

final class MetaboxSaver
{
    public function __construct(
        private GalleryService $galleryService
    ) {
        add_action('save_post', array($this, 'save'));
    }

    public function save(int $postId): void
    {
        if (
            $postId <= 0
            || wp_is_post_revision($postId)
            || wp_is_post_autosave($postId)
            || (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE)
            || ! current_user_can('edit_post', $postId)
        ) {
            return;
        }

        $postedGalleries = isset($_POST['darktech_gallery_images']) && is_array($_POST['darktech_gallery_images'])
            ? wp_unslash($_POST['darktech_gallery_images'])
            : array();

        foreach ($this->galleryService->getAllGalleries() as $gallery) {
            $gallerySlug = $gallery['slug'];
            $nonceName = 'darktech_gallery_nonce_' . $gallerySlug;

            if (
                ! isset($_POST[$nonceName])
                || ! wp_verify_nonce(wp_unslash((string) $_POST[$nonceName]), 'darktech_gallery_save_' . $gallerySlug)
            ) {
                continue;
            }

            $rawJson = $postedGalleries[$gallerySlug] ?? '[]';
            $decodedImageIds = json_decode((string) $rawJson, true);
            $imageIds = is_array($decodedImageIds) ? $decodedImageIds : array();

            $this->galleryService->saveGalleryImages($postId, $gallerySlug, $imageIds);
        }
    }
}
