# Gallery Service Usage

В рефакторенной версии бизнес-логика галерей сосредоточена в сервисе `DarkTech\CustomGallery\Domain\Gallery\GalleryService`.

## Зона ответственности сервиса

- получить список галерей из настроек
- найти галерею по slug
- получить изображения конкретной галереи для записи
- сохранить или удалить изображения галереи
- вернуть список всех типов записей, задействованных хотя бы в одной галерее
- сгенерировать slug из имени галереи

## Совместимость

Сервис работает с теми же данными, что и старая версия:

- option: `darktech_gallery_settings`
- meta key: `darktech_gallery_{slug}`

## Важные методы

```php
$galleryService->getAllGalleries();
$galleryService->getGalleryBySlug('main');
$galleryService->getGalleryPostTypes('main');
$galleryService->getAllEnabledPostTypes();
$galleryService->getGalleryImages(123, 'main');
$galleryService->saveGalleryImages(123, 'main', [10, 20, 30]);
$galleryService->deleteGalleryImages(123, 'main');
$galleryService->generateSlug('Портфолио');
```

## Поведение при чтении настроек

Если в старых настройках у галерей нет поля `post_types`, сервис получает уже нормализованные данные через `SettingsRepository`.

Это нужно для обратной совместимости со структурой, где использовался общий ключ `enabled_post_types`.
