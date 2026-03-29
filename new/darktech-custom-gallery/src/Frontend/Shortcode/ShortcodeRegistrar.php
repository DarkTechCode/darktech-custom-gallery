<?php

declare(strict_types=1);

namespace DarkTech\CustomGallery\Frontend\Shortcode;

final class ShortcodeRegistrar
{
    public function __construct(
        private ShortcodeRenderer $renderer
    ) {
        add_shortcode('darktech_gallery', array($this, 'render'));
    }

    /**
     * @param array<string, mixed>|string $attributes
     */
    public function render(array|string $attributes = array()): string
    {
        return $this->renderer->render($attributes);
    }
}
