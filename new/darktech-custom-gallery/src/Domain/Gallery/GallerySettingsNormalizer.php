<?php

declare(strict_types=1);

namespace DarkTech\CustomGallery\Domain\Gallery;

final class GallerySettingsNormalizer
{
    /**
     * @var list<string>
     */
    private const DEFAULT_POST_TYPES = array('post', 'page');

    public function __construct(
        private GallerySlugGenerator $slugGenerator
    ) {
    }

    /**
     * @param array<string, mixed> $settings
     * @return array{galleries: list<array{id: string, name: string, slug: string, post_types: list<string>}>}
     */
    public function normalize(array $settings): array
    {
        $legacyPostTypes = $this->resolveLegacyPostTypes($settings);
        $galleryInputs = $settings['galleries'] ?? array();
        $galleries = array();
        $usedSlugs = array();

        if (is_array($galleryInputs)) {
            foreach ($galleryInputs as $index => $galleryInput) {
                if (! is_array($galleryInput)) {
                    continue;
                }

                $gallery = $this->normalizeGallery($galleryInput, $index, $legacyPostTypes, $usedSlugs);

                if ($gallery === null) {
                    continue;
                }

                $galleries[] = $gallery;
                $usedSlugs[] = $gallery['slug'];
            }
        }

        if ($galleries === array()) {
            $galleries[] = $this->createDefaultGallery($legacyPostTypes);
        }

        return array(
            'galleries' => $galleries,
        );
    }

    /**
     * @return array{galleries: list<array{id: string, name: string, slug: string, post_types: list<string>}>}
     */
    public function getDefaultSettings(): array
    {
        return array(
            'galleries' => array(
                $this->createDefaultGallery(self::DEFAULT_POST_TYPES),
            ),
        );
    }

    /**
     * @param array<string, mixed> $settings
     * @return list<string>
     */
    private function resolveLegacyPostTypes(array $settings): array
    {
        $legacyPostTypes = $settings['enabled_post_types'] ?? self::DEFAULT_POST_TYPES;
        $postTypes = is_array($legacyPostTypes) ? $this->sanitizePostTypes($legacyPostTypes) : array();

        if ($postTypes !== array()) {
            return $postTypes;
        }

        return self::DEFAULT_POST_TYPES;
    }

    /**
     * @param array<string, mixed> $galleryInput
     * @param list<string> $fallbackPostTypes
     * @param list<string> $usedSlugs
     * @return array{id: string, name: string, slug: string, post_types: list<string>}|null
     */
    private function normalizeGallery(array $galleryInput, int|string $index, array $fallbackPostTypes, array $usedSlugs): ?array
    {
        $name = sanitize_text_field((string) ($galleryInput['name'] ?? ''));

        if ($name === '') {
            return null;
        }

        $slug = sanitize_key((string) ($galleryInput['slug'] ?? ''));

        if ($slug === '') {
            $slug = $this->slugGenerator->generate($name);
        }

        $slug = $this->makeUniqueSlug($slug, $usedSlugs);
        $id = sanitize_key((string) ($galleryInput['id'] ?? ''));

        if ($id === '') {
            $id = 'gallery_' . sanitize_key((string) $index);
        }

        $postTypesDefined = array_key_exists('post_types', $galleryInput);
        $postTypesInput = $postTypesDefined ? $galleryInput['post_types'] : $fallbackPostTypes;
        $postTypes = is_array($postTypesInput) ? $this->sanitizePostTypes($postTypesInput) : array();

        return array(
            'id' => $id,
            'name' => $name,
            'slug' => $slug,
            'post_types' => $postTypesDefined ? $postTypes : $fallbackPostTypes,
        );
    }

    /**
     * @param list<string> $postTypes
     * @return array{id: string, name: string, slug: string, post_types: list<string>}
     */
    private function createDefaultGallery(array $postTypes): array
    {
        return array(
            'id' => 'gallery_default',
            'name' => 'Основная галерея',
            'slug' => 'main',
            'post_types' => $this->sanitizePostTypes($postTypes),
        );
    }

    /**
     * @param array<int|string, mixed> $postTypes
     * @return list<string>
     */
    private function sanitizePostTypes(array $postTypes): array
    {
        $sanitizedPostTypes = array();

        foreach ($postTypes as $postType) {
            $sanitizedPostType = sanitize_key((string) $postType);

            if ($sanitizedPostType === '' || in_array($sanitizedPostType, $sanitizedPostTypes, true)) {
                continue;
            }

            $sanitizedPostTypes[] = $sanitizedPostType;
        }

        return $sanitizedPostTypes;
    }

    /**
     * @param list<string> $usedSlugs
     */
    private function makeUniqueSlug(string $slug, array $usedSlugs): string
    {
        $normalizedSlug = $slug === '' ? 'gallery' : $slug;
        $suffix = 1;

        while (in_array($normalizedSlug, $usedSlugs, true)) {
            $normalizedSlug = $slug . '-' . $suffix;
            $suffix++;
        }

        return $normalizedSlug;
    }
}
