/* 10.98.1397 — অঙ্ক লেখার সময় পুরো বিল আবার গোনা হয় না। আইডি ও প্লাস আগের মতোই। */
'use strict';

(function () {
  var BOX_ID = 'amePosServiceBox';
  var Z = '2147483000';
  var lock = false;
  var carry = null;
  var plusArmedUntil = 0;

  function isEnglish() {
    return typeof window.AME_LANG === 'string' && window.AME_LANG === 'en';
  }

  function descMsg(row, text, kind) {
    if (!row) {
      if (text) {
        window.alert(text);
      }
      return;
    }
    var wrap = row.querySelector('.ame-svc-desc-wrap') || row;
    var el = wrap.querySelector('.ame-svc-desc-msg');
    if (!el) {
      el = document.createElement('div');
      el.className = 'ame-svc-desc-msg';
      el.setAttribute('role', 'status');
      wrap.appendChild(el);
    }
    el.textContent = text || '';
    el.hidden = !text;
    el.style.color = kind === 'ok' ? '#15803d' : '#b91c1c';
  }

  function csrfToken(box) {
    var fromBox = box ? String(box.getAttribute('data-csrf') || '') : '';
    if (fromBox !== '') {
      return fromBox;
    }
    var hidden = document.getElementById('ameWorkDescCsrf');
    if (hidden && String(hidden.value || '') !== '') {
      return String(hidden.value);
    }
    if (typeof window.AME_CSRF_TOKEN === 'string' && window.AME_CSRF_TOKEN !== '') {
      return window.AME_CSRF_TOKEN;
    }
    return '';
  }

  function workDescApi(box) {
    var fromBox = box ? String(box.getAttribute('data-work-desc-api') || '') : '';
    if (fromBox !== '') {
      return fromBox;
    }
    return '/modules/sales/work_description_api.php';
  }

  function engineerRef(row) {
    var hidden = row.querySelector('.ame-svc-eng');
    var query = row.querySelector('.ame-svc-eng-q');
    var badge = row.querySelector('.ame-eng-id');
    var rawId = String((hidden && hidden.value) || '').trim();
    var id = /^\d+$/.test(rawId) ? Number(rawId) : 0;
    var code = String((query && query.value) || '').trim();
    var badgeText = String((badge && badge.textContent) || '').trim();
    if (badgeText === 'আইডি' || /^id$/i.test(badgeText)) {
      badgeText = '';
    }
    if (code === '') {
      code = badgeText;
    }
    if (!(id > 0) && /^\d+$/.test(code)) {
      id = Number(code);
    }
    return { id: id > 0 ? id : 0, code: code, rawId: rawId };
  }

  function normDesc(text) {
    return String(text || '').replace(/\s+/g, ' ').trim().toLowerCase();
  }

  function appendDescChip(row, text) {
    var box = row.querySelector('.ame-svc-presets');
    var type = row.querySelector('.ame-svc-type');
    if (!box) {
      return;
    }
    var saved = String(text || '').replace(/\s+/g, ' ').trim();
    if (saved === '') {
      return;
    }
    var key = normDesc(saved);
    var found = null;
    box.querySelectorAll('.ame-svc-preset').forEach(function (btn) {
      if (normDesc(btn.textContent) === key) {
        found = btn;
      }
    });
    box.querySelectorAll('.ame-svc-preset').forEach(function (btn) {
      btn.classList.toggle('is-on', btn === found);
    });
    if (!found) {
      found = document.createElement('button');
      found.type = 'button';
      found.className = 'ame-svc-preset';
      found.textContent = saved;
      found.addEventListener('mousedown', function (event) {
        event.preventDefault();
        if (type) {
          type.value = saved;
          type.dispatchEvent(new Event('input', { bubbles: true }));
        }
        box.querySelectorAll('.ame-svc-preset').forEach(function (node) {
          node.classList.toggle('is-on', node === found);
        });
      });
      box.insertBefore(found, box.firstChild);
    }
    box.hidden = false;
    if (typeof found.scrollIntoView === 'function') {
      found.scrollIntoView({ block: 'nearest' });
    }
  }

  function saveDescFallback(row, plus) {
    var ref = engineerRef(row);
    var type = row.querySelector('.ame-svc-type');
    var desc = type ? String(type.value || '').replace(/\s+/g, ' ').trim() : '';
    if (!(ref.id > 0) && ref.code === '') {
      descMsg(row, isEnglish()
        ? 'Choose an engineer, then tap +.'
        : 'আগে ইঞ্জিনিয়ার বাছুন, তারপর + চাপুন।', 'err');
      var query = row.querySelector('.ame-svc-eng-q');
      if (query) {
        query.focus();
      }
      return;
    }
    if (desc === '') {
      descMsg(row, isEnglish()
        ? 'Write a description, then tap +.'
        : 'বিবরণ লিখে + চাপুন।', 'err');
      if (type) {
        type.focus();
      }
      return;
    }
    var box = document.getElementById(BOX_ID);
    var csrf = csrfToken(box);
    if (csrf === '') {
      descMsg(row, isEnglish()
        ? 'Security check failed. Refresh the page.'
        : 'নিরাপত্তা যাচাই ব্যর্থ হয়েছে। পেজ রিফ্রেশ করুন।', 'err');
      return;
    }
    var body = new FormData();
    body.append('csrf_token', csrf);
    if (ref.id > 0) {
      body.append('engineer_id', String(ref.id));
    } else if (ref.rawId !== '') {
      body.append('engineer_id', ref.rawId);
    }
    if (ref.code !== '') {
      body.append('engineer_code', ref.code);
    }
    body.append('description', desc);
    if (plus) {
      plus.disabled = true;
    }
    fetch(workDescApi(box), {
      method: 'POST',
      body: body,
      credentials: 'same-origin',
      headers: {
        'Accept': 'application/json',
        'X-CSRF-Token': csrf,
        'X-Requested-With': 'fetch'
      }
    }).then(function (r) {
      return r.json().catch(function () {
        return {
          ok: false,
          message: isEnglish()
            ? 'Could not save the description.'
            : 'বিবরণ সেভ করা যায়নি।'
        };
      });
    }).then(function (data) {
      if (plus) {
        plus.disabled = false;
      }
      if (!data || !data.ok) {
        descMsg(row, (data && data.message) || (isEnglish()
          ? 'Could not save the description.'
          : 'বিবরণ সেভ করা যায়নি।'), 'err');
        return;
      }
      var saved = String(data.description || desc).replace(/\s+/g, ' ').trim();
      appendDescChip(row, saved);
      row.dispatchEvent(new CustomEvent('ame-refresh-work-desc', { bubbles: true }));
      if (type) {
        type.value = '';
        type.focus();
      }
      descMsg(row, data.duplicate
        ? (data.message || (isEnglish()
          ? 'This engineer already has that description.'
          : 'এই ইঞ্জিনিয়ারের এই বিবরণ আগেই আছে।'))
        : (data.message || (isEnglish() ? 'Description saved.' : 'বিবরণ সেভ হয়েছে।')),
      data.duplicate ? 'err' : 'ok');
    }).catch(function () {
      if (plus) {
        plus.disabled = false;
      }
      descMsg(row, isEnglish()
        ? 'Could not save the description.'
        : 'বিবরণ সেভ করা যায়নি।', 'err');
    });
  }

  function activatePlus(event) {
    var target = event.target;
    if (!target || !target.closest) {
      return;
    }
    var plus = target.closest('.ame-svc-desc-add');
    if (!plus || plus.disabled) {
      return;
    }
    var now = Date.now();
    if (now < plusArmedUntil) {
      event.preventDefault();
      event.stopPropagation();
      return;
    }
    plusArmedUntil = now + 700;
    event.preventDefault();
    event.stopPropagation();
    if (typeof event.stopImmediatePropagation === 'function') {
      event.stopImmediatePropagation();
    }
    var bill = plus.closest('.ame-pos-service-row');
    if (!bill) {
      return;
    }
    if (typeof window.ameSaveEngineerWorkDesc === 'function') {
      try {
        Promise.resolve(window.ameSaveEngineerWorkDesc(bill)).catch(function () {
          saveDescFallback(bill, plus);
        });
      } catch (err) {
        saveDescFallback(bill, plus);
      }
      return;
    }
    saveDescFallback(bill, plus);
  }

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
      + '#amePosServiceBox .ame-svc-presets{display:flex;flex-direction:column;gap:4px;max-height:min(72vh,720px);overflow-x:hidden;overflow-y:auto;visibility:visible;}'
      + '#amePosServiceBox .ame-svc-presets:not([hidden]){display:flex !important;visibility:visible !important;}'
      + '#amePosServiceBox .ame-svc-preset{display:block;flex:0 0 auto;width:100%;min-height:40px;padding:8px 10px;border:1px solid #d7dee8;border-radius:8px;background:#fff;color:#0f172a;font-size:15px;font-weight:800;text-align:center;visibility:visible;}'
      + '#amePosServiceBox .ame-svc-preset.is-on{background:#15803d;border-color:#15803d;color:#fff;}'
      + '#amePosServiceBox .ame-eng-search-wrap,#amePosServiceBox .ame-pos-service-row,#amePosServiceBox .ame-pos-service-grid{overflow:visible !important;}'
      + '#amePosServiceBox .ame-eng-id{display:flex;align-items:center;justify-content:center;width:100%;min-height:40px;margin:0;padding:0 8px;border:1px solid #cbd5e1;border-radius:8px;background:#f8fafc;color:#0f172a;font:800 13px/1.2 system-ui,sans-serif;letter-spacing:.02em;cursor:pointer;box-sizing:border-box;text-align:center;}'
      + '#amePosServiceBox .ame-eng-id.is-set{background:#15803d;color:#fff;border-color:#15803d;}'
      + '#amePosServiceBox .ame-eng-picked-name{display:none;margin:0;padding:2px 4px 4px;color:#0f172a;font-size:13px;font-weight:800;line-height:1.35;text-align:center;word-break:break-word;}'
      + '#amePosServiceBox .ame-eng-picked-name:not(:empty){display:block !important;visibility:visible !important;}'
      + '#amePosServiceBox .ame-eng-search-res.is-open{display:flex !important;visibility:visible !important;opacity:1 !important;pointer-events:auto !important;z-index:2147483000 !important;}'
      + '#amePosServiceBox .ame-svc-desc-add{width:42px;min-width:42px;height:40px;margin:0;padding:0;border:0;border-radius:8px;background:#15803d;color:#fff;font:700 24px/1 system-ui,sans-serif;cursor:pointer;}'
      + '#amePosServiceBox .ame-svc-desc-msg{margin:0;padding:6px 8px;border-radius:8px;background:#fff;color:#b91c1c;font-size:13px;font-weight:800;text-align:center;line-height:1.35;}'
      + '#amePosServiceBox .ame-pos-service-remove{width:34px;min-width:34px;height:40px;margin:0;padding:0;border:0;border-radius:8px;background:#b91c1c;color:#fff;font-weight:800;cursor:pointer;}'
      + '#amePosServiceBox .ame-eng-search-item{display:flex !important;align-items:center;gap:8px;}'
      + '#amePosServiceBox .ame-eng-id-badge{flex:0 0 auto;min-width:78px;padding:4px 6px;border-radius:6px;background:#0f172a;color:#fff;font:800 12px/1.2 system-ui,sans-serif;text-align:center;}'
      + '@media (min-width:700px){#amePosServiceBox .ame-pos-service-grid{grid-template-columns:minmax(110px,.8fr) minmax(0,1.5fr) minmax(90px,120px) 42px 34px !important;}#amePosServiceBox .ame-pos-service-grid .ame-eng-search-wrap,#amePosServiceBox .ame-pos-service-grid .ame-svc-desc-wrap,#amePosServiceBox .ame-pos-service-grid .ame-svc-amount{grid-column:auto;}}';
    document.head.appendChild(style);
  }

  function paintName(row) {
    var wrap = row.querySelector('.ame-eng-search-wrap');
    if (!wrap) {
      return;
    }
    var el = wrap.querySelector('.ame-eng-picked-name');
    if (!el) {
      el = document.createElement('div');
      el.className = 'ame-eng-picked-name';
      el.setAttribute('aria-live', 'polite');
      var res = wrap.querySelector('.ame-eng-search-res');
      if (res) {
        wrap.insertBefore(el, res);
      } else {
        wrap.appendChild(el);
      }
    }
    var name = String(
      (row && row.dataset.engName)
      || wrap.dataset.pickedName
      || wrap.getAttribute('data-picked-label')
      || ''
    ).trim();
    el.textContent = name;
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
      paintName(row);
      return;
    }
    if (btn.textContent !== 'আইডি') {
      btn.textContent = 'আইডি';
    }
    btn.classList.remove('is-set');
    if (id === '' && code === '') {
      row.dataset.engName = '';
      var wrap = row.querySelector('.ame-eng-search-wrap');
      if (wrap) {
        wrap.dataset.pickedName = '';
        wrap.setAttribute('data-picked-label', '');
      }
    }
    paintName(row);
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
        if (wrap && !wrap.querySelector('.ame-eng-picked-name')) {
          var nameEl = document.createElement('div');
          nameEl.className = 'ame-eng-picked-name';
          nameEl.setAttribute('aria-live', 'polite');
          var res = wrap.querySelector('.ame-eng-search-res');
          if (res) {
            wrap.insertBefore(nameEl, res);
          } else {
            wrap.appendChild(nameEl);
          }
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
      if (target.closest('.ame-eng-id')) {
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
        event.preventDefault();
        event.stopPropagation();
        var row = idBtn.closest('.ame-pos-service-row');
        var wrap = row && row.querySelector('.ame-eng-search-wrap');
        var query = wrap && wrap.querySelector('.ame-svc-eng-q');
        if (query) {
          try {
            query.focus();
          } catch (err) { /* ignore */ }
        }
        if (idBtn.dispatchEvent) {
          idBtn.dispatchEvent(new CustomEvent('ame-open-eng-list', {
            bubbles: true,
            cancelable: true
          }));
        }
        var res = wrap && wrap.querySelector('.ame-eng-search-res');
        if (res) {
          window.setTimeout(function () {
            if (res.classList.contains('is-open')) {
              place(res);
            }
          }, 0);
        }
        return;
      }
      if (target.closest('.ame-svc-desc-add')) {
        activatePlus(event);
      }
    }, true);
    box.addEventListener('pointerup', function (event) {
      var target = event.target;
      if (!target || !target.closest || !target.closest('.ame-svc-desc-add')) {
        return;
      }
      if (event.pointerType === 'mouse') {
        return;
      }
      activatePlus(event);
    }, true);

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
