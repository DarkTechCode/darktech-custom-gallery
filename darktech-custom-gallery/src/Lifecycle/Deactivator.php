<?php

declare(strict_types=1);

namespace DarkTech\CustomGallery\Lifecycle;

final class Deactivator
{
    public static function deactivate(): void
    {
        flush_rewrite_rules();
    }
}
