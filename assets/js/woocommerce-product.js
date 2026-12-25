/**
 * Top Machine — Lightweight Single Product Progressive Enhancements.
 *
 * Strictly vanilla JavaScript (zero jQuery, zero external libraries).
 * Enqueued conditionally on WooCommerce single product views only.
 *
 * Handles:
 * 1. Syncing selected variation attributes into product inquiry modal triggers.
 * 2. RTL keyboard arrow navigation for native WooCommerce product tabs.
 */
(function () {
  'use strict';

  /* =========================================================================
   * 1. Sync Selected Variation Options Into Inquiry Subject Triggers
   * ======================================================================= */
  var variationForm = document.querySelector('form.variations_form');
  var inquiryTriggers = document.querySelectorAll('[data-tm-product-base-subject]');

  if (variationForm && inquiryTriggers.length > 0) {
    var variationSelects = variationForm.querySelectorAll('.variations select');

    var syncVariationSubject = function () {
      var chosenParts = [];

      variationSelects.forEach(function (selectEl) {
        var val = (selectEl.value || '').trim();
        if (!val) return;
        var selectedOption = selectEl.options[selectEl.selectedIndex];
        var optText = selectedOption ? (selectedOption.textContent || '').trim() : val;
        if (optText) {
          chosenParts.push(optText);
        }
      });

      inquiryTriggers.forEach(function (trigger) {
        var base = (trigger.getAttribute('data-tm-product-base-subject') || '').trim();
        if (!base) return;
        var nextSubject = chosenParts.length > 0 ? base + ' — ' + chosenParts.join(' / ') : base;
        trigger.setAttribute('data-tm-inquiry-subject', nextSubject);
      });
    };

    variationForm.addEventListener('change', syncVariationSubject);

    var resetLink = variationForm.querySelector('.reset_variations');
    if (resetLink) {
      resetLink.addEventListener('click', function () {
        window.setTimeout(syncVariationSubject, 30);
      });
    }

    // Sync any preselected default variation attributes on initial load.
    syncVariationSubject();
  }

  /* =========================================================================
   * 2. RTL Keyboard Arrow Navigation for Native WooCommerce Tabs
   * ======================================================================= */
  var tabList = document.querySelector('.woocommerce-tabs ul.wc-tabs');
  if (tabList) {
    var tabLinks = Array.prototype.slice.call(tabList.querySelectorAll('li a'));

    if (tabLinks.length > 1) {
      tabList.addEventListener('keydown', function (event) {
        var currentIndex = tabLinks.indexOf(document.activeElement);
        if (currentIndex === -1) return;

        var nextIndex = -1;
        if (event.key === 'ArrowLeft') {
          // RTL: ArrowLeft moves visually forward to the next tab.
          nextIndex = (currentIndex + 1) % tabLinks.length;
        } else if (event.key === 'ArrowRight') {
          // RTL: ArrowRight moves visually backward to the previous tab.
          nextIndex = (currentIndex - 1 + tabLinks.length) % tabLinks.length;
        } else if (event.key === 'Home') {
          nextIndex = 0;
        } else if (event.key === 'End') {
          nextIndex = tabLinks.length - 1;
        }

        if (nextIndex !== -1) {
          event.preventDefault();
          tabLinks[nextIndex].focus();
          tabLinks[nextIndex].click();
        }
      });
    }
  }
})();
