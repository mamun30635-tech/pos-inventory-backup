/**
 * Header clock — safe numeric time (minutes/seconds always 0–59).
 */
(function () {
  'use strict';
  if (window.__ameHdrClock826) return;
  window.__ameHdrClock826 = 1;

  function pad2(n) {
    n = Math.floor(Math.abs(n));
    return (n < 10 ? '0' : '') + n;
  }
  function mod60(n) {
    return ((Math.floor(n) % 60) + 60) % 60;
  }
  function mod24(n) {
    return ((Math.floor(n) % 24) + 24) % 24;
  }

  function formatTimeSafe(now, hour12, useEn) {
    var h = mod24(now.getHours());
    var m = mod60(now.getMinutes());
    var s = mod60(now.getSeconds());
    if (hour12) {
      var ap = h >= 12 ? (useEn ? 'PM' : 'PM') : (useEn ? 'AM' : 'AM');
      var h12 = h % 12;
      if (h12 === 0) h12 = 12;
      return h12 + ':' + pad2(m) + ':' + pad2(s) + ' ' + ap;
    }
    return pad2(h) + ':' + pad2(m) + ':' + pad2(s);
  }

  window.ameFormatTimeSafe = formatTimeSafe;

  function hook() {
    if (typeof window.ameFormatClock !== 'function') return;
    var orig = window.ameFormatClock;
    window.ameFormatClock = function (now, prefs) {
      var parts = orig(now, prefs);
      var useEn = window.AME_LANG === 'en';
      var hour12 = !prefs || prefs.hour12 !== false;
      if (prefs && prefs.hour12 === false) hour12 = false;
      parts.timeText = formatTimeSafe(now, hour12, useEn);
      return parts;
    };
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', hook);
  } else {
    setTimeout(hook, 0);
  }
})();