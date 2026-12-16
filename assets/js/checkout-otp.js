/**
 * Classic checkout: show the OTP box when cash on delivery needs it, and
 * send codes through admin-ajax. Also refreshes totals when the payment
 * method changes so the COD fee appears or disappears.
 */
(function ($) {
  'use strict';

  var cfg = window.wcopOtp;
  if (!cfg || !$) {
    return;
  }

  var timer = null;

  function box() {
    return document.getElementById('wcop-otp');
  }

  function codSelected() {
    var checked = document.querySelector('input[name="payment_method"]:checked');
    return !!checked && checked.value === cfg.gateway;
  }

  function show(visible) {
    var el = box();
    if (el) {
      el.hidden = !(visible && codSelected());
    }
  }

  function setStatus(text) {
    var el = box();
    if (el) {
      el.querySelector('.wcop-otp__status').textContent = text || '';
    }
  }

  function countdown(button, seconds) {
    window.clearInterval(timer);
    var left = Math.max(0, parseInt(seconds, 10) || 0);
    if (!left) {
      button.disabled = false;
      button.textContent = cfg.i18n.resend;
      return;
    }
    button.disabled = true;
    var tick = function () {
      if (left <= 0) {
        window.clearInterval(timer);
        button.disabled = false;
        button.textContent = cfg.i18n.resend;
        return;
      }
      button.textContent = cfg.i18n.waitSecs.replace('%d', left);
      left -= 1;
    };
    tick();
    timer = window.setInterval(tick, 1000);
  }

  $(document.body).on('click', '.wcop-otp__send', function (event) {
    event.preventDefault();
    var button = this;
    var phoneInput = document.getElementById('billing_phone');
    var phone = phoneInput ? phoneInput.value.trim() : '';
    if (!phone) {
      setStatus(cfg.i18n.noPhone);
      if (phoneInput) {
        phoneInput.focus();
      }
      return;
    }

    button.disabled = true;
    setStatus(cfg.i18n.sending);

    $.post(cfg.ajaxUrl, { action: 'wcop_send_otp', nonce: cfg.nonce, phone: phone })
      .done(function (response) {
        var data = (response && response.data) || {};
        setStatus(data.message || cfg.i18n.failed);
        countdown(button, data.retryAfter || 0);
        if (response && response.success) {
          var input = document.getElementById(cfg.field);
          if (input) {
            input.focus();
          }
        }
      })
      .fail(function (xhr) {
        var data = (xhr.responseJSON && xhr.responseJSON.data) || {};
        setStatus(data.message || cfg.i18n.failed);
        countdown(button, data.retryAfter || 0);
      });
  });

  // The server asks for the code through a checkout error tied to the field.
  $(document.body).on('checkout_error', function () {
    if (document.querySelector('.woocommerce-error [data-id="' + cfg.field + '"], .woocommerce-NoticeGroup [data-id="' + cfg.field + '"]')) {
      var el = box();
      if (el) {
        el.setAttribute('data-required', '1');
      }
      show(true);
    }
  });

  $(document.body).on('change', 'input[name="payment_method"]', function () {
    var el = box();
    show(!!el && el.getAttribute('data-required') === '1');
    $(document.body).trigger('update_checkout');
  });

  $(function () {
    var el = box();
    show(!!el && el.getAttribute('data-required') === '1');
  });
})(window.jQuery);
