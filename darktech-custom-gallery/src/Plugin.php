<?php

declare(strict_types=1);

namespace DarkTech\CustomGallery;

use DarkTech\CustomGallery\Admin\Metabox\MetaboxAssets;
use DarkTech\CustomGallery\Admin\Metabox\MetaboxRegistry;
use DarkTech\CustomGallery\Admin\Metabox\MetaboxRenderer;
use DarkTech\CustomGallery\Admin\Metabox\MetaboxSaver;
use DarkTech\CustomGallery\Admin\Settings\PostTypeProvider;
use DarkTech\CustomGallery\Admin\Settings\SettingsAssets;
use DarkTech\CustomGallery\Admin\Settings\SettingsPage;
use DarkTech\CustomGallery\Admin\Settings\SettingsSanitizer;
use DarkTech\CustomGallery\Domain\Gallery\GalleryService;
use DarkTech\CustomGallery\Domain\Gallery\GallerySettingsNormalizer;
use DarkTech\CustomGallery\Domain\Gallery\GallerySlugGenerator;
use DarkTech\CustomGallery\Frontend\Assets\FrontendAssets;
use DarkTech\CustomGallery\Frontend\Shortcode\ShortcodeRegistrar;
use DarkTech\CustomGallery\Frontend\Shortcode\ShortcodeRenderer;
use DarkTech\CustomGallery\Infrastructure\Options\SettingsRepository;
use DarkTech\CustomGallery\Infrastructure\PostMeta\GalleryImageRepository;
use DarkTech\CustomGallery\Integration\Elementor\ElementorAssets;
use DarkTech\CustomGallery\Integration\Elementor\ElementorIntegration;
use DarkTech\CustomGallery\Support\PluginEnvironment;

final class Plugin
{
    private bool $booted = false;

    public function __construct(
        private PluginEnvironment $environment
    ) {
    }

    public function boot(): void
    {
        if ($this->booted) {
            return;
        }

        $slugGenerator = new GallerySlugGenerator();
        $settingsRepository = new SettingsRepository(
            new GallerySettingsNormalizer($slugGenerator)
        );
        $galleryService = new GalleryService(
            $settingsRepository,
            new GalleryImageRepository(),
            $slugGenerator
        );

        add_action('plugins_loaded', array($this, 'loadTextDomain'));

        $frontendAssets = new FrontendAssets($this->environment);
        $shortcodeRenderer = new ShortcodeRenderer($galleryService, $frontendAssets);

        new ShortcodeRegistrar($shortcodeRenderer);
        new ElementorIntegration($galleryService);
        new ElementorAssets($this->environment);

        if (is_admin()) {
            $this->bootAdmin($galleryService, $settingsRepository, $slugGenerator);
        }

        $this->booted = true;
    }

    public function loadTextDomain(): void
    {
        load_plugin_textdomain(
            $this->environment->textDomain(),
            false,
            dirname($this->environment->pluginBasename()) . '/languages'
        );
    }

    private function bootAdmin(
        GalleryService $galleryService,
        SettingsRepository $settingsRepository,
        GallerySlugGenerator $slugGenerator
    ): void {
        $postTypeProvider = new PostTypeProvider();
        $settingsSanitizer = new SettingsSanitizer(
            $settingsRepository,
            $postTypeProvider,
            $slugGenerator
        );

        new SettingsPage(
            $settingsRepository,
            $settingsSanitizer,
            $postTypeProvider
        );
        new SettingsAssets($this->environment, $postTypeProvider);

        $metaboxRenderer = new MetaboxRenderer($galleryService);

        new MetaboxRegistry($galleryService, $metaboxRenderer);
        new MetaboxSaver($galleryService);
        new MetaboxAssets($this->environment, $galleryService);
    }
}
