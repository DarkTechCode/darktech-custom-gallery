(function ($) {
  "use strict";

  $(document).ready(function () {
    // Счетчик для новых галерей
    let galleryCounter = $(
      "#darktech-galleries-list .darktech-gallery-item"
    ).length;

    /**
     * Генерация slug из названия
     */
    function generateSlug(name) {
      // Транслитерация кириллицы
      const translitMap = {
        а: "a",
        б: "b",
        в: "v",
        г: "g",
        д: "d",
        е: "e",
        ё: "yo",
        ж: "zh",
        з: "z",
        и: "i",
        й: "y",
        к: "k",
        л: "l",
        м: "m",
        н: "n",
        о: "o",
        п: "p",
        р: "r",
        с: "s",
        т: "t",
        у: "u",
        ф: "f",
        х: "h",
        ц: "ts",
        ч: "ch",
        ш: "sh",
        щ: "sch",
        ъ: "",
        ы: "y",
        ь: "",
        э: "e",
        ю: "yu",
        я: "ya",
      };

      let slug = name.toLowerCase();

      // Транслитерация
      slug = slug
        .split("")
        .map((char) => translitMap[char] || char)
        .join("");

      // Замена всех не-буквенно-цифровых символов на дефисы
      slug = slug.replace(/[^a-z0-9]+/g, "-");

      // Удаление дефисов в начале и конце
      slug = slug.replace(/^-+|-+$/g, "");

      return slug;
    }

    /**
     * Валидация slug
     */
    function validateSlug(slug) {
      return /^[a-z0-9-]+$/.test(slug);
    }

    /**
     * Проверка уникальности slug
     */
    function isSlugUnique(slug, excludeIndex) {
      let isUnique = true;

      $(".darktech-gallery-slug").each(function (index) {
        const $item = $(this).closest(".darktech-gallery-item");
        const itemIndex = $item.data("index");

        if (itemIndex !== excludeIndex && $(this).val() === slug) {
          isUnique = false;
          return false;
        }
      });

      return isUnique;
    }

    /**
     * Автоматическая генерация slug при вводе названия (для новой галереи)
     */
    $("#new-gallery-name").on("input", function () {
      const name = $(this).val();
      const $slugInput = $("#new-gallery-slug");

      // Генерируем slug только если поле slug пустое или было автоматически заполнено
      if (!$slugInput.data("manual-edit")) {
        const slug = generateSlug(name);
        $slugInput.val(slug);
      }
    });

    /**
     * Отслеживание ручного редактирования slug
     */
    $("#new-gallery-slug").on("input", function () {
      $(this).data("manual-edit", true);
    });

    /**
     * Добавление новой галереи
     */
    $("#darktech-add-gallery-btn").on("click", function () {
      const $nameInput = $("#new-gallery-name");
      const $slugInput = $("#new-gallery-slug");
      const name = $nameInput.val().trim();
      let slug = $slugInput.val().trim();

      // Валидация названия
      if (!name) {
        alert("Пожалуйста, введите название галереи.");
        $nameInput.focus();
        return;
      }

      // Генерация slug если не указан
      if (!slug) {
        slug = generateSlug(name);
      }

      // Валидация slug
      if (!validateSlug(slug)) {
        alert(
          "Slug может содержать только строчные латинские буквы, цифры и дефисы."
        );
        $slugInput.focus();
        return;
      }

      // Проверка уникальности slug
      if (!isSlugUnique(slug)) {
        alert(
          "Галерея с таким slug уже существует. Пожалуйста, используйте другой slug."
        );
        $slugInput.focus();
        return;
      }

      // Создание ID для новой галереи
      const galleryId = "gallery_" + Date.now();
      const index = galleryCounter;

      // Создание HTML для новой галереи
      const galleryHtml = `
                <div class="darktech-gallery-item" data-index="${index}">
                    <input 
                        type="hidden" 
                        name="darktech_gallery_settings[galleries][${index}][id]" 
                        value="${galleryId}"
                    />
                    
                    <div class="darktech-gallery-fields">
                        <div class="darktech-gallery-field">
                            <label>
                                Название:
                                <input 
                                    type="text" 
                                    name="darktech_gallery_settings[galleries][${index}][name]" 
                                    value="${name}"
                                    class="regular-text darktech-gallery-name"
                                    required
                                />
                            </label>
                        </div>
                        
                        <div class="darktech-gallery-field">
                            <label>
                                Slug:
                                <input 
                                    type="text" 
                                    name="darktech_gallery_settings[galleries][${index}][slug]" 
                                    value="${slug}"
                                    class="regular-text darktech-gallery-slug"
                                    pattern="[a-z0-9-]+"
                                    required
                                />
                            </label>
                            <p class="description">Только строчные латинские буквы, цифры и дефисы</p>
                        </div>
                        
                        <div class="darktech-gallery-actions">
                            <button 
                                type="button" 
                                class="button button-secondary darktech-delete-gallery"
                                data-gallery-name="${name}"
                            >
                                Удалить
                            </button>
                        </div>
                    </div>
                </div>
            `;

      // Добавление галереи в список
      $("#darktech-galleries-list").append(galleryHtml);

      // Очистка полей ввода
      $nameInput.val("");
      $slugInput.val("").data("manual-edit", false);

      // Увеличение счетчика
      galleryCounter++;

      // Показываем уведомление
      showNotice("Галерея добавлена. Не забудьте сохранить настройки.", "info");
    });

    /**
     * Удаление галереи
     */
    $(document).on("click", ".darktech-delete-gallery", function () {
      const galleryName = $(this).data("gallery-name");
      const $galleryItem = $(this).closest(".darktech-gallery-item");

      // Проверка количества галерей
      if ($("#darktech-galleries-list .darktech-gallery-item").length <= 1) {
        alert(
          "Нельзя удалить последнюю галерею. Должна остаться хотя бы одна."
        );
        return;
      }

      // Подтверждение удаления
      if (
        confirm(
          `Вы уверены, что хотите удалить галерею "${galleryName}"?\n\nВнимание: все изображения, связанные с этой галереей в постах, будут потеряны.`
        )
      ) {
        $galleryItem.fadeOut(300, function () {
          $(this).remove();
          showNotice(
            "Галерея удалена. Не забудьте сохранить настройки.",
            "warning"
          );
        });
      }
    });

    /**
     * Валидация slug при изменении
     */
    $(document).on("input", ".darktech-gallery-slug", function () {
      const $input = $(this);
      const slug = $input.val();
      const $item = $input.closest(".darktech-gallery-item");
      const index = $item.data("index");

      if (slug && !validateSlug(slug)) {
        $input.addClass("error");
        $input.next(".description").css("color", "red");
      } else if (slug && !isSlugUnique(slug, index)) {
        $input.addClass("error");
        $input
          .next(".description")
          .text("Этот slug уже используется")
          .css("color", "red");
      } else {
        $input.removeClass("error");
        $input
          .next(".description")
          .text("Только строчные латинские буквы, цифры и дефисы")
          .css("color", "");
      }
    });

    /**
     * Автогенерация slug при изменении названия существующей галереи
     */
    $(document).on("input", ".darktech-gallery-name", function () {
      const $nameInput = $(this);
      const $item = $nameInput.closest(".darktech-gallery-item");
      const $slugInput = $item.find(".darktech-gallery-slug");

      // Генерируем slug только если он пустой
      if (!$slugInput.val()) {
        const slug = generateSlug($nameInput.val());
        $slugInput.val(slug);
      }
    });

    /**
     * Показ уведомления
     */
    function showNotice(message, type) {
      const noticeClass =
        type === "error"
          ? "notice-error"
          : type === "warning"
          ? "notice-warning"
          : type === "success"
          ? "notice-success"
          : "notice-info";

      const $notice = $(
        '<div class="notice ' +
          noticeClass +
          ' is-dismissible"><p>' +
          message +
          "</p></div>"
      );

      $(".wrap h1").after($notice);

      // Автоматическое скрытие через 5 секунд
      setTimeout(function () {
        $notice.fadeOut(300, function () {
          $(this).remove();
        });
      }, 5000);
    }

    /**
     * Валидация формы перед отправкой
     */
    $("form").on("submit", function (e) {
      let hasErrors = false;
      const slugs = [];

      // Проверка всех галерей
      $(".darktech-gallery-item").each(function () {
        const $item = $(this);
        const name = $item.find(".darktech-gallery-name").val().trim();
        const slug = $item.find(".darktech-gallery-slug").val().trim();

        if (!name) {
          alert("Все галереи должны иметь название.");
          hasErrors = true;
          return false;
        }

        if (!slug) {
          alert("Все галереи должны иметь slug.");
          hasErrors = true;
          return false;
        }

        if (!validateSlug(slug)) {
          alert('Slug "' + slug + '" содержит недопустимые символы.');
          hasErrors = true;
          return false;
        }

        if (slugs.includes(slug)) {
          alert(
            'Slug "' +
              slug +
              '" используется несколько раз. Каждый slug должен быть уникальным.'
          );
          hasErrors = true;
          return false;
        }

        slugs.push(slug);
      });

      if (hasErrors) {
        e.preventDefault();
        return false;
      }
    });
  });
})(jQuery);
