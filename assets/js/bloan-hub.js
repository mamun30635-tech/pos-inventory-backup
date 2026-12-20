/**
 * 10.98.1094 — ঋণ রুম: স্টেটমেন্ট লুকানো/খোলা, পেমেন্ট ফোকাস।
 */
(function () {
  'use strict';

  function focusPay() {
    var box = document.getElementById('blPayBox');
    if (!box) {
      return;
    }
    box.classList.add('bl-pay-focus');
    var amt = document.getElementById('blBoxAmount');
    setTimeout(function () {
      box.scrollIntoView({ behavior: 'smooth', block: 'start' });
      if (amt) {
        amt.focus({ preventScroll: true });
      }
    }, 80);
    setTimeout(function () {
      box.classList.remove('bl-pay-focus');
    }, 2400);
  }

  function stmtOpen(force) {
    var panel = document.getElementById('blBook');
    var body = document.getElementById('blStmtBody');
    var title = document.getElementById('blStmtTitle');
    var sub = document.getElementById('blStmtSubtitle');
  if (!body || !panel) {
      return false;
    }
    var open = force !== false;
    body.hidden = !open;
    panel.classList.toggle('bl-stmt-open', open);
    body.classList.toggle('bl-stmt-body-collapsed', !open);
    if (title) {
      title.setAttribute('aria-expanded', open ? 'true' : 'false');
    }
    if (sub) {
      sub.innerHTML = open
        ? 'লেনদেনের তালিকা খোলা — লুকাতে শিরোনামে আবার ট্যাপ করুন'
        : 'লেনদেনের তালিকা — দেখতে <b>দেখুন</b> বা শিরোনামে ট্যাপ করুন';
    }
    return open;
  }

  function stmtToggle() {
    var body = document.getElementById('blStmtBody');
    var open = body && body.hidden;
    stmtOpen(open);
    if (open) {
      var scroll = document.querySelector('.bl-stmt-scroll');
      if (scroll) {
        scroll.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
      }
    }
  }

  function stmtShare() {
    var url = window.location.href.split('#')[0] + '#blBook';
    var title = document.querySelector('.bl-room-head h1');
    var text = title ? title.textContent.trim() + ' — ঋণ স্টেটমেন্ট' : 'ঋণ স্টেটমেন্ট';
    if (navigator.share) {
      navigator.share({ title: text, text: text, url: url }).catch(function () {});
      return;
    }
    if (navigator.clipboard && navigator.clipboard.writeText) {
      navigator.clipboard.writeText(url).then(function () {
        window.alert('লিংক কপি হয়েছে।');
      }).catch(function () {
        window.prompt('লিংক কপি করুন:', url);
      });
      return;
    }
    window.prompt('লিংক কপি করুন:', url);
  }

  function bindStmt() {
    var panel = document.getElementById('blBook');
    if (!panel) {
      return;
    }
    stmtOpen(false);
    var title = document.getElementById('blStmtTitle');
    var view = document.getElementById('blStmtView');
    var share = document.getElementById('blStmtShare');
    if (title) {
      title.addEventListener('click', stmtToggle);
    }
    if (view) {
      view.addEventListener('click', function () {
        stmtOpen(true);
        var scroll = document.querySelector('.bl-stmt-scroll');
        if (scroll) {
          scroll.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
      });
    }
    if (share) {
      share.addEventListener('click', stmtShare);
    }
    if (window.location.hash === '#blBook') {
      stmtOpen(true);
    }
  }

  if (window.location.hash === '#blPayBox') {
    document.addEventListener('DOMContentLoaded', focusPay);
    window.addEventListener('load', focusPay);
  }

  function bindDupDel() {
    document.addEventListener(
      'click',
      function (ev) {
        var btn = ev.target && ev.target.closest ? ev.target.closest('[data-bl-dup-del]') : null;
        if (!btn) {
          return;
        }
        ev.preventDefault();
        ev.stopPropagation();
        var payN = parseInt(btn.getAttribute('data-pay-n') || '0', 10);
        var loanId = btn.getAttribute('data-loan-id') || '';
        if (payN > 0 || btn.classList.contains('bl-dup-del-locked')) {
          window.alert(
            'কার্ড #' +
              loanId +
              '-এ ' +
              payN +
              'টি পেমেন্ট আছে, তাই এখানে মুছা যাবে না।\n\n' +
              'যে কার্ডে শুধু ঋণ নেওয়া (কিস্তি নেই) সেটার লাল × চাপুন,\n' +
              'অথবা রুমে গিয়ে স্টেটমেন্ট থেকে পেমেন্ট বাতিল করে আবার চেষ্টা করুন।'
          );
          return;
        }
        if (!window.confirm('ডুপ্লিকেট কার্ড #' + loanId + ' মুছবেন? অ্যাকাউন্ট লেনদেনও ফিরিয়ে নেওয়া হবে।')) {
          return;
        }
        var form = btn.closest('form[data-bl-dup-form]');
        if (form) {
          form.submit();
        }
      },
      true
    );
  }

  document.addEventListener('DOMContentLoaded', function () {
    bindStmt();
    bindDupDel();
  });

  document.querySelectorAll('[data-bl-goto-pay]').forEach(function (btn) {
    btn.addEventListener('click', function (ev) {
      var box = document.getElementById('blPayBox');
      if (!box) {
        return;
      }
      ev.preventDefault();
      focusPay();
    });
  });
})();