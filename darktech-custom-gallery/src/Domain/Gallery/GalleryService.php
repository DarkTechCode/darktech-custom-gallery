<?php

declare(strict_types=1);

namespace DarkTech\CustomGallery\Domain\Gallery;

use DarkTech\CustomGallery\Infrastructure\Options\SettingsRepository;
use DarkTech\CustomGallery\Infrastructure\PostMeta\GalleryImageRepository;

final class GalleryService
{
    public function __construct(
        private SettingsRepository $settingsRepository,
        private GalleryImageRepository $imageRepository,
        private GallerySlugGenerator $slugGenerator
    ) {
    }

    /**
     * @return list<array{id: string, name: string, slug: string, post_types: list<string>}>
     */
    public function getAllGalleries(): array
    {
        $settings = $this->settingsRepository->getSettings();

        return $settings['galleries'] ?? array();
    }

    /**
     * @return array{id: string, name: string, slug: string, post_types: list<string>}|null
     */
    public function getGalleryBySlug(string $gallerySlug): ?array
    {
        $normalizedSlug = sanitize_key($gallerySlug);

        foreach ($this->getAllGalleries() as $gallery) {
            if ($gallery['slug'] === $normalizedSlug) {
                return $gallery;
            }
        }

        return null;
    }

    /**
     * @return list<string>
     */
    public function getGalleryPostTypes(string $gallerySlug): array
    {
        $gallery = $this->getGalleryBySlug($gallerySlug);

        if ($gallery === null) {
            return array();
        }

        return $gallery['post_types'];
    }

    /**
     * @return list<string>
     */
    public function getAllEnabledPostTypes(): array
    {
        $postTypes = array();

        foreach ($this->getAllGalleries() as $gallery) {
            foreach ($gallery['post_types'] as $postType) {
                if (! in_array($postType, $postTypes, true)) {
                    $postTypes[] = $postType;
                }
            }
        }

        return $postTypes;
    }

    /**
     * @return list<int>
     */
    public function getGalleryImages(int $postId, string $gallerySlug): array
    {
        if ($postId <= 0 || $this->getGalleryBySlug($gallerySlug) === null) {
            return array();
        }

        $imageIds = $this->imageRepository->get($postId, $gallerySlug);
        $filteredImageIds = apply_filters('darktech_gallery_images', $imageIds, $postId, sanitize_key($gallerySlug));

        if (! is_array($filteredImageIds)) {
            return $imageIds;
        }

        return $this->sanitizeImageIds($filteredImageIds);
    }

    /**
     * @param array<int|string, mixed> $imageIds
     */
    public function saveGalleryImages(int $postId, string $gallerySlug, array $imageIds): bool
    {
        if ($this->getGalleryBySlug($gallerySlug) === null) {
            return false;
        }

        return $this->imageRepository->save($postId, $gallerySlug, $imageIds);
    }

    public function deleteGalleryImages(int $postId, string $gallerySlug): bool
    {
        if ($this->getGalleryBySlug($gallerySlug) === null) {
            return false;
        }

        return $this->imageRepository->delete($postId, $gallerySlug);
    }

    public function generateSlug(string $name): string
    {
        return $this->slugGenerator->generate($name);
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
