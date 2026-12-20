(function () {
    var VER = '10.98.1379';
    var FLAG = 'ameSeenApp';
    var SW_URL = '/sw.js';
    var KEEP = 'ame-pwa-v10981379';

    function readFlag() {
        try { return sessionStorage.getItem(FLAG) || localStorage.getItem(FLAG); } catch (e) { return VER; }
    }
    function writeFlag() {
        try { sessionStorage.setItem(FLAG, VER); } catch (e) {}
        try { localStorage.setItem(FLAG, VER); } catch (e) {}
    }
    function scriptUrl(reg) {
        var worker = reg.installing || reg.waiting || reg.active;
        return worker && worker.scriptURL ? String(worker.scriptURL) : '';
    }
    function register() {
        if (!('serviceWorker' in navigator)) return Promise.resolve();
        var ready = navigator.serviceWorker.getRegistrations
            ? navigator.serviceWorker.getRegistrations()
            : Promise.resolve([]);
        return ready.then(function (regs) {
            return Promise.all((regs || []).map(function (reg) {
                var url = scriptUrl(reg);
                if (url.indexOf('/sw.js') !== -1 && url.indexOf('?') !== -1) {
                    return reg.unregister();
                }
                return null;
            }));
        }).then(function () {
            return navigator.serviceWorker.register(SW_URL, { scope: '/', updateViaCache: 'none' });
        }).catch(function () {});
    }

    if (readFlag() === VER) {
        register();
        return;
    }

    var tasks = [];
    if (window.caches && caches.keys) {
        tasks.push(caches.keys().then(function (keys) {
            return Promise.all(keys.map(function (key) {
                if (key === KEEP) return null;
                return caches.delete(key);
            }));
        }));
    }
    tasks.push(register());
    Promise.all(tasks).then(function () {
        writeFlag();
        location.reload();
    }).catch(function () {
        writeFlag();
    });
})();
