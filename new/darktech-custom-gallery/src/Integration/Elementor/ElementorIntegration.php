<?php

declare(strict_types=1);

namespace DarkTech\CustomGallery\Integration\Elementor;

use DarkTech\CustomGallery\Domain\Gallery\GalleryService;

final class ElementorIntegration
{
    public function __construct(
        private GalleryService $galleryService
    ) {
        add_action('elementor/dynamic_tags/register', array($this, 'registerTags'));
    }

    public function registerTags(object $dynamicTags): void
    {
        if (! class_exists(\Elementor\Core\DynamicTags\Data_Tag::class)) {
            return;
        }

        if (method_exists($dynamicTags, 'register_group')) {
            $dynamicTags->register_group(
                'darktech-gallery',
                array(
                    'title' => __('Галерея DarkTech', 'darktech-custom-gallery'),
                )
            );
        }

        foreach ($this->galleryService->getAllGalleries() as $gallery) {
            $this->registerTag(
                $dynamicTags,
                new GalleryDynamicTag($gallery['slug'], $gallery['name'], $this->galleryService)
            );
        }
    }

    private function registerTag(object $dynamicTags, GalleryDynamicTag $tag): void
    {
        if (method_exists($dynamicTags, 'register')) {
            $dynamicTags->register($tag);

            return;
        }

        if (method_exists($dynamicTags, 'register_tag')) {
            $dynamicTags->register_tag($tag);
        }
    }
}
