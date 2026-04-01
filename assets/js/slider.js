(function () {
  "use strict";

  document.addEventListener("DOMContentLoaded", function () {
    initSwiperGalleries();
    initGLightbox();
  });

  function initSwiperGalleries() {
    const galleries = document.querySelectorAll(".sss-wrapper .swiper-container");

    galleries.forEach(function (galleryElement) {
      // Get scrollbar element
      const scrollbarEl = galleryElement.querySelector(".swiper-scrollbar");

      const config = {
        loop: galleryElement.dataset.loop === "true",
        autoplay:
          galleryElement.dataset.autoplay === "true"
            ? {
                delay: parseInt(galleryElement.dataset.autoplayDelay) || 5000,
                disableOnInteraction: false,
              }
            : false,
        slidesPerView: parseInt(galleryElement.dataset.slidesPerView) || 1,
        spaceBetween: parseInt(galleryElement.dataset.spaceBetween) || 10,
        autoHeight: galleryElement.dataset.autoHeight === "true",
        centeredSlides: galleryElement.dataset.centeredSlides === "true",
        direction: galleryElement.dataset.direction || "horizontal",
        effect: galleryElement.dataset.effect || "slide",
        pagination:
          galleryElement.dataset.pagination === "true"
            ? {
                el: galleryElement.querySelector(".swiper-pagination"),
                clickable: true,
              }
            : false,
        navigation:
          galleryElement.dataset.navigation === "true"
            ? {
                nextEl: galleryElement.querySelector(".swiper-button-next"),
                prevEl: galleryElement.querySelector(".swiper-button-prev"),
              }
            : false,
        scrollbar:
          galleryElement.dataset.scrollbar === "true" && scrollbarEl
            ? {
                el: scrollbarEl,
                hide: false,
                draggable: true,
                dragSize: "auto",
                snapOnRelease: false,
              }
            : false,
        keyboard:
          galleryElement.dataset.keyboard === "true"
            ? {
                enabled: true,
                onlyInViewport: true,
              }
            : false,
        mousewheel:
          galleryElement.dataset.mousewheel === "true"
            ? {
                forceToAxis: true,
              }
            : false,
      };

      // Special effects (cube, flip, fade) must always have slidesPerView of 1
      const effect = galleryElement.dataset.effect || "slide";
      if (["cube", "flip", "fade"].includes(effect)) {
        config.slidesPerView = 1;
      }

      // Parse and apply custom breakpoints if they exist
      if (galleryElement.dataset.breakpoints) {
        try {
          const customBreakpoints = JSON.parse(galleryElement.dataset.breakpoints);
          config.breakpoints = parseBreakpoints(customBreakpoints, effect);
        } catch (e) {
          console.warn("Invalid breakpoints data:", e);
        }
      }

      if (typeof Swiper !== "undefined") {
        const swiper = new Swiper(galleryElement, config);

        // After Swiper is initialized, properly calculate and set dragSize in pixels
        if (swiper.scrollbar && swiper.scrollbar.$el && swiper.slides.length > 0) {
          const scrollbarWidth = swiper.scrollbar.$el.offsetWidth;

          // When loop is enabled, Swiper duplicates slides, so we need to account for that
          let totalSlides = swiper.slides.length;
          if (config.loop && swiper.loopedSlides) {
            // Remove the cloned slides from the total count
            totalSlides = totalSlides - 2 * swiper.loopedSlides;
          }

          const visibleSlides = config.slidesPerView || 1;
          const dragSizePixels = Math.max(20, (visibleSlides / totalSlides) * scrollbarWidth);

          // Update the drag element width
          const dragEl = swiper.scrollbar.$el.querySelector(".swiper-scrollbar-drag");
          if (dragEl) {
            dragEl.style.width = dragSizePixels + "px";
          }
        }
      }

      // Captions that are inside slides are automatically shown/hidden with the slide
    });
  }

  function parseBreakpoints(customBreakpoints, effect) {
    const breakpoints = {};
    const forceSingleSlide = ["cube", "flip", "fade"].includes(effect);

    customBreakpoints.forEach(function (bp) {
      breakpoints[bp.breakpoint] = {
        slidesPerView: forceSingleSlide ? 1 : bp.slides_per_view || 1,
        spaceBetween: bp.space_between || 0,
      };
    });

    return breakpoints;
  }

  function initGLightbox() {
    if (typeof GLightbox !== "undefined") {
      const galleries = document.querySelectorAll(".sss-wrapper");
      const isMobile = window.innerWidth <= 768;

      galleries.forEach(function (wrapper) {
        if (wrapper.dataset.lightbox === "true") {
          // Get GLightbox settings from data attributes
          const glightboxMode = wrapper.dataset.glightboxMode || "use_default";
          let openEffect = wrapper.dataset.glightboxOpenEffect || "zoom";
          let closeEffect = wrapper.dataset.glightboxCloseEffect || "zoom";
          let slideEffect = wrapper.dataset.glightboxSlideEffect || "slide";
          let moreLength = parseInt(wrapper.dataset.glightboxMoreLength) || 150;
          let descPosition = wrapper.dataset.glightboxDescPosition || "bottom";
          let loop = wrapper.dataset.glightboxLoop === "true";

          const glightboxConfig = {
            selector: '.glightbox[data-gallery="gallery-' + wrapper.dataset.galleryId + '"]',
            openEffect: openEffect,
            closeEffect: closeEffect,
            slideEffect: slideEffect,
            descPosition: descPosition,
            loop: loop,
          };

          // Pre-process descriptions: truncate on mobile BEFORE GLightbox reads them
          document.querySelectorAll(glightboxConfig.selector).forEach(function (el) {
            const fullTitle = el.getAttribute("title") || "";
            if (isMobile && fullTitle && fullTitle.length > moreLength) {
              const truncated = fullTitle.substring(0, moreLength);
              const withLink = truncated + '... <a href="javascript:void(0);" class="desc-more">Read more</a>';
              el.setAttribute("title", withLink);
              el.setAttribute("data-full-description", fullTitle);
            }
          });

          GLightbox(glightboxConfig);
        }
      });
    }
  }

  // Handle "read more" click
  document.addEventListener(
    "click",
    function (e) {
      if (e.target && e.target.classList && e.target.classList.contains("desc-more")) {
        e.preventDefault();
        e.stopPropagation();

        // Find the current slide
        var currentSlide = document.querySelector(".glightbox-container .gslide.current");
        if (currentSlide) {
          // Find all glightbox links and get the one that matches the current view
          var galleryLinks = document.querySelectorAll(".glightbox");
          var fullText = null;

          // Look through all links to find one with data-full-description
          galleryLinks.forEach(function (link) {
            var storedFull = link.getAttribute("data-full-description");
            if (storedFull && storedFull.length > 100) {
              fullText = storedFull;
            }
          });

          // If we found the full text, update the description
          if (fullText) {
            // Find the title element inside gslide-desc
            var titleElement = currentSlide.querySelector(".gslide-title");

            if (titleElement) {
              titleElement.textContent = fullText;
            }
          }
        }
      }
    },
    true,
  );

  // Reinitialize galleries if new content is loaded via AJAX
  document.addEventListener("sss-reinit", function () {
    initSwiperGalleries();
    initGLightbox();
  });
})();
