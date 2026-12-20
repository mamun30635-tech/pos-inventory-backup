(function () {
    document.addEventListener('submit', function (ev) {
        var form = ev.target;
        if (!(form instanceof HTMLFormElement)) {
            return;
        }
        if ((form.getAttribute('method') || 'get').toLowerCase() !== 'post') {
            return;
        }
        if (form.getAttribute('data-ame-allow-resubmit') === '1') {
            return;
        }
        if (ev.defaultPrevented) {
            return;
        }
        window.setTimeout(function () {
            if (!form.parentNode) {
                return;
            }
            form.querySelectorAll('button, input[type="submit"]').forEach(function (el) {
                el.disabled = true;
            });
        }, 0);
    }, false);
})();
