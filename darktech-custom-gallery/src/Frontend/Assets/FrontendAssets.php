<?php

declare(strict_types=1);

namespace DarkTech\CustomGallery\Frontend\Assets;

use DarkTech\CustomGallery\Support\PluginEnvironment;

final class FrontendAssets
{
    private const STYLE_HANDLE = 'darktech-gallery-frontend';

    public function __construct(
        private PluginEnvironment $environment
    ) {
        add_action('wp_enqueue_scripts', array($this, 'register'));
    }

    public function register(): void
    {
        wp_register_style(
            self::STYLE_HANDLE,
            $this->environment->assetUrl('assets/css/frontend.css'),
            array(),
            $this->environment->version()
        );
    }

    public function enqueue(): void
    {
        if (! wp_style_is(self::STYLE_HANDLE, 'registered')) {
            $this->register();
        }

        wp_enqueue_style(self::STYLE_HANDLE);
    }
}
