/**
 * Stamp a unique desk name on every Family page.
 */
(function () {
  'use strict';
  function stamp() {
    var app = document.querySelector('.fam-app');
    if (!app) return;
    var locked = app.getAttribute('data-desk-lock');
    if (locked) {
      app.setAttribute('data-desk', locked);
      document.body.classList.add('fam-desk-' + locked);
      document.body.classList.add('ame-family-desk');
      return;
    }
    var file = (location.pathname.split('/').pop() || 'index.php').replace(/\.php$/i, '') || 'index';
    var map = {
      index: 'home',
      member: 'members',
      members: 'members',
      medicine_buy: 'doctors',
      groups: 'contacts',
      contacts: 'contacts'
    };
    var desk = map[file] || file;
    app.setAttribute('data-desk', desk);
    document.body.classList.add('fam-desk-' + desk);
    document.body.classList.add('ame-family-desk');
  }
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', stamp);
  } else {
    stamp();
  }
})();
