<?php

declare(strict_types=1);

namespace DarkTech\CustomGallery\Lifecycle;

use DarkTech\CustomGallery\Domain\Gallery\GallerySettingsNormalizer;
use DarkTech\CustomGallery\Domain\Gallery\GallerySlugGenerator;
use DarkTech\CustomGallery\Infrastructure\Options\SettingsRepository;

final class Activator
{
    public static function activate(): void
    {
        $repository = new SettingsRepository(
            new GallerySettingsNormalizer(new GallerySlugGenerator())
        );

        if ($repository->hasSettings()) {
            $repository->save($repository->getSettings());
            flush_rewrite_rules();

            return;
        }

        $repository->save($repository->getDefaultSettings());
        flush_rewrite_rules();
    }
}
