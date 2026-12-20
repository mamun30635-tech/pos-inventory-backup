/* Re-apply PC-fit after POS inline scripts that still detect "phone mode". */
(function () {
    function run() {
        if (typeof window.amePhoneDesktopSite !== 'function' || typeof window.ameApplyDeviceClass !== 'function') {
            return;
        }
        window.ameApplyDeviceClass();
    }
    run();
    document.addEventListener('DOMContentLoaded', run);
    window.addEventListener('load', run);
    setTimeout(run, 0);
    setTimeout(run, 80);
})();
