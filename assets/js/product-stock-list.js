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

    document.querySelectorAll('.psl-edit').forEach(function (form) {
        var input = form.querySelector('.psl-qty');
        var minus = form.querySelector('.psl-minus');
        var plus = form.querySelector('.psl-plus');
        if (minus) {
            minus.addEventListener('click', function () {
                setQty(input, qtyValue(input) - 1);
            });
        }
        if (plus) {
            plus.addEventListener('click', function () {
                setQty(input, qtyValue(input) + 1);
            });
        }
        form.addEventListener('submit', function (ev) {
            ev.preventDefault();
            var row = form.closest('.psl-row');
            var save = form.querySelector('.psl-save');
            if (save) save.disabled = true;
            var body = new FormData(form);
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
                if (!result.ok) {
                    showFlash((result.data && result.data.message) || cfg.fail || 'স্টক আপডেট হয়নি।', true);
                    return;
                }
                var stock = result.data.stock != null ? String(result.data.stock) : String(qtyValue(input));
                if (row) {
                    row.setAttribute('data-stock', stock);
                    row.classList.add('is-saved');
                    var now = row.querySelector('.psl-now');
                    if (now) now.textContent = stock;
                }
                setQty(input, stock);
                showFlash(result.data.message || cfg.ok || 'স্টক আপডেট হয়েছে।', false);
            }).catch(function () {
                showFlash(cfg.fail || 'স্টক আপডেট হয়নি।', true);
            }).finally(function () {
                if (save) save.disabled = false;
            });
        });
    });
})();
