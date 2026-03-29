<?php
/**
 * Класс интеграции с Elementor
 *
 * @package DarkTech_Custom_Gallery
 */

// Если файл вызван напрямую, прерываем выполнение
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Класс DarkTech_Custom_Gallery_Elementor_Integration
 *
 * Управляет интеграцией плагина с конструктором Elementor,
 * регистрирует Dynamic Tags для каждой галереи.
 */
class DarkTech_Custom_Gallery_Elementor_Integration
{

    /**
     * Экземпляр Gallery Manager
     *
     * @var DarkTech_Custom_Gallery_Manager
     */
    private $gallery_manager;

    /**
     * Статический экземпляр Gallery Manager для использования в динамических тегах
     *
     * @var DarkTech_Custom_Gallery_Manager
     */
    private static $static_gallery_manager;

    /**
     * Конструктор класса
     *
     * @param DarkTech_Custom_Gallery_Manager $gallery_manager Экземпляр Gallery Manager
     */
    public function __construct($gallery_manager)
    {
        $this->gallery_manager = $gallery_manager;
        self::$static_gallery_manager = $gallery_manager;
        $this->init();
    }

    /**
     * Получение статического экземпляра Gallery Manager
     *
     * @return DarkTech_Custom_Gallery_Manager|null
     */
    public static function get_gallery_manager()
    {
        return self::$static_gallery_manager;
    }

    /**
     * Инициализация интеграции с Elementor
     *
     * Проверяет наличие Elementor и регистрирует хуки только если он установлен.
     */
    private function init()
    {
        // Регистрируем хук для регистрации Dynamic Tags
        add_action('elementor/dynamic_tags/register', array($this, 'register_tags'));
    }

    /**
     * Регистрация Dynamic Tags для галерей
     *
     * @param object $dynamic_tags Экземпляр менеджера Dynamic Tags Elementor
     */
    public function register_tags($dynamic_tags)
    {
        // Проверяем что Elementor загружен и класс существует
        if (!class_exists('\Elementor\Core\DynamicTags\Data_Tag')) {
            return;
        }

        // Регистрируем группу для наших тегов
        if (method_exists($dynamic_tags, 'register_group')) {
            $dynamic_tags->register_group(
                'darktech-gallery',
                array(
                    'title' => 'Галерея DarkTech'
                )
            );
        }

        // Получаем все галереи
        $galleries = $this->gallery_manager->get_all_galleries();

        // Регистрируем тег для каждой галереи
        foreach ($galleries as $gallery) {
            $this->create_and_register_tag_class($gallery, $dynamic_tags);
        }
    }

    /**
     * Создание и регистрация класса Dynamic Tag для галереи
     *
     * @param array  $gallery      Данные галереи
     * @param object $dynamic_tags Менеджер Dynamic Tags
     */
    private function create_and_register_tag_class($gallery, $dynamic_tags)
    {
        $gallery_slug = $gallery['slug'];
        $gallery_name = $gallery['name'];

        // Создаем уникальное имя класса для каждой галереи
        $class_name = 'DarkTech_Gallery_Tag_' . str_replace('-', '_', $gallery_slug);

        // Если класс уже существует, регистрируем его
        if (class_exists($class_name)) {
            $dynamic_tags->register(new $class_name());
            return;
        }

        // Создаем новый класс динамически
        $class_code = '
        class ' . $class_name . ' extends \Elementor\Core\DynamicTags\Data_Tag {
            
            public function get_name() {
                return "darktech_gallery_' . $gallery_slug . '";
            }
            
            public function get_title() {
                return "Галерея DarkTech: ' . addslashes($gallery_name) . '";
            }
            
            public function get_group() {
                return "darktech-gallery";
            }
            
            public function get_categories() {
                return array(\Elementor\Modules\DynamicTags\Module::GALLERY_CATEGORY);
            }
            
            public function get_value($options = array()) {
                $post_id = get_the_ID();
                if (!$post_id) {
                    return array();
                }
                
                $gallery_manager = DarkTech_Custom_Gallery_Elementor_Integration::get_gallery_manager();
                if (!$gallery_manager) {
                    return array();
                }
                
                $image_ids = $gallery_manager->get_gallery_images($post_id, "' . $gallery_slug . '");
                
                if (empty($image_ids)) {
                    return array();
                }
                
                $gallery_images = array();
                foreach ($image_ids as $image_id) {
                    $gallery_images[] = array("id" => $image_id);
                }
                
                return $gallery_images;
            }
        }
        ';

        eval ($class_code);

        $dynamic_tags->register(new $class_name());
    }
}
