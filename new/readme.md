# DarkTech Custom Gallery Refactor

В папке `new/darktech-custom-gallery` лежит рефакторенная копия плагина с новой структурой по SRP.

## Что исправлено

- Шорткод теперь корректно работает с `slug="..."` и сохраняет обратную совместимость с `gallery="..."`.
- Добавлен параметр `link="none"`, который уже был в документации, но не был реализован в коде.
- Исправлен разрыв в структуре настроек: legacy-данные с `enabled_post_types` автоматически нормализуются в `post_types` для каждой галереи.
- Новые галереи в админке теперь сразу получают типы записей по умолчанию, поэтому метабоксы не пропадают после сохранения.
- Интеграция с Elementor больше не использует `eval()`.
- Код разнесён по зонам ответственности: `Admin`, `Domain`, `Infrastructure`, `Frontend`, `Integration`, `Lifecycle`, `Support`.

## Основные допущения

- Сохранена совместимость по `option_name`: `darktech_gallery_settings`.
- Сохранена совместимость по meta-ключам: `darktech_gallery_{slug}`.
- Сохранён тег шорткода: `[darktech_gallery]`.
- Исходный плагин в `darktech-custom-gallery/` не менялся; все изменения внесены только в копию внутри `new/`.

## Структура

```text
new/
├── readme.md
└── darktech-custom-gallery/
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

## Шорткод

```text
[darktech_gallery slug="main"]
[darktech_gallery slug="main" columns="4"]
[darktech_gallery slug="main" size="large" link="none"]
[darktech_gallery slug="main" post_id="123"]
```

Подробности по использованию и внутренней архитектуре находятся в `new/darktech-custom-gallery/docs/`.
