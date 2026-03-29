<?php
/**
 * Класс управления галереями
 *
 * @package DarkTech_Custom_Gallery
 */

// Если файл вызван напрямую, прерываем выполнение
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Класс DarkTech_Custom_Gallery_Manager
 *
 * Управляет бизнес-логикой работы с галереями, включая получение галерей из настроек
 * и работу с изображениями галерей в post meta.
 */
class DarkTech_Custom_Gallery_Manager
{

    /**
     * Экземпляр класса (Singleton)
     *
     * @var DarkTech_Custom_Gallery_Manager|null
     */
    private static $instance = null;

    /**
     * Экземпляр класса Settings
     *
     * @var DarkTech_Custom_Gallery_Settings
     */
    private $settings;

    /**
     * Префикс для meta ключей
     *
     * @var string
     */
    private $meta_prefix = 'darktech_gallery_';

    /**
     * Конструктор класса (приватный для Singleton)
     *
     * @param DarkTech_Custom_Gallery_Settings $settings Экземпляр класса настроек
     */
    private function __construct($settings)
    {
        $this->settings = $settings;
    }

    /**
     * Получение экземпляра класса (Singleton)
     *
     * @param DarkTech_Custom_Gallery_Settings $settings Экземпляр класса настроек
     * @return DarkTech_Custom_Gallery_Manager
     */
    public static function get_instance($settings)
    {
        if (self::$instance === null) {
            self::$instance = new self($settings);
        }
        return self::$instance;
    }

    /**
     * Получение галереи по slug
     *
     * @param string $slug Slug галереи
     * @return array|null Массив данных галереи или null если не найдена
     */
    public function get_gallery_by_slug($slug)
    {
        $galleries = $this->get_all_galleries();

        foreach ($galleries as $gallery) {
            if ($gallery['slug'] === $slug) {
                return $gallery;
            }
        }

        return null;
    }

    /**
     * Получение всех галерей
     *
     * @return array Массив всех галерей
     */
    public function get_all_galleries()
    {
        return $this->settings->get_galleries();
    }

    /**
     * Валидация уникальности slug галереи
     *
     * @param string $slug       Slug для проверки
     * @param string $exclude_id ID галереи для исключения из проверки (опционально)
     * @return bool True если slug уникален, false если уже используется
     */
    public function validate_gallery_slug($slug, $exclude_id = null)
    {
        $galleries = $this->get_all_galleries();

        foreach ($galleries as $gallery) {
            // Пропускаем галерею с указанным ID
            if ($exclude_id !== null && $gallery['id'] === $exclude_id) {
                continue;
            }

            // Проверяем совпадение slug
            if ($gallery['slug'] === $slug) {
                return false;
            }
        }

        return true;
    }

    /**
     * Генерация slug из названия галереи
     *
     * @param string $name Название галереи
     * @return string Сгенерированный slug
     */
    public function generate_slug($name)
    {
        // Транслитерация кириллицы
        $name = $this->transliterate($name);

        // Приведение к нижнему регистру и замена пробелов на дефисы
        $slug = strtolower($name);
        $slug = preg_replace('/[^a-z0-9]+/', '-', $slug);
        $slug = trim($slug, '-');

        // Если slug пустой, используем значение по умолчанию
        if (empty($slug)) {
            $slug = 'gallery';
        }

        return $slug;
    }

    /**
     * Получение изображений галереи для поста
     *
     * @param int    $post_id      ID поста
     * @param string $gallery_slug Slug галереи
     * @return array Массив ID изображений
     */
    public function get_gallery_images($post_id, $gallery_slug)
    {
        // Валидация параметров
        $post_id = absint($post_id);
        if ($post_id === 0) {
            return array();
        }

        $gallery_slug = sanitize_key($gallery_slug);
        if (empty($gallery_slug)) {
            return array();
        }

        // Проверка существования галереи
        $gallery = $this->get_gallery_by_slug($gallery_slug);
        if ($gallery === null) {
            return array();
        }

        // Получение данных из post meta
        $meta_key = $this->meta_prefix . $gallery_slug;
        $image_ids = get_post_meta($post_id, $meta_key, true);

        // Проверка и валидация данных
        if (!is_array($image_ids)) {
            return array();
        }

        // Валидация ID изображений
        $validated_ids = array();
        foreach ($image_ids as $image_id) {
            $image_id = absint($image_id);
            if ($image_id > 0 && wp_attachment_is_image($image_id)) {
                $validated_ids[] = $image_id;
            }
        }

        return $validated_ids;
    }

