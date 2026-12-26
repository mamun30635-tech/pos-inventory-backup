(function () {
    var cfg = window.AME_PSL || {};
    var page = document.querySelector('.psl-page');
    var flash = document.getElementById('pslFlash');
    var countEl = document.getElementById('pslCount');
    var emptyEl = document.getElementById('pslEmpty');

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

    function bumpCount(delta) {
        if (!countEl) return;
        var n = parseInt(countEl.textContent, 10);
        if (!isFinite(n)) n = 0;
        n = Math.max(0, n + delta);
        countEl.textContent = String(n);
    }

    function shouldLeave(data) {
        if (data && data.leave === false) return false;
        if (data && data.on_short === false) return true;
        var stock = data && data.stock != null ? Number(data.stock) : NaN;
        var alert = data && data.min_stock != null ? Number(data.min_stock) : NaN;
        if (isFinite(stock) && isFinite(alert) && stock > alert) return true;
        return !data || data.leave !== false;
    }

    function afterRowGone() {
        var left = page.querySelectorAll('.psl-row:not(.is-leaving)').length;
        if (left > 0) return;
        var wrap = page.querySelector('.psl-table-wrap');
        var pager = page.querySelector('.psl-pager');
        if (wrap) wrap.hidden = true;
        if (pager) pager.hidden = true;
        if (emptyEl) emptyEl.hidden = false;
    }

    function removeRow(row, message) {
        if (!row || row.classList.contains('is-leaving')) return;
        row.classList.add('is-leaving');
        bumpCount(-1);
        showFlash(message || cfg.left || cfg.ok || 'সেভ হয়েছে।', false);
        var done = false;
        var finish = function () {
            if (done) return;
            done = true;
            if (row.parentNode) row.parentNode.removeChild(row);
            afterRowGone();
        };
        row.addEventListener('transitionend', finish);
        setTimeout(finish, 360);
    }

    function applyResult(row, result) {
        if (!result.ok) {
            showFlash((result.data && result.data.message) || cfg.fail || 'আপডেট হয়নি।', true);
            return;
        }
        var data = result.data || {};
        if (row && shouldLeave(data)) {
            removeRow(row, data.message || cfg.left || cfg.ok);
            return;
        }
        if (row) {
            row.classList.add('is-saved');
            if (data.stock != null) {
                var stock = String(data.stock);
                row.setAttribute('data-stock', stock);
                var now = row.querySelector('.psl-now');
                if (now) now.textContent = stock;
                setQty(row.querySelector('.psl-qty'), stock);
            }
            if (data.min_stock != null) {
                var alert = String(data.min_stock);
                row.setAttribute('data-alert', alert);
                var alertNow = row.querySelector('.psl-alert-now');
                if (alertNow) alertNow.textContent = alert;
                setQty(row.querySelector('.psl-alert'), alert);
            }
        }
        showFlash(data.message || cfg.ok || 'সেভ হয়েছে।', false);
    }

    function postForm(form, button) {
        if (!form) return;
        if (button) button.disabled = true;
        var body = new FormData(form);
        body.set('save', 'both');
        body.set('ajax', '1');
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
            applyResult(form.closest('.psl-row'), result);
        }).catch(function () {
            showFlash(cfg.fail || 'আপডেট হয়নি।', true);
        }).finally(function () {
            if (button) button.disabled = false;
        });
    }

    if (!page) return;

    page.addEventListener('click', function (ev) {
        var stepBtn = ev.target.closest('.psl-minus, .psl-plus');
        if (stepBtn && page.contains(stepBtn)) {
            ev.preventDefault();
            var input = inputFor(stepBtn);
            var delta = stepBtn.classList.contains('psl-plus') ? 1 : -1;
            setQty(input, qtyValue(input) + delta);
        }
    });

    page.addEventListener('submit', function (ev) {
        var form = ev.target.closest('.psl-edit');
        if (!form || !page.contains(form)) return;
        ev.preventDefault();
        var row = form.closest('.psl-row');
        var button = row ? row.querySelector('.psl-save') : form.querySelector('.psl-save');
        postForm(form, button);
    });
})();
