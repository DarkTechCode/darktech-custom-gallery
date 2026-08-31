<?php

declare(strict_types=1);

namespace DarkTech\CustomGallery\Integration\Elementor;

use DarkTech\CustomGallery\Domain\Gallery\GalleryService;
use DarkTech\CustomGallery\Domain\Gallery\GallerySettingsNormalizer;
use DarkTech\CustomGallery\Domain\Gallery\GallerySlugGenerator;
use DarkTech\CustomGallery\Infrastructure\Options\SettingsRepository;
use DarkTech\CustomGallery\Infrastructure\PostMeta\GalleryImageRepository;
use Elementor\Controls_Manager;

/**
 * Динамический тег галереи для Elementor.
 *
 * Конструктор намеренно не переопределяется: Elementor пересоздаёт теги
 * на фронте через new $class(['settings' => ..., 'id' => ...]) в
 * Manager::create_tag(), поэтому сторонние аргументы конструктора
 * приводят к фатальной ошибке. Выбор галереи вынесен в контрол тега.
 */
final class GalleryDynamicTag extends \Elementor\Core\DynamicTags\Data_Tag
{
    private static ?GalleryService $galleryService = null;

    public static function setGalleryService(GalleryService $galleryService): void
    {
        self::$galleryService = $galleryService;
    }

    public function get_name(): string
    {
        return 'darktech-gallery';
    }

    public function get_title(): string
    {
        return __('Галерея DarkTech', 'darktech-custom-gallery');
    }

    public function get_group(): string
    {
        return 'darktech-gallery';
    }

    public function get_categories(): array
    {
        if (! class_exists(\Elementor\Modules\DynamicTags\Module::class)) {
            return array();
        }

        return array(\Elementor\Modules\DynamicTags\Module::GALLERY_CATEGORY);
    }

    public function is_settings_required(): bool
    {
        return true;
    }

    protected function register_controls()
    {
        $this->add_control(
            'gallery',
            array(
                'label' => __('Галерея', 'darktech-custom-gallery'),
                'type' => Controls_Manager::SELECT,
                'options' => $this->getGalleryOptions(),
                'default' => $this->getDefaultGallerySlug(),
            )
        );
    }

    /**
     * @param array<string, mixed> $options
     * @return list<array{id: int}>
     */
    public function get_value(array $options = array()): array
    {
        $gallerySlug = sanitize_key((string) $this->get_settings_for_display('gallery'));
        $galleryService = $this->resolveGalleryService();

        if ($gallerySlug === '' || $galleryService->getGalleryBySlug($gallerySlug) === null) {
            return array();
        }

        $postId = get_the_ID();

        if (! is_int($postId) || $postId <= 0) {
            $postId = absint(get_queried_object_id());
        }

        if ($postId <= 0) {
            return array();
        }

        $galleryImages = array();

        foreach ($galleryService->getGalleryImages($postId, $gallerySlug) as $imageId) {
            $galleryImages[] = array('id' => $imageId);
        }

        return $galleryImages;
    }

    /**
     * Сервис внедряется при регистрации тега (хук elementor/dynamic_tags/register
     * Elementor срабатывает и на фронте до create_tag), но на случай вызова
     * вне этого потока тег собирает зависимость самостоятельно.
     */
    private function resolveGalleryService(): GalleryService
    {
        if (self::$galleryService instanceof GalleryService) {
            return self::$galleryService;
        }

        $slugGenerator = new GallerySlugGenerator();

        return self::$galleryService = new GalleryService(
            new SettingsRepository(new GallerySettingsNormalizer($slugGenerator)),
            new GalleryImageRepository(),
            $slugGenerator
        );
    }

    /**
     * @return array<string, string>
     */
    private function getGalleryOptions(): array
    {
        $options = array();

        foreach ($this->resolveGalleryService()->getAllGalleries() as $gallery) {
            $options[$gallery['slug']] = $gallery['name'];
        }

        return $options;
    }

    private function getDefaultGallerySlug(): string
    {
        $galleries = $this->resolveGalleryService()->getAllGalleries();

        return $galleries[0]['slug'] ?? 'main';
    }
}