    /**
     * Сохранение изображений галереи для поста
     *
     * @param int    $post_id      ID поста
     * @param string $gallery_slug Slug галереи
     * @param array  $image_ids    Массив ID изображений
     * @return bool True при успешном сохранении, false при ошибке
     */
    public function save_gallery_images($post_id, $gallery_slug, $image_ids)
    {
        // Валидация параметров
        $post_id = absint($post_id);
        if ($post_id === 0) {
            return false;
        }

        $gallery_slug = sanitize_key($gallery_slug);
        if (empty($gallery_slug)) {
            return false;
        }

        // Проверка существования галереи
        $gallery = $this->get_gallery_by_slug($gallery_slug);
        if ($gallery === null) {
            return false;
        }

        // Валидация массива изображений
        if (!is_array($image_ids)) {
            $image_ids = array();
        }

        // Валидация ID изображений
        $validated_ids = array();
        foreach ($image_ids as $image_id) {
            $image_id = absint($image_id);
            if ($image_id > 0) {
                $validated_ids[] = $image_id;
            }
        }

        // Сохранение в post meta
        $meta_key = $this->meta_prefix . $gallery_slug;

        if (empty($validated_ids)) {
            // Удаляем meta если массив пустой
            return delete_post_meta($post_id, $meta_key);
        } else {
            // Сохраняем массив ID
            return update_post_meta($post_id, $meta_key, $validated_ids);
        }
    }

    /**
     * Удаление изображений галереи для поста
     *
     * @param int    $post_id      ID поста
     * @param string $gallery_slug Slug галереи
     * @return bool True при успешном удалении, false при ошибке
     */
    public function delete_gallery_images($post_id, $gallery_slug)
    {
        // Валидация параметров
        $post_id = absint($post_id);
        if ($post_id === 0) {
            return false;
        }

        $gallery_slug = sanitize_key($gallery_slug);
        if (empty($gallery_slug)) {
            return false;
        }

        // Удаление meta
        $meta_key = $this->meta_prefix . $gallery_slug;
        return delete_post_meta($post_id, $meta_key);
    }

    /**
     * Транслитерация кириллицы в латиницу
     *
     * @param string $text Текст для транслитерации
     * @return string Транслитерированный текст
     */
    private function transliterate($text)
    {
        $transliteration = array(
            'а' => 'a',
            'б' => 'b',
            'в' => 'v',
            'г' => 'g',
            'д' => 'd',
            'е' => 'e',
            'ё' => 'yo',
            'ж' => 'zh',
            'з' => 'z',
            'и' => 'i',
            'й' => 'y',
            'к' => 'k',
            'л' => 'l',
            'м' => 'm',
            'н' => 'n',
            'о' => 'o',
            'п' => 'p',
            'р' => 'r',
            'с' => 's',
            'т' => 't',
            'у' => 'u',
            'ф' => 'f',
            'х' => 'h',
            'ц' => 'ts',
            'ч' => 'ch',
            'ш' => 'sh',
            'щ' => 'sch',
            'ъ' => '',
            'ы' => 'y',
            'ь' => '',
            'э' => 'e',
            'ю' => 'yu',
            'я' => 'ya',
            'А' => 'A',
            'Б' => 'B',
            'В' => 'V',
            'Г' => 'G',
            'Д' => 'D',
            'Е' => 'E',
            'Ё' => 'Yo',
            'Ж' => 'Zh',
            'З' => 'Z',
            'И' => 'I',
            'Й' => 'Y',
            'К' => 'K',
            'Л' => 'L',
            'М' => 'M',
            'Н' => 'N',
            'О' => 'O',
            'П' => 'P',
            'Р' => 'R',
            'С' => 'S',
            'Т' => 'T',
            'У' => 'U',
            'Ф' => 'F',
            'Х' => 'H',
            'Ц' => 'Ts',
            'Ч' => 'Ch',
            'Ш' => 'Sh',
            'Щ' => 'Sch',
            'Ъ' => '',
            'Ы' => 'Y',
            'Ь' => '',
            'Э' => 'E',
            'Ю' => 'Yu',
            'Я' => 'Ya'
        );

        return strtr($text, $transliteration);
    }
}