<?php

declare(strict_types=1);

namespace DarkTech\CustomGallery\Admin\Settings;

use DarkTech\CustomGallery\Domain\Gallery\GallerySlugGenerator;
use DarkTech\CustomGallery\Infrastructure\Options\SettingsRepository;

final class SettingsSanitizer
{
    public function __construct(
        private SettingsRepository $settingsRepository,
        private PostTypeProvider $postTypeProvider,
        private GallerySlugGenerator $slugGenerator
    ) {
    }

    /**
     * @param mixed $input
     * @return array{galleries: list<array{id: string, name: string, slug: string, post_types: list<string>}>}
     */
    public function sanitize(mixed $input): array
    {
        if (! current_user_can('manage_options')) {
            add_settings_error(
                $this->settingsRepository->getOptionName(),
                'permission_denied',
                __('У вас недостаточно прав для изменения настроек.', 'darktech-custom-gallery'),
                'error'
            );

            return $this->settingsRepository->getSettings();
        }

        $galleryInputs = is_array($input) && isset($input['galleries']) && is_array($input['galleries'])
            ? $input['galleries']
            : array();

        $galleries = array();
        $usedSlugs = array();

        foreach ($galleryInputs as $index => $galleryInput) {
            if (! is_array($galleryInput)) {
                continue;
            }

            $gallery = $this->sanitizeGallery($galleryInput, $index, $usedSlugs);

            if ($gallery === null) {
                continue;
            }

            $galleries[] = $gallery;
            $usedSlugs[] = $gallery['slug'];
        }

        if ($galleries === array()) {
            $galleries[] = $this->createDefaultGallery();

            add_settings_error(
                $this->settingsRepository->getOptionName(),
                'no_galleries',
                __('Должна быть хотя бы одна галерея. Галерея по умолчанию восстановлена.', 'darktech-custom-gallery'),
                'warning'
            );
        }

        return array(
            'galleries' => $galleries,
        );
    }

    /**
     * @param array<string, mixed> $galleryInput
     * @param list<string> $usedSlugs
     * @return array{id: string, name: string, slug: string, post_types: list<string>}|null
     */
    private function sanitizeGallery(array $galleryInput, int|string $index, array $usedSlugs): ?array
    {
        $name = sanitize_text_field((string) ($galleryInput['name'] ?? ''));

        if ($name === '') {
            return null;
        }

        $rawSlug = sanitize_text_field((string) ($galleryInput['slug'] ?? ''));
        $slug = sanitize_key($rawSlug);

        if ($rawSlug !== '' && $slug !== $rawSlug) {
            $this->registerWarning(
                'normalized_slug_' . $index,
                sprintf(
                    __('Slug "%1$s" нормализован до "%2$s".', 'darktech-custom-gallery'),
                    $rawSlug,
                    $slug === '' ? $this->slugGenerator->generate($name) : $slug
                )
            );
        }

        if ($slug === '') {
            $slug = $this->slugGenerator->generate($name);
        }

        $uniqueSlug = $this->makeUniqueSlug($slug, $usedSlugs);

        if ($uniqueSlug !== $slug) {
            $this->registerWarning(
                'duplicate_slug_' . $index,
                sprintf(
                    __('Slug "%1$s" уже использовался и был изменён на "%2$s".', 'darktech-custom-gallery'),
                    $slug,
                    $uniqueSlug
                )
            );
        }

        $postTypes = isset($galleryInput['post_types']) && is_array($galleryInput['post_types'])
            ? $this->postTypeProvider->sanitize($galleryInput['post_types'])
            : array();

        return array(
            'id' => $this->sanitizeGalleryId($galleryInput['id'] ?? null),
            'name' => $name,
            'slug' => $uniqueSlug,
            'post_types' => $postTypes,
        );
    }

    /**
     * @return array{id: string, name: string, slug: string, post_types: list<string>}
     */
    private function createDefaultGallery(): array
    {
        return array(
            'id' => 'gallery_default',
            'name' => 'Основная галерея',
            'slug' => 'main',
            'post_types' => $this->postTypeProvider->getDefaultPostTypes(),
        );
    }

    private function sanitizeGalleryId(mixed $galleryId): string
    {
        $sanitizedGalleryId = sanitize_key((string) $galleryId);

        if ($sanitizedGalleryId !== '') {
            return $sanitizedGalleryId;
        }

        return sanitize_key('gallery_' . wp_generate_uuid4());
    }

    /**
     * @param list<string> $usedSlugs
     */
    private function makeUniqueSlug(string $slug, array $usedSlugs): string
    {
        $uniqueSlug = $slug;
        $suffix = 1;

        while (in_array($uniqueSlug, $usedSlugs, true)) {
            $uniqueSlug = $slug . '-' . $suffix;
            $suffix++;
        }

        return $uniqueSlug;
    }

    private function registerWarning(string $code, string $message): void
    {
        add_settings_error(
            $this->settingsRepository->getOptionName(),
            $code,
            $message,
            'warning'
        );
    }
}
