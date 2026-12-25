/**
 * Top Machine — Lightweight Vanilla JS Media Library Picker for Theme Settings.
 */
(function () {
  'use strict';

  document.addEventListener('click', function (event) {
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
        multiple: false,
      });

      frame.on('select', function () {
        var attachment = frame.state().get('selection').first().toJSON();
        if (input) input.value = String(attachment.id || 0);
        if (preview) {
          preview.textContent = '';
          if (attachment.url) {
            var img = document.createElement('img');
            img.src = attachment.url;
            img.alt = '';
            img.width = 96;
            img.height = 72;
            preview.appendChild(img);
          }
        }
      });

      frame.open();
      return;
    }

    var clearBtn = event.target.closest('[data-tm-media-clear]');
    if (clearBtn) {
      event.preventDefault();
      var wrap = clearBtn.closest('[data-tm-media-picker]');
      if (!wrap) return;
      var hiddenInput = wrap.querySelector('[data-tm-media-input]');
      var previewBox = wrap.querySelector('[data-tm-media-preview]');
      if (hiddenInput) hiddenInput.value = '0';
      if (previewBox) previewBox.textContent = '';
    }
  });
})();
