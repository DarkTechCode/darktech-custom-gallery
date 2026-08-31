<?php

declare(strict_types=1);

namespace DarkTech\CustomGallery\Support;

// Свойства намеренно без readonly: плагин поддерживает PHP 8.0,
// где модификатор readonly (PHP 8.1+) вызовет фатальную ошибку парсинга.
final class PluginEnvironment
{
    public function __construct(
        private string $pluginFile,
        private string $version,
        private string $textDomain = 'darktech-custom-gallery'
    ) {
    }

    public function pluginFile(): string
    {
        return $this->pluginFile;
    }

    public function pluginDir(): string
    {
        return plugin_dir_path($this->pluginFile);
    }

    public function pluginUrl(): string
    {
        return plugin_dir_url($this->pluginFile);
    }

    public function pluginBasename(): string
    {
        return plugin_basename($this->pluginFile);
    }

    public function version(): string
    {
        return $this->version;
    }

    public function textDomain(): string
    {
        return $this->textDomain;
    }

    public function assetUrl(string $relativePath): string
    {
        return $this->pluginUrl() . ltrim($relativePath, '/');
    }
}
