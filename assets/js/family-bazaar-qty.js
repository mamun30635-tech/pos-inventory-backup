/**
 * 10.98.1102 — বাজার: পরিমাণ + একক + সম্পাদনা মোডেও মডাল।
 */
(function () {
  'use strict';

  var LS = 'ame_fam_bazaar_custom_units_v1';
  var modal;
  var unitModal;
  var targetQty;
  var targetUnit;
  var mQty;
  var mUnit;
  var mSave;
  var mUnitName;
  var mUnitSave;
  var savedList;

  function readCustom() {
    try {
      var raw = localStorage.getItem(LS);
      return raw ? JSON.parse(raw) : [];
    } catch (e) {
      return [];
    }
  }

  function writeCustom(list) {
    try {
      localStorage.setItem(LS, JSON.stringify(list));
    } catch (e2) {}
  }

  function allUnitSelects() {
    return document.querySelectorAll(
      '#bz-add select[name="unit"], #bz-add select[name="unit[]"], #bz-add .fam-form select[name="unit"]'
    );
  }

  function addUnitOption(sel, u) {
    if (!sel || !u) return;
    var exists = false;
    var i;
    for (i = 0; i < sel.options.length; i++) {
      if (sel.options[i].value === u) {
        exists = true;
        break;
      }
    }
    if (!exists) {
      var opt = document.createElement('option');
      opt.value = u;
      opt.textContent = u;
      sel.appendChild(opt);
    }
    sel.value = u;
  }

  function injectCustomOptions() {
    var customs = readCustom();
    allUnitSelects().forEach(function (sel) {
      customs.forEach(function (u) {
        if (u) addUnitOption(sel, u);
      });
    });
    renderSavedChips();
  }

  function renderSavedChips() {
    if (!savedList) return;
    savedList.innerHTML = '';
    var customs = readCustom();
    if (!customs.length) {
      savedList.innerHTML = '<span style="font-size:12px;color:#64748b;font-weight:600">এখনো কাস্টম ধরন নেই। উপরে লিখে যোগ করুন।</span>';
      return;
    }
    customs.forEach(function (u) {
      var b = document.createElement('button');
      b.type = 'button';
      b.className = 'fam-unit-chip';
      b.setAttribute('data-fam-unit-pick', u);
      b.textContent = u;
      savedList.appendChild(b);
    });
  }

  function findUnitSelect(fromEl) {
    var row = fromEl.closest('.bz-line') || fromEl.closest('form') || fromEl.closest('#bz-add');
    if (!row) return null;
    return row.querySelector('select[name="unit"], select[name="unit[]"]');
  }

  function openModal(btn) {
    if (!modal || !mQty || !mUnit) return;
    var wrap = btn.closest('.fam-qty-wrap');
    targetQty = wrap ? wrap.querySelector('input[name="qty"], input[name="qty[]"]') : null;
    targetUnit = targetQty ? findUnitSelect(targetQty) : null;
    mQty.value = targetQty ? targetQty.value : '';
    var u = targetUnit ? targetUnit.value : '';
    if (u === '' || u === 'একক বাছুন') u = 'কেজি';
    mUnit.value = u;
    modal.classList.add('open');
    modal.removeAttribute('hidden');
    document.documentElement.classList.add('fam-qty-modal-open');
    mQty.focus();
  }

  function openUnitModal(btn) {
    if (!unitModal || !mUnitName) return;
    var wrap = btn.closest('.fam-unit-wrap');
    targetUnit = wrap ? wrap.querySelector('select') : findUnitSelect(btn);
    targetQty = null;
    mUnitName.value = '';
    if (targetUnit && targetUnit.value && targetUnit.value !== 'একক বাছুন') {
      mUnitName.value = targetUnit.value;
    }
    renderSavedChips();
    unitModal.classList.add('open');
    unitModal.removeAttribute('hidden');
    document.documentElement.classList.add('fam-qty-modal-open');
    mUnitName.focus();
  }

  function closeModals() {
    if (modal) {
      modal.classList.remove('open');
      modal.setAttribute('hidden', 'hidden');
    }
    if (unitModal) {
      unitModal.classList.remove('open');
      unitModal.setAttribute('hidden', 'hidden');
    }
    document.documentElement.classList.remove('fam-qty-modal-open');
  }

  function saveUnitGlobally(u) {
    if (!u) return;
    var list = readCustom();
    if (list.indexOf(u) < 0) {
      list.push(u);
      writeCustom(list);
    }
    injectCustomOptions();
  }

  function applyModal() {
    var q = (mQty.value || '').trim();
    var u = (mUnit.value || '').trim();
    if (q === '') {
      window.alert('পরিমাণ লিখুন।');
      return;
    }
    if (u === '') u = 'কেজি';
    if (targetQty) targetQty.value = q;
    if (targetUnit) addUnitOption(targetUnit, u);
    if (mSave && mSave.checked) saveUnitGlobally(u);
    closeModals();
  }

  function applyUnitModal() {
    var u = (mUnitName.value || '').trim();
    if (u === '') {
      window.alert('পরিমাণের ধরন লিখুন (যেমন প্যাকেট, বস্তা)।');
      return;
    }
    if (targetUnit) addUnitOption(targetUnit, u);
    if (mUnitSave && mUnitSave.checked) saveUnitGlobally(u);
    closeModals();
  }

  function boot() {
    modal = document.getElementById('famQtyModal');
    unitModal = document.getElementById('famUnitModal');
    mQty = document.getElementById('famQtyModalQty');
    mUnit = document.getElementById('famQtyModalUnit');
    mSave = document.getElementById('famQtyModalSaveUnit');
    mUnitName = document.getElementById('famUnitModalName');
    mUnitSave = document.getElementById('famUnitModalSave');
    savedList = document.getElementById('famUnitSavedList');
    injectCustomOptions();

    document.addEventListener(
      'click',
      function (ev) {
        var qBtn = ev.target && ev.target.closest ? ev.target.closest('[data-fam-qty-plus]') : null;
        var uBtn = ev.target && ev.target.closest ? ev.target.closest('[data-fam-unit-plus]') : null;
        if (qBtn) {
          ev.preventDefault();
          ev.stopPropagation();
          openModal(qBtn);
          return;
        }
        if (uBtn) {
          ev.preventDefault();
          ev.stopPropagation();
          openUnitModal(uBtn);
        }
      },
      true
    );

    if (modal) {
      modal.querySelectorAll('[data-fam-qty-close]').forEach(function (el) {
        el.addEventListener('click', closeModals);
      });
      modal.addEventListener('click', function (ev) {
        if (ev.target === modal) closeModals();
      });
      var apply = document.getElementById('famQtyModalApply');
      if (apply) apply.addEventListener('click', applyModal);
      modal.querySelectorAll('[data-fam-qty-preset]').forEach(function (chip) {
        chip.addEventListener('click', function () {
          if (mQty) mQty.value = chip.getAttribute('data-q') || '';
          if (mUnit) mUnit.value = chip.getAttribute('data-u') || '';
        });
      });
    }

    if (unitModal) {
      unitModal.querySelectorAll('[data-fam-unit-close]').forEach(function (el) {
        el.addEventListener('click', closeModals);
      });
      unitModal.addEventListener('click', function (ev) {
        if (ev.target === unitModal) closeModals();
      });
      var uApply = document.getElementById('famUnitModalApply');
      if (uApply) uApply.addEventListener('click', applyUnitModal);
      unitModal.addEventListener('click', function (ev) {
        var chip = ev.target.closest('[data-fam-unit-pick]');
        if (!chip || chip.id === 'famUnitModalApply') return;
        var name = chip.getAttribute('data-fam-unit-pick') || chip.textContent || '';
        name = name.trim();
        if (!name) return;
        if (mUnitName) mUnitName.value = name;
        if (targetUnit) addUnitOption(targetUnit, name);
        if (mUnitSave && mUnitSave.checked) saveUnitGlobally(name);
        closeModals();
      });
    }
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', boot);
  } else {
    boot();
  }
})();