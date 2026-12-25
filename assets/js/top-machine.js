/**
 * Top Machine — Lightweight Vanilla JavaScript Interactions.
 *
 * Zero frameworks, zero jQuery, zero unsafe HTML injection.
 * Handles:
 * 1. Controlled sticky header elevation on scroll
 * 2. Keyboard & click accessible desktop dropdowns
 * 3. Accessible RTL mobile navigation drawer & sub-menu accordions
 * 4. Consultation & Price Inquiry modal with AJAX submission
 */
(function () {
  'use strict';

  var config = window.TopMachineConfig || {};
  var i18n = config.i18n || {};

  /* =========================================================================
   * 1. Sticky Header Scroll Elevation
   * ======================================================================= */
  var header = document.querySelector('[data-tm-header]');
  if (header) {
    var onScroll = function () {
      if (window.scrollY > 12) {
        header.classList.add('is-scrolled');
      } else {
        header.classList.remove('is-scrolled');
      }
    };
    window.addEventListener('scroll', onScroll, { passive: true });
    onScroll();
  }

  /* =========================================================================
   * 2. Accessible Desktop Dropdowns
   * ======================================================================= */
  var dropdownItems = document.querySelectorAll('[data-tm-dropdown]');

  function closeAllDropdowns(exceptItem) {
    dropdownItems.forEach(function (item) {
      if (item === exceptItem) return;
      item.classList.remove('is-open');
      var trigger = item.querySelector('[data-tm-dropdown-trigger]');
      if (trigger) trigger.setAttribute('aria-expanded', 'false');
    });
  }

  dropdownItems.forEach(function (item) {
    var trigger = item.querySelector('[data-tm-dropdown-trigger]');
    if (!trigger) return;

    trigger.addEventListener('click', function (event) {
      var isOpen = item.classList.contains('is-open');
      if (!isOpen) {
        event.preventDefault();
        closeAllDropdowns(item);
        item.classList.add('is-open');
        trigger.setAttribute('aria-expanded', 'true');
      }
    });

    item.addEventListener('keydown', function (event) {
      if (event.key === 'Escape') {
        closeAllDropdowns(null);
        trigger.focus();
      }
    });
  });

  document.addEventListener('click', function (event) {
    if (!event.target.closest('[data-tm-dropdown]')) {
      closeAllDropdowns(null);
    }
  });

  /* =========================================================================
   * 3. Accessible Mobile Navigation Drawer & Accordions
   * ======================================================================= */
  var mobileDrawer = document.querySelector('[data-tm-mobile-drawer]');
  var mobileOpenBtn = document.querySelector('[data-tm-mobile-open]');

  function openMobileDrawer() {
    if (!mobileDrawer) return;
    mobileDrawer.hidden = false;
    document.body.classList.add('tm-lock-scroll');
    if (mobileOpenBtn) mobileOpenBtn.setAttribute('aria-expanded', 'true');
    var firstFocusable = mobileDrawer.querySelector('button, a');
    if (firstFocusable) firstFocusable.focus();
  }

  function closeMobileDrawer() {
    if (!mobileDrawer || mobileDrawer.hidden) return;
    mobileDrawer.hidden = true;
    document.body.classList.remove('tm-lock-scroll');
    if (mobileOpenBtn) {
      mobileOpenBtn.setAttribute('aria-expanded', 'false');
      mobileOpenBtn.focus();
    }
  }

  if (mobileOpenBtn) {
    mobileOpenBtn.addEventListener('click', openMobileDrawer);
  }

  document.addEventListener('click', function (event) {
    if (event.target.closest('[data-tm-mobile-close]')) {
      closeMobileDrawer();
    }

    var accBtn = event.target.closest('[data-tm-mobile-accordion]');
    if (accBtn) {
      var targetId = accBtn.getAttribute('aria-controls');
      var targetEl = targetId ? document.getElementById(targetId) : null;
      if (!targetEl) return;
      var expanded = accBtn.getAttribute('aria-expanded') === 'true';
      accBtn.setAttribute('aria-expanded', expanded ? 'false' : 'true');
      targetEl.hidden = expanded;
    }
  });

  /* =========================================================================
   * 4. Functional Consultation & Price Inquiry Modal
   * ======================================================================= */
  var modal = document.querySelector('[data-tm-inquiry-modal]');
  var modalTitle = modal ? modal.querySelector('[data-tm-modal-title]') : null;
  var form = modal ? modal.querySelector('[data-tm-inquiry-form]') : null;
  var typeInput = modal ? modal.querySelector('[data-tm-inquiry-type]') : null;
  var subjectInput = modal ? modal.querySelector('[data-tm-inquiry-subject-input]') : null;
  var statusBox = modal ? modal.querySelector('[data-tm-form-status]') : null;
  var submitBtn = modal ? modal.querySelector('[data-tm-form-submit]') : null;
  var lastTrigger = null;

  function setFormStatus(message, isError) {
    if (!statusBox) return;
    statusBox.textContent = message;
    statusBox.hidden = !message;
    statusBox.classList.toggle('is-error', Boolean(isError));
    statusBox.classList.toggle('is-success', !isError && Boolean(message));
  }

  function openInquiryModal(type, subject, triggerEl) {
    if (!modal) return;
    lastTrigger = triggerEl || null;
    if (typeInput) typeInput.value = type === 'price_inquiry' ? 'price_inquiry' : 'consultation';
    if (subjectInput) subjectInput.value = subject || '';
    if (modalTitle) {
      modalTitle.textContent =
        type === 'price_inquiry'
          ? i18n.inquiryHeading || 'استعلام قیمت و مشاوره فنی'
          : i18n.consultHeading || 'درخواست مشاوره تخصصی خط بسته‌بندی';
    }
    setFormStatus('', false);
    modal.hidden = false;
    document.body.classList.add('tm-lock-scroll');
    var firstInput = modal.querySelector('input[name="full_name"]');
    if (firstInput) firstInput.focus();
  }

  function closeInquiryModal() {
    if (!modal || modal.hidden) return;
    modal.hidden = true;
    document.body.classList.remove('tm-lock-scroll');
    if (lastTrigger && typeof lastTrigger.focus === 'function') {
      lastTrigger.focus();
    }
  }

  document.addEventListener('click', function (event) {
    var openTrigger = event.target.closest('[data-tm-open-inquiry]');
    if (openTrigger) {
      event.preventDefault();
      var reqType = openTrigger.getAttribute('data-tm-open-inquiry') || 'consultation';
      var reqSubject = openTrigger.getAttribute('data-tm-inquiry-subject') || '';
      var returnFocusTarget =
        openTrigger.closest('[data-tm-mobile-drawer]') && mobileOpenBtn
          ? mobileOpenBtn
          : openTrigger;
      openInquiryModal(reqType, reqSubject, returnFocusTarget);
      return;
    }

    if (event.target.closest('[data-tm-modal-close]')) {
      event.preventDefault();
      closeInquiryModal();
    }
  });

  document.addEventListener('keydown', function (event) {
    if (event.key === 'Escape') {
      closeInquiryModal();
      closeMobileDrawer();
      closeAllDropdowns(null);
    }
  });

  if (form) {
    form.addEventListener('submit', function (event) {
      event.preventDefault();
      var formData = new FormData(form);
      var nameVal = String(formData.get('full_name') || '').trim();
      var phoneVal = String(formData.get('phone') || '').trim();

      if (nameVal.length < 2 || phoneVal.replace(/[^0-9۰-۹٠-٩]/g, '').length < 8) {
        setFormStatus(i18n.validationError || 'لطفاً نام و شماره تماس معتبر خود را وارد کنید.', true);
        return;
      }

      if (!config.ajaxUrl || !config.inquiryNonce) {
        setFormStatus(i18n.networkError || 'خطا در ارتباط با سرور. لطفاً تماس بگیرید.', true);
        return;
      }

      formData.append('action', 'tm_submit_inquiry');
      formData.append('nonce', config.inquiryNonce);

      if (submitBtn) {
        submitBtn.disabled = true;
        submitBtn.textContent = i18n.sending || 'در حال ارسال درخواست...';
      }
      setFormStatus('', false);

      fetch(config.ajaxUrl, {
        method: 'POST',
        credentials: 'same-origin',
        body: formData,
      })
        .then(function (response) {
          return response.json();
        })
        .then(function (payload) {
          if (payload && payload.success) {
            setFormStatus((payload.data && payload.data.message) || 'درخواست شما با موفقیت ثبت شد.', false);
            form.reset();
          } else {
            var errMsg = (payload && payload.data && payload.data.message) || i18n.networkError;
            setFormStatus(errMsg, true);
          }
        })
        .catch(function () {
          setFormStatus(i18n.networkError || 'خطا در ارتباط با سرور.', true);
        })
        .finally(function () {
          if (submitBtn) {
            submitBtn.disabled = false;
            submitBtn.textContent = i18n.submitDefault || 'ثبت درخواست مشاوره و استعلام';
          }
        });
    });
  }
})();
