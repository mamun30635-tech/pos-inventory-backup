/**
 * Customer payment receive — UX layer (no business logic).
 * Requires payment-receive.php globals: amountInput, discountInput, picked, money, updateSummary.
 */
(function () {
  'use strict';

  function onReady(fn) {
    if (document.readyState === 'loading') {
      document.addEventListener('DOMContentLoaded', fn);
    } else {
      fn();
    }
  }

  onReady(function () {
    var historyCss = document.createElement('style');
    historyCss.id = 'amePayHistory';
    historyCss.textContent = [
      'html body .cpd-table-wrap{overflow-x:auto;max-width:100%;}',
      'html body .cpd-pay-table, html body .cpd-due-table{display:table !important;width:100%;min-width:680px;border-collapse:collapse;}',
      'html body .cpd-pay-table thead, html body .cpd-due-table thead{display:table-header-group !important;}',
      'html body .cpd-pay-table tbody, html body .cpd-due-table tbody{display:table-row-group !important;}',
      'html body .cpd-pay-table tr, html body .cpd-due-table tr{display:table-row !important;border:0 !important;margin:0 !important;padding:0 !important;}',
      'html body .cpd-pay-table th, html body .cpd-pay-table td, html body .cpd-due-table th, html body .cpd-due-table td{display:table-cell !important;white-space:nowrap;vertical-align:middle;text-align:left;}',
      'html body .cpd-pay-table td::before, html body .cpd-due-table td::before{content:none !important;}',
      'html body .cpd-pay-table td.cpd-num:nth-child(5){color:#008C30 !important;-webkit-text-fill-color:#008C30 !important;text-align:right;font-weight:800;}',
      'html body .cpd-pay-table td.cpd-num:nth-child(6){color:#b00000 !important;-webkit-text-fill-color:#b00000 !important;text-align:right;font-weight:800;}',
      'html body .cpay-page{background:#f4f6f8;}',
      'html body .cpd-panel{border:1px solid #e2e8f0;border-radius:12px;background:#fff;}',
      'html body .cpd-actions, html body .cpay-action-bar{display:flex !important;justify-content:center !important;align-items:center !important;height:auto !important;min-height:0 !important;padding:8px 0 2px !important;}',
      'html body #cpayConfirmBtn.cpd-submit{flex:0 0 auto !important;align-self:center !important;width:auto !important;min-width:168px !important;max-width:220px !important;height:40px !important;min-height:0 !important;max-height:40px !important;margin:0 auto !important;padding:0 16px !important;border-radius:8px !important;background:#0c6b34 !important;color:#fff !important;font-size:14px !important;font-weight:700 !important;line-height:1.2 !important;box-shadow:none !important;}',
      'html body #cpayConfirmBtn .ame-wait-label{font-size:14px !important;font-weight:700 !important;line-height:1.2 !important;color:#fff !important;}'
    ].join('');
    document.head.appendChild(historyCss);

    if (typeof window.cpaySay === 'function' && !window.cpaySay.__direct) {
      var say = window.cpaySay;
      var direct = function (message, opts) {
        opts = opts || {};
        if (opts.tone === 'ok' && typeof opts.after === 'function') {
          var box = document.getElementById('cpayNotice');
          if (box) box.hidden = true;
          opts.after();
          return;
        }
        say(message, opts);
      };
      direct.__direct = true;
      window.cpaySay = direct;
    }

    document.querySelectorAll('.cpay-money-input').forEach(function (el) {
      el.addEventListener('focus', function () {
        window.setTimeout(function () {
          try {
            el.select();
          } catch (e) {}
        }, 0);
      });
    });

    var amountChips = document.getElementById('cpayAmountChips');
    if (amountChips) {
      amountChips.addEventListener('click', function (e) {
        var btn = e.target.closest('[data-cpay-chip]');
        if (!btn || typeof amountInput === 'undefined' || !amountInput) return;
        var kind = btn.getAttribute('data-cpay-chip');
        var cur = parseFloat(amountInput.value || '0') || 0;
        var p = typeof window.cpayGetPicked === 'function' ? window.cpayGetPicked() : null;
        if (kind === 'full' && p) {
          var due = Math.max(0, Number(p.balance) || 0);
          amountInput.value = due > 0 ? String(due) : cur;
        } else {
          var add = parseFloat(kind) || 0;
          amountInput.value = String(cur + add);
        }
        amountInput.dispatchEvent(new Event('input', { bubbles: true }));
      });
    }

    document.querySelectorAll('[data-cpay-note]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        var note = document.getElementById('cpdNote');
        if (!note) return;
        note.value = btn.getAttribute('data-cpay-note') || '';
        note.focus();
      });
    });

    var pexToggle = document.getElementById('cpayPexToggle');
    var pexBody = document.getElementById('cpayPexBody');
    if (pexToggle && pexBody) {
      pexToggle.addEventListener('click', function () {
        var collapsed = pexBody.classList.toggle('is-collapsed');
        pexToggle.setAttribute('aria-expanded', collapsed ? 'false' : 'true');
      });
    }

    var whatsappStyle = document.getElementById('qaWhatsapp');
    if (whatsappStyle && whatsappStyle.tagName === 'A') {
      whatsappStyle.classList.add('cpay-btn-outline');
    }

    var nextDue = document.getElementById('nextDueInput');
    var payDate = document.getElementById('cpdPayDate');
    var customer = document.getElementById('customerSelect');
    var form = document.getElementById('paymentReceiveForm');
    if (!nextDue || !customer || !form) {
      return;
    }
    var weekday = null;
    var seenCustomer = '';
    var hint = document.createElement('p');
    hint.style.margin = '6px 0 0';
    hint.style.fontWeight = '800';
    hint.style.color = '#111';
    nextDue.insertAdjacentElement('afterend', hint);
    var weekNames = ['রবিবার', 'সোমবার', 'মঙ্গলবার', 'বুধবার', 'বৃহস্পতিবার', 'শুক্রবার', 'শনিবার'];

    function nextDate(from, day) {
      var parts = String(from || '').split('-');
      if (parts.length !== 3) return '';
      var date = new Date(Number(parts[0]), Number(parts[1]) - 1, Number(parts[2]));
      if (isNaN(date.getTime())) return '';
      var add = (day - date.getDay() + 7) % 7;
      if (add === 0) add = 7;
      date.setDate(date.getDate() + add);
      var month = String(date.getMonth() + 1).padStart(2, '0');
      var d = String(date.getDate()).padStart(2, '0');
      return date.getFullYear() + '-' + month + '-' + d;
    }

    function applyAuto() {
      if (nextDue.dataset.manual === '1' || weekday === null) {
        hint.textContent = weekday === null ? '' : ('নির্ধারিত বার: ' + weekNames[weekday] + '। তারিখ বদলালে সেটাই থাকবে।');
        return;
      }
      var base = payDate && payDate.value ? payDate.value : '';
      var value = nextDate(base, weekday);
      if (value) {
        nextDue.value = value;
        hint.textContent = 'নির্ধারিত বার ' + weekNames[weekday] + ' — পরের তারিখ নিজে থেকে বসানো হয়েছে।';
      }
    }

    nextDue.addEventListener('input', function () {
      nextDue.dataset.manual = nextDue.value ? '1' : '0';
    });
    nextDue.addEventListener('change', function () {
      nextDue.dataset.manual = nextDue.value ? '1' : '0';
    });
    if (payDate) {
      payDate.addEventListener('change', applyAuto);
    }
    form.addEventListener('submit', function () {
      applyAuto();
    }, true);

    window.setInterval(function () {
      if (customer.value === seenCustomer) return;
      seenCustomer = customer.value;
      weekday = null;
      hint.textContent = '';
      if (!seenCustomer) return;
      fetch('/modules/reports/pay_weekday.php?customer_id=' + encodeURIComponent(seenCustomer), { credentials: 'same-origin' })
        .then(function (res) { return res.json(); })
        .then(function (data) {
          if (!data || !data.ok || data.customer_id !== Number(seenCustomer) && String(data.customer_id) !== String(seenCustomer)) {
            return;
          }
          weekday = data.weekday === null || data.weekday === undefined ? null : Number(data.weekday);
          applyAuto();
        })
        .catch(function () {});
    }, 400);
  });
})();