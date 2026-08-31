<?php

declare(strict_types=1);

/**
 * Plugin Name: DarkTech Custom Gallery
 * Plugin URI: https://github.com/DarkTechCode/darktech-custom-gallery
 * Description: WordPress плагин для управления галереями изображений с поддержкой Elementor и шорткода.
 * Version: 2.0.0
 * Author: Dark Wizard
 * Author URI: https://darktech.ru
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: darktech-custom-gallery
 * Domain Path: /languages
 * Requires at least: 6.2
 * Requires PHP: 8.0
 *
 * @package DarkTech\CustomGallery
 */

use DarkTech\CustomGallery\Lifecycle\Activator;
use DarkTech\CustomGallery\Lifecycle\Deactivator;
use DarkTech\CustomGallery\Plugin;
use DarkTech\CustomGallery\Support\Autoloader;
use DarkTech\CustomGallery\Support\PluginEnvironment;

if (! defined('ABSPATH')) {
    exit;
}

require_once __DIR__ . '/src/Support/Autoloader.php';

Autoloader::register(__DIR__);

if (! defined('DARKTECH_GALLERY_VERSION')) {
    define('DARKTECH_GALLERY_VERSION', '2.0.0');
}

if (! defined('DARKTECH_GALLERY_PLUGIN_DIR')) {
    define('DARKTECH_GALLERY_PLUGIN_DIR', plugin_dir_path(__FILE__));
}

if (! defined('DARKTECH_GALLERY_PLUGIN_URL')) {
    define('DARKTECH_GALLERY_PLUGIN_URL', plugin_dir_url(__FILE__));
}

if (! defined('DARKTECH_GALLERY_PLUGIN_BASENAME')) {
    define('DARKTECH_GALLERY_PLUGIN_BASENAME', plugin_basename(__FILE__));
}

/**
 * Возвращает экземпляр плагина.
 */
function darktech_custom_gallery(): Plugin
{
    static $plugin = null;

    if ($plugin instanceof Plugin) {
        return $plugin;
    }

    $environment = new PluginEnvironment(__FILE__, DARKTECH_GALLERY_VERSION);
    $plugin = new Plugin($environment);
    $plugin->boot();

    return $plugin;
}

darktech_custom_gallery();

register_activation_hook(__FILE__, array(Activator::class, 'activate'));
register_deactivation_hook(__FILE__, array(Deactivator::class, 'deactivate'));
