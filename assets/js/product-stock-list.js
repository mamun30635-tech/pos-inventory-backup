(function () {
    var cfg = window.AME_PSL || {};
    var flash = document.getElementById('pslFlash');

    function showFlash(text, isError) {
        if (!flash) return;
        flash.hidden = !text;
        flash.textContent = text || '';
        flash.classList.toggle('is-error', !!isError);
    }

    function qtyValue(input) {
        var n = Number(input && input.value);
        if (!isFinite(n)) return 0;
        return Math.round(n * 1000) / 1000;
    }

    function setQty(input, next) {
        if (!input) return;
        var n = Math.round(Number(next) * 1000) / 1000;
        if (!isFinite(n) || n < 0) n = 0;
        input.value = String(n);
    }

    function inputFor(button) {
        var step = button.closest('.psl-step');
        if (!step) return null;
        return step.querySelector('.psl-qty, .psl-alert');
    }

    document.querySelectorAll('.psl-minus, .psl-plus').forEach(function (button) {
        button.addEventListener('click', function () {
            var input = inputFor(button);
            var delta = button.classList.contains('psl-plus') ? 1 : -1;
            setQty(input, qtyValue(input) + delta);
        });
    });

    function applyResult(row, result, mode) {
        if (!result.ok) {
            showFlash((result.data && result.data.message) || cfg.fail || 'আপডেট হয়নি।', true);
            return;
        }
        if (row) {
            row.classList.add('is-saved');
            if (result.data.stock != null) {
                var stock = String(result.data.stock);
                row.setAttribute('data-stock', stock);
                var now = row.querySelector('.psl-now');
                if (now) now.textContent = stock;
                setQty(row.querySelector('.psl-qty'), stock);
            }
            if (result.data.min_stock != null) {
                var alert = String(result.data.min_stock);
                row.setAttribute('data-alert', alert);
                var alertNow = row.querySelector('.psl-alert-now');
                if (alertNow) alertNow.textContent = alert;
                setQty(row.querySelector('.psl-alert'), alert);
            }
        }
        var okText = mode === 'alert'
            ? (cfg.alertOk || result.data.message)
            : (result.data.message || cfg.ok);
        showFlash(okText || 'সেভ হয়েছে।', false);
    }

    function postForm(form, mode, button) {
        if (!form) return;
        if (button) button.disabled = true;
        var body = new FormData(form);
        body.set('save', mode);
        fetch(form.action, {
            method: 'POST',
            body: body,
            credentials: 'same-origin',
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
        }).then(function (res) {
            return res.json().then(function (data) {
                return { ok: res.ok && data && data.ok, data: data || {} };
            });
        }).then(function (result) {
            applyResult(form.closest('.psl-row'), result, mode);
        }).catch(function () {
            showFlash(cfg.fail || 'আপডেট হয়নি।', true);
        }).finally(function () {
            if (button) button.disabled = false;
        });
    }

    document.querySelectorAll('.psl-edit[id]').forEach(function (form) {
        form.addEventListener('submit', function (ev) {
            ev.preventDefault();
            postForm(form, 'both', form.querySelector('.psl-save'));
        });
    });

    document.querySelectorAll('.psl-alert-save').forEach(function (button) {
        button.addEventListener('click', function () {
            var form = document.getElementById(button.getAttribute('data-form') || '');
            postForm(form, 'alert', button);
        });
    });
})();
