<?php

declare(strict_types=1);

namespace DarkTech\CustomGallery\Integration\Elementor;

use DarkTech\CustomGallery\Domain\Gallery\GalleryService;

final class GalleryDynamicTag extends \Elementor\Core\DynamicTags\Data_Tag
{
    public function __construct(
        private string $gallerySlug,
        private string $galleryName,
        private GalleryService $galleryService
    ) {
        $parentClass = get_parent_class($this);

        if (is_string($parentClass) && method_exists($parentClass, '__construct')) {
            parent::__construct();
        }
    }

    public function get_name(): string
    {
        return 'darktech_gallery_' . $this->gallerySlug;
    }

    public function get_title(): string
    {
        return 'Галерея DarkTech: ' . $this->galleryName;
    }

    public function get_group(): string
    {
        return 'darktech-gallery';
    }

    /**
     * @return list<string>
     */
    public function get_categories(): array
    {
        if (! class_exists(\Elementor\Modules\DynamicTags\Module::class)) {
            return array();
        }

        return array(\Elementor\Modules\DynamicTags\Module::GALLERY_CATEGORY);
    }

    /**
     * @param array<string, mixed> $options
     * @return list<array{id: int}>
     */
    public function get_value(array $options = array()): array
    {
        $postId = get_the_ID();

        if (! is_int($postId) || $postId <= 0) {
            $postId = absint(get_queried_object_id());
        }

        if ($postId <= 0) {
            return array();
        }

        $galleryImages = array();

        foreach ($this->galleryService->getGalleryImages($postId, $this->gallerySlug) as $imageId) {
            $galleryImages[] = array('id' => $imageId);
        }

        return $galleryImages;
    }
}
