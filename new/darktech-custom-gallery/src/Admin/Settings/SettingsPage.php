<?php

declare(strict_types=1);

namespace DarkTech\CustomGallery\Admin\Settings;

use DarkTech\CustomGallery\Infrastructure\Options\SettingsRepository;
final class SettingsPage
{
    public const PAGE_SLUG = 'darktech-gallery-settings';
    private const SETTINGS_GROUP = 'darktech_gallery_settings_group';

    public function __construct(
        private SettingsRepository $settingsRepository,
        private SettingsSanitizer $settingsSanitizer,
        private PostTypeProvider $postTypeProvider
    ) {
        add_action('admin_menu', array($this, 'registerMenu'));
        add_action('admin_init', array($this, 'registerSettings'));
        add_action('admin_notices', array($this, 'displayAdminNotices'));
    }

    public function registerMenu(): void
    {
        add_options_page(
            __('DarkTech Gallery Settings', 'darktech-custom-gallery'),
            __('DarkTech Gallery', 'darktech-custom-gallery'),
            'manage_options',
            self::PAGE_SLUG,
            array($this, 'renderPage')
        );
    }

    public function registerSettings(): void
    {
        register_setting(
            self::SETTINGS_GROUP,
            $this->settingsRepository->getOptionName(),
            array($this->settingsSanitizer, 'sanitize')
        );
    }

    public function displayAdminNotices(): void
    {
        settings_errors($this->settingsRepository->getOptionName());
    }

    public function renderPage(): void
    {
        if (! current_user_can('manage_options')) {
            wp_die(__('У вас недостаточно прав для доступа к этой странице.', 'darktech-custom-gallery'));
        }

        $settings = $this->settingsRepository->getSettings();
        $galleries = $settings['galleries'] ?? array();
        $postTypes = $this->postTypeProvider->getPublicPostTypes();
        ?>
        <div class="wrap darktech-gallery-settings">
            <h1><?php echo esc_html__('DarkTech Gallery Settings', 'darktech-custom-gallery'); ?></h1>

            <form method="post" action="options.php">
                <?php settings_fields(self::SETTINGS_GROUP); ?>

                <h2><?php echo esc_html__('Управление галереями', 'darktech-custom-gallery'); ?></h2>
                <p><?php echo esc_html__('Создайте одну или несколько галерей и укажите, в каких типах записей показывать метабоксы.', 'darktech-custom-gallery'); ?></p>

                <div id="darktech-galleries-list">
                    <?php foreach ($galleries as $index => $gallery) : ?>
                        <?php $this->renderGalleryItem($gallery, (int) $index, $postTypes); ?>
                    <?php endforeach; ?>
                </div>

                <div class="darktech-add-gallery-section">
                    <h3><?php echo esc_html__('Добавить новую галерею', 'darktech-custom-gallery'); ?></h3>
                    <div class="darktech-gallery-fields darktech-gallery-two-columns">
                        <div class="darktech-gallery-column-left">
                            <div class="darktech-gallery-field">
                                <label for="new-gallery-name"><?php echo esc_html__('Название:', 'darktech-custom-gallery'); ?></label>
                                <input type="text" id="new-gallery-name" class="regular-text" />
                            </div>
                            <div class="darktech-gallery-field">
                                <label for="new-gallery-slug"><?php echo esc_html__('Slug:', 'darktech-custom-gallery'); ?></label>
                                <input type="text" id="new-gallery-slug" class="regular-text" pattern="[a-z0-9-]+" />
                                <p class="description"><?php echo esc_html__('Оставьте пустым для автоматической генерации', 'darktech-custom-gallery'); ?></p>
                            </div>
                        </div>

                        <div class="darktech-gallery-column-right">
                            <div class="darktech-gallery-field">
                                <p class="description"><?php echo esc_html__('Новая галерея получит типы записей по умолчанию: post и page. После добавления их можно изменить.', 'darktech-custom-gallery'); ?></p>
                            </div>
                            <div class="darktech-gallery-actions">
                                <button type="button" id="darktech-add-gallery-btn" class="button button-primary">
                                    <?php echo esc_html__('Добавить галерею', 'darktech-custom-gallery'); ?>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <?php submit_button(__('Сохранить настройки', 'darktech-custom-gallery')); ?>
            </form>

            <?php $this->renderShortcodeGuide($galleries); ?>
        </div>
        <?php
    }

    /**
     * @param array{id: string, name: string, slug: string, post_types: list<string>} $gallery
     * @param array<string, \WP_Post_Type> $postTypes
     */
    private function renderGalleryItem(array $gallery, int $index, array $postTypes): void
    {
        $fieldName = $this->settingsRepository->getOptionName() . '[galleries][' . $index . ']';
        ?>
        <div class="darktech-gallery-item" data-index="<?php echo esc_attr((string) $index); ?>">
            <input type="hidden" name="<?php echo esc_attr($fieldName); ?>[id]" value="<?php echo esc_attr($gallery['id']); ?>" />

            <div class="darktech-gallery-fields darktech-gallery-two-columns">
                <div class="darktech-gallery-column-left">
                    <div class="darktech-gallery-field">
                        <label><?php echo esc_html__('Название:', 'darktech-custom-gallery'); ?></label>
                        <input type="text" name="<?php echo esc_attr($fieldName); ?>[name]" value="<?php echo esc_attr($gallery['name']); ?>" class="regular-text darktech-gallery-name" required />
                    </div>

                    <div class="darktech-gallery-field">
                        <label><?php echo esc_html__('Slug:', 'darktech-custom-gallery'); ?></label>
                        <input type="text" name="<?php echo esc_attr($fieldName); ?>[slug]" value="<?php echo esc_attr($gallery['slug']); ?>" class="regular-text darktech-gallery-slug" pattern="[a-z0-9-]+" required />
                        <p class="description"><?php echo esc_html__('Только строчные латинские буквы, цифры и дефисы', 'darktech-custom-gallery'); ?></p>
                    </div>
                </div>

                <div class="darktech-gallery-column-right">
                    <div class="darktech-gallery-field">
                        <label><?php echo esc_html__('Типы записей:', 'darktech-custom-gallery'); ?></label>
                        <div class="darktech-post-types-list">
                            <?php foreach ($postTypes as $postTypeSlug => $postTypeObject) : ?>
                                <label>
                                    <input
                                        type="checkbox"
                                        name="<?php echo esc_attr($fieldName); ?>[post_types][]"
                                        value="<?php echo esc_attr($postTypeSlug); ?>"
                                        <?php checked(in_array($postTypeSlug, $gallery['post_types'], true)); ?>
                                    />
                                    <?php echo esc_html($postTypeObject->labels->name); ?>
                                    <span style="color: #646970;">(<?php echo esc_html($postTypeSlug); ?>)</span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>

            <div class="darktech-gallery-actions">
                <button type="button" class="button button-secondary darktech-delete-gallery" data-gallery-name="<?php echo esc_attr($gallery['name']); ?>">
                    <?php echo esc_html__('Удалить', 'darktech-custom-gallery'); ?>
                </button>
            </div>
        </div>
        <?php
    }

    /**
     * @param list<array{id: string, name: string, slug: string, post_types: list<string>}> $galleries
     */
    private function renderShortcodeGuide(array $galleries): void
    {
        ?>
        <div class="darktech-shortcode-info">
            <h2><?php echo esc_html__('Использование шорткода', 'darktech-custom-gallery'); ?></h2>

            <div class="darktech-info-box">
                <h3><?php echo esc_html__('Базовое использование', 'darktech-custom-gallery'); ?></h3>
                <code class="darktech-code-block">[darktech_gallery slug="main"]</code>
                <p><?php echo esc_html__('Для обратной совместимости по-прежнему поддерживается старый атрибут gallery, но основным является slug.', 'darktech-custom-gallery'); ?></p>

                <h3><?php echo esc_html__('Параметры', 'darktech-custom-gallery'); ?></h3>
                <table class="darktech-params-table">
                    <thead>
                        <tr>
                            <th><?php echo esc_html__('Параметр', 'darktech-custom-gallery'); ?></th>
                            <th><?php echo esc_html__('Описание', 'darktech-custom-gallery'); ?></th>
                            <th><?php echo esc_html__('По умолчанию', 'darktech-custom-gallery'); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr><td data-label="Параметр"><code>slug</code></td><td data-label="Описание"><?php echo esc_html__('Slug галереи', 'darktech-custom-gallery'); ?></td><td data-label="По умолчанию">main</td></tr>
                        <tr><td data-label="Параметр"><code>post_id</code></td><td data-label="Описание"><?php echo esc_html__('ID записи. Если не указан, используется текущая запись или текущий объект запроса.', 'darktech-custom-gallery'); ?></td><td data-label="По умолчанию"><?php echo esc_html__('Текущая запись', 'darktech-custom-gallery'); ?></td></tr>
                        <tr><td data-label="Параметр"><code>size</code></td><td data-label="Описание"><?php echo esc_html__('Размер изображения WordPress', 'darktech-custom-gallery'); ?></td><td data-label="По умолчанию">medium</td></tr>
                        <tr><td data-label="Параметр"><code>columns</code></td><td data-label="Описание"><?php echo esc_html__('Количество колонок от 1 до 6', 'darktech-custom-gallery'); ?></td><td data-label="По умолчанию">3</td></tr>
                        <tr><td data-label="Параметр"><code>link</code></td><td data-label="Описание"><?php echo esc_html__('file для ссылки на full-size изображение, none для вывода без ссылки', 'darktech-custom-gallery'); ?></td><td data-label="По умолчанию">file</td></tr>
                    </tbody>
                </table>

                <h3><?php echo esc_html__('Примеры', 'darktech-custom-gallery'); ?></h3>
                <code class="darktech-code-block">[darktech_gallery slug="main" columns="4"]</code>
                <code class="darktech-code-block">[darktech_gallery slug="main" size="large" link="none"]</code>
                <code class="darktech-code-block">[darktech_gallery slug="main" post_id="123"]</code>

                <h3><?php echo esc_html__('Доступные галереи', 'darktech-custom-gallery'); ?></h3>
                <div class="darktech-available-galleries">
                    <?php if ($galleries === array()) : ?>
                        <p class="description"><?php echo esc_html__('Нет доступных галерей', 'darktech-custom-gallery'); ?></p>
                    <?php else : ?>
                        <ul>
                            <?php foreach ($galleries as $gallery) : ?>
                                <li>
                                    <strong><?php echo esc_html($gallery['name']); ?></strong>
                                    <code>slug="<?php echo esc_attr($gallery['slug']); ?>"</code>
                                    <span class="description">
                                        <?php echo esc_html($gallery['post_types'] === array() ? 'без назначенных типов записей' : implode(', ', $gallery['post_types'])); ?>
                                    </span>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <?php
    }
}
