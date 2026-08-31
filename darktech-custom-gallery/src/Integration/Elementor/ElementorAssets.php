<?php

declare(strict_types=1);

namespace DarkTech\CustomGallery\Integration\Elementor;

use DarkTech\CustomGallery\Support\PluginEnvironment;

final class ElementorAssets
{
    private const SCRIPT_HANDLE = 'darktech-gallery-elementor-compat';

    public function __construct(
        private PluginEnvironment $environment
    ) {
        add_action('wp_enqueue_scripts', array($this, 'enqueue'));
    }

    public function enqueue(): void
    {
        // darktech-custom-gallery грузится в памяти раньше elementor (по алфавиту),
        // поэтому наличие Elementor проверяем в момент enqueue, а не в конструкторе
        if (! did_action('elementor/loaded')) {
            return;
        }

        wp_enqueue_script(
            self::SCRIPT_HANDLE,
            $this->environment->assetUrl('assets/js/elementor-compat.js'),
            array(),
            $this->environment->version(),
            true
        );
    }
}
