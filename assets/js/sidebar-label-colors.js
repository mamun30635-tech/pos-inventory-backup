/**
 * 10.98.1099 — সাইডবার: রঙ শুধু আইকন চিপে; লেবেল ERP CSS ধরে।
 */
(function () {
  'use strict';

  function clearLabelInk(root) {
    if (!root) return;
    root.querySelectorAll('.direct-link, .menu-head, .menu-list a').forEach(function (el) {
      el.style.removeProperty('color');
      el.style.removeProperty('-webkit-text-fill-color');
      el.classList.remove('sb-label-colored');
    });
    root.querySelectorAll('.menu-head > span:first-child').forEach(function (wrap) {
      wrap.style.removeProperty('color');
      wrap.style.removeProperty('-webkit-text-fill-color');
    });
  }

  function boot() {
    clearLabelInk(document.querySelector('.custom-sidebar'));
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', boot);
  } else {
    boot();
  }
  document.addEventListener('sidebarOpened', boot);
})();