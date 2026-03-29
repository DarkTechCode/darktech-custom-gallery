# DarkTech Custom Gallery для WordPress

WordPress плагин для управления галереями изображений с интеграцией Elementor.

**Версия:** 1.0.0  
**Автор:** Dark Wizard (https://darktech.ru)  
**Сайт:** https://solnysko.com

## Возможности

- Создание множественных галерей с уникальными названиями
- Управление изображениями через стандартную медиабиблиотеку WordPress
- Интеграция с Elementor через Dynamic Tags
- Шорткод для вывода галерей в любом месте
- Drag-and-drop сортировка изображений
- Поддержка любых типов постов

## Установка

1. Загрузите папку плагина в `/wp-content/plugins/`
2. Активируйте плагин в разделе "Плагины" WordPress
3. Перейдите в "Настройки → DarkTech Gallery" для конфигурации

## Использование

### 1. Настройка плагина

После активации откройте **Настройки → DarkTech Gallery**:

- **Типы постов:** Выберите типы постов (записи, страницы, custom post types), где будет доступен функционал галереи
- **Управление галереями:** Создайте галереи с уникальными названиями и slug

При активации автоматически создается галерея "Основная галерея" (slug: `main`).

### 2. Добавление изображений в пост

1. Откройте редактор поста/страницы
2. Найдите метабоксы галерей в правой колонке или под редактором
3. Нажмите "Добавить изображения"
4. Выберите изображения из медиабиблиотеки
5. Измените порядок перетаскиванием (drag-and-drop)
6. Сохраните пост

### 3. Вывод галереи через шорткод

Базовое использование:

```
[darktech_gallery]
```

С параметрами:

```
[darktech_gallery gallery="main" post_id="123" size="medium" columns="3"]
```

**Параметры:**

- `gallery` - slug галереи (по умолчанию: "main")
- `post_id` - ID поста (по умолчанию: текущий пост)
- `size` - размер изображений: thumbnail, medium, large, full (по умолчанию: "medium")
- `columns` - количество колонок: 1-6 (по умолчанию: 3)

### 4. Использование в Elementor

1. Откройте страницу в редакторе Elementor
2. Добавьте виджет Gallery, Carousel или Slider
3. В настройках источника изображений выберите "Dynamic Tags"
4. Найдите "DarkTech Gallery: [Название вашей галереи]"
5. Изображения из галереи текущего поста автоматически загрузятся

### 5. Программное использование

```php
// Получить экземпляр Gallery Manager
$gallery_manager = DarkTech_Custom_Gallery_Manager::get_instance($settings);

// Получить изображения галереи
$image_ids = $gallery_manager->get_gallery_images($post_id, 'main');

// Сохранить изображения
$gallery_manager->save_gallery_images($post_id, 'portfolio', [123, 456, 789]);

// Удалить изображения галереи
$gallery_manager->delete_gallery_images($post_id, 'main');
```

## Структура файлов

```
darktech-custom-gallery/
├── darktech-custom-gallery.php    # Главный файл плагина
├── includes/                      # PHP классы
│   ├── class-plugin.php          # Основной класс
│   ├── class-settings.php        # Управление настройками
│   ├── class-gallery-manager.php # Бизнес-логика галерей
│   ├── class-metabox.php         # Метабоксы в редакторе
│   ├── class-shortcode.php       # Обработка шорткода
│   └── class-elementor-integration.php # Интеграция с Elementor
├── assets/
│   ├── css/
│   │   ├── admin.css             # Стили админки
│   │   └── frontend.css          # Стили фронтенда
│   └── js/
│       ├── admin-gallery.js      # JS для метабоксов
│       └── admin-settings.js     # JS для настроек
└── docs/                         # Документация
```

## Безопасность

Плагин реализует следующие меры безопасности:

- Проверка прав доступа (`current_user_can`)
- Nonce-токены для всех форм
- Экранирование вывода (`esc_html`, `esc_attr`, `esc_url`)
- Санитизация входных данных (`sanitize_text_field`, `sanitize_key`)
- Валидация ID изображений (`absint`, `wp_attachment_is_image`)

## Хуки и фильтры

```php
// Фильтрация настроек
add_filter('darktech_gallery_settings', function($settings) {
    return $settings;
});

// Модификация изображений перед выводом
add_filter('darktech_gallery_images', function($images, $post_id, $gallery_slug) {
    return $images;
}, 10, 3);

// Изменение HTML шорткода
add_filter('darktech_gallery_shortcode_html', function($html, $images, $atts) {
    return $html;
}, 10, 3);
```

## Требования

- WordPress 5.0+
- PHP 7.2+
- Elementor 3.0+ (опционально, для Dynamic Tags)

## Поддержка

Для вопросов и поддержки: https://darktech.ru

---

## Для разработчиков

**Архитектура:** Объектно-ориентированный подход с паттерном Singleton  
**Стандарты:** WordPress Coding Standards, PSR-12  
**Безопасность:** Все данные экранируются и валидируются  
**Расширяемость:** Хуки и фильтры для кастомизации

Подробная техническая документация: `docs/gallery-manager-usage.md`
