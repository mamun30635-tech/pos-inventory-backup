/**
 * Flying ৳. Global: triggerMoneyFlyAnimation(fromEl, toEl, amount, type)
 * Plays on pay-button click (visible immediately) and after success.
 */
(function (global) {
  'use strict';
  if (global.AmeMoneyFly && global.AmeMoneyFly.v === 3) return;

  var DURATION = 1100;
  var STAGGER = 70;
  var COUNT = 7;
  var layer = null;
  var vault = null;
  var lastPlay = 0;

  function reduced() {
    try {
      return !!(global.matchMedia && global.matchMedia('(prefers-reduced-motion: reduce)').matches);
    } catch (e) {
      return false;
    }
  }

  function elOf(v) {
    if (!v) return null;
    if (typeof v === 'string') {
      try { return document.querySelector(v); } catch (e) { return null; }
    }
    return v.nodeType === 1 ? v : null;
  }

  function accountFace(select) {
    var s = elOf(select);
    if (!s) return null;
    if (s.matches && s.matches('select')) {
      return s.closest('.cpay-account-field, .xf-box, .txn-field, .spay-grid > div, .cpd-field, label') || s;
    }
    return s;
  }

  function centerOf(node) {
    var r = node.getBoundingClientRect();
    var x = r.left + r.width / 2;
    var y = r.top + r.height / 2;
    if (!isFinite(x) || !isFinite(y) || (r.width < 2 && r.height < 2)) return null;
    return { x: x, y: y };
  }

  function pointOfEvent(e) {
    if (!e) return null;
    var x = e.clientX, y = e.clientY;
    if (typeof x !== 'number' || !isFinite(x)) return null;
    return { x: x, y: y };
  }

  function getLayer() {
    if (!layer || !document.body.contains(layer)) {
      layer = document.createElement('div');
      layer.className = 'ame-fly-layer';
      layer.setAttribute('aria-hidden', 'true');
      document.body.appendChild(layer);
    }
    return layer;
  }

  function getVault() {
    if (!vault || !document.body.contains(vault)) {
      vault = document.createElement('div');
      vault.className = 'ame-fly-vault';
      vault.setAttribute('aria-hidden', 'true');
      document.body.appendChild(vault);
    }
    return vault;
  }

  function showVault(type, amount) {
    var v = getVault();
    var theme = type === 'out' ? 'out' : (type === 'transfer' ? 'xfer' : 'in');
    v.className = 'ame-fly-vault is-on is-' + theme;
    var n = Number(amount);
    v.textContent = (isFinite(n) && n > 0 ? ('৳' + Math.round(n).toLocaleString('en-BD') + ' · ') : '') +
      (type === 'out' ? 'অ্যাকাউন্ট থেকে যাচ্ছে' : (type === 'transfer' ? 'ট্রান্সফার' : 'অ্যাকাউন্টে জমা'));
    return v;
  }

  function hideVault(ms) {
    setTimeout(function () {
      if (vault) vault.classList.remove('is-on');
    }, ms || 1400);
  }

  function highlight(node, type) {
    if (!node || !node.classList) return;
    node.classList.add('ame-fly-hit-' + (type === 'out' ? 'out' : (type === 'transfer' ? 'xfer' : 'in')));
    setTimeout(function () {
      node.classList.remove('ame-fly-hit-in', 'ame-fly-hit-out', 'ame-fly-hit-xfer');
    }, 900);
  }

  function parseTaka(text) {
    var t = String(text || '').replace(/[৳,\s]/g, '').replace('−', '-');
    if (/[•*]/.test(t)) return null;
    var n = parseFloat(t);
    return isFinite(n) ? n : null;
  }

  function formatTaka(n) {
    return '৳' + Number(n).toLocaleString('en-BD', { maximumFractionDigits: 2 });
  }

  function rollBalance(node, from, to, ms) {
    if (!node) return;
    var a = from == null ? parseTaka(node.textContent) : Number(from);
    var b = Number(to);
    if (!isFinite(a) || !isFinite(b)) {
      if (isFinite(b)) node.textContent = formatTaka(b);
      return;
    }
    var start = performance.now();
    var dur = ms || 600;
    function frame(now) {
      var p = Math.min(1, (now - start) / dur);
      node.textContent = formatTaka(a + (b - a) * (1 - Math.pow(1 - p, 3)));
      if (p < 1) requestAnimationFrame(frame);
    }
    requestAnimationFrame(frame);
  }

  function spawn(host, x, y, kind, theme) {
    var n = document.createElement('span');
    n.className = 'ame-fly-bit ame-fly-' + kind + ' ame-fly-' + theme;
    if (kind === 'coin') n.textContent = '৳';
    n.style.left = x + 'px';
    n.style.top = y + 'px';
    host.appendChild(n);
    return n;
  }

  function animateBit(bit, dx, dy, midX, midY, rot, delay) {
    var frames = [
      { transform: 'translate3d(0,0,0) scale(0.5) rotate(0deg)', opacity: 0 },
      { transform: 'translate3d(' + midX + 'px,' + midY + 'px,0) scale(1.15) rotate(' + rot + 'deg)', opacity: 1 },
      { transform: 'translate3d(' + dx + 'px,' + dy + 'px,0) scale(0.4) rotate(' + (rot * 1.3) + 'deg)', opacity: 0 }
    ];
    if (bit.animate) {
      bit.animate(frames, { duration: DURATION, delay: delay, easing: 'cubic-bezier(.22,1,.28,1)', fill: 'forwards' });
      return;
    }
    bit.style.transition = 'transform ' + DURATION + 'ms cubic-bezier(.22,1,.28,1), opacity ' + DURATION + 'ms ease';
    bit.style.opacity = '1';
    setTimeout(function () {
      bit.style.transform = 'translate3d(' + dx + 'px,' + dy + 'px,0) scale(0.4)';
      bit.style.opacity = '0';
    }, 20 + delay);
  }

  function playPath(fromEl, toEl, amount, type, opt) {
    opt = opt || {};
    var now = Date.now();
    if (now - lastPlay < 400 && !opt.force) return Promise.resolve(false);
    lastPlay = now;

    type = type || 'in';
    var theme = type === 'out' ? 'out' : (type === 'transfer' ? 'xfer' : 'in');
    var v = showVault(type, amount);
    var from = elOf(fromEl);
    var to = elOf(toEl) || v;
    if (!from) from = v;
    var a = centerOf(from) || pointOfEvent(opt.event) || { x: global.innerWidth / 2, y: global.innerHeight - 80 };
    var b = centerOf(to) || centerOf(v) || { x: global.innerWidth / 2, y: 80 };
    if (Math.abs(b.x - a.x) < 8 && Math.abs(b.y - a.y) < 8) {
      b = centerOf(v) || { x: global.innerWidth / 2, y: 72 };
      if (type === 'out') {
        a = b;
        b = centerOf(from) || { x: global.innerWidth / 2, y: global.innerHeight - 90 };
      }
    }

    highlight(from, type);
    hideVault(DURATION + COUNT * STAGGER + 200);

    var dx = b.x - a.x;
    var dy = b.y - a.y;
    var onDone = typeof opt.onDone === 'function' ? opt.onDone : null;

    if (opt.toBalanceEl && opt.toTo != null) rollBalance(opt.toBalanceEl, opt.toFrom, opt.toTo, DURATION);
    if (opt.fromBalanceEl && opt.fromTo != null) rollBalance(opt.fromBalanceEl, opt.fromFrom, opt.fromTo, DURATION);

    if (reduced()) {
      highlight(to, type);
      if (onDone) onDone();
      return Promise.resolve(true);
    }

    var host = getLayer();
    host.innerHTML = '';
    var arc = -Math.min(200, Math.abs(dx) * 0.32 + 90);

    for (var i = 0; i < COUNT; i++) {
      var kind = i % 3 === 0 ? 'note' : 'coin';
      var bit = spawn(host, a.x, a.y, kind, theme);
      var spread = (i - (COUNT - 1) / 2) * 26;
      animateBit(bit, dx, dy, dx / 2 + spread, dy / 2 + arc, (i % 2 ? 1 : -1) * (20 + i * 8), i * STAGGER);
    }

    var total = DURATION + (COUNT - 1) * STAGGER;
    return new Promise(function (resolve) {
      setTimeout(function () {
        highlight(to, type);
        if (host) host.innerHTML = '';
        if (onDone) onDone();
        resolve(true);
      }, total);
    });
  }

  function triggerMoneyFlyAnimation(fromEl, toEl, amount, type, opt) {
    return playPath(fromEl, toEl, amount, type || 'in', opt || {});
  }

  function amountFrom(form) {
    if (!form) return 0;
    var inp = form.querySelector('#amountInput, #xfAmount, #spAmount, input[name="amount"]');
    return inp ? parseFloat(inp.value || '0') || 0 : 0;
  }

  function formOk(form, btn) {
    if (btn && btn.disabled) return false;
    if (!form || typeof form.checkValidity !== 'function') return true;
    return form.checkValidity();
  }

  function planFromButton(btn, e) {
    var form = (btn && (btn.form || btn.closest('form'))) || document.querySelector('#paymentReceiveForm, #xfForm, #spForm, form.txn-form');
    var amt = amountFrom(form);
    if (btn && (btn.id === 'cpayConfirmBtn' || (form && form.id === 'paymentReceiveForm'))) {
      return {
        from: document.querySelector('.cpay-customer-card') || btn,
        to: accountFace(document.getElementById('accountSelect')) || document.getElementById('cpayAccountBalanceChip'),
        amount: amt, type: 'in'
      };
    }
    if (btn && (btn.id === 'spSave' || (btn.getAttribute && btn.getAttribute('name') === 'intent' && btn.value === 'pay'))) {
      if (btn.value === 'draft') return null;
      return { from: accountFace(document.getElementById('spAccount')), to: btn, amount: amt, type: 'out' };
    }
    if (btn && btn.classList && btn.classList.contains('xf-go')) {
      return { from: document.querySelector('.xf-from'), to: document.querySelector('.xf-to'), amount: amt, type: 'transfer' };
    }
    if (form && form.classList && form.classList.contains('txn-form')) {
      var kind = (form.querySelector('input[name="txn_type"]:checked') || {}).value === 'debit' ? 'out' : 'in';
      var acc = accountFace(form.querySelector('select[name="account_id"]'));
      var sub = form.querySelector('.txn-submit') || btn;
      return kind === 'out' ? { from: acc, to: sub, amount: amt, type: 'out' } : { from: sub, to: acc, amount: amt, type: 'in' };
    }
    if (btn && (btn.id === 'amePosCompleteBtn' || (btn.classList && btn.classList.contains('ame-pos-complete')) || /submitFinalSale/.test(String(btn.getAttribute('onclick') || '')))) {
      if (typeof global.amePosIsDraftMemo === 'function' && global.amePosIsDraftMemo()) return null;
      return posReceivePlan(btn, e);
    }
    return { from: btn, to: null, amount: amt, type: 'in', event: e };
  }

  function posReceivePlan(btn, e) {
    var paid = document.getElementById('deskPaid');
    var paid2 = document.getElementById('deskPaid2');
    var tot = document.getElementById('posPaymentTotal');
    var amt = (paid ? parseFloat(paid.value || '0') || 0 : 0) + (paid2 ? parseFloat(paid2.value || '0') || 0 : 0);
    if (!(amt > 0) && tot) {
      var t = parseTaka(tot.textContent);
      if (t) amt = t;
    }
    var from = paid || document.querySelector('.ame-desk-grand') || document.querySelector('#amePosPay') || btn;
    var to = accountFace(document.getElementById('deskPayMethod'))
      || document.querySelector('.ame-desk-paybox')
      || accountFace(document.querySelector('.pos-payment-account'))
      || document.querySelector('.pos-payment-panel');
    return { from: from, to: to, amount: amt, type: 'in', event: e };
  }

  function playPlan(plan, e) {
    if (!plan) return;
    triggerMoneyFlyAnimation(plan.from, plan.to, plan.amount, plan.type, { event: e || plan.event, force: true });
  }

  document.addEventListener('click', function (e) {
    var t = e.target;
    if (!t || !t.closest) return;
    var btn = t.closest('#cpayConfirmBtn, #spSave, #amePosCompleteBtn, .ame-pos-complete, .xf-go, .txn-submit, [data-ame-fly-trigger], button[onclick*="submitFinalSale"]');
    if (!btn) return;
    if (btn.id === 'spSave' && btn.value && btn.value !== 'pay') return;
    var form = btn.form || btn.closest('form');
    if (form && !formOk(form, btn)) return;
    playPlan(planFromButton(btn, e), e);
  }, true);

  document.addEventListener('submit', function (e) {
    var form = e.target;
    if (!form || !form.querySelector) return;
    var sub = e.submitter || form.querySelector('#cpayConfirmBtn, #spSave, .xf-go, .txn-submit, button[type="submit"]');
    if (sub && sub.value === 'draft') return;
    if (form.id === 'paymentReceiveForm' || form.id === 'xfForm' || form.id === 'spForm' || (form.classList && form.classList.contains('txn-form'))) {
      playPlan(planFromButton(sub, e), e);
    }
  }, true);

  function onReady(fn) {
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', fn);
    else fn();
  }
  onReady(function () {
    document.addEventListener('ame:money-fly', function (e) {
      var form = e.target && e.target.closest ? e.target.closest('form') : document.getElementById('paymentReceiveForm');
      var btn = document.getElementById('cpayConfirmBtn');
      playPlan(planFromButton(btn || form, e), e);
    }, true);
    if (document.querySelector('.xf-flash.ok')) {
      setTimeout(function () {
        triggerMoneyFlyAnimation('.xf-from', '.xf-to', 0, 'transfer', { force: true });
      }, 200);
    }
  });

  var api = {
    v: 3,
    posReceivePlan: posReceivePlan,
    ready: true,
    play: playPath,
    trigger: triggerMoneyFlyAnimation,
    triggerMoneyFlyAnimation: triggerMoneyFlyAnimation,
    rollBalance: rollBalance,
    highlight: highlight,
    accountFace: accountFace
  };
  global.AmeMoneyFly = api;
  global.triggerMoneyFlyAnimation = triggerMoneyFlyAnimation;
  global.APFly = { play: function (a, b, k) { return playPath(a, b, 0, k || 'in', { force: true }); } };
})(window);
