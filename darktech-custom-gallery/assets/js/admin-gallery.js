/**
 * JavaScript для управления галереями в метабоксах
 *
 * @package DarkTech_Custom_Gallery
 */

(function ($) {
  "use strict";

  /**
   * Инициализация функционала галереи
   */
  $(document).ready(function () {
    // Инициализация для каждого метабокса галереи
    $(".darktech-gallery-metabox").each(function () {
      initGalleryMetabox($(this));
    });
  });

  /**
   * Инициализация метабокса галереи
   *
   * @param {jQuery} $metabox Элемент метабокса
   */
  function initGalleryMetabox($metabox) {
    var gallerySlug = $metabox.data("gallery-slug");
    var $addButton = $metabox.find(".darktech-add-images-btn");
    var $preview = $metabox.find(".darktech-gallery-preview");
    var $input = $metabox.find(".darktech-gallery-images-input");
    var mediaFrame;

    // Обработчик кнопки "Добавить изображения"
    $addButton.on("click", function (e) {
      e.preventDefault();

      // Если Media Frame уже создан, открываем его
      if (mediaFrame) {
        mediaFrame.open();
        return;
      }

      // Создаем новый Media Frame
      mediaFrame = wp.media({
        title: darktechGallery.mediaTitle,
        button: {
          text: darktechGallery.mediaButton,
        },
        multiple: true,
        library: {
          type: "image",
        },
      });

      // Обработчик выбора изображений
      mediaFrame.on("select", function () {
        var selection = mediaFrame.state().get("selection");
        var imageIds = getImageIds($input);

        selection.each(function (attachment) {
          attachment = attachment.toJSON();

          // Добавляем ID изображения, если его еще нет
          if (imageIds.indexOf(attachment.id) === -1) {
            imageIds.push(attachment.id);
            addImageToPreview($preview, attachment);
          }
        });

        // Обновляем скрытое поле
        updateImageIds($input, imageIds);
      });

      // Открываем Media Frame
      mediaFrame.open();
    });

    // Обработчик удаления изображения
    $preview.on("click", ".darktech-remove-image-btn", function (e) {
      e.preventDefault();

      var $item = $(this).closest(".darktech-gallery-image-item");
      var imageId = parseInt($item.data("image-id"), 10);
      var imageIds = getImageIds($input);

      // Удаляем ID из массива
      var index = imageIds.indexOf(imageId);
      if (index > -1) {
        imageIds.splice(index, 1);
      }

      // Удаляем элемент из превью
      $item.fadeOut(300, function () {
        $(this).remove();
      });

      // Обновляем скрытое поле
      updateImageIds($input, imageIds);
    });

    // Инициализация drag-and-drop сортировки
    initSortable($preview, $input);
  }

  /**
   * Инициализация drag-and-drop сортировки
   *
   * @param {jQuery} $preview Контейнер превью
   * @param {jQuery} $input   Скрытое поле с ID изображений
   */
  function initSortable($preview, $input) {
    $preview.sortable({
      items: ".darktech-gallery-image-item",
      cursor: "move",
      placeholder: "darktech-gallery-image-placeholder",
      tolerance: "pointer",
      update: function () {
        // Обновляем порядок ID изображений после сортировки
        var imageIds = [];
        $preview.find(".darktech-gallery-image-item").each(function () {
          var imageId = parseInt($(this).data("image-id"), 10);
          if (imageId) {
            imageIds.push(imageId);
          }
        });

        updateImageIds($input, imageIds);
      },
    });
  }

  /**
   * Добавление изображения в превью
   *
   * @param {jQuery} $preview    Контейнер превью
   * @param {Object} attachment  Объект изображения из Media Library
   */
  function addImageToPreview($preview, attachment) {
    var thumbnailUrl =
      attachment.sizes && attachment.sizes.thumbnail
        ? attachment.sizes.thumbnail.url
        : attachment.url;

    var $item = $("<div>", {
      class: "darktech-gallery-image-item",
      "data-image-id": attachment.id,
    });

    var $img = $("<img>", {
      src: thumbnailUrl,
      alt: attachment.alt || "",
    });

    var $removeBtn = $("<button>", {
      type: "button",
      class: "darktech-remove-image-btn",
      title: darktechGallery.removeConfirm,
      html: '<span class="dashicons dashicons-no-alt"></span>',
    });

    $item.append($img).append($removeBtn);
    $preview.append($item);
  }

  /**
   * Получение массива ID изображений из скрытого поля
   *
   * @param {jQuery} $input Скрытое поле
   * @return {Array} Массив ID изображений
   */
  function getImageIds($input) {
    var value = $input.val();
    if (!value) {
      return [];
    }

    try {
      var ids = JSON.parse(value);
      return Array.isArray(ids) ? ids : [];
    } catch (e) {
      return [];
    }
  }

  /**
   * Обновление скрытого поля с ID изображений
   *
   * @param {jQuery} $input   Скрытое поле
   * @param {Array}  imageIds Массив ID изображений
   */
  function updateImageIds($input, imageIds) {
    $input.val(JSON.stringify(imageIds));
  }
})(jQuery);
