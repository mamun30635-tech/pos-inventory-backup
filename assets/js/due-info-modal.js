/**
 * বকেয়া — ক্রেতার তথ্য পপআপ (ফিক্সড ওভারলে, কেন্দ্রের কার্ড — মোবাইল নিরাপদ)
 */
(function () {
  'use strict';
  if (window.AME_DUE_INFO_MODAL_BOOTED) {
    return;
  }
  window.AME_DUE_INFO_MODAL_BOOTED = true;

  var overlay = document.getElementById('ameDueInfoOverlay');
  if (!overlay || overlay.tagName !== 'DIV') {
    return;
  }

  var infoRows = document.getElementById('ameDueInfoRows');
  var infoErr = document.getElementById('ameDueInfoErr');
  var infoPhotoWrap = document.getElementById('ameDueInfoPhotoWrap');
  var infoPhoto = document.getElementById('ameDueInfoPhoto');
  var abortCtrl = null;
  var loadGen = 0;
  var lastFocus = null;

  function money(n) {
    return Number(n || 0).toFixed(0);
  }

  function infoRow(label, value) {
    var wrap = document.createElement('div');
    wrap.className = 'ame-due-info-row';
    var a = document.createElement('span');
    a.textContent = label;
    var b = document.createElement('span');
    b.textContent = value == null || value === '' ? '' : String(value);
    wrap.appendChild(a);
    wrap.appendChild(b);
    return wrap;
  }

  function infoPhoneRow(label, phone) {
    var wrap = infoRow(label, '');
    if (phone) {
      var link = document.createElement('a');
      link.href = 'tel:' + String(phone).replace(/\s+/g, '');
      link.textContent = phone;
      wrap.lastChild.appendChild(link);
    }
    return wrap;
  }

  function resetCard() {
    var card = overlay.querySelector('.ame-due-info-card');
    if (!card) {
      return;
    }
    card.hidden = false;
    card.removeAttribute('hidden');
    card.removeAttribute('aria-hidden');
    card.classList.remove('open', 'active', 'show');
    card.style.display = '';
    card.style.visibility = '';
  }

  function unlockPage() {
    document.body.classList.remove('ame-due-info-open');
    document.documentElement.classList.remove('ame-due-info-open');
    document.body.style.overflow = '';
    document.documentElement.style.overflow = '';
  }

  function closeInfo() {
    loadGen += 1;
    if (abortCtrl) {
      try {
        abortCtrl.abort();
      } catch (e) {
        /* noop */
      }
    }
    abortCtrl = null;
    overlay.classList.remove('is-open');
    overlay.setAttribute('aria-hidden', 'true');
    overlay.removeAttribute('aria-busy');
    unlockPage();
    resetCard();
    if (infoPhoto) {
      infoPhoto.removeAttribute('src');
    }
    if (infoPhotoWrap) {
      infoPhotoWrap.hidden = true;
    }
    if (lastFocus && typeof lastFocus.focus === 'function') {
      try {
        lastFocus.focus({ preventScroll: true });
      } catch (e2) {
        /* noop */
      }
    }
    lastFocus = null;
  }

  window.closeInfo = closeInfo;

  function closeSiblingModals() {
    var sms = document.getElementById('ameDueSmsOverlay');
    if (sms && sms.classList.contains('is-open')) {
      sms.classList.remove('is-open');
      sms.setAttribute('aria-hidden', 'true');
    }
    if (typeof window.closeEdit === 'function') {
      window.closeEdit();
    }
  }

  function paintCustomer(data) {
    if (!infoRows || !data || !data.customer) {
      return;
    }
    var c = data.customer;
    var code = c.code
      ? (String(c.code).slice(-1) === '/' ? c.code : c.code + '/')
      : (c.id + '/');
    infoRows.textContent = '';
    if (infoErr) {
      infoErr.hidden = true;
    }
    infoRows.appendChild(infoRow('আইডি', code));
    infoRows.appendChild(infoRow('নাম', c.name || ''));
    infoRows.appendChild(infoRow('পিতার নাম', c.father_name || ''));
    infoRows.appendChild(infoPhoneRow('মোবাইল', c.phone || ''));
    infoRows.appendChild(infoRow('ঠিকানা', c.address || ''));
    infoRows.appendChild(infoRow('দোকান', c.shop || ''));
    infoRows.appendChild(infoRow('জামিনদারের নাম', c.guarantor_name || ''));
    infoRows.appendChild(infoPhoneRow('জামিনদারের মোবাইল', c.guarantor_phone || ''));
    infoRows.appendChild(infoRow('NID', c.nid || ''));
    infoRows.appendChild(infoRow('পেশা', c.occupation || ''));
    infoRows.appendChild(
      infoRow('প্রত্যাশিত বাকি', c.next_due_amount != null ? money(c.next_due_amount) : '')
    );
    infoRows.appendChild(infoRow('বাকি', money(c.receivable)));
    var fileRow = infoRow('পিডিএফ/ছবি ফাইল', '');
    if (c.pdf_url) {
      var link = document.createElement('a');
      link.href = c.pdf_url;
      link.target = '_blank';
      link.rel = 'noopener';
      link.textContent = 'ফাইল দেখুন';
      fileRow.lastChild.appendChild(link);
    }
    infoRows.appendChild(fileRow);
    if (c.photo && infoPhoto && infoPhotoWrap) {
      infoPhoto.src = c.photo;
      infoPhotoWrap.hidden = false;
    }
  }

  function openInfo(id) {
    if (!id || !infoRows) {
      return;
    }
    lastFocus = document.activeElement instanceof HTMLElement ? document.activeElement : null;
    closeSiblingModals();
    loadGen += 1;
    var gen = loadGen;
    if (abortCtrl) {
      try {
        abortCtrl.abort();
      } catch (e) {
        /* noop */
      }
    }
    abortCtrl = typeof AbortController === 'function' ? new AbortController() : null;
    resetCard();
    overlay.classList.add('is-open');
    overlay.setAttribute('aria-hidden', 'false');
    overlay.setAttribute('aria-busy', 'true');
    document.body.classList.add('ame-due-info-open');
    infoRows.textContent = 'তথ্য আসছে...';
    if (infoErr) {
      infoErr.hidden = true;
      infoErr.textContent = '';
    }
    if (infoPhotoWrap) {
      infoPhotoWrap.hidden = true;
    }
    if (infoPhoto) {
      infoPhoto.removeAttribute('src');
    }

    var opts = { credentials: 'same-origin' };
    if (abortCtrl) {
      opts.signal = abortCtrl.signal;
    }

    fetch('/modules/customers/actions/customer_card.php?id=' + encodeURIComponent(id), opts)
      .then(function (res) {
        return res.json();
      })
      .then(function (data) {
        if (gen !== loadGen || !overlay.classList.contains('is-open')) {
          return;
        }
        abortCtrl = null;
        overlay.removeAttribute('aria-busy');
        if (!data || !data.ok || !data.customer) {
          infoRows.textContent = '';
          if (infoErr) {
            infoErr.hidden = false;
            infoErr.textContent = (data && data.message) ? data.message : 'তথ্য আসেনি।';
          }
          return;
        }
        paintCustomer(data);
      })
      .catch(function (err) {
        if (err && err.name === 'AbortError') {
          return;
        }
        if (gen !== loadGen || !overlay.classList.contains('is-open')) {
          return;
        }
        abortCtrl = null;
        overlay.removeAttribute('aria-busy');
        infoRows.textContent = '';
        if (infoErr) {
          infoErr.hidden = false;
          infoErr.textContent = 'সার্ভার এরর।';
        }
      });
  }

  window.openDueInfo = openInfo;

  overlay.addEventListener('click', function (e) {
    if (e.target === overlay) {
      closeInfo();
    }
  });

  document.addEventListener(
    'click',
    function (ev) {
      var t = ev.target;
      if (!t || !t.closest) {
        return;
      }
      if (t.closest('[data-due-info-close]')) {
        ev.preventDefault();
        closeInfo();
        return;
      }
      var infoBtn = t.closest('[data-due-info]');
      if (!infoBtn || infoBtn.closest('#ameDueInfoOverlay')) {
        return;
      }
      ev.preventDefault();
      openInfo(infoBtn.getAttribute('data-due-info'));
    },
    false
  );

  window.addEventListener('pageshow', function () {
    if (overlay.classList.contains('is-open')) {
      closeInfo();
    } else {
      unlockPage();
    }
  });
})();