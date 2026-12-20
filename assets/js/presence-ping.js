(function () {
  if (!window.AME_CSRF_TOKEN && !document.querySelector('meta[name="csrf-token"]')) {
    return;
  }
  var url = '/session_ping.php';
  var iv = 12000;
  var t = null;
  function page() {
    try {
      return location.pathname || '/';
    } catch (e) {
      return '/';
    }
  }
  function beat() {
    if (document.hidden) return;
    var body = JSON.stringify({ page: page(), csrf_token: window.AME_CSRF_TOKEN || '' });
    fetch(url, {
      method: 'POST',
      credentials: 'same-origin',
      cache: 'no-store',
      headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
      body: body
    }).catch(function () {});
  }
  function start() {
    if (t) clearInterval(t);
    beat();
    t = setInterval(beat, iv);
  }
  document.addEventListener('visibilitychange', function () {
    if (document.hidden) {
      if (t) { clearInterval(t); t = null; }
    } else {
      start();
    }
  });
  start();
})();
