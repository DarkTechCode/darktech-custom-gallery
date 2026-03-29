<?php
/**
 * Класс обработки шорткода
 *
 * @package DarkTech_Custom_Gallery
 */

// Если файл вызван напрямую, прерываем выполнение
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Класс DarkTech_Custom_Gallery_Shortcode
 *
 * Обрабатывает шорткод [darktech_gallery] для вывода галерей на фронтенде.
 */
class DarkTech_Custom_Gallery_Shortcode
{

    /**
     * Экземпляр Gallery Manager
     *
     * @var DarkTech_Custom_Gallery_Manager
     */
    private $gallery_manager;

    /**
     * Конструктор класса
     *
     * @param DarkTech_Custom_Gallery_Manager $gallery_manager Экземпляр Gallery Manager
     */
    public function __construct($gallery_manager)
    {
        $this->gallery_manager = $gallery_manager;
        $this->register_shortcode();
    }

    /**
     * Регистрация шорткода
     */
    public function register_shortcode()
    {
        add_shortcode('darktech_gallery', array($this, 'render_shortcode'));
    }

    /**
     * Обработка и вывод шорткода
     *
     * @param array $atts Атрибуты шорткода
     * @return string HTML разметка галереи
     */
    public function render_shortcode($atts)
    {
        // Параметры по умолчанию
        $atts = shortcode_atts(
            array(
                'gallery' => 'main',
                'post_id' => get_the_ID(),
                'size' => 'medium',
                'columns' => '3',
            ),
            $atts,
            'darktech_gallery'
        );

        // Валидация и санитизация параметров
        $gallery_slug = sanitize_key($atts['gallery']);
        $post_id = absint($atts['post_id']);
        $size = sanitize_key($atts['size']);
        $columns = absint($atts['columns']);

        // Проверка валидности post_id
        if ($post_id === 0) {
            return '';
        }

        // Получение изображений галереи
        $image_ids = $this->gallery_manager->get_gallery_images($post_id, $gallery_slug);

        // Если изображений нет, ничего не выводим
        if (empty($image_ids)) {
            return '';
        }

        // Генерация HTML разметки
        return $this->get_shortcode_html($image_ids, $atts);
    }

    /**
     * Генерация HTML разметки галереи
     *
     * @param array $image_ids Массив ID изображений
     * @param array $atts      Атрибуты шорткода
     * @return string HTML разметка
     */
    private function get_shortcode_html($image_ids, $atts)
    {
        $size = sanitize_key($atts['size']);
        $columns = absint($atts['columns']);

        // Начало контейнера галереи
        $html = '<div class="darktech-gallery" data-columns="' . esc_attr($columns) . '">';

        // Генерация элементов галереи
        foreach ($image_ids as $image_id) {
            $image_id = absint($image_id);

            // Получение URL изображения
            $image_url = wp_get_attachment_image_url($image_id, $size);
            $full_url = wp_get_attachment_image_url($image_id, 'full');
            $alt = get_post_meta($image_id, '_wp_attachment_image_alt', true);

            // Пропускаем если изображение не найдено
            if (!$image_url || !$full_url) {
                continue;
            }

            // Экранирование данных
            $image_url = esc_url($image_url);
            $full_url = esc_url($full_url);
            $alt = esc_attr($alt);

            // Генерация HTML элемента
            $html .= '<div class="darktech-gallery__item">';
            $html .= '<a href="' . $full_url . '" class="darktech-gallery__link">';
            $html .= '<img src="' . $image_url . '" alt="' . $alt . '" class="darktech-gallery__image" />';
            $html .= '</a>';
            $html .= '</div>';
        }

        // Закрытие контейнера
        $html .= '</div>';

        return $html;
    }
}