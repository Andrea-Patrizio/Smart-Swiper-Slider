console.log("[SG] settings.js loaded");
console.log("[SG] jQuery available:", typeof jQuery !== "undefined");
(function ($) {
  "use strict";

  console.log("[SG] IIFE executing, $ available:", typeof $ !== "undefined");

  $(document).ready(function () {
    console.log("[SG] DOM ready, initializing breakpoint handlers");

    // Handle preset selector for gallery settings
    $(document).on("change", ".swiper-preset-selector", function () {
      const selectedValue = $(this).val();
      if (selectedValue === "use_custom") {
        $(".settings-field").show();
      } else {
        $(".settings-field").hide();
      }
    });

    // Handle breakpoints preset selector
    $(document).on("change", ".swiper-breakpoints-preset-selector", function () {
      const selectedValue = $(this).val();
      if (selectedValue === "use_custom") {
        $("#breakpoints-container-wrapper").show();
      } else {
        $("#breakpoints-container-wrapper").hide();
      }
    });

    // Handle caption toggle
    $(document).on("change", "#sss_default_use_caption", function () {
      const isChecked = $(this).is(":checked");
      $(".caption-settings, .sg-caption-position-row").toggle(isChecked);
    });

    // Initialize caption visibility on page load
    if ($("#sss_default_use_caption").is(":checked")) {
      $(".caption-settings, .sg-caption-position-row").show();
    } else {
      $(".caption-settings, .sg-caption-position-row").hide();
    }

    // Breakpoint add/delete functionality
    let breakpointIndex = 0;

    // Initialize index based on existing rows
    function initBreakpointIndex() {
      const rowCount = $("#default-breakpoints-container tr.breakpoint-row").length;
      breakpointIndex = rowCount > 0 ? rowCount : 0;
    }

    // Initialize on page load
    initBreakpointIndex();

    // Add breakpoint button click handler
    $(document).on("click", "#add-default-breakpoint", function (e) {
      e.preventDefault();
      console.log("[SG] Add breakpoint clicked");

      // Get template HTML
      const templateEl = document.getElementById("default-breakpoint-row-template");
      if (!templateEl) {
        console.error("[SG] Template element not found");
        return;
      }

      const templateHtml = templateEl.innerHTML;
      if (!templateHtml || templateHtml.trim() === "") {
        console.error("[SG] Template HTML is empty");
        return;
      }

      console.log("[SG] Template found, creating new row with index:", breakpointIndex);
      console.log("[SG] Template HTML:", templateHtml.substring(0, 100));

      // Replace placeholder with actual index
      const newRowHtml = templateHtml.replace(/__INDEX__/g, breakpointIndex);
      console.log("[SG] New row HTML:", newRowHtml.substring(0, 100));

      // Get container and add new row
      const container = document.getElementById("default-breakpoints-container");
      console.log("[SG] Container found:", !!container);

      if (!container) {
        console.error("[SG] Container not found");
        return;
      }

      // Create temporary tbody to hold new row (not div, since tr cannot be in div)
      const tempTbody = document.createElement("tbody");
      tempTbody.innerHTML = newRowHtml;
      console.log("[SG] TempTbody created, children count:", tempTbody.children.length);
      console.log("[SG] TempTbody first child tag:", tempTbody.firstChild?.tagName);

      const newRow = tempTbody.querySelector("tr");
      console.log("[SG] New row found:", !!newRow);

      if (newRow) {
        console.log("[SG] Appending row to container");
        container.appendChild(newRow);
        console.log("[SG] New row added successfully, index incremented to:", breakpointIndex + 1);
        breakpointIndex++;
      } else {
        console.error("[SG] newRow is null, cannot append");
        console.log("[SG] TempTbody first child:", tempTbody.firstChild);
        console.log("[SG] TempTbody first child type:", tempTbody.firstChild?.nodeType);
      }
    });

    // Remove breakpoint button click handler
    $(document).on("click", ".remove-breakpoint", function (e) {
      e.preventDefault();
      console.log("[SG] Remove breakpoint clicked");
      const row = $(this).closest("tr");
      row.fadeOut(200, function () {
        row.remove();
        console.log("[SG] Breakpoint row removed");
      });
    });

    // Handle checkbox values
    $(document).on("change", 'input[type="checkbox"][name*="sg_"]', function () {
      if (!this.checked) {
        $(this).val("0");
      } else {
        $(this).val("1");
      }
    });
  });
})(jQuery);
