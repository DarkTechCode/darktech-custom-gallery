# Gallery Manager Usage

## Overview

The `DarkTech_Custom_Gallery_Manager` class provides business logic for working with galleries in the DarkTech Custom Gallery plugin.

## Getting Instance

```php
// Get Settings instance first
$settings = new DarkTech_Custom_Gallery_Settings();

// Get Gallery Manager instance (Singleton)
$gallery_manager = DarkTech_Custom_Gallery_Manager::get_instance($settings);
```

## Available Methods

### Get All Galleries

```php
$galleries = $gallery_manager->get_all_galleries();
// Returns: Array of all galleries from settings
```

### Get Gallery by Slug

```php
$gallery = $gallery_manager->get_gallery_by_slug('main');
// Returns: Array with gallery data or null if not found
// Example: ['id' => 'gallery_1', 'name' => 'Основная галерея', 'slug' => 'main']
```

### Validate Gallery Slug

```php
// Check if slug is unique
$is_unique = $gallery_manager->validate_gallery_slug('portfolio');
// Returns: true if unique, false if already used

// Check uniqueness excluding specific gallery
$is_unique = $gallery_manager->validate_gallery_slug('portfolio', 'gallery_2');
// Returns: true if unique (excluding gallery with id 'gallery_2')
```

### Generate Slug from Name

```php
$slug = $gallery_manager->generate_slug('Портфолио Работ');
// Returns: 'portfolio-rabot'

$slug = $gallery_manager->generate_slug('My Gallery');
// Returns: 'my-gallery'
```

### Get Gallery Images

```php
$post_id = 123;
$gallery_slug = 'main';

$image_ids = $gallery_manager->get_gallery_images($post_id, $gallery_slug);
// Returns: Array of image IDs [123, 456, 789]
// Returns: Empty array if no images or gallery doesn't exist
```

### Save Gallery Images

```php
$post_id = 123;
$gallery_slug = 'main';
$image_ids = [123, 456, 789];

$result = $gallery_manager->save_gallery_images($post_id, $gallery_slug, $image_ids);
// Returns: true on success, false on failure
// Note: Empty array will delete the meta
```

### Delete Gallery Images

```php
$post_id = 123;
$gallery_slug = 'main';

$result = $gallery_manager->delete_gallery_images($post_id, $gallery_slug);
// Returns: true on success, false on failure
```

## Data Storage

Gallery images are stored in WordPress post meta with the following format:

- **Meta Key**: `darktech_gallery_{slug}` (e.g., `darktech_gallery_main`)
- **Meta Value**: Array of image IDs (e.g., `[123, 456, 789]`)

## Requirements Covered

This implementation covers the following requirements:

- **Requirement 2.3**: Automatic slug generation from gallery name
- **Requirement 2.7**: Validation of unique slugs for each gallery
- **Requirement 3.7**: Saving gallery images list and order in post metadata using slug as key

## Security Features

- All input is validated and sanitized
- Post IDs are validated using `absint()`
- Slugs are sanitized using `sanitize_key()`
- Image IDs are validated to ensure they are valid attachments
- Gallery existence is checked before operations
