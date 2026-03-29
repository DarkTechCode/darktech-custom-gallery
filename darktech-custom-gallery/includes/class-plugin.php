<?php
/**
 * Основной класс плагина DarkTech Custom Gallery
 *
 * @package DarkTech_Custom_Gallery
 */

// Если файл вызван напрямую, прерываем выполнение
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Класс DarkTech_Custom_Gallery_Plugin
 *
 * Основной класс плагина, реализующий паттерн Singleton.
 * Отвечает за инициализацию всех компонентов плагина и регистрацию хуков WordPress.
 */
class DarkTech_Custom_Gallery_Plugin
{

    /**
     * Единственный экземпляр класса
     *
     * @var DarkTech_Custom_Gallery_Plugin|null
     */
    private static $instance = null;

    /**
     * Версия плагина
     *
     * @var string
     */
    private $version;

    /**
     * Приватный конструктор для реализации Singleton
     */
    private function __construct()
    {
        $this->version = DARKTECH_GALLERY_VERSION;
        $this->load_dependencies();
        $this->init();
    }

    /**
     * Получение единственного экземпляра класса
     *
     * @return DarkTech_Custom_Gallery_Plugin
     */
    public static function get_instance()
    {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Предотвращение клонирования объекта
     */
    private function __clone()
    {
    }

    /**
     * Предотвращение десериализации объекта
     */
    public function __wakeup()
    {
    }

    /**
     * Подключение зависимостей плагина
     *
     * Загружает все необходимые файлы классов компонентов плагина.
     */
    private function load_dependencies()
    {
        // Подключаем файлы классов компонентов
        require_once DARKTECH_GALLERY_PLUGIN_DIR . 'includes/class-settings.php';
        require_once DARKTECH_GALLERY_PLUGIN_DIR . 'includes/class-gallery-manager.php';
        require_once DARKTECH_GALLERY_PLUGIN_DIR . 'includes/class-metabox.php';
        require_once DARKTECH_GALLERY_PLUGIN_DIR . 'includes/class-shortcode.php';
        require_once DARKTECH_GALLERY_PLUGIN_DIR . 'includes/class-elementor-integration.php';
    }

    /**
     * Инициализация плагина
     *
     * Регистрирует хуки WordPress и инициализирует компоненты плагина.
     */
    private function init()
    {
        // Хук для инициализации компонентов после загрузки WordPress
        add_action('plugins_loaded', array($this, 'init_components'));

        // Хук для загрузки текстового домена
        add_action('plugins_loaded', array($this, 'load_textdomain'));

        // Хук для подключения стилей фронтенда
        add_action('wp_enqueue_scripts', array($this, 'enqueue_frontend_styles'));
    }

    /**
     * Инициализация компонентов плагина
     *
     * Вызывается после полной загрузки WordPress.
     */
    public function init_components()
    {
        // Инициализация компонентов
        $settings = new DarkTech_Custom_Gallery_Settings();
        $gallery_manager = DarkTech_Custom_Gallery_Manager::get_instance($settings);
        $metabox = new DarkTech_Custom_Gallery_Metabox($gallery_manager, $settings);
        $shortcode = new DarkTech_Custom_Gallery_Shortcode($gallery_manager);
        $elementor = new DarkTech_Custom_Gallery_Elementor_Integration($gallery_manager);
    }

    /**
     * Загрузка текстового домена для переводов
     */
    public function load_textdomain()
    {
        load_plugin_textdomain(
            'darktech-custom-gallery',
            false,
            dirname(DARKTECH_GALLERY_PLUGIN_BASENAME) . '/languages'
        );
    }

    /**
     * Подключение стилей фронтенда
     */
    public function enqueue_frontend_styles()
    {
        wp_enqueue_style(
            'darktech-gallery-frontend',
            DARKTECH_GALLERY_PLUGIN_URL . 'assets/css/frontend.css',
            array(),
            $this->version
        );
    }

    /**
     * Получение версии плагина
     *
     * @return string
     */
    public function get_version()
    {
        return $this->version;
    }

    /**
     * Действия при активации плагина
     *
     * Создает настройки по умолчанию при первой активации.
     */
    public static function activate()
    {
        // Проверяем, существуют ли уже настройки
        $existing_settings = get_option('darktech_gallery_settings');

        if (false === $existing_settings) {
            // Создаем настройки по умолчанию
            $default_settings = array(
                'enabled_post_types' => array('post', 'page'),
                'galleries' => array(
                    array(
                        'id' => 'gallery_' . time(),
                        'name' => 'Основная галерея',
                        'slug' => 'main'
                    )
                )
            );

            update_option('darktech_gallery_settings', $default_settings);
        }

        // Очищаем кэш rewrite rules
        flush_rewrite_rules();
    }

    /**
     * Действия при деактивации плагина
     *
     * Очищает временные данные и кэш.
     */
    public static function deactivate()
    {
        // Очищаем кэш rewrite rules
        flush_rewrite_rules();

        // Здесь можно добавить очистку транзиентов или временных данных
        // delete_transient('darktech_gallery_cache');
    }
}