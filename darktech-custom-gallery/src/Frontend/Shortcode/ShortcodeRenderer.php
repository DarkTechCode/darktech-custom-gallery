<?php

declare(strict_types=1);

namespace DarkTech\CustomGallery\Frontend\Shortcode;

use DarkTech\CustomGallery\Domain\Gallery\GalleryService;
use DarkTech\CustomGallery\Frontend\Assets\FrontendAssets;

final class ShortcodeRenderer
{
    public function __construct(
        private GalleryService $galleryService,
        private FrontendAssets $assets
    ) {
    }

    /**
     * @param array<string, mixed>|string $rawAttributes
     */
    public function render(array|string $rawAttributes = array()): string
    {
        $attributes = $this->resolveAttributes($rawAttributes);

        if ($attributes['post_id'] <= 0) {
            return '';
        }

        $imageIds = $this->galleryService->getGalleryImages($attributes['post_id'], $attributes['slug']);

        if ($imageIds === array()) {
            return '';
        }

        $this->assets->enqueue();

        $html = $this->buildGalleryHtml($imageIds, $attributes);
        $filteredHtml = apply_filters('darktech_gallery_shortcode_html', $html, $imageIds, $attributes);

        return is_string($filteredHtml) ? $filteredHtml : $html;
    }

    /**
     * @param array<string, mixed>|string $rawAttributes
     * @return array{slug: string, post_id: int, size: string, columns: int, link: string}
     */
    private function resolveAttributes(array|string $rawAttributes): array
    {
        $attributes = shortcode_atts(
            array(
                'slug' => '',
                'gallery' => '',
                'post_id' => 0,
                'size' => 'medium',
                'columns' => 3,
                'link' => 'file',
            ),
            is_array($rawAttributes) ? $rawAttributes : array(),
            'darktech_gallery'
        );

        $gallerySlug = sanitize_key((string) $attributes['slug']);

        if ($gallerySlug === '') {
            $gallerySlug = sanitize_key((string) $attributes['gallery']);
        }

        if ($gallerySlug === '') {
            $gallerySlug = 'main';
        }

        $link = strtolower((string) $attributes['link']) === 'none' ? 'none' : 'file';

        return array(
            'slug' => $gallerySlug,
            'post_id' => $this->resolvePostId($attributes['post_id']),
            'size' => sanitize_key((string) $attributes['size']) ?: 'medium',
            'columns' => max(1, min(6, absint((string) $attributes['columns']))),
            'link' => $link,
        );
    }

    private function resolvePostId(mixed $rawPostId): int
    {
        $postId = absint((string) $rawPostId);

        if ($postId > 0) {
            return $postId;
        }

        $currentPostId = get_the_ID();

        if (is_int($currentPostId) && $currentPostId > 0) {
            return $currentPostId;
        }

        return absint(get_queried_object_id());
    }

    /**
     * @param list<int> $imageIds
     * @param array{slug: string, post_id: int, size: string, columns: int, link: string} $attributes
     */
    private function buildGalleryHtml(array $imageIds, array $attributes): string
    {
        $itemsHtml = '';

        foreach ($imageIds as $imageId) {
            $itemHtml = $this->buildGalleryItemHtml($imageId, $attributes['size'], $attributes['link']);

            if ($itemHtml !== '') {
                $itemsHtml .= $itemHtml;
            }
        }

        if ($itemsHtml === '') {
            return '';
        }

        return sprintf(
            '<div class="darktech-gallery" data-columns="%1$d" data-gallery="%2$s">%3$s</div>',
            $attributes['columns'],
            esc_attr($attributes['slug']),
            $itemsHtml
        );
    }

    private function buildGalleryItemHtml(int $imageId, string $size, string $link): string
    {
        $imageUrl = wp_get_attachment_image_url($imageId, $size);

        if (! is_string($imageUrl) || $imageUrl === '') {
            return '';
        }

        $fullImageUrl = wp_get_attachment_image_url($imageId, 'full');
        $alt = get_post_meta($imageId, '_wp_attachment_image_alt', true);
        $altText = is_string($alt) && $alt !== '' ? $alt : get_the_title($imageId);
        $imageTag = sprintf(
            '<img src="%1$s" alt="%2$s" class="darktech-gallery__image" />',
            esc_url($imageUrl),
            esc_attr($altText)
        );

        if ($link !== 'none' && is_string($fullImageUrl) && $fullImageUrl !== '') {
            $imageTag = sprintf(
                '<a href="%1$s" class="darktech-gallery__link">%2$s</a>',
                esc_url($fullImageUrl),
                $imageTag
            );
        }

        return sprintf(
            '<div class="darktech-gallery__item">%s</div>',
            $imageTag
        );
    }
}
