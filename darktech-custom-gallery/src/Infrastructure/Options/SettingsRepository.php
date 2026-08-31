<?php

declare(strict_types=1);

namespace DarkTech\CustomGallery\Infrastructure\Options;

use DarkTech\CustomGallery\Domain\Gallery\GallerySettingsNormalizer;

final class SettingsRepository
{
    public const OPTION_NAME = 'darktech_gallery_settings';

    public function __construct(
        private GallerySettingsNormalizer $normalizer
    ) {
    }

    public function getOptionName(): string
    {
        return self::OPTION_NAME;
    }

    public function hasSettings(): bool
    {
        return get_option(self::OPTION_NAME, null) !== null;
    }

    /**
     * @return array{galleries: list<array{id: string, name: string, slug: string, post_types: list<string>}>}
     */
    public function getSettings(): array
    {
        $rawSettings = get_option(self::OPTION_NAME, array());
        $settings = is_array($rawSettings) ? $rawSettings : array();
        $normalizedSettings = $this->normalizer->normalize($settings);
        $filteredSettings = apply_filters('darktech_gallery_settings', $normalizedSettings);

        return is_array($filteredSettings) ? $filteredSettings : $normalizedSettings;
    }

    /**
     * @return array{galleries: list<array{id: string, name: string, slug: string, post_types: list<string>}>}
     */
    public function getDefaultSettings(): array
    {
        return $this->normalizer->getDefaultSettings();
    }

    /**
     * @param array<string, mixed> $settings
     */
    public function save(array $settings): bool
    {
        return update_option(self::OPTION_NAME, $this->normalizer->normalize($settings));
    }
}
