<script>
(function () {
    if (window.ameReturnSubmitAjax) {
        return;
    }

    function setBusy(form, busy) {
        if (!form) return;
        form.querySelectorAll('button[type="submit"], input[type="submit"]').forEach(function (btn) {
            if (busy) {
                if (btn.tagName === 'BUTTON') {
                    if (!btn.dataset.ameOrigHtml) {
                        btn.dataset.ameOrigHtml = btn.innerHTML;
                    }
                    btn.textContent = 'সংরক্ষণ হচ্ছে...';
                } else {
                    if (!btn.dataset.ameOrigVal) {
                        btn.dataset.ameOrigVal = btn.value;
                    }
                    btn.value = 'সংরক্ষণ হচ্ছে...';
                }
                btn.disabled = true;
            } else {
                if (btn.tagName === 'BUTTON' && btn.dataset.ameOrigHtml) {
                    btn.innerHTML = btn.dataset.ameOrigHtml;
                } else if (btn.tagName === 'INPUT' && btn.dataset.ameOrigVal) {
                    btn.value = btn.dataset.ameOrigVal;
                }
                btn.disabled = false;
            }
        });
    }

    function showError(form, message) {
        var text = String(message || 'সংরক্ষণে সমস্যা হয়েছে। আবার চেষ্টা করুন।');
        if (!form || !form.parentNode) {
            alert(text);
            return;
        }
        var box = form.parentNode.querySelector('.rv2-inline-error');
        if (!box) {
            box = document.createElement('div');
            box.className = 'rv2-inline-error';
            box.setAttribute('role', 'alert');
            box.style.cssText = 'background:#FEE2E2;color:#991B1B;border:1.5px solid #FCA5A5;padding:12px 14px;border-radius:10px;margin:0 0 14px;font-size:0.95rem;font-weight:800;';
            form.parentNode.insertBefore(box, form);
        }
        box.textContent = text;
        box.style.display = 'block';
        try {
            box.scrollIntoView({ behavior: 'auto', block: 'center' });
        } catch (e) {}
    }

    function clearError(form) {
        var box = form && form.parentNode ? form.parentNode.querySelector('.rv2-inline-error') : null;
        if (box) {
            box.textContent = '';
            box.style.display = 'none';
        }
    }

    function goToMemo(url) {
        var dest = String(url || '');
        if (!dest) return;
        dest += (dest.indexOf('?') === -1 ? '?' : '&') + '_t=' + Date.now();
        try {
            dest = new URL(dest, window.location.href).href;
        } catch (e) {}
        try {
            if (window.top && window.top.location) {
                window.top.location.href = dest;
                return;
            }
        } catch (err) {}
        window.location.href = dest;
    }

    function parseJson(rawText) {
        var clean = String(rawText || '').replace(/^\uFEFF/, '').trim();
        if (!clean) return null;
        try {
            return JSON.parse(clean);
        } catch (e) {
            return null;
        }
    }

    function fallbackStandardPost(form) {
        // Safe fallback before any request is sent: bypasses JS submit listeners
        // and lets the server handle POST -> 303 Redirect directly to view.php.
        form.setAttribute('target', '_top');
        var ajaxFlag = form.querySelector('input[name="_ajax"]');
        if (ajaxFlag) ajaxFlag.remove();
        setBusy(form, false);
        HTMLFormElement.prototype.submit.call(form);
    }

    window.ameReturnSubmitAjax = function (form, event) {
        if (!form) return;
        if (event && typeof event.preventDefault === 'function') {
            event.preventDefault();
        }
        if (form.dataset.rv2Busy === '1') {
            return;
        }
        if (typeof window.fetch !== 'function' || typeof window.FormData !== 'function') {
            fallbackStandardPost(form);
            return;
        }

        var actionUrl = '';
        var formData = null;
        try {
            actionUrl = new URL(form.getAttribute('action') || form.action || '', window.location.href).href;
            formData = new FormData(form);
            formData.set('_ajax', '1');
        } catch (prepErr) {
            fallbackStandardPost(form);
            return;
        }

        form.dataset.rv2Busy = '1';
        clearError(form);
        setBusy(form, true);

        fetch(actionUrl, {
            method: 'POST',
            body: formData,
            credentials: 'same-origin',
            cache: 'no-store',
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'fetch'
            }
        })
            .then(function (res) {
                if (res.redirected && res.url && res.url.indexOf('view.php') !== -1) {
                    goToMemo(res.url);
                    return null;
                }
                return res.text().then(function (text) {
                    return { res: res, data: parseJson(text) };
                });
            })
            .then(function (payload) {
                if (!payload) return;
                var res = payload.res;
                var data = payload.data;
                if (res.ok && data && (data.success === true || data.ok === true) && data.return_id) {
                    goToMemo(data.redirect || ('/modules/returns/v2/view.php?id=' + encodeURIComponent(String(data.return_id))));
                    return;
                }
                form.dataset.rv2Busy = '';
                setBusy(form, false);
                var msg = (data && (data.message || data.error)) ||
                    (res.status === 403
                        ? 'নিরাপত্তা যাচাই ব্যর্থ হয়েছে (CSRF)। পেজ রিফ্রেশ করে আবার চেষ্টা করুন।'
                        : ('সংরক্ষণে সমস্যা হয়েছে (HTTP ' + res.status + ')। আবার চেষ্টা করুন।'));
                showError(form, msg);
            })
            .catch(function () {
                form.dataset.rv2Busy = '';
                setBusy(form, false);
                showError(form, 'সার্ভারের সাথে সংযোগে সমস্যা হয়েছে। ডুপ্লিকেট এড়াতে রেজিস্টার চেক করে আবার চেষ্টা করুন।');
            });
    };

    window.addEventListener('pageshow', function () {
        document.querySelectorAll('form[data-rv2-busy="1"]').forEach(function (form) {
            form.dataset.rv2Busy = '';
            setBusy(form, false);
        });
    });
})();
</script>
