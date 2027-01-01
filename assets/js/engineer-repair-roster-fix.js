/* 10.98.1397 — অঙ্ক লেখার সময় পুরো বিল আবার গোনা হয় না। আইডি ও প্লাস আগের মতোই। */
'use strict';

(function () {
  var BOX_ID = 'amePosServiceBox';
  var Z = '2147483000';
  var lock = false;
  var carry = null;

  function ensureStyle() {
    if (document.getElementById('ameEngBillUiStyle')) {
      return;
    }
    var style = document.createElement('style');
    style.id = 'ameEngBillUiStyle';
    style.textContent = ''
      + '#amePosServiceBox .ame-pos-service-grid{display:grid !important;grid-template-columns:minmax(0,1fr) 42px 34px !important;align-items:start !important;gap:8px !important;}'
      + '#amePosServiceBox .ame-pos-service-grid .ame-eng-search-wrap,#amePosServiceBox .ame-pos-service-grid .ame-svc-desc-wrap{grid-column:1/-1;min-width:0;}'
      + '#amePosServiceBox .ame-svc-desc-wrap{display:flex;flex-direction:column;gap:6px;min-width:0;}'
      + '#amePosServiceBox .ame-svc-desc-wrap .ame-svc-type{width:100%;min-height:40px;height:40px;margin:0;padding:0 10px;border:1px solid #cbd5e1;border-radius:8px;background:#fff;color:#0f172a;font-size:15px;font-weight:800;text-align:center;box-sizing:border-box;}'
      + '#amePosServiceBox .ame-svc-presets{display:flex;flex-direction:column;gap:4px;max-height:min(36vh,220px);overflow-x:hidden;overflow-y:auto;}'
      + '#amePosServiceBox .ame-svc-preset{width:100%;min-height:40px;padding:8px 10px;border:1px solid #d7dee8;border-radius:8px;background:#fff;color:#0f172a;font-size:15px;font-weight:800;text-align:center;}'
      + '#amePosServiceBox .ame-svc-preset.is-on{background:#15803d;border-color:#15803d;color:#fff;}'
      + '#amePosServiceBox .ame-eng-id{display:flex;align-items:center;justify-content:center;width:100%;min-height:40px;margin:0;padding:0 8px;border:1px solid #cbd5e1;border-radius:8px;background:#f8fafc;color:#0f172a;font:800 13px/1.2 system-ui,sans-serif;letter-spacing:.02em;cursor:pointer;box-sizing:border-box;text-align:center;}'
      + '#amePosServiceBox .ame-eng-id.is-set{background:#15803d;color:#fff;border-color:#15803d;}'
      + '#amePosServiceBox .ame-svc-desc-add{width:42px;min-width:42px;height:40px;margin:0;padding:0;border:0;border-radius:8px;background:#15803d;color:#fff;font:700 24px/1 system-ui,sans-serif;cursor:pointer;}'
      + '#amePosServiceBox .ame-pos-service-remove{width:34px;min-width:34px;height:40px;margin:0;padding:0;border:0;border-radius:8px;background:#b91c1c;color:#fff;font-weight:800;cursor:pointer;}'
      + '#amePosServiceBox .ame-eng-search-item{display:flex !important;align-items:center;gap:8px;}'
      + '#amePosServiceBox .ame-eng-id-badge{flex:0 0 auto;min-width:78px;padding:4px 6px;border-radius:6px;background:#0f172a;color:#fff;font:800 12px/1.2 system-ui,sans-serif;text-align:center;}'
      + '@media (min-width:700px){#amePosServiceBox .ame-pos-service-grid{grid-template-columns:minmax(110px,.8fr) minmax(0,1.5fr) minmax(90px,120px) 42px 34px !important;}#amePosServiceBox .ame-pos-service-grid .ame-eng-search-wrap,#amePosServiceBox .ame-pos-service-grid .ame-svc-desc-wrap,#amePosServiceBox .ame-pos-service-grid .ame-svc-amount{grid-column:auto;}}';
    document.head.appendChild(style);
  }

  function paintId(row) {
    var btn = row.querySelector('.ame-eng-id');
    if (!btn) {
      return;
    }
    var hidden = row.querySelector('.ame-svc-eng');
    var query = row.querySelector('.ame-svc-eng-q');
    var id = hidden ? String(hidden.value || '').trim() : '';
    var code = query ? String(query.value || '').trim() : '';
    if (id !== '' && code !== '') {
      if (btn.textContent !== code) {
        btn.textContent = code;
      }
      btn.classList.add('is-set');
      if (btn.getAttribute('aria-label') !== 'ইঞ্জিনিয়ার আইডি ' + code) {
        btn.setAttribute('aria-label', 'ইঞ্জিনিয়ার আইডি ' + code);
      }
      return;
    }
    if (btn.textContent !== 'আইডি') {
      btn.textContent = 'আইডি';
    }
    btn.classList.remove('is-set');
  }

  function decorate(box) {
    box.querySelectorAll('.ame-pos-service-row').forEach(function (row) {
      if (row.dataset.engBillUi !== '1') {
        row.dataset.engBillUi = '1';
        var wrap = row.querySelector('.ame-eng-search-wrap');
        if (wrap && !wrap.querySelector('.ame-eng-id')) {
          var badge = document.createElement('button');
          badge.type = 'button';
          badge.className = 'ame-eng-id';
          badge.textContent = 'আইডি';
          wrap.insertBefore(badge, wrap.firstChild);
        }
        if (!row.querySelector('.ame-svc-desc-add')) {
          var plus = document.createElement('button');
          plus.type = 'button';
          plus.className = 'ame-svc-desc-add';
          plus.textContent = '+';
          plus.setAttribute('aria-label', 'এই কর্মীর বিবরণ যোগ');
          var remove = row.querySelector('.ame-pos-service-remove');
          if (remove) {
            row.insertBefore(plus, remove);
          } else {
            row.appendChild(plus);
          }
        }
      }
      paintId(row);
    });
  }

  function tagListIds(res) {
    res.querySelectorAll('.ame-eng-search-item').forEach(function (item) {
      if (item.querySelector('.ame-eng-id-badge')) {
        return;
      }
      var small = item.querySelector('small');
      var text = small ? String(small.textContent || '') : '';
      var match = text.match(/[A-Za-z]{1,8}-\d+/);
      if (!match) {
        return;
      }
      var badge = document.createElement('span');
      badge.className = 'ame-eng-id-badge';
      badge.textContent = match[0];
      item.insertBefore(badge, item.firstChild);
    });
  }

  function anchorOf(res) {
    var wrap = res.closest('.ame-eng-search-wrap');
    var input = wrap ? wrap.querySelector('.ame-svc-eng-q') : null;
    var row = res.closest('.ame-pos-service-row');
    var anchor = (wrap && wrap.querySelector('.ame-eng-id')) || input;
    if (input) {
      var rect = input.getBoundingClientRect();
      if (rect.width < 8 || rect.height < 8) {
        anchor = (wrap && wrap.querySelector('.ame-eng-id'))
          || (row && (row.querySelector('.ame-svc-type') || row))
          || input;
      }
    }
    return anchor || input;
  }

  function place(res) {
    var anchor = anchorOf(res);
    if (!res || !anchor) {
      return;
    }
    tagListIds(res);
    var rect = anchor.getBoundingClientRect();
    var vw = window.innerWidth || document.documentElement.clientWidth || 0;
    var vh = window.innerHeight || document.documentElement.clientHeight || 0;
    var width = Math.min(Math.max(rect.width || 280, 280), Math.max(280, vw - 16));
    var left = Math.max(8, Math.min(rect.left || 8, Math.max(8, vw - width - 8)));
    var spaceBelow = vh - rect.bottom - 12;
    var spaceAbove = rect.top - 12;
    var openUp = spaceBelow < 140 && spaceAbove > spaceBelow;
    var maxH = Math.min(420, Math.max(120, openUp ? spaceAbove : spaceBelow));
    var top = openUp
      ? Math.max(8, rect.top - maxH - 4)
      : Math.max(8, Math.min(rect.bottom + 4, vh - maxH - 8));
    var sig = Math.round(left) + ':' + Math.round(top) + ':' + Math.round(width) + ':' + Math.round(maxH);
    if (res.dataset.placeSig === sig) {
      return;
    }

    res.style.setProperty('position', 'fixed', 'important');
    res.style.setProperty('left', Math.round(left) + 'px', 'important');
    res.style.setProperty('top', Math.round(top) + 'px', 'important');
    res.style.setProperty('right', 'auto', 'important');
    res.style.setProperty('bottom', 'auto', 'important');
    res.style.setProperty('width', Math.round(width) + 'px', 'important');
    res.style.setProperty('min-width', '240px', 'important');
    res.style.setProperty('max-width', 'min(420px, 92vw)', 'important');
    res.style.setProperty('max-height', Math.round(maxH) + 'px', 'important');
    res.style.setProperty('z-index', Z, 'important');
    res.style.setProperty('display', 'flex', 'important');
    res.style.setProperty('flex-direction', 'column', 'important');
    res.style.setProperty('flex-wrap', 'nowrap', 'important');
    res.style.setProperty('overflow-x', 'hidden', 'important');
    res.style.setProperty('overflow-y', 'auto', 'important');
    res.style.setProperty('overscroll-behavior', 'contain', 'important');
    res.style.setProperty('background', '#fff', 'important');
    res.style.setProperty('visibility', 'visible', 'important');
    res.style.setProperty('pointer-events', 'auto', 'important');
    res.style.setProperty('border', '1px solid #d1d5db', 'important');
    res.style.setProperty('border-radius', '8px', 'important');
    res.style.setProperty('box-shadow', '0 12px 28px rgba(17,24,39,0.18)', 'important');
    res.dataset.placeSig = Math.round(left) + ':' + Math.round(top) + ':' + Math.round(width) + ':' + Math.round(maxH);

    res.querySelectorAll('.ame-eng-search-item').forEach(function (item) {
      item.style.setProperty('width', '100%', 'important');
      item.style.setProperty('min-width', '0', 'important');
      item.style.setProperty('flex', '0 0 auto', 'important');
      item.style.setProperty('white-space', 'normal', 'important');
    });
  }

  function clearFixed(res) {
    if (!res || !res.dataset.placeSig) {
      return;
    }
    delete res.dataset.placeSig;
    [
      'position', 'left', 'top', 'right', 'bottom', 'width', 'min-width', 'max-width',
      'max-height', 'z-index', 'display', 'flex-direction', 'flex-wrap', 'overflow-x',
      'overflow-y', 'overscroll-behavior', 'background', 'visibility', 'pointer-events',
      'border', 'border-radius', 'box-shadow'
    ].forEach(function (prop) {
      res.style.removeProperty(prop);
    });
  }

  function sync(root) {
    if (lock) {
      return;
    }
    lock = true;
    try {
      var scope = root && root.querySelectorAll ? root : (document.getElementById(BOX_ID) || document);
      scope.querySelectorAll('.ame-eng-search-res').forEach(function (res) {
        if (res.classList.contains('is-open')) {
          place(res);
        } else {
          clearFixed(res);
        }
      });
    } finally {
      lock = false;
    }
  }

  function applyCarry(row) {
    var job = carry;
    carry = null;
    if (!job || !row) {
      return false;
    }
    var hidden = row.querySelector('.ame-svc-eng');
    var query = row.querySelector('.ame-svc-eng-q');
    var desc = row.querySelector('.ame-svc-type');
    if (hidden) {
      hidden.value = job.id;
    }
    if (query) {
      query.value = job.code;
    }
    paintId(row);
    if (desc) {
      desc.focus();
    }
    return true;
  }

  function watch() {
    var box = document.getElementById(BOX_ID);
    if (!box) {
      return;
    }
    ensureStyle();
    if (box.dataset.engListWatch === '1') {
      decorate(box);
      sync(box);
      return;
    }
    box.dataset.engListWatch = '1';
    decorate(box);
    sync(box);

    var queued = false;
    var painting = false;
    function schedule(doDecor) {
      if (painting) {
        return;
      }
      painting = true;
      try {
        if (doDecor) {
          decorate(box);
        }
        sync(box);
      } finally {
        painting = false;
      }
      if (queued) {
        return;
      }
      queued = true;
      window.requestAnimationFrame(function () {
        queued = false;
        if (painting || !box.querySelector('.ame-eng-search-res.is-open')) {
          return;
        }
        sync(box);
      });
    }

    function nodeMatters(node) {
      if (!node || node.nodeType !== 1) {
        return false;
      }
      if (node.classList.contains('ame-pos-service-row') || node.classList.contains('ame-eng-search-res') || node.classList.contains('ame-eng-search-item')) {
        return true;
      }
      return !!(node.querySelector && node.querySelector('.ame-pos-service-row, .ame-eng-search-res'));
    }

    new MutationObserver(function (records) {
      var doDecor = false;
      var doPlace = false;
      for (var i = 0; i < records.length; i++) {
        var rec = records[i];
        if (rec.type === 'attributes') {
          if (rec.target && rec.target.classList && rec.target.classList.contains('ame-eng-search-res')) {
            doPlace = true;
          }
          continue;
        }
        if (rec.target && rec.target.classList && rec.target.classList.contains('ame-eng-search-res')) {
          delete rec.target.dataset.placeSig;
          doPlace = true;
        }
        var added = rec.addedNodes;
        for (var n = 0; n < added.length; n++) {
          if (nodeMatters(added[n])) {
            doDecor = true;
            doPlace = true;
            break;
          }
        }
      }
      if (doDecor || doPlace) {
        schedule(doDecor);
      }
    }).observe(box, {
      attributes: true,
      childList: true,
      subtree: true,
      attributeFilter: ['class', 'hidden']
    });

    var amountTimer = 0;
    var pendingAmount = null;
    function paintServiceSum() {
      var sum = 0;
      var nodes = box.querySelectorAll('.ame-svc-amount');
      for (var i = 0; i < nodes.length; i++) {
        var n = parseFloat(nodes[i].value);
        if (n === n) {
          sum += n;
        }
      }
      sum = Math.round(sum * 100) / 100;
      var label = document.getElementById('ameServiceTotalLabel');
      if (label) {
        label.textContent = '৳' + sum.toFixed(2);
      }
      var hidden = document.getElementById('service_amount');
      if (hidden) {
        hidden.value = sum > 0 ? sum.toFixed(2) : '';
      }
    }
    function flushAmount() {
      var el = pendingAmount;
      pendingAmount = null;
      amountTimer = 0;
      if (!el || !el.isConnected) {
        return;
      }
      var ev = new Event('input', { bubbles: true });
      ev.ameAmountFlush = 1;
      el.dispatchEvent(ev);
    }
    box.addEventListener('input', function (event) {
      var target = event.target;
      if (!target || !target.classList || !target.classList.contains('ame-svc-amount')) {
        return;
      }
      if (event.ameAmountFlush) {
        return;
      }
      event.stopImmediatePropagation();
      pendingAmount = target;
      paintServiceSum();
      if (amountTimer) {
        window.clearTimeout(amountTimer);
      }
      amountTimer = window.setTimeout(flushAmount, 80);
    }, true);
    box.addEventListener('pointerdown', function (event) {
      var target = event.target;
      if (!amountTimer || (target && target.classList && target.classList.contains('ame-svc-amount'))) {
        return;
      }
      window.clearTimeout(amountTimer);
      flushAmount();
    }, true);
    box.addEventListener('keydown', function (event) {
      if (!amountTimer || event.key !== 'Enter') {
        return;
      }
      if (!event.target || !event.target.classList || !event.target.classList.contains('ame-svc-amount')) {
        return;
      }
      window.clearTimeout(amountTimer);
      flushAmount();
    }, true);
    box.addEventListener('focusout', function (event) {
      var target = event.target;
      if (!amountTimer || !target || !target.classList || !target.classList.contains('ame-svc-amount')) {
        return;
      }
      window.clearTimeout(amountTimer);
      flushAmount();
    }, true);

    box.addEventListener('focusin', function (event) {
      var target = event.target;
      if (target && target.classList && target.classList.contains('ame-svc-eng-q')) {
        schedule(false);
      }
    }, true);

    box.addEventListener('mousedown', function (event) {
      var target = event.target;
      if (!target || !target.closest) {
        return;
      }
      if (target.closest('.ame-eng-id') || target.closest('.ame-svc-desc-add')) {
        event.preventDefault();
      }
      if (!target.closest('.ame-eng-search-pick')) {
        return;
      }
      window.setTimeout(function () {
        decorate(box);
      }, 0);
    });

    box.addEventListener('input', function (event) {
      var target = event.target;
      if (!target || !target.closest) {
        return;
      }
      if (!target.classList.contains('ame-svc-eng-q') && !target.classList.contains('ame-svc-eng')) {
        return;
      }
      var row = target.closest('.ame-pos-service-row');
      if (row) {
        paintId(row);
      }
    });

    box.addEventListener('click', function (event) {
      var target = event.target;
      if (!target || !target.closest) {
        return;
      }
      var idBtn = target.closest('.ame-eng-id');
      if (idBtn) {
        var row = idBtn.closest('.ame-pos-service-row');
        var query = row && row.querySelector('.ame-svc-eng-q');
        if (query) {
          query.focus();
        }
        return;
      }
      var plus = target.closest('.ame-svc-desc-add');
      if (!plus) {
        return;
      }
      event.preventDefault();
      event.stopPropagation();
      var bill = plus.closest('.ame-pos-service-row');
      if (!bill) {
        return;
      }
      if (typeof window.ameSaveEngineerWorkDesc === 'function') {
        window.ameSaveEngineerWorkDesc(bill);
        return;
      }
      var hidden = bill.querySelector('.ame-svc-eng');
      var query = bill.querySelector('.ame-svc-eng-q');
      var desc = bill.querySelector('.ame-svc-type');
      if (!hidden || String(hidden.value || '').trim() === '') {
        if (query) {
          query.focus();
        }
        return;
      }
      if (desc) {
        desc.focus();
      }
    });

    document.addEventListener('click', function (event) {
      var target = event.target;
      if (!target || !target.closest || !target.closest('#ameAddServiceRow')) {
        return;
      }
      var openNewest = function () {
        var rows = document.querySelectorAll('#ameServiceRows .ame-pos-service-row');
        var row = rows.length ? rows[rows.length - 1] : null;
        if (!row) {
          return;
        }
        decorate(box);
        if (applyCarry(row)) {
          sync(box);
          return;
        }
        var hidden = row.querySelector('.ame-svc-eng');
        if (hidden && String(hidden.value || '').trim() !== '') {
          paintId(row);
          return;
        }
        var input = row.querySelector('.ame-svc-eng-q');
        if (!input) {
          return;
        }
        input.focus();
        sync(box);
      };
      window.setTimeout(openNewest, 0);
      window.setTimeout(openNewest, 50);
    });

    function syncOpen() {
      if (box.querySelector('.ame-eng-search-res.is-open')) {
        sync(box);
      }
    }
    window.addEventListener('resize', syncOpen, { passive: true });
    window.addEventListener('scroll', syncOpen, { passive: true, capture: true });
    box.addEventListener('scroll', syncOpen, { passive: true });
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', watch);
  } else {
    watch();
  }
})();
