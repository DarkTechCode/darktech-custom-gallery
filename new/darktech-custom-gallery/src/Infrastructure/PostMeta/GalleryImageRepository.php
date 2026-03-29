<?php

declare(strict_types=1);

namespace DarkTech\CustomGallery\Infrastructure\PostMeta;

final class GalleryImageRepository
{
    private const META_PREFIX = 'darktech_gallery_';

    /**
     * @return list<int>
     */
    public function get(int $postId, string $gallerySlug): array
    {
        if ($postId <= 0 || $gallerySlug === '') {
            return array();
        }

        $imageIds = get_post_meta($postId, $this->buildMetaKey($gallerySlug), true);

        if (! is_array($imageIds)) {
            return array();
        }

        return $this->sanitizeImageIds($imageIds);
    }

    /**
     * @param array<int|string, mixed> $imageIds
     */
    public function save(int $postId, string $gallerySlug, array $imageIds): bool
    {
        if ($postId <= 0 || $gallerySlug === '') {
            return false;
        }

        $sanitizedImageIds = $this->sanitizeImageIds($imageIds);

        if ($sanitizedImageIds === array()) {
            return delete_post_meta($postId, $this->buildMetaKey($gallerySlug));
        }

        return update_post_meta($postId, $this->buildMetaKey($gallerySlug), $sanitizedImageIds) !== false;
    }

    public function delete(int $postId, string $gallerySlug): bool
    {
        if ($postId <= 0 || $gallerySlug === '') {
            return false;
        }

        return delete_post_meta($postId, $this->buildMetaKey($gallerySlug));
    }

    private function buildMetaKey(string $gallerySlug): string
    {
        return self::META_PREFIX . sanitize_key($gallerySlug);
    }

    /**
     * @param array<int|string, mixed> $imageIds
     * @return list<int>
     */
    private function sanitizeImageIds(array $imageIds): array
    {
        $sanitizedImageIds = array();

        foreach ($imageIds as $imageId) {
            $sanitizedImageId = absint((string) $imageId);

            if ($sanitizedImageId <= 0 || ! wp_attachment_is_image($sanitizedImageId)) {
                continue;
            }

            if (! in_array($sanitizedImageId, $sanitizedImageIds, true)) {
                $sanitizedImageIds[] = $sanitizedImageId;
            }
        }

        return $sanitizedImageIds;
    }
}
