/**
 * Top Machine — Vanilla JS Admin Controls for Media Library, Tabs, Repeatable Lists & Product Pickers.
 * Zero React, zero external dependencies. Uses native wp.media API.
 */
(function () {
  'use strict';

  var uidCounter = 0;

  function nextUid() {
    uidCounter += 1;
    return 'n' + String(Date.now()) + '_' + String(uidCounter);
  }

  function isSafePreviewUrl(url) {
    if (typeof url !== 'string') return false;
    var trimmed = url.trim();
    if (!trimmed) return false;
    if (/^https?:\/\//i.test(trimmed)) return true;
    return trimmed.charAt(0) === '/' && trimmed.charAt(1) !== '/' && trimmed.charAt(1) !== '\\';
  }

  function cloneRepeaterTemplate(tpl, uid) {
    if (!tpl || !tpl.content) return null;
    var fragment = tpl.content.cloneNode(true);
    var node = fragment.firstElementChild;
    if (!node) return null;

    var elements = [node];
    node.querySelectorAll('*').forEach(function (el) {
      elements.push(el);
    });

    elements.forEach(function (el) {
      Array.prototype.forEach.call(el.attributes, function (attr) {
        if (attr.value && attr.value.indexOf('__INDEX__') !== -1) {
          el.setAttribute(attr.name, attr.value.replace(/__INDEX__/g, uid));
        }
      });
    });

    return node;
  }

  /* =========================================================================
   * 1. Tabbed Section Switcher
   * ======================================================================= */
  function activateTab(tabBtn) {
    var root = tabBtn.closest('[data-tm-admin-tabs]');
    if (!root) return;
    var targetId = tabBtn.getAttribute('data-tm-tab-target');
    if (!targetId) return;

    root.querySelectorAll('[data-tm-tab-target]').forEach(function (btn) {
      var active = btn === tabBtn;
      btn.classList.toggle('is-active', active);
      btn.setAttribute('aria-selected', active ? 'true' : 'false');
    });

    root.querySelectorAll('[data-tm-tab-panel]').forEach(function (panel) {
      var match = panel.getAttribute('data-tm-tab-panel') === targetId;
      panel.classList.toggle('is-active', match);
      panel.hidden = !match;
    });
  }

  /* =========================================================================
   * 2. Repeater Helpers (Empty State & Order Sync)
   * ======================================================================= */
  function syncRepeaterState(repeater) {
    if (!repeater) return;
    var list = repeater.querySelector('[data-tm-repeater-list]');
    var empty = repeater.querySelector('[data-tm-repeater-empty]');
    if (!list) return;

    var items = list.querySelectorAll(':scope > [data-tm-repeater-item]');
    if (empty) {
      empty.hidden = items.length > 0;
    }

    items.forEach(function (item, idx) {
      var badge = item.querySelector('[data-tm-repeater-index]');
      if (badge) {
        badge.textContent = String(idx + 1);
      }
      var upBtn = item.querySelector('[data-tm-repeater-up]');
      var downBtn = item.querySelector('[data-tm-repeater-down]');
      if (upBtn) upBtn.disabled = idx === 0;
      if (downBtn) downBtn.disabled = idx === items.length - 1;
    });
  }

  function initRepeaters() {
    document.querySelectorAll('[data-tm-repeater]').forEach(syncRepeaterState);
  }

  /* =========================================================================
   * 3. Delegated Click Handlers (Tabs, Media Library, Repeaters, Product Picker)
   * ======================================================================= */
  document.addEventListener('click', function (event) {
    // Tabs
    var tabBtn = event.target.closest('[data-tm-tab-target]');
    if (tabBtn) {
      event.preventDefault();
      activateTab(tabBtn);
      return;
    }

    // WordPress Media Library Select
    var selectBtn = event.target.closest('[data-tm-media-select]');
    if (selectBtn) {
      event.preventDefault();
      var wrapper = selectBtn.closest('[data-tm-media-picker]');
      if (!wrapper || typeof wp === 'undefined' || !wp.media) return;

      var input = wrapper.querySelector('[data-tm-media-input]');
      var preview = wrapper.querySelector('[data-tm-media-preview]');
      var frame = wp.media({
        title: 'انتخاب تصویر از کتابخانه رسانه',
        button: { text: 'استفاده از این تصویر' },
        library: { type: 'image' },
        multiple: false,
      });

      frame.on('select', function () {
        var attachment = frame.state().get('selection').first().toJSON();
        if (input) input.value = String(attachment.id || 0);
        if (preview) {
          preview.textContent = '';
          var previewUrl =
            (attachment.sizes && attachment.sizes.thumbnail && attachment.sizes.thumbnail.url) ||
            attachment.url ||
            '';
          if (isSafePreviewUrl(previewUrl)) {
            var img = document.createElement('img');
            img.src = previewUrl;
            img.alt = typeof attachment.alt === 'string' ? attachment.alt : '';
            img.width = 96;
            img.height = 72;
            preview.appendChild(img);
          }
        }
      });

      frame.open();
      return;
    }

    // WordPress Media Library Clear
    var clearBtn = event.target.closest('[data-tm-media-clear]');
    if (clearBtn) {
      event.preventDefault();
      var wrap = clearBtn.closest('[data-tm-media-picker]');
      if (!wrap) return;
      var hiddenInput = wrap.querySelector('[data-tm-media-input]');
      var previewBox = wrap.querySelector('[data-tm-media-preview]');
      if (hiddenInput) hiddenInput.value = '0';
      if (previewBox) previewBox.textContent = '';
      return;
    }

    // Repeater Add Item
    var addBtn = event.target.closest('[data-tm-repeater-add]');
    if (addBtn) {
      event.preventDefault();
      var repeater = addBtn.closest('[data-tm-repeater]');
      if (!repeater) return;
      var tpl = repeater.querySelector('template[data-tm-repeater-template]');
      var list = repeater.querySelector('[data-tm-repeater-list]');
      if (!tpl || !list) return;

      var newNode = cloneRepeaterTemplate(tpl, nextUid());
      if (newNode) {
        list.appendChild(newNode);
        syncRepeaterState(repeater);
        var focusable = newNode.querySelector('input:not([type="hidden"]), select, textarea');
        if (focusable) focusable.focus();
      }
      return;
    }

    // Repeater Remove Item
    var removeBtn = event.target.closest('[data-tm-repeater-remove]');
    if (removeBtn) {
      event.preventDefault();
      var itemToRemove = removeBtn.closest('[data-tm-repeater-item]');
      var parentRepeater = removeBtn.closest('[data-tm-repeater]');
      if (itemToRemove) {
        itemToRemove.remove();
        syncRepeaterState(parentRepeater);
      }
      return;
    }

    // Repeater Move Up
    var upBtn = event.target.closest('[data-tm-repeater-up]');
    if (upBtn) {
      event.preventDefault();
      var itemUp = upBtn.closest('[data-tm-repeater-item]');
      var repUp = upBtn.closest('[data-tm-repeater]');
      if (itemUp && itemUp.previousElementSibling) {
        itemUp.parentNode.insertBefore(itemUp, itemUp.previousElementSibling);
        syncRepeaterState(repUp);
      }
      return;
    }

    // Repeater Move Down
    var downBtn = event.target.closest('[data-tm-repeater-down]');
    if (downBtn) {
      event.preventDefault();
      var itemDown = downBtn.closest('[data-tm-repeater-item]');
      var repDown = downBtn.closest('[data-tm-repeater]');
      if (itemDown && itemDown.nextElementSibling) {
        itemDown.parentNode.insertBefore(itemDown.nextElementSibling, itemDown);
        syncRepeaterState(repDown);
      }
      return;
    }

    // WooCommerce Product Picker Add
    var prodAddBtn = event.target.closest('[data-tm-product-add]');
    if (prodAddBtn) {
      event.preventDefault();
      var picker = prodAddBtn.closest('[data-tm-product-picker]');
      if (!picker) return;
      var select = picker.querySelector('[data-tm-product-select]');
      var listEl = picker.querySelector('[data-tm-repeater-list]');
      var tplEl = picker.querySelector('template[data-tm-repeater-template]');
      if (!select || !listEl || !tplEl) return;

      var prodId = String(select.value || '').trim();
      if (!/^\d+$/.test(prodId)) return;

      // Prevent duplicate selection without CSS selector string interpolation
      var existingInputs = listEl.querySelectorAll('[data-tm-product-id-input]');
      var duplicate = Array.prototype.some.call(existingInputs, function (inp) {
        return inp.value === prodId;
      });
      if (duplicate) {
        return;
      }

      var opt = select.options[select.selectedIndex];
      var prodLabel = opt ? opt.textContent : '#' + prodId;

      var rowNode = cloneRepeaterTemplate(tplEl, nextUid());
      if (rowNode) {
        var idField = rowNode.querySelector('[data-tm-product-id-input]');
        var labelNode = rowNode.querySelector('[data-tm-product-label]');
        if (idField) idField.value = prodId;
        if (labelNode) labelNode.textContent = prodLabel;
        listEl.appendChild(rowNode);
        syncRepeaterState(picker);
      }
    }
  });

  /* =========================================================================
   * 4. Live Filter for WooCommerce Product Selector Dropdown
   * ======================================================================= */
  document.addEventListener('input', function (event) {
    var filterInput = event.target.closest('[data-tm-product-filter]');
    if (!filterInput) return;

    var picker = filterInput.closest('[data-tm-product-picker]');
    if (!picker) return;
    var select = picker.querySelector('[data-tm-product-select]');
    if (!select) return;

    var query = filterInput.value.trim().toLowerCase();
    Array.prototype.forEach.call(select.options, function (option, idx) {
      if (idx === 0 && option.value === '') {
        option.hidden = false;
        return;
      }
      var text = (option.textContent || '').toLowerCase();
      option.hidden = query !== '' && text.indexOf(query) === -1;
    });
  });

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initRepeaters);
  } else {
    initRepeaters();
  }
})();
