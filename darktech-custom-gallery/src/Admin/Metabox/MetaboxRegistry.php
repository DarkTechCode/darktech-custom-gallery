<?php

declare(strict_types=1);

namespace DarkTech\CustomGallery\Admin\Metabox;

use DarkTech\CustomGallery\Domain\Gallery\GalleryService;

final class MetaboxRegistry
{
    public function __construct(
        private GalleryService $galleryService,
        private MetaboxRenderer $renderer
    ) {
        add_action('add_meta_boxes', array($this, 'register'));
    }

    public function register(): void
    {
        foreach ($this->galleryService->getAllGalleries() as $gallery) {
            if ($gallery['post_types'] === array()) {
                continue;
            }

            add_meta_box(
                'darktech_gallery_' . $gallery['slug'],
                $gallery['name'],
                array($this->renderer, 'render'),
                $gallery['post_types'],
                'normal',
                'default',
                array('gallery' => $gallery)
            );
        }
    }
}
