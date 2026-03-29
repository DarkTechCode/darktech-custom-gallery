<?php

declare(strict_types=1);

namespace DarkTech\CustomGallery\Admin\Settings;

final class PostTypeProvider
{
    /**
     * @return array<string, \WP_Post_Type>
     */
    public function getPublicPostTypes(): array
    {
        $postTypes = get_post_types(
            array(
                'public' => true,
            ),
            'objects'
        );

        if (isset($postTypes['attachment'])) {
            unset($postTypes['attachment']);
        }

        return $postTypes;
    }

    /**
     * @return list<string>
     */
    public function getDefaultPostTypes(): array
    {
        return $this->sanitize(array('post', 'page'));
    }

    /**
     * @param array<int|string, mixed> $postTypes
     * @return list<string>
     */
    public function sanitize(array $postTypes): array
    {
        $allowedPostTypes = array_keys($this->getPublicPostTypes());
        $sanitizedPostTypes = array();

        foreach ($postTypes as $postType) {
            $sanitizedPostType = sanitize_key((string) $postType);

            if (
                $sanitizedPostType === ''
                || ! in_array($sanitizedPostType, $allowedPostTypes, true)
                || in_array($sanitizedPostType, $sanitizedPostTypes, true)
            ) {
                continue;
            }

            $sanitizedPostTypes[] = $sanitizedPostType;
        }

        return $sanitizedPostTypes;
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    public function getScriptPostTypes(): array
    {
        $scriptPostTypes = array();

        foreach ($this->getPublicPostTypes() as $postType => $postTypeObject) {
            $scriptPostTypes[] = array(
                'value' => $postType,
                'label' => $postTypeObject->labels->name,
            );
        }

        return $scriptPostTypes;
    }
}
