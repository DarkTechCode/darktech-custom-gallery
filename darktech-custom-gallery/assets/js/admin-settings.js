(function ($) {
  "use strict";

  $(function () {
    const config = window.darktechGallerySettings || {};
    const messages = config.messages || {};
    const postTypes = Array.isArray(config.postTypes) ? config.postTypes : [];
    const defaultPostTypes = Array.isArray(config.defaultPostTypes)
      ? config.defaultPostTypes
      : [];

    let galleryCounter = $("#darktech-galleries-list .darktech-gallery-item").length;

    const transliterationMap = {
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

    function escapeHtml(value) {
      return String(value).replace(/[&<>"']/g, function (char) {
        const map = {
          "&": "&amp;",
          "<": "&lt;",
          ">": "&gt;",
          '"': "&quot;",
          "'": "&#039;",
        };

        return map[char];
      });
    }

    function generateSlug(name) {
      let slug = String(name).trim().toLowerCase();

      slug = slug
        .split("")
        .map(function (char) {
          return transliterationMap[char] || char;
        })
        .join("");

      slug = slug.replace(/[^a-z0-9]+/g, "-").replace(/^-+|-+$/g, "");

      return slug || "gallery";
    }

    function validateSlug(slug) {
      return /^[a-z0-9-]+$/.test(slug);
    }

    function isSlugUnique(slug, excludeIndex) {
      let isUnique = true;

      $(".darktech-gallery-item").each(function () {
        const $item = $(this);
        const itemIndex = Number($item.data("index"));
        const itemSlug = String($item.find(".darktech-gallery-slug").val()).trim();

        if (itemIndex !== excludeIndex && itemSlug === slug) {
          isUnique = false;
          return false;
        }

        return true;
      });

      return isUnique;
    }

    function renderPostTypes(index) {
      return postTypes
        .map(function (postType) {
          const checked = defaultPostTypes.includes(postType.value)
            ? ' checked="checked"'
            : "";

          return (
            '<label>' +
            '<input type="checkbox" name="darktech_gallery_settings[galleries][' +
            index +
            '][post_types][]" value="' +
            escapeHtml(postType.value) +
            '"' +
            checked +
            " /> " +
            escapeHtml(postType.label) +
            ' <span style="color: #646970;">(' +
            escapeHtml(postType.value) +
            ")</span></label>"
          );
        })
        .join("");
    }

    function renderGalleryItem(index, galleryId, name, slug) {
      return (
        '<div class="darktech-gallery-item" data-index="' +
        index +
        '">' +
        '<input type="hidden" name="darktech_gallery_settings[galleries][' +
        index +
        '][id]" value="' +
        escapeHtml(galleryId) +
        '" />' +
        '<div class="darktech-gallery-fields darktech-gallery-two-columns">' +
        '<div class="darktech-gallery-column-left">' +
        '<div class="darktech-gallery-field">' +
        "<label>Название:</label>" +
        '<input type="text" name="darktech_gallery_settings[galleries][' +
        index +
        '][name]" value="' +
        escapeHtml(name) +
        '" class="regular-text darktech-gallery-name" required />' +
        "</div>" +
        '<div class="darktech-gallery-field">' +
        "<label>Slug:</label>" +
        '<input type="text" name="darktech_gallery_settings[galleries][' +
        index +
        '][slug]" value="' +
        escapeHtml(slug) +
        '" class="regular-text darktech-gallery-slug" pattern="[a-z0-9-]+" required />' +
        '<p class="description">' +
        escapeHtml(messages.slugHelp || "Только строчные латинские буквы, цифры и дефисы") +
        "</p>" +
        "</div>" +
        "</div>" +
        '<div class="darktech-gallery-column-right">' +
        '<div class="darktech-gallery-field">' +
        "<label>Типы записей:</label>" +
        '<div class="darktech-post-types-list">' +
        renderPostTypes(index) +
        "</div>" +
        "</div>" +
        "</div>" +
        "</div>" +
        '<div class="darktech-gallery-actions">' +
        '<button type="button" class="button button-secondary darktech-delete-gallery" data-gallery-name="' +
        escapeHtml(name) +
        '">Удалить</button>' +
        "</div>" +
        "</div>"
      );
    }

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
        '<div class="notice darktech-notice ' +
          noticeClass +
          ' is-dismissible"><p>' +
          escapeHtml(message) +
          "</p></div>"
      );

      $(".wrap h1").after($notice);

      setTimeout(function () {
        $notice.fadeOut(300, function () {
          $(this).remove();
        });
      }, 5000);
    }

    function updateSlugState($input) {
      const slug = String($input.val()).trim();
      const $description = $input.next(".description");
      const index = Number($input.closest(".darktech-gallery-item").data("index"));

      if (slug !== "" && !validateSlug(slug)) {
        $input.addClass("error");
        $description.css("color", "red").text(messages.invalidSlug || "");
        return;
      }

      if (slug !== "" && !isSlugUnique(slug, index)) {
        $input.addClass("error");
        $description
          .css("color", "red")
          .text(messages.slugDuplicateHelp || "");
        return;
      }

      $input.removeClass("error");
      $description.css("color", "").text(messages.slugHelp || "");
    }

    $("#new-gallery-name").on("input", function () {
      const $slugInput = $("#new-gallery-slug");

      if (!$slugInput.data("manual-edit")) {
        $slugInput.val(generateSlug($(this).val()));
      }
    });

    $("#new-gallery-slug").on("input", function () {
      $(this).data("manual-edit", true);
    });

    $("#darktech-add-gallery-btn").on("click", function () {
      const $nameInput = $("#new-gallery-name");
      const $slugInput = $("#new-gallery-slug");
      const name = String($nameInput.val()).trim();
      let slug = String($slugInput.val()).trim();

      if (name === "") {
        alert(messages.nameRequired || "");
        $nameInput.trigger("focus");
        return;
      }

      if (slug === "") {
        slug = generateSlug(name);
      }

      if (!validateSlug(slug)) {
        alert(messages.invalidSlug || "");
        $slugInput.trigger("focus");
        return;
      }

      if (!isSlugUnique(slug, null)) {
        alert(messages.duplicateSlug || "");
        $slugInput.trigger("focus");
        return;
      }

      const index = galleryCounter;
      const galleryId = "gallery_" + Date.now();
      const markup = renderGalleryItem(index, galleryId, name, slug);

      $("#darktech-galleries-list").append(markup);

      $nameInput.val("");
      $slugInput.val("").data("manual-edit", false);
      galleryCounter += 1;

      showNotice(messages.galleryAdded || "", "info");
    });

    $(document).on("click", ".darktech-delete-gallery", function () {
      const $item = $(this).closest(".darktech-gallery-item");

      if ($("#darktech-galleries-list .darktech-gallery-item").length <= 1) {
        alert(messages.cannotDeleteLast || "");
        return;
      }

      if (!window.confirm(messages.deleteConfirm || "")) {
        return;
      }

      $item.fadeOut(300, function () {
        $(this).remove();
        showNotice(messages.galleryRemoved || "", "warning");
      });
    });

    $(document).on("input", ".darktech-gallery-slug", function () {
      updateSlugState($(this));
    });

    $(document).on("input", ".darktech-gallery-name", function () {
      const $item = $(this).closest(".darktech-gallery-item");
      const $slugInput = $item.find(".darktech-gallery-slug");

      if (String($slugInput.val()).trim() === "") {
        $slugInput.val(generateSlug($(this).val()));
      }
    });

    $("form").on("submit", function (event) {
      const usedSlugs = [];
      let hasErrors = false;

      $(".darktech-gallery-item").each(function () {
        const $item = $(this);
        const name = String($item.find(".darktech-gallery-name").val()).trim();
        const slug = String($item.find(".darktech-gallery-slug").val()).trim();

        if (name === "") {
          alert(messages.allNamesRequired || "");
          hasErrors = true;
          return false;
        }

        if (slug === "") {
          alert(messages.allSlugsRequired || "");
          hasErrors = true;
          return false;
        }

        if (!validateSlug(slug)) {
          alert(messages.invalidSlug || "");
          hasErrors = true;
          return false;
        }

        if (usedSlugs.includes(slug)) {
          alert(messages.duplicateSlug || "");
          hasErrors = true;
          return false;
        }

        usedSlugs.push(slug);
        return true;
      });

      if (hasErrors) {
        event.preventDefault();
      }
    });
  });
})(jQuery);
