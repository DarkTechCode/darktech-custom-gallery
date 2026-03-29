<?php
/**
 * Класс управления метабоксами галерей
 *
 * @package DarkTech_Custom_Gallery
 */

// Если файл вызван напрямую, прерываем выполнение
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Класс DarkTech_Custom_Gallery_Metabox
 *
 * Управляет отображением и обработкой метабоксов галерей в редакторе постов.
 */
class DarkTech_Custom_Gallery_Metabox
{

    /**
     * Экземпляр Gallery Manager
     *
     * @var DarkTech_Custom_Gallery_Manager
     */
    private $gallery_manager;

    /**
     * Экземпляр Settings
     *
     * @var DarkTech_Custom_Gallery_Settings
     */
    private $settings;

    /**
     * Конструктор класса
     *
     * @param DarkTech_Custom_Gallery_Manager  $gallery_manager Экземпляр Gallery Manager
     * @param DarkTech_Custom_Gallery_Settings $settings        Экземпляр Settings
     */
    public function __construct($gallery_manager, $settings)
    {
        $this->gallery_manager = $gallery_manager;
        $this->settings = $settings;

        // Регистрируем хуки
        add_action('add_meta_boxes', array($this, 'register_metaboxes'));
        add_action('save_post', array($this, 'save_metabox'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue_scripts'));
    }

    /**
     * Регистрация метабоксов для выбранных типов постов
     */
    public function register_metaboxes()
    {
        // Получаем все галереи
        $galleries = $this->gallery_manager->get_all_galleries();

        if (empty($galleries)) {
            return;
        }

        // Регистрируем метабокс для каждой галереи
        foreach ($galleries as $gallery) {
            // Получаем типы записей для этой галереи
            $gallery_post_types = isset($gallery['post_types']) ? $gallery['post_types'] : array();

            if (empty($gallery_post_types)) {
                continue;
            }

            $metabox_id = 'darktech_gallery_' . $gallery['slug'];
            $metabox_title = $gallery['name'];

            // Регистрируем метабокс для типов записей этой галереи
            add_meta_box(
                $metabox_id,
                $metabox_title,
                array($this, 'render_metabox'),
                $gallery_post_types,
                'normal',
                'default',
                array('gallery' => $gallery)
            );
        }
    }

    /**
     * Отрисовка метабокса галереи
     *
     * @param WP_Post $post Объект поста
     * @param array   $args Дополнительные аргументы метабокса
     */
    public function render_metabox($post, $args)
    {
        // Получаем данные галереи из аргументов
        $gallery = $args['args']['gallery'];
        $gallery_slug = $gallery['slug'];

        // Получаем изображения галереи для текущего поста
        $image_ids = $this->gallery_manager->get_gallery_images($post->ID, $gallery_slug);

        // Добавляем nonce поле для безопасности
        wp_nonce_field(
            'darktech_gallery_save_' . $gallery_slug,
            'darktech_gallery_nonce_' . $gallery_slug
        );

        ?>
        <div class="darktech-gallery-metabox" data-gallery-slug="<?php echo esc_attr($gallery_slug); ?>">
            <div class="darktech-gallery-controls">
                <button type="button" class="button button-primary darktech-add-images-btn">
                    <?php echo esc_html__('Добавить изображения', 'darktech-custom-gallery'); ?>
                </button>
                <p class="description">
                    <?php echo esc_html__('Выберите изображения из медиабиблиотеки для этой галереи', 'darktech-custom-gallery'); ?>
                </p>
            </div>

            <div class="darktech-gallery-preview">
                <?php if (!empty($image_ids)): ?>
                    <?php foreach ($image_ids as $image_id): ?>
                        <?php
                        $image_url = wp_get_attachment_image_url($image_id, 'thumbnail');
                        $image_alt = get_post_meta($image_id, '_wp_attachment_image_alt', true);
                        if ($image_url):
                            ?>
                            <div class="darktech-gallery-image-item" data-image-id="<?php echo esc_attr($image_id); ?>">
                                <img src="<?php echo esc_url($image_url); ?>" alt="<?php echo esc_attr($image_alt); ?>" />
                                <button type="button" class="darktech-remove-image-btn"
                                    title="<?php echo esc_attr__('Удалить', 'darktech-custom-gallery'); ?>">
                                    <span class="dashicons dashicons-no-alt"></span>
                                </button>
                            </div>
                        <?php endif; ?>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <input type="hidden" name="darktech_gallery_images[<?php echo esc_attr($gallery_slug); ?>]"
                class="darktech-gallery-images-input" value="<?php echo esc_attr(json_encode($image_ids)); ?>" />
        </div>
        <?php
    }

    /**
     * Сохранение данных метабокса
     *
     * @param int $post_id ID поста
     */
    public function save_metabox($post_id)
    {
        // Проверка автосохранения
        if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
            return;
        }

        // Проверка прав доступа
        if (!current_user_can('edit_post', $post_id)) {
            return;
        }

        // Получаем все галереи
        $galleries = $this->gallery_manager->get_all_galleries();

        if (empty($galleries)) {
            return;
        }

        // Обрабатываем данные для каждой галереи
        foreach ($galleries as $gallery) {
            $gallery_slug = $gallery['slug'];
            $nonce_name = 'darktech_gallery_nonce_' . $gallery_slug;
            $nonce_action = 'darktech_gallery_save_' . $gallery_slug;

            // Проверка nonce
            if (!isset($_POST[$nonce_name]) || !wp_verify_nonce($_POST[$nonce_name], $nonce_action)) {
                continue;
            }

            // Получаем данные изображений
            if (isset($_POST['darktech_gallery_images'][$gallery_slug])) {
                $images_json = $_POST['darktech_gallery_images'][$gallery_slug];
                $image_ids = json_decode(stripslashes($images_json), true);

                // Валидация данных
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

                // Сохраняем изображения галереи
                $this->gallery_manager->save_gallery_images($post_id, $gallery_slug, $validated_ids);
            }
        }
    }

    /**
     * Подключение скриптов и стилей для метабоксов
     *
     * @param string $hook Текущая страница админки
     */
    public function enqueue_scripts($hook)
    {
        // Подключаем скрипты только на страницах редактирования постов
        if (!in_array($hook, array('post.php', 'post-new.php'))) {
            return;
        }

        // Проверяем тип поста
        $screen = get_current_screen();
        if (!$screen) {
            return;
        }

        // Проверяем, используется ли этот тип записи хотя бы в одной галерее
        $all_enabled_post_types = $this->settings->get_all_enabled_post_types();
        if (!in_array($screen->post_type, $all_enabled_post_types)) {
            return;
        }

        // Подключаем WordPress Media Library
        wp_enqueue_media();

        // Подключаем jQuery UI Sortable
        wp_enqueue_script('jquery-ui-sortable');

        // Подключаем наш JavaScript файл
        wp_enqueue_script(
            'darktech-gallery-admin',
            DARKTECH_GALLERY_PLUGIN_URL . 'assets/js/admin-gallery.js',
            array('jquery', 'jquery-ui-sortable'),
            DARKTECH_GALLERY_VERSION,
            true
        );

        // Передаем данные в JavaScript
        wp_localize_script(
            'darktech-gallery-admin',
            'darktechGallery',
            array(
                'mediaTitle' => __('Выберите изображения для галереи', 'darktech-custom-gallery'),
                'mediaButton' => __('Добавить в галерею', 'darktech-custom-gallery'),
                'removeConfirm' => __('Удалить это изображение из галереи?', 'darktech-custom-gallery')
            )
        );

        // Подключаем CSS стили (используем существующий файл admin.css)
        wp_enqueue_style(
            'darktech-gallery-admin',
            DARKTECH_GALLERY_PLUGIN_URL . 'assets/css/admin.css',
            array(),
            DARKTECH_GALLERY_VERSION
        );
    }
}