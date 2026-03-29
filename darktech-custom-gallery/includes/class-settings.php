<?php
/**
 * Класс управления настройками плагина
 *
 * @package DarkTech_Custom_Gallery
 */

// Если файл вызван напрямую, прерываем выполнение
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Класс DarkTech_Custom_Gallery_Settings
 *
 * Управляет страницей настроек плагина, сохранением и получением опций.
 */
class DarkTech_Custom_Gallery_Settings
{

    /**
     * Имя опции в базе данных
     *
     * @var string
     */
    private $option_name = 'darktech_gallery_settings';

    /**
     * Настройки по умолчанию
     *
     * @var array
     */
    private $default_settings = array(
        'galleries' => array(
            array(
                'id' => 'gallery_default',
                'name' => 'Основная галерея',
                'slug' => 'main',
                'post_types' => array('post', 'page')
            )
        )
    );

    /**
     * Конструктор класса
     */
    public function __construct()
    {
        // Регистрируем хуки
        add_action('admin_menu', array($this, 'register_menu'));
        add_action('admin_init', array($this, 'register_settings'));
        add_action('admin_notices', array($this, 'display_admin_notices'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue_admin_scripts'));
    }

    /**
     * Регистрация страницы настроек в меню WordPress
     */
    public function register_menu()
    {
        add_options_page(
            __('DarkTech Gallery Settings', 'darktech-custom-gallery'),
            __('DarkTech Gallery', 'darktech-custom-gallery'),
            'manage_options',
            'darktech-gallery-settings',
            array($this, 'render_settings_page')
        );
    }

    /**
     * Регистрация настроек через Settings API
     */
    public function register_settings()
    {
        register_setting(
            'darktech_gallery_settings_group',
            $this->option_name,
            array($this, 'sanitize_settings')
        );
    }

    /**
     * Отрисовка страницы настроек
     */
    public function render_settings_page()
    {
        // Проверка прав доступа
        if (!current_user_can('manage_options')) {
            wp_die(__('У вас недостаточно прав для доступа к этой странице.', 'darktech-custom-gallery'));
        }

        $settings = $this->get_settings();
        $all_post_types = $this->get_all_post_types();

        ?>
        <div class="wrap">
            <h1><?php echo esc_html__('DarkTech Gallery Settings', 'darktech-custom-gallery'); ?></h1>

            <form method="post" action="options.php">
                <?php
                settings_fields('darktech_gallery_settings_group');
                ?>

                <!-- Секция управления галереями -->
                <h2><?php echo esc_html__('Управление галереями', 'darktech-custom-gallery'); ?></h2>
                <p><?php echo esc_html__('Создайте галереи для использования в постах:', 'darktech-custom-gallery'); ?></p>

                <div id="darktech-galleries-list">
                    <?php
                    $galleries = $settings['galleries'];
                    foreach ($galleries as $index => $gallery):
                        ?>
                        <div class="darktech-gallery-item" data-index="<?php echo esc_attr($index); ?>">
                            <input type="hidden"
                                name="<?php echo esc_attr($this->option_name); ?>[galleries][<?php echo esc_attr($index); ?>][id]"
                                value="<?php echo esc_attr($gallery['id']); ?>" />

                            <div class="darktech-gallery-fields darktech-gallery-two-columns">
                                <div class="darktech-gallery-column-left">
                                    <div class="darktech-gallery-field">
                                        <label>
                                            <?php echo esc_html__('Название:', 'darktech-custom-gallery'); ?>
                                            <input type="text"
                                                name="<?php echo esc_attr($this->option_name); ?>[galleries][<?php echo esc_attr($index); ?>][name]"
                                                value="<?php echo esc_attr($gallery['name']); ?>"
                                                class="regular-text darktech-gallery-name" required />
                                        </label>
                                    </div>

                                    <div class="darktech-gallery-field">
                                        <label>
                                            <?php echo esc_html__('Slug:', 'darktech-custom-gallery'); ?>
                                            <input type="text"
                                                name="<?php echo esc_attr($this->option_name); ?>[galleries][<?php echo esc_attr($index); ?>][slug]"
                                                value="<?php echo esc_attr($gallery['slug']); ?>"
                                                class="regular-text darktech-gallery-slug" pattern="[a-z0-9\-]+" required />
                                        </label>
                                        <p class="description">
                                            <?php echo esc_html__('Только строчные латинские буквы, цифры и дефисы', 'darktech-custom-gallery'); ?>
                                        </p>
                                    </div>
                                </div>

                                <div class="darktech-gallery-column-right">
                                    <div class="darktech-gallery-field">
                                        <label>
                                            <?php echo esc_html__('Типы записей:', 'darktech-custom-gallery'); ?>
                                        </label>
                                        <div class="darktech-post-types-list">
                                            <?php 
                                            $gallery_post_types = isset($gallery['post_types']) ? $gallery['post_types'] : array();
                                            foreach ($all_post_types as $post_type => $post_type_obj): 
                                            ?>
                                                <label style="display: block; margin-bottom: 5px;">
                                                    <input type="checkbox"
                                                        name="<?php echo esc_attr($this->option_name); ?>[galleries][<?php echo esc_attr($index); ?>][post_types][]"
                                                        value="<?php echo esc_attr($post_type); ?>"
                                                        <?php checked(in_array($post_type, $gallery_post_types)); ?> />
                                                    <?php echo esc_html($post_type_obj->labels->name); ?>
                                                    <span style="color: #666;">(<?php echo esc_html($post_type); ?>)</span>
                                                </label>
                                            <?php endforeach; ?>
                                        </div>
                                        <p class="description">
                                            <?php echo esc_html__('Выберите типы записей, для которых будет доступна эта галерея', 'darktech-custom-gallery'); ?>
                                        </p>
                                    </div>
                                </div>
                            </div>

                            <div class="darktech-gallery-actions">
                                <button type="button" class="button button-secondary darktech-delete-gallery"
                                    data-gallery-name="<?php echo esc_attr($gallery['name']); ?>">
                                    <?php echo esc_html__('Удалить', 'darktech-custom-gallery'); ?>
                                </button>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <div class="darktech-add-gallery-section">
                    <h3><?php echo esc_html__('Добавить новую галерею', 'darktech-custom-gallery'); ?></h3>
                    <div class="darktech-gallery-fields">
                        <div class="darktech-gallery-field">
                            <label>
                                <?php echo esc_html__('Название:', 'darktech-custom-gallery'); ?>
                                <input type="text" id="new-gallery-name" class="regular-text"
                                    placeholder="<?php echo esc_attr__('Название галереи', 'darktech-custom-gallery'); ?>" />
                            </label>
                        </div>

                        <div class="darktech-gallery-field">
                            <label>
                                <?php echo esc_html__('Slug:', 'darktech-custom-gallery'); ?>
                                <input type="text" id="new-gallery-slug" class="regular-text" pattern="[a-z0-9\-]+"
                                    placeholder="<?php echo esc_attr__('автоматически', 'darktech-custom-gallery'); ?>" />
                            </label>
                            <p class="description">
                                <?php echo esc_html__('Оставьте пустым для автоматической генерации', 'darktech-custom-gallery'); ?>
                            </p>
                        </div>

                        <div class="darktech-gallery-actions">
                            <button type="button" id="darktech-add-gallery-btn" class="button button-primary">
                                <?php echo esc_html__('Добавить галерею', 'darktech-custom-gallery'); ?>
                            </button>
                        </div>
                    </div>
                </div>

                <?php submit_button(); ?>
            </form>

            <!-- Информационный блок об использовании шорткода -->
            <div class="darktech-shortcode-info">
                <h2><?php echo esc_html__('Использование шорткода', 'darktech-custom-gallery'); ?></h2>
                
                <div class="darktech-info-box">
                    <h3><?php echo esc_html__('Базовое использование', 'darktech-custom-gallery'); ?></h3>
                    <p><?php echo esc_html__('Для вывода галереи используйте шорткод с указанием slug галереи:', 'darktech-custom-gallery'); ?></p>
                    <code class="darktech-code-block">[darktech_gallery slug="main"]</code>
                    
                    <h3><?php echo esc_html__('Параметры шорткода', 'darktech-custom-gallery'); ?></h3>
                    <table class="darktech-params-table">
                        <thead>
                            <tr>
                                <th><?php echo esc_html__('Параметр', 'darktech-custom-gallery'); ?></th>
                                <th><?php echo esc_html__('Описание', 'darktech-custom-gallery'); ?></th>
                                <th><?php echo esc_html__('Значение по умолчанию', 'darktech-custom-gallery'); ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td><code>slug</code></td>
                                <td><?php echo esc_html__('Slug галереи (обязательный параметр)', 'darktech-custom-gallery'); ?></td>
                                <td>—</td>
                            </tr>
                            <tr>
                                <td><code>post_id</code></td>
                                <td><?php echo esc_html__('ID записи (если не указан, используется текущая запись)', 'darktech-custom-gallery'); ?></td>
                                <td><?php echo esc_html__('Текущая запись', 'darktech-custom-gallery'); ?></td>
                            </tr>
                            <tr>
                                <td><code>columns</code></td>
                                <td><?php echo esc_html__('Количество колонок (1-6)', 'darktech-custom-gallery'); ?></td>
                                <td>3</td>
                            </tr>
                            <tr>
                                <td><code>size</code></td>
                                <td><?php echo esc_html__('Размер изображений (thumbnail, medium, large, full)', 'darktech-custom-gallery'); ?></td>
                                <td>medium</td>
                            </tr>
                            <tr>
                                <td><code>link</code></td>
                                <td><?php echo esc_html__('Тип ссылки (file, none)', 'darktech-custom-gallery'); ?></td>
                                <td>file</td>
                            </tr>
                        </tbody>
                    </table>

                    <h3><?php echo esc_html__('Примеры использования', 'darktech-custom-gallery'); ?></h3>
                    
                    <div class="darktech-example">
                        <h4><?php echo esc_html__('Пример 1: Базовая галерея', 'darktech-custom-gallery'); ?></h4>
                        <code class="darktech-code-block">[darktech_gallery slug="main"]</code>
                        <p class="description"><?php echo esc_html__('Выводит галерею "main" с настройками по умолчанию', 'darktech-custom-gallery'); ?></p>
                    </div>

                    <div class="darktech-example">
                        <h4><?php echo esc_html__('Пример 2: Галерея с 4 колонками', 'darktech-custom-gallery'); ?></h4>
                        <code class="darktech-code-block">[darktech_gallery slug="main" columns="4"]</code>
                        <p class="description"><?php echo esc_html__('Выводит галерею в 4 колонки', 'darktech-custom-gallery'); ?></p>
                    </div>

                    <div class="darktech-example">
                        <h4><?php echo esc_html__('Пример 3: Большие изображения без ссылок', 'darktech-custom-gallery'); ?></h4>
                        <code class="darktech-code-block">[darktech_gallery slug="main" size="large" link="none"]</code>
                        <p class="description"><?php echo esc_html__('Выводит большие изображения без возможности открытия', 'darktech-custom-gallery'); ?></p>
                    </div>

                    <div class="darktech-example">
                        <h4><?php echo esc_html__('Пример 4: Галерея из другой записи', 'darktech-custom-gallery'); ?></h4>
                        <code class="darktech-code-block">[darktech_gallery slug="main" post_id="123"]</code>
                        <p class="description"><?php echo esc_html__('Выводит галерею из записи с ID 123', 'darktech-custom-gallery'); ?></p>
                    </div>

                    <h3><?php echo esc_html__('Доступные галереи', 'darktech-custom-gallery'); ?></h3>
                    <div class="darktech-available-galleries">
                        <?php
                        $galleries = $settings['galleries'];
                        if (!empty($galleries)):
                            ?>
                            <ul>
                                <?php foreach ($galleries as $gallery): ?>
                                    <li>
                                        <strong><?php echo esc_html($gallery['name']); ?></strong>
                                        <code>slug="<?php echo esc_attr($gallery['slug']); ?>"</code>
                                        <span class="description">
                                            <?php 
                                            $post_types = isset($gallery['post_types']) ? $gallery['post_types'] : array();
                                            if (!empty($post_types)) {
                                                echo '(' . esc_html(implode(', ', $post_types)) . ')';
                                            }
                                            ?>
                                        </span>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        <?php else: ?>
                            <p class="description"><?php echo esc_html__('Нет доступных галерей', 'darktech-custom-gallery'); ?></p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
        <?php
    }

    /**
     * Получение всех зарегистрированных типов постов
     *
     * @return array Массив объектов типов постов
     */
    private function get_all_post_types()
    {
        $post_types = get_post_types(
            array(
                'public' => true
            ),
            'objects'
        );

        // Исключаем attachment
        if (isset($post_types['attachment'])) {
            unset($post_types['attachment']);
        }

        return $post_types;
    }

    /**
     * Валидация и санитизация настроек
     *
     * @param array $input Входящие данные настроек
     * @return array Санитизированные настройки
     */
    public function sanitize_settings($input)
    {
        // Проверка прав доступа
        if (!current_user_can('manage_options')) {
            add_settings_error(
                $this->option_name,
                'permission_denied',
                __('У вас недостаточно прав для изменения настроек.', 'darktech-custom-gallery'),
                'error'
            );
            return $this->get_settings();
        }

        $sanitized = array();
        $errors = array();
        $valid_post_types = array_keys($this->get_all_post_types());

        // Санитизация галерей
        if (isset($input['galleries']) && is_array($input['galleries'])) {
            $sanitized['galleries'] = array();
            $used_slugs = array();

            foreach ($input['galleries'] as $gallery) {
                if (!isset($gallery['name']) || empty($gallery['name'])) {
                    continue;
                }

                // Санитизация типов записей для галереи
                $gallery_post_types = array();
                if (isset($gallery['post_types']) && is_array($gallery['post_types'])) {
                    foreach ($gallery['post_types'] as $post_type) {
                        $sanitized_type = sanitize_key($post_type);
                        if (in_array($sanitized_type, $valid_post_types)) {
                            $gallery_post_types[] = $sanitized_type;
                        }
                    }
                }

                $sanitized_gallery = array(
                    'id' => isset($gallery['id']) ? sanitize_key($gallery['id']) : 'gallery_' . time() . '_' . wp_rand(),
                    'name' => sanitize_text_field($gallery['name']),
                    'slug' => isset($gallery['slug']) ? sanitize_key($gallery['slug']) : '',
                    'post_types' => $gallery_post_types
                );

                // Генерация slug если не указан
                if (empty($sanitized_gallery['slug'])) {
                    $sanitized_gallery['slug'] = $this->generate_slug($sanitized_gallery['name']);
                }

                // Валидация slug (только латинские буквы, цифры и дефисы)
                if (!preg_match('/^[a-z0-9-]+$/', $sanitized_gallery['slug'])) {
                    $errors[] = sprintf(
                        __('Slug "%s" содержит недопустимые символы. Используйте только строчные латинские буквы, цифры и дефисы.', 'darktech-custom-gallery'),
                        $sanitized_gallery['slug']
                    );
                    $sanitized_gallery['slug'] = $this->generate_slug($sanitized_gallery['name']);
                }

                // Проверка уникальности slug
                $original_slug = $sanitized_gallery['slug'];
                $counter = 1;
                while (in_array($sanitized_gallery['slug'], $used_slugs)) {
                    $sanitized_gallery['slug'] = $original_slug . '-' . $counter;
                    $counter++;

                    if ($counter === 2) {
                        $errors[] = sprintf(
                            __('Slug "%s" уже используется. Автоматически изменен на "%s".', 'darktech-custom-gallery'),
                            $original_slug,
                            $sanitized_gallery['slug']
                        );
                    }
                }

                $used_slugs[] = $sanitized_gallery['slug'];
                $sanitized['galleries'][] = $sanitized_gallery;
            }
        } else {
            $sanitized['galleries'] = $this->default_settings['galleries'];
        }

        // Проверка наличия хотя бы одной галереи
        if (empty($sanitized['galleries'])) {
            $sanitized['galleries'] = $this->default_settings['galleries'];
            add_settings_error(
                $this->option_name,
                'no_galleries',
                __('Должна быть хотя бы одна галерея. Восстановлена галерея по умолчанию.', 'darktech-custom-gallery'),
                'warning'
            );
        }

        // Добавление ошибок валидации
        foreach ($errors as $error) {
            add_settings_error(
                $this->option_name,
                'validation_error',
                $error,
                'warning'
            );
        }

        // WordPress автоматически показывает сообщение об успешном сохранении
        // при использовании Settings API, поэтому не добавляем дополнительное

        return $sanitized;
    }

    /**
     * Отображение административных уведомлений
     */
    public function display_admin_notices()
    {
        settings_errors($this->option_name);
    }

    /**
     * Получение типов записей для конкретной галереи
     *
     * @param string $gallery_slug Slug галереи
     * @return array Массив типов записей
     */
    public function get_gallery_post_types($gallery_slug)
    {
        $galleries = $this->get_galleries();

        foreach ($galleries as $gallery) {
            if ($gallery['slug'] === $gallery_slug) {
                return isset($gallery['post_types']) ? $gallery['post_types'] : array();
            }
        }

        return array();
    }

    /**
     * Получение всех типов записей, используемых хотя бы в одной галерее
     *
     * @return array Массив уникальных типов записей
     */
    public function get_all_enabled_post_types()
    {
        $galleries = $this->get_galleries();
        $all_post_types = array();

        foreach ($galleries as $gallery) {
            if (isset($gallery['post_types']) && is_array($gallery['post_types'])) {
                $all_post_types = array_merge($all_post_types, $gallery['post_types']);
            }
        }

        return array_unique($all_post_types);
    }

    /**
     * Получение списка галерей
     *
     * @return array Массив галерей
     */
    public function get_galleries()
    {
        $settings = $this->get_settings();
        return isset($settings['galleries']) ? $settings['galleries'] : array();
    }

    /**
     * Получение всех настроек
     *
     * @return array Настройки плагина
     */
    public function get_settings()
    {
        $settings = get_option($this->option_name, $this->default_settings);
        return wp_parse_args($settings, $this->default_settings);
    }

    /**
     * Сохранение галерей
     *
     * @param array $galleries Массив галерей для сохранения
     * @return bool Результат сохранения
     */
    public function save_galleries($galleries)
    {
        $settings = $this->get_settings();
        $settings['galleries'] = $galleries;
        return update_option($this->option_name, $settings);
    }

    /**
     * Генерация slug из названия
     *
     * @param string $name Название галереи
     * @return string Сгенерированный slug
     */
    private function generate_slug($name)
    {
        // Транслитерация кириллицы
        $name = $this->transliterate($name);

        // Приведение к нижнему регистру и замена пробелов на дефисы
        $slug = strtolower($name);
        $slug = preg_replace('/[^a-z0-9]+/', '-', $slug);
        $slug = trim($slug, '-');

        return $slug;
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

    /**
     * Подключение скриптов и стилей для страницы настроек
     *
     * @param string $hook Текущая страница админки
     */
    public function enqueue_admin_scripts($hook)
    {
        // Подключаем скрипты только на странице настроек плагина
        if ($hook !== 'settings_page_darktech-gallery-settings') {
            return;
        }

        // Подключаем CSS стили
        wp_enqueue_style(
            'darktech-gallery-admin',
            DARKTECH_GALLERY_PLUGIN_URL . 'assets/css/admin.css',
            array(),
            DARKTECH_GALLERY_VERSION
        );

        // Подключаем jQuery (обычно уже подключен в WordPress)
        wp_enqueue_script('jquery');

        // Подключаем наш JavaScript файл
        wp_enqueue_script(
            'darktech-gallery-admin-settings',
            DARKTECH_GALLERY_PLUGIN_URL . 'assets/js/admin-settings.js',
            array('jquery'),
            DARKTECH_GALLERY_VERSION,
            true
        );
    }
}