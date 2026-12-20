(function () {
    'use strict';
    if (window.AME_QA_API) return;
    window.AME_QA_API = true;

    function ignoreUrl(url) {
        var u = String(url || '');
        if (!u) return true;
        if (u.indexOf('client-error.php') !== -1) return true;
        if (/\/offline(-[a-z-]+)?\.html(\?|$)/i.test(u)) return true;
        if (/\/warm\.php(\?|$)/i.test(u)) return true;
        if (/\/session_ping\.php(\?|$)/i.test(u)) return true;
        if (/\/page_layout\.php(\?|$)/i.test(u)) return true;
        return false;
    }

    function report(url, status, message) {
        if (ignoreUrl(url)) return;
        var st = Number(status || 0);
        if (st === 503 || st === 429) return;
        var id = 'API-' + Date.now().toString(36).toUpperCase();
        var payload = JSON.stringify({
            type: 'API',
            error_id: id,
            message: String(message || ('HTTP ' + status)).slice(0, 800),
            source: String(url).slice(0, 500),
            page: location.pathname + location.search,
            status: st
        });
        try {
            if (navigator.sendBeacon) {
                navigator.sendBeacon('/client-error.php', new Blob([payload], {type: 'application/json'}));
                return;
            }
            fetch('/client-error.php', {
                method: 'POST',
                credentials: 'same-origin',
                keepalive: true,
                headers: {'Content-Type': 'application/json'},
                body: payload
            }).catch(function () {});
        } catch (ignore) {}
    }

    var pageLeaving = false;
    window.addEventListener('pagehide', function () { pageLeaving = true; });

    if (typeof window.fetch === 'function') {
        var origFetch = window.fetch;
        window.fetch = function (input, init) {
            var url = typeof input === 'string' ? input : (input && input.url) || '';
            var quietNet = !!(init && init.ameQuietNet);
            var fetchInit = init;
            if (quietNet) {
                fetchInit = Object.assign({}, init);
                delete fetchInit.ameQuietNet;
            }
            return origFetch.call(this, input, fetchInit).then(function (res) {
                if (res && res.status >= 400 && res.status !== 422) {
                    report(url, res.status, 'HTTP ' + res.status + ' ' + url);
                }
                return res;
            }, function (err) {
                var aborted = err && (err.name === 'AbortError' || err.name === 'TimeoutError' || /timeout/i.test(String(err && err.message || '')) || (fetchInit && fetchInit.signal && fetchInit.signal.aborted));
                var quietArchive = String(url).indexOf('/modules/hrm/archive_api.php') !== -1;
                if (!aborted && !quietArchive && !quietNet && !pageLeaving) report(url, 0, 'নেটওয়ার্ক ফেল ' + url);
                throw err;
            });
        };
    }

    var origSend = XMLHttpRequest.prototype.send;
    XMLHttpRequest.prototype.send = function () {
        this.addEventListener('loadend', function () {
            if (this.status >= 400 && this.status !== 422) report(this.responseURL || '', this.status, 'HTTP ' + this.status);
        });
        return origSend.apply(this, arguments);
    };
})();
