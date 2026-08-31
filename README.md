# DarkTech Custom Gallery

Плагин для WordPress: управление галереями изображений с поддержкой Elementor (Dynamic Tags) и шорткода.

## Возможности

- несколько галерей с независимыми slug
- выбор типов записей отдельно для каждой галереи
- управление изображениями через стандартную медиабиблиотеку WordPress
- вывод галереи через шорткод
- интеграция с Elementor через Dynamic Tags
- drag-and-drop сортировка изображений

## Быстрый старт

1. Активируйте плагин.
2. Перейдите в `Настройки -> DarkTech Gallery`.
3. Создайте галерии и отметьте нужные типы записей.
4. Откройте запись, страницу или CPT, где разрешён метабокс галереи.
5. Добавьте изображения и сохраните запись.

## Шорткод

Базовый вариант:

```text
[darktech_gallery slug="main"]
```

С параметрами:

```text
[darktech_gallery slug="main" post_id="123" size="medium" columns="3" link="file"]
```

Параметры:

- `slug` - slug галереи
- `post_id` - ID записи; если не указан, берётся текущий объект запроса
- `size` - размер изображения WordPress
- `columns` - количество колонок от `1` до `6`
- `link` - `file` или `none`

Для обратной совместимости поддерживается и старый атрибут:

```text
[darktech_gallery gallery="main"]
```

## Elementor

1. Создайте галерею в настройках плагина.
2. Добавьте изображения в запись через метабокс.
3. В Elementor откройте Gallery widget.
4. Выберите Dynamic Tags -> `Галерея DarkTech` и укажите галерею в выпадающем списке.

Галереи внутри аккордеонов и вкладок Elementor поддерживаются: плагин подключает скрипт
`elementor-compat.js`, который пересчитывает раскладку виджета при раскрытии контейнера.

## Совместимость данных

Плагин сохраняет прежние ключи данных:

- option: `darktech_gallery_settings`
- post meta: `darktech_gallery_{slug}`

Если в старой версии использовалась структура с `enabled_post_types`, она будет автоматически нормализована в новую схему `post_types`.

## Структура репозитория

```text
.
├── README.md
└── darktech-custom-gallery/          # папка плагина (копируется в wp-content/plugins/)
    ├── darktech-custom-gallery.php
    ├── src/
    │   ├── Admin/
    │   ├── Domain/
    │   ├── Frontend/
    │   ├── Infrastructure/
    │   ├── Integration/
    │   ├── Lifecycle/
    │   └── Support/
    ├── assets/
    ├── docs/
    └── tests/
```
