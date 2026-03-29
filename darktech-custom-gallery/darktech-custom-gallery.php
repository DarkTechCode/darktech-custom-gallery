<?php

/**
 * Plugin Name: DarkTech Custom Gallery
 * Plugin URI: https://github.com/DarkTechCode/darktech-custom-gallery
 * Description: WordPress плагин для создания галерей изображений с интеграцией Elementor
 * Version: 1.0.0
 * Author: Dark Wizard
 * Author URI: https://darktech.ru
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: darktech-custom-gallery
 * Domain Path: /languages
 * Requires at least: 6.2
 * Requires PHP: 7.4
 * Requires Plugins: elementor
 *
 * @package DarkTech_Custom_Gallery
 */

// Если файл вызван напрямую, прерываем выполнение
if (!defined('ABSPATH')) {
    exit;
}

// Определяем константы плагина
define('DARKTECH_GALLERY_VERSION', '1.0.0');
define('DARKTECH_GALLERY_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('DARKTECH_GALLERY_PLUGIN_URL', plugin_dir_url(__FILE__));
define('DARKTECH_GALLERY_PLUGIN_BASENAME', plugin_basename(__FILE__));

// Подключаем основной класс плагина
require_once DARKTECH_GALLERY_PLUGIN_DIR . 'includes/class-plugin.php';

/**
 * Возвращает экземпляр основного класса плагина
 *
 * @return DarkTech_Custom_Gallery_Plugin
 */
function darktech_custom_gallery()
{
    return DarkTech_Custom_Gallery_Plugin::get_instance();
}

// Инициализируем плагин
darktech_custom_gallery();

// Регистрируем хуки активации и деактивации
register_activation_hook(__FILE__, array('DarkTech_Custom_Gallery_Plugin', 'activate'));
register_deactivation_hook(__FILE__, array('DarkTech_Custom_Gallery_Plugin', 'deactivate'));
