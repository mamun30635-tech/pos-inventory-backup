/* 10.98.1061 — মাসিক সাবেক কার্ড: প্রিন্ট · শেয়ার · WhatsApp · কপি */
(function () {
  'use strict';
  var root = document.getElementById('paSabekHistory');
  if (!root) return;

  function cardFrom(el) {
    return el && el.closest ? el.closest('.pa-sabek-month') : null;
  }

  function shareText(card) {
    return (card.getAttribute('data-share-text') || '').trim();
  }

  function stmtHref(card) {
    return card.getAttribute('data-stmt-href') || '';
  }

  function printHref(card) {
    return card.getAttribute('data-print-href') || (stmtHref(card) + (stmtHref(card).indexOf('?') >= 0 ? '&' : '?') + 'print=1');
  }

  function note(msg) {
    if (!msg) return;
    try {
      window.dispatchEvent(new CustomEvent('pa-toast', { detail: { msg: msg } }));
    } catch (e) { /* noop */ }
    var live = document.getElementById('paSabekToast');
    if (!live) {
      live = document.createElement('p');
      live.id = 'paSabekToast';
      live.className = 'pa-sabek-toast no-print';
      live.setAttribute('role', 'status');
      root.appendChild(live);
    }
    live.textContent = msg;
    live.hidden = false;
    clearTimeout(live._t);
    live._t = setTimeout(function () { live.hidden = true; }, 3200);
  }

  function copyText(text) {
    if (!text) {
      note('কপির জন্য লেখা নেই।');
      return;
    }
    if (navigator.clipboard && navigator.clipboard.writeText) {
      navigator.clipboard.writeText(text).then(function () { note('লেখা কপি হয়েছে।'); }, function () { note('কপি হয়নি।'); });
      return;
    }
    var t = document.createElement('textarea');
    t.value = text;
    t.style.cssText = 'position:fixed;left:-9999px';
    document.body.appendChild(t);
    t.select();
    try {
      document.execCommand('copy');
      note('লেখা কপি হয়েছে।');
    } catch (err) {
      note('কপি হয়নি।');
    }
    document.body.removeChild(t);
  }

  function printCard(card) {
    document.body.classList.add('pa-sabek-print-mode');
    card.classList.add('pa-sabek-print-focus');
    var done = function () {
      document.body.classList.remove('pa-sabek-print-mode');
      card.classList.remove('pa-sabek-print-focus');
    };
    var after = function () {
      window.removeEventListener('afterprint', after);
      done();
    };
    window.addEventListener('afterprint', after);
    window.print();
    setTimeout(function () {
      if (document.body.classList.contains('pa-sabek-print-mode')) done();
    }, 1500);
  }

  function openStmt(href) {
    if (!href) return;
    window.open(href, '_blank', 'noopener');
  }

  root.addEventListener('click', function (e) {
    var btn = e.target.closest ? e.target.closest('[data-pa-sabek-act]') : null;
    if (!btn) return;
    if (btn.tagName === 'A' && btn.getAttribute('data-pa-sabek-act') == null) return;
    var act = btn.getAttribute('data-pa-sabek-act');
    if (!act) return;
    var card = cardFrom(btn);
    if (!card) return;
    e.preventDefault();
    e.stopPropagation();
    var text = shareText(card);
    if (act === 'print-card') {
      printCard(card);
      return;
    }
    if (act === 'print-full') {
      openStmt(printHref(card));
      return;
    }
    if (act === 'pdf') {
      openStmt(stmtHref(card));
      return;
    }
    if (act === 'copy') {
      copyText(text);
      return;
    }
    if (act === 'wa') {
      window.open('https://wa.me/?text=' + encodeURIComponent(text), '_blank', 'noopener');
      return;
    }
    if (act === 'share') {
      if (navigator.share) {
        navigator.share({ title: 'পার্টনার স্টেটমেন্ট', text: text }).then(function () {
          note('শেয়ার সম্পন্ন।');
        }).catch(function (err) {
          if (err && err.name === 'AbortError') return;
          copyText(text);
        });
      } else {
        copyText(text);
      }
    }
  });
})();