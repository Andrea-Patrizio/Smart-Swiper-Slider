(function ($) {
  "use strict";

  $(document).ready(function () {
    let selectedImages = [];

    // Load existing images
    const imageInput = $("#gallery-images-input");
    if (imageInput.length && imageInput.val()) {
      selectedImages = imageInput
        .val()
        .split(",")
        .map((id) => parseInt(id));
    }

    // Add images button
    $(document).on("click", "#add-gallery-images", function (e) {
      e.preventDefault();

      const mediaFrame = wp.media({
        title: swiperGalleryL10n.selectImages,
        button: {
          text: swiperGalleryL10n.addImages,
        },
        multiple: true,
        library: {
          type: "image",
        },
      });

      mediaFrame.on("select", function () {
        const attachments = mediaFrame.state().get("selection").toJSON();

        attachments.forEach(function (attachment) {
          if (selectedImages.indexOf(attachment.id) === -1) {
            selectedImages.push(attachment.id);
            addImageToGallery(attachment);
          }
        });

        updateImageInput();
      });

      mediaFrame.open();
    });

    // Remove image button
    $(document).on("click", ".remove-image", function (e) {
      e.preventDefault();
      const index = parseInt($(this).data("index"));
      const imageId = parseInt($(this).closest(".gallery-item").data("image-id"));

      $(this)
        .closest(".gallery-item")
        .fadeOut(200, function () {
          $(this).remove();
          selectedImages = selectedImages.filter((id) => id !== imageId);
          updateImageInput();
        });
    });

    function addImageToGallery(attachment) {
      const imageUrl = attachment.url;
      const imageAlt = attachment.alt || attachment.title || "";
      const imageId = attachment.id;

      const html = `
				<div class="gallery-item" data-image-id="${imageId}">
					<img src="${imageUrl}" alt="${imageAlt}" />
					<button type="button" class="remove-image">×</button>
				</div>
			`;

      $("#gallery-items").append(html);
    }

    function updateImageInput() {
      $("#gallery-images-input").val(selectedImages.join(","));
    }

    // Handle checkbox values for settings
    $(document).on("change", 'input[type="checkbox"][name*="gallery_settings"]', function () {
      const name = $(this).attr("name");
      if (this.checked) {
        $(this).val("1");
      } else {
        $(this).val("0");
      }
    });

    // Handle preset mode selector for gallery settings
    $(document).on("change", ".swiper-preset-selector", function () {
      const selectedValue = $(this).val();
      if (selectedValue === "use_custom") {
        $(".settings-field").show();
      } else {
        $(".settings-field").hide();
      }
    });

    // Handle caption toggle and preset mode visibility
    function updateCaptionFieldsVisibility() {
      const presetMode = $(".swiper-preset-selector").val();
      const isCaptionChecked = $(".caption-toggle").is(":checked");

      // Show/hide caption field based on preset mode
      if (presetMode === "use_custom") {
        $(".caption-field").show();
      } else {
        $(".caption-field").hide();
        $(".caption-settings").hide();
        return; // Don't show caption-settings if not in use_custom mode
      }

      // Show/hide caption position based on caption toggle
      if (isCaptionChecked) {
        $(".caption-settings").show();
      } else {
        $(".caption-settings").hide();
      }
    }

    $(document).on("change", ".caption-toggle", function () {
      updateCaptionFieldsVisibility();
    });

    $(document).on("change", ".swiper-preset-selector", function () {
      updateCaptionFieldsVisibility();
    });

    // Initialize caption visibility on page load
    updateCaptionFieldsVisibility();

    // Handle breakpoints preset selector
    $(document).on("change", ".swiper-breakpoints-preset-selector", function () {
      const selectedValue = $(this).val();
      if (selectedValue === "use_custom") {
        $("#breakpoints-container-wrapper").show();
      } else {
        $("#breakpoints-container-wrapper").hide();
      }
    });

    // Handle GLightbox mode selector
    $(document).on("change", ".glightbox-mode-selector", function () {
      const selectedValue = $(this).val();
      if (selectedValue === "use_custom") {
        $(".glightbox-settings-field").show();
      } else {
        $(".glightbox-settings-field").hide();
      }
    });

    // Initialize GLightbox settings visibility on page load
    const glightboxMode = $(".glightbox-mode-selector").val();
    if (glightboxMode === "use_custom") {
      $(".glightbox-settings-field").show();
    } else {
      $(".glightbox-settings-field").hide();
    }

    // Breakpoints functionality
    let breakpointIndex = $("#breakpoints-container tr").length;

    $(document).on("click", "#add-breakpoint", function (e) {
      e.preventDefault();
      const template = $("#breakpoint-row-template").html();
      const newRow = template.replace(/__INDEX__/g, breakpointIndex);
      $("#breakpoints-container").append(newRow);
      breakpointIndex++;
    });

    $(document).on("click", ".remove-breakpoint", function (e) {
      e.preventDefault();
      $(this)
        .closest("tr")
        .fadeOut(200, function () {
          $(this).remove();
        });
    });
  });

  // Localization object
  const swiperGalleryL10n = {
    selectImages: wp.i18n.__("Select Images for Slider", "sss"),
    addImages: wp.i18n.__("Add Images", "sss"),
  };
})(jQuery);
