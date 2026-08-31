<?php

declare(strict_types=1);

namespace DarkTech\CustomGallery\Support;

final class Autoloader
{
    private const NAMESPACE_PREFIX = 'DarkTech\\CustomGallery\\';

    public static function register(string $pluginDirectory): void
    {
        spl_autoload_register(
            static function (string $className) use ($pluginDirectory): void {
                if (! str_starts_with($className, self::NAMESPACE_PREFIX)) {
                    return;
                }

                $relativeClass = substr($className, strlen(self::NAMESPACE_PREFIX));
                $relativePath = str_replace('\\', DIRECTORY_SEPARATOR, $relativeClass) . '.php';
                $filePath = $pluginDirectory . DIRECTORY_SEPARATOR . 'src' . DIRECTORY_SEPARATOR . $relativePath;

                if (is_readable($filePath)) {
                    require_once $filePath;
                }
            }
        );
    }
}
