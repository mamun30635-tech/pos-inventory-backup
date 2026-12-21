<script>
(function () {
    if (window.ameReturnSubmitAjax) {
        return;
    }

    function appendCacheBust(url) {
        var base = String(url || '');
        if (!base) return '';
        var sep = base.indexOf('?') === -1 ? '?' : '&';
        return base + sep + '_t=' + Date.now();
    }

    function navigateTop(url) {
        var target = appendCacheBust(url);
        if (!target) return;
        try {
            target = new URL(target, window.location.href).href;
        } catch (e) {}
        try {
            if (window.top) {
                window.top.location.href = target;
                return;
            }
        } catch (err) {
            // Fall through to current window if top is blocked.
        }
        window.location.assign(target);
    }

    function setFormError(form, message) {
        var text = String(message || 'সংরক্ষণে সমস্যা হয়েছে। আবার চেষ্টা করুন।');
        var box = form.parentNode ? form.parentNode.querySelector('.rv2-inline-error') : null;
        if (!box && form.parentNode) {
            box = document.createElement('div');
            box.className = 'rv2-inline-error';
            box.setAttribute('role', 'alert');
            box.style.cssText = 'background:#FEE2E2;color:#991B1B;border:1.5px solid #FCA5A5;padding:12px 14px;border-radius:10px;margin:0 0 14px;font-size:0.95rem;font-weight:800;';
            form.parentNode.insertBefore(box, form);
        }
        if (box) {
            box.textContent = text;
            box.style.display = 'block';
            try { box.scrollIntoView({ behavior: 'smooth', block: 'center' }); } catch (e) {}
        } else {
            alert(text);
        }
    }

    function clearFormError(form) {
        if (!form || !form.parentNode) return;
        var box = form.parentNode.querySelector('.rv2-inline-error');
        if (box) {
            box.textContent = '';
            box.style.display = 'none';
        }
    }

    function setButtonsBusy(form, busy) {
        var buttons = form.querySelectorAll('button[type="submit"], input[type="submit"]');
        buttons.forEach(function (btn) {
            if (busy) {
                if (btn.tagName === 'BUTTON') {
                    if (!btn.dataset.ameOrigHtml) {
                        btn.dataset.ameOrigHtml = btn.innerHTML;
                    }
                    btn.textContent = '⏳ সংরক্ষণ হচ্ছে...';
                } else {
                    if (!btn.dataset.ameOrigVal) {
                        btn.dataset.ameOrigVal = btn.value;
                    }
                    btn.value = 'সংরক্ষণ হচ্ছে...';
                }
                btn.disabled = true;
                btn.setAttribute('aria-busy', 'true');
            } else {
                if (btn.tagName === 'BUTTON' && btn.dataset.ameOrigHtml) {
                    btn.innerHTML = btn.dataset.ameOrigHtml;
                } else if (btn.tagName === 'INPUT' && btn.dataset.ameOrigVal) {
                    btn.value = btn.dataset.ameOrigVal;
                }
                btn.disabled = false;
                btn.removeAttribute('aria-busy');
                btn.classList.remove('ame-is-waiting');
            }
        });
    }

    function resetFormState(form) {
        if (!form) return;
        form.__ameRetSubmitting = false;
        form.removeAttribute('data-ame-submitted');
        setButtonsBusy(form, false);
        if (window.AmeSubmitWait && typeof window.AmeSubmitWait.hideVeil === 'function') {
            window.AmeSubmitWait.hideVeil();
        }
    }

    window.ameReturnSubmitAjax = function (form, event) {
        if (!form) return;
        if (event && typeof event.preventDefault === 'function') {
            event.preventDefault();
        }
        if (event && typeof event.stopPropagation === 'function') {
            // Keep double-submit-guard bubble listener from resetting state early.
            event.stopPropagation();
        }
        if (form.__ameRetSubmitting) {
            return;
        }
        form.__ameRetSubmitting = true;
        form.setAttribute('data-ame-submitted', '1');
        clearFormError(form);
        setButtonsBusy(form, true);
        if (window.AmeSubmitWait && typeof window.AmeSubmitWait.veil === 'function') {
            window.AmeSubmitWait.veil('সংরক্ষণ হচ্ছে, মেমো খোলা হচ্ছে…');
        }

        var actionUrl = '';
        var formData = null;
        try {
            var rawAction = form.getAttribute('action') || form.action || '';
            actionUrl = new URL(rawAction, window.location.href).href;
            formData = new FormData(form);
            formData.set('_ajax', '1');
        } catch (prepErr) {
            resetFormState(form);
            setFormError(form, 'ফর্ম পাঠাতে সমস্যা হয়েছে। আবার চেষ্টা করুন।');
            return;
        }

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
                    navigateTop(res.url);
                    return null;
                }
                return res.text().then(function (text) {
                    var clean = String(text || '').replace(/^\uFEFF/, '').trim();
                    var data = null;
                    try {
                        data = clean ? JSON.parse(clean) : null;
                    } catch (e) {
                        data = null;
                    }
                    return { res: res, data: data, raw: clean };
                });
            })
            .then(function (payload) {
                if (!payload) return;
                var res = payload.res;
                var data = payload.data;
                if (res.ok && data && (data.success === true || data.ok === true) && data.return_id) {
                    var dest = data.redirect || ('/modules/returns/v2/view.php?id=' + encodeURIComponent(String(data.return_id)));
                    navigateTop(dest);
                    return;
                }
                var errMsg = (data && (data.message || data.error)) || 'সংরক্ষণে সমস্যা হয়েছে। আবার চেষ্টা করুন।';
                resetFormState(form);
                setFormError(form, errMsg);
            })
            .catch(function () {
                resetFormState(form);
                setFormError(form, 'সার্ভারের সাথে সংযোগে সমস্যা হয়েছে। আবার চেষ্টা করুন।');
            });
    };

    window.addEventListener('pageshow', function (ev) {
        document.querySelectorAll('form[id]').forEach(function (form) {
            if (form.__ameRetSubmitting || (ev && ev.persisted)) {
                resetFormState(form);
            }
        });
    });
})();
</script>
