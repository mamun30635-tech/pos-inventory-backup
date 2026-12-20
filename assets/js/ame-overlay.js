/**
 * গ্লোবাল পপআপ বন্ধ — × / বাতিল / Cancel (সব পেজ, লাইভ + ডেমো)
 */
(function () {
  'use strict';

  var CLOSE_SEL =
    '[data-ame-dismiss],[data-ame-close],[data-hr-close],[data-close],[data-eh-close],'
    + '[data-da-close],[data-due-info-close],[data-sale-keys-close],[data-ame-theme-close],'
    + '[data-pa-sheet-close],.ame-duty-x,#ameDutyClose,.ame-sale-keys-x,.eh-close,'
    + '.ame-pos-modal-x,.ame-due-edit-close,#ameDueEditClose,.ia-close,.pa-dp-x,'
    + '.pa-dp-act[data-act="cancel"],.modal-close,[data-dismiss="modal"],'
    + '.ame-pos-title-cancel,[data-ds-close],.ds-modal-x,.ds-modal-cancel';

  function hitClose(target) {
    if (!(target instanceof Element) || !target.closest) {
      return null;
    }
    if (target.matches(CLOSE_SEL)) {
      return target;
    }
    return target.closest(CLOSE_SEL);
  }

  function hideEl(el) {
    if (!el) {
      return;
    }
    if (el.id === 'ameDueInfoOverlay' || (el.classList && el.classList.contains('ame-due-info-overlay'))) {
      closeDueInfo();
      return;
    }
    if (el.classList && el.classList.contains('ame-due-info-card')) {
      closeDueInfo();
      return;
    }
    if (el.tagName === 'DIALOG' && el.open) {
      try {
        el.close();
      } catch (e) {
        /* noop */
      }
    }
    el.hidden = true;
    el.classList.remove('is-open', 'open', 'active', 'show');
    el.setAttribute('aria-hidden', 'true');
  }

  function closeDueEdit() {
    if (typeof window.closeEdit === 'function') {
      window.closeEdit();
      return true;
    }
    var o = document.getElementById('ameDueEditOverlay');
    if (o) {
      o.classList.remove('is-open');
      o.setAttribute('aria-hidden', 'true');
      return true;
    }
    return false;
  }

  function closeDueInfo() {
    if (typeof window.closeInfo === 'function') {
      window.closeInfo();
      return true;
    }
    var o = document.getElementById('ameDueInfoOverlay');
    if (!o) {
      return false;
    }
    o.classList.remove('is-open');
    o.setAttribute('aria-hidden', 'true');
    document.body.classList.remove('ame-due-info-open');
    document.documentElement.classList.remove('ame-due-info-open');
    var card = o.querySelector('.ame-due-info-card');
    if (card) {
      card.hidden = false;
      card.removeAttribute('hidden');
      card.removeAttribute('aria-hidden');
      card.style.display = '';
    }
    return true;
  }

  function closeDsModal() {
    if (typeof window.ameDsClose === 'function') {
      return !!window.ameDsClose();
    }
    var any = false;
    document.querySelectorAll('.ds-modal').forEach(function (el) {
      if (el.classList.contains('open')) {
        any = true;
      }
      el.classList.remove('open');
      el.setAttribute('aria-hidden', 'true');
    });
    document.body.classList.remove('ds-modal-on');
    document.documentElement.classList.remove('ds-modal-on');
    return any;
  }

  function closeHr() {
    if (typeof window.closeReturn === 'function') {
      window.closeReturn();
      return true;
    }
    var d = document.getElementById('hrDraw');
    if (d) {
      hideEl(d);
      return true;
    }
    return false;
  }

  function closeDuty() {
    var panel = document.getElementById('ameDutyPanel');
    var btn = document.getElementById('ameDutyBtn');
    if (panel) {
      hideEl(panel);
    }
    if (btn) {
      btn.setAttribute('aria-expanded', 'false');
    }
    return !!panel;
  }

  function closeSaleKeys() {
    var k = document.getElementById('ameSaleKeys');
    if (!k) {
      return false;
    }
    hideEl(k);
    return true;
  }

  function closeClockEdit() {
    var s = document.getElementById('ameClockEditSheet');
    if (!s) {
      return false;
    }
    hideEl(s);
    return true;
  }

  function closePosLayer(btn) {
    if (typeof window.ameClosePosLayer === 'function') {
      window.ameClosePosLayer(btn.getAttribute('data-ame-close') || 'all');
      return true;
    }
    var overlay = document.getElementById('amePosOverlay');
    if (overlay) {
      overlay.setAttribute('hidden', 'hidden');
    }
    return false;
  }

  function closePartnerSheet(btn) {
    var sheet = btn.closest('.pa-partner-sheet, [id*="PartnerSheet"], [data-pa-sheet]');
    if (sheet) {
      hideEl(sheet);
    }
    document.querySelectorAll('.pa-partner-sheet, .pa-sheet-overlay').forEach(hideEl);
    return true;
  }

  function closeEh(btn) {
    var draw = btn.closest('.eh-draw, #ehDraw, [data-eh-draw]');
    if (draw) {
      hideEl(draw);
      return true;
    }
    if (typeof window.ameEhClose === 'function') {
      window.ameEhClose();
      return true;
    }
    return false;
  }

  function closeGeneric(btn) {
    if (
      btn.hasAttribute('data-due-info-close')
      || btn.classList.contains('ame-due-info-x')
      || btn.classList.contains('ame-due-info-close')
    ) {
      return false;
    }
    if (btn.closest('.ds-modal')) {
      return closeDsModal();
    }
    var host =
      btn.closest('[role="dialog"], .ame-due-edit-card, .ame-sale-keys-card, .hr-panel, .bl-modal, .pos-customer-modal, dialog')
      || btn.closest('.ame-due-edit-overlay, .ame-sale-keys, #ameDutyPanel, #ameServiceNotice, .ia-overlay');
    if (host && host.classList && host.classList.contains('ame-due-info-card')) {
      return false;
    }
    if (host && host.id === 'ameServiceNotice') {
      hideEl(host);
      return true;
    }
    if (host) {
      var root = host.closest('.ame-due-edit-overlay, #hrDraw, .eh-draw, #ameSaleKeys, .bl-modal') || host;
      hideEl(root);
      return true;
    }
    return false;
  }

  function dispatchClose(btn) {
    if (btn.closest('.ame-cf-backdrop')) {
      return false;
    }

    if (btn.hasAttribute('data-ds-close') || btn.classList.contains('ds-modal-x') || btn.classList.contains('ds-modal-cancel')) {
      return closeDsModal();
    }
    if (btn.id === 'ameDueEditClose' || btn.classList.contains('ame-due-edit-close')) {
      return closeDueEdit();
    }
    if (
      btn.hasAttribute('data-due-info-close')
      || btn.classList.contains('ame-due-info-x')
      || btn.classList.contains('ame-due-info-close')
      || btn.id === 'ameDueInfoClose'
    ) {
      return closeDueInfo();
    }
    if (btn.id === 'hrClose' || btn.hasAttribute('data-hr-close')) {
      return closeHr();
    }
    if (btn.id === 'ameDutyClose' || btn.classList.contains('ame-duty-x')) {
      return closeDuty();
    }
    if (btn.id === 'ameClockEditClose') {
      return closeClockEdit();
    }
    if (btn.hasAttribute('data-sale-keys-close') || btn.classList.contains('ame-sale-keys-x')) {
      return closeSaleKeys();
    }
    if (btn.hasAttribute('data-ame-close') || btn.classList.contains('ame-pos-modal-x')) {
      return closePosLayer(btn);
    }
    if (typeof window.ameClosePosTitleEdit === 'function' && btn.classList.contains('ame-pos-title-cancel')) {
      window.ameClosePosTitleEdit();
      return true;
    }
    if (btn.hasAttribute('data-pa-sheet-close')) {
      return closePartnerSheet(btn);
    }
    if (btn.hasAttribute('data-eh-close') || btn.classList.contains('eh-close')) {
      return closeEh(btn);
    }
    if (btn.id === 'iaClose' || btn.classList.contains('ia-close')) {
      var ia = document.getElementById('iaPanel') || document.querySelector('.ia-overlay');
      if (ia) {
        hideEl(ia);
        return true;
      }
    }
    if (btn.id === 'ameServiceNoticeClose' || btn.classList.contains('ame-svc-notice-x')) {
      hideEl(document.getElementById('ameServiceNotice'));
      return true;
    }

    return closeGeneric(btn);
  }

  document.addEventListener(
    'click',
    function (e) {
      var btn = hitClose(e.target);
      if (!btn) {
        return;
      }
      if (dispatchClose(btn)) {
        e.preventDefault();
        e.stopPropagation();
        if (typeof e.stopImmediatePropagation === 'function') {
          e.stopImmediatePropagation();
        }
      }
    },
    true
  );

  document.addEventListener(
    'click',
    function (e) {
      var t = e.target;
      if (!(t instanceof Element)) {
        return;
      }
      if (t.classList.contains('ds-modal') && t.classList.contains('open')) {
        closeDsModal();
        return;
      }
      if (t.id === 'ameDueEditOverlay' && t.classList.contains('is-open')) {
        closeDueEdit();
        return;
      }
      if (t.id === 'ameDueInfoOverlay' && t.classList.contains('is-open')) {
        closeDueInfo();
        return;
      }
      if (t.id === 'hrDraw' && !t.hidden) {
        closeHr();
        return;
      }
      if (t.id === 'ameSaleKeys' && !t.hidden) {
        closeSaleKeys();
        return;
      }
      if (t.id === 'amePosOverlay' && !t.hasAttribute('hidden')) {
        if (typeof window.ameClosePosLayer === 'function') {
          window.ameClosePosLayer('all');
        }
        t.setAttribute('hidden', 'hidden');
      }
    },
    false
  );

  document.addEventListener('keydown', function (e) {
    if (e.key !== 'Escape' || e.defaultPrevented) {
      return;
    }
    if (closeDsModal()) {
      e.preventDefault();
      return;
    }
    var due = document.getElementById('ameDueEditOverlay');
    if (due && due.classList.contains('is-open')) {
      closeDueEdit();
      e.preventDefault();
      return;
    }
    var dueInfo = document.getElementById('ameDueInfoOverlay');
    if (dueInfo && dueInfo.classList.contains('is-open')) {
      closeDueInfo();
      e.preventDefault();
      return;
    }
    var keys = document.getElementById('ameSaleKeys');
    if (keys && !keys.hidden) {
      closeSaleKeys();
      e.preventDefault();
      return;
    }
    var duty = document.getElementById('ameDutyPanel');
    if (duty && duty.classList.contains('is-open')) {
      closeDuty();
      e.preventDefault();
    }
  });
})();