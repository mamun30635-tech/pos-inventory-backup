/**
 * 10.98.1092 — ঋণ শেল: নিচে বামে ফোন/হোম FAB (সব ডিভাইস), ফুল ভিউপোর্ট।
 */
(function () {
  'use strict';

  function boot() {
    if (!document.body || !document.body.classList.contains('ame-bloan-page')) {
      return;
    }
    var fab = document.getElementById('ameBloanPhoneFab');
    if (fab && !document.getElementById('ameBloanDock')) {
      document.body.appendChild(fab.closest('nav') || fab);
    }
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', boot);
  } else {
    boot();
  }
})();