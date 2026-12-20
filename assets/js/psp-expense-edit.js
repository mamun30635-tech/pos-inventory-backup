/* 10.98.1060 — খরচ সম্পাদনা: তাৎক্ষণিক মোডাল, সংরক্ষণের পর DOM প্যাচ (পুরো পেজ রিলোড নয়) */
(function () {
  'use strict';
  var stage = document.getElementById('pspStage');
  if (!stage || stage.getAttribute('data-exp-edit') !== '1') return;

  var api = stage.getAttribute('data-exp-api') || '';
  var csrf = stage.getAttribute('data-csrf') || '';
  var stmtYm = stage.getAttribute('data-stmt-ym') || '';
  var partnerIds = (stage.getAttribute('data-partner-ids') || '').split(',').filter(Boolean);
  var modal = document.getElementById('pspExpModal');
  var inpDesc = document.getElementById('pspExpDesc');
  var inpAmt = document.getElementById('pspExpAmt');
  var errEl = document.getElementById('pspExpErr');
  var btnSave = document.getElementById('pspExpSave');
  var btnCancel = document.getElementById('pspExpCancel');
  var activeId = 0;
  var activeRow = null;
  var busy = false;
  var openGate = 0;
  var saveGate = 0;
  var DEBOUNCE_MS = 300;

  function parseAmt(raw) {
    return String(raw || '').replace(/[^\d.,]/g, '').replace(/,/g, '');
  }

  function showErr(msg) {
    if (!errEl) return;
    if (msg) {
      errEl.textContent = msg;
      errEl.hidden = false;
    } else {
      errEl.textContent = '';
      errEl.hidden = true;
    }
  }

  function openModalUi() {
    if (!modal) return;
    modal.hidden = false;
    modal.classList.add('psp-exp-open');
    document.documentElement.style.overflow = 'hidden';
  }

  function closeModal() {
    if (modal) {
      modal.hidden = true;
      modal.classList.remove('psp-exp-open', 'psp-exp-saving');
    }
    document.documentElement.style.overflow = '';
    activeId = 0;
    activeRow = null;
    showErr('');
  }

  function openForRow(tr) {
    if (!modal || !tr || busy) return;
    var now = Date.now();
    if (now - openGate < DEBOUNCE_MS) return;
    openGate = now;
    activeId = parseInt(tr.getAttribute('data-expense-id') || '0', 10);
    if (activeId < 1) return;
    activeRow = tr;
    var desc = tr.getAttribute('data-exp-desc') || '';
    if (desc === '—') desc = '';
    var amt = parseAmt(tr.getAttribute('data-exp-amt') || '');
    if (inpDesc) inpDesc.value = desc;
    if (inpAmt) inpAmt.value = amt;
    showErr('');
    openModalUi();
    requestAnimationFrame(function () {
      if (inpDesc) inpDesc.focus();
    });
  }

  stage.addEventListener('click', function (e) {
    var t = e.target;
    if (!t || !t.closest) return;
    var cell = t.closest('.psp-exp-editable');
    if (!cell) return;
    e.preventDefault();
    var tr = cell.closest('tr.psp-exp-row');
    if (tr) openForRow(tr);
  });

  stage.addEventListener('keydown', function (e) {
    if (e.key !== 'Enter' && e.key !== ' ') return;
    var t = e.target;
    if (!t || !t.classList || !t.classList.contains('psp-exp-editable')) return;
    e.preventDefault();
    var tr = t.closest('tr.psp-exp-row');
    if (tr) openForRow(tr);
  });

  if (btnCancel) btnCancel.addEventListener('click', closeModal);
  if (modal) {
    modal.addEventListener('click', function (e) {
      if (e.target === modal) closeModal();
    });
  }

  function setFlowValue(key, text) {
    var box = document.querySelector('.psp-flow-box.key-' + key);
    if (!box) return;
    var v = box.querySelector('.psp-flow-v');
    if (v) v.textContent = text;
  }

  function patchRow(tr, row) {
    if (!tr || !row) return;
    var desc = row.description || '';
    tr.setAttribute('data-exp-desc', desc);
    tr.setAttribute('data-exp-amt', String(row.amount != null ? row.amount : ''));
    var descEl = tr.querySelector('.psp-exp-desc .pcl');
    if (descEl) descEl.textContent = desc !== '' ? desc : '—';
    var amtCell = tr.querySelector('.psp-exp-amt');
    if (amtCell) amtCell.textContent = row.amount_label || '';
    var shares = row.shares || {};
    tr.querySelectorAll('td[data-partner-id]').forEach(function (td) {
      var pid = td.getAttribute('data-partner-id');
      if (pid && shares[pid] != null) td.textContent = shares[pid];
    });
    tr.classList.add('psp-exp-flash');
    setTimeout(function () { tr.classList.remove('psp-exp-flash'); }, 900);
  }

  function patchTotals(totals) {
    if (!totals) return;
    var grand = totals.total_exp_label_bn || totals.total_exp_label || '';
    var shareLbl = totals.exp_share_labels_bn || totals.exp_share_labels || {};
    stage.querySelectorAll('table.pst-table').forEach(function (tbl) {
      if (!tbl.querySelector('tr.psp-exp-row')) return;
      var tr = tbl.querySelector('tr.pst-trow');
      if (!tr) return;
      tbl.querySelectorAll('tr.pst-trow td.num.neg b').forEach(function (b) {
        var cell = b.closest('td');
        if (cell && cell.querySelector('.pst-sum-k')) b.textContent = grand;
      });
      var pi = 0;
      tr.querySelectorAll('td.psh').forEach(function (td) {
        var pid = partnerIds[pi++];
        if (pid && shareLbl[pid] != null) {
          var bx = td.querySelector('b');
          (bx || td).textContent = shareLbl[pid];
        }
      });
    });
    stage.querySelectorAll('.psp-sec.exp tfoot td.num.neg').forEach(function (td) {
      if (!td.classList.contains('psh')) td.textContent = grand;
    });
    stage.querySelectorAll('.psp-sec.exp tfoot td.psh').forEach(function (td, i) {
      var pid = partnerIds[i];
      if (pid && shareLbl[pid] != null) td.textContent = shareLbl[pid];
    });
  }

  function recalcPageExpenseSubtotals() {
    stage.querySelectorAll('table.pst-table tbody').forEach(function (tbody) {
      var hasExp = tbody.querySelector('tr.psp-exp-row');
      if (!hasExp) return;
      var ptrow = tbody.querySelector('tr.pst-ptrow');
      if (!ptrow) return;
      var sum = 0;
      var sh = {};
      partnerIds.forEach(function (pid) { sh[pid] = 0; });
      tbody.querySelectorAll('tr.psp-exp-row').forEach(function (tr) {
        var amt = parseFloat(tr.getAttribute('data-exp-amt') || '0') || 0;
        sum += amt;
        tr.querySelectorAll('td[data-partner-id]').forEach(function (td) {
          var pid = td.getAttribute('data-partner-id');
          var raw = String(td.textContent || '').replace(/[^\d.,−-]/g, '').replace(/,/g, '').replace('−', '-');
          var v = parseFloat(raw) || 0;
          if (pid) sh[pid] = (sh[pid] || 0) + Math.abs(v);
        });
      });
      sum = Math.round(sum * 100) / 100;
      var amtTd = ptrow.querySelector('td.num.neg b');
      if (amtTd) amtTd.textContent = '−৳' + sum.toFixed(2);
      var cols = ptrow.querySelectorAll('td.psh');
      partnerIds.forEach(function (pid, i) {
        if (!cols[i]) return;
        var v = Math.round((sh[pid] || 0) * 100) / 100;
        var b = cols[i].querySelector('b');
        (b || cols[i]).textContent = '−৳' + v.toFixed(2);
      });
    });
  }

  function applyPatch(patch) {
    if (!patch) return;
    if (patch.row && activeRow) {
      patchRow(activeRow, patch.row);
    } else if (patch.row) {
      var id = String(patch.row.id || '');
      stage.querySelectorAll('tr.psp-exp-row[data-expense-id="' + id + '"]').forEach(function (tr) {
        patchRow(tr, patch.row);
      });
    }
    patchTotals(patch.totals);
    var flow = patch.flow || {};
    Object.keys(flow).forEach(function (k) { setFlowValue(k, flow[k]); });
    recalcPageExpenseSubtotals();
    try {
      window.dispatchEvent(new CustomEvent('psp-statement-dirty'));
    } catch (e) { /* পুরনো ব্রাউজার */ }
  }

  function save() {
    if (busy || activeId < 1 || !api) return;
    var now = Date.now();
    if (now - saveGate < DEBOUNCE_MS) return;
    saveGate = now;
    var desc = inpDesc ? inpDesc.value.trim() : '';
    var amt = parseAmt(inpAmt ? inpAmt.value : '');
    if (amt === '' || isNaN(parseFloat(amt)) || parseFloat(amt) <= 0) {
      showErr('সঠিক টাকার পরিমাণ লিখুন।');
      return;
    }
    busy = true;
    if (btnSave) btnSave.disabled = true;
    if (modal) modal.classList.add('psp-exp-saving');
    showErr('');
    var body = new URLSearchParams();
    body.set('action', 'update_expense');
    body.set('csrf_token', csrf);
    body.set('id', String(activeId));
    body.set('description', desc);
    body.set('amount', amt);
    if (stmtYm) body.set('month', stmtYm);
    fetch(api, {
      method: 'POST',
      body: body,
      credentials: 'same-origin',
      headers: { Accept: 'application/json', 'X-CSRF-Token': csrf }
    })
      .then(function (r) {
        return r.json().catch(function () { return { ok: false, error: 'parse' }; }).then(function (j) {
          return { status: r.status, data: j };
        });
      })
      .then(function (res) {
        if (res.data && res.data.ok) {
          applyPatch(res.data.patch);
          closeModal();
          return;
        }
        var msg = 'সংরক্ষণ ব্যর্থ।';
        if (res.data && res.data.error === 'closed') msg = 'মাস বন্ধ — সম্পাদনা করা যাবে না।';
        else if (res.data && res.data.error === 'csrf') msg = 'সেশন মেয়াদ শেষ — পেজ রিফ্রেশ করুন।';
        else if (res.data && res.data.message) msg = res.data.message;
        showErr(msg);
      })
      .catch(function () {
        showErr('নেটওয়ার্ক ত্রুটি — আবার চেষ্টা করুন।');
      })
      .finally(function () {
        busy = false;
        if (btnSave) btnSave.disabled = false;
        if (modal) modal.classList.remove('psp-exp-saving');
      });
  }

  if (btnSave) btnSave.addEventListener('click', save);
  if (inpAmt) {
    inpAmt.addEventListener('keydown', function (e) {
      if (e.key === 'Enter') save();
    });
  }
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape' && modal && !modal.hidden) closeModal();
  });
})();