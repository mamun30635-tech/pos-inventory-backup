<script>
(function () {
    if (window.ameReturnConfirmAndSubmit) {
        return;
    }

    var activeSubmit = null;

    function getModalHost() {
        try {
            if (window.top && window.top !== window && window.top.document && window.top.document.body) {
                // Probe same-origin access explicitly.
                void window.top.document.body.tagName;
                return { win: window.top, doc: window.top.document, isTop: true };
            }
        } catch (e) {
            // Cross-origin top frame: fall back to current document.
        }
        return { win: window, doc: document, isTop: false };
    }

    function ensureHostStyles(hostDoc) {
        if (!hostDoc || !hostDoc.head || hostDoc === document) {
            return;
        }
        var localLink = document.querySelector('link[href*="return-design.css"]');
        if (!localLink) {
            return;
        }
        var localHref = '';
        try {
            localHref = new URL(localLink.getAttribute('href') || localLink.href, window.location.href).href;
        } catch (e) {
            localHref = localLink.href || localLink.getAttribute('href') || '';
        }
        if (!localHref) {
            return;
        }
        var existing = hostDoc.querySelectorAll('link[href*="return-design.css"]');
        for (var i = 0; i < existing.length; i++) {
            try {
                var exHref = new URL(existing[i].getAttribute('href') || existing[i].href, hostDoc.location.href).href;
                if (exHref === localHref) {
                    return;
                }
            } catch (e) {}
        }
        var link = hostDoc.createElement('link');
        link.rel = 'stylesheet';
        link.href = localHref;
        link.setAttribute('data-rv2-modal-css', '1');
        hostDoc.head.appendChild(link);
    }

    function setHostScrollLock(host, locked) {
        if (!host || !host.doc) return;
        var html = host.doc.documentElement;
        var body = host.doc.body;
        if (locked) {
            if (html) html.classList.add('rv2-modal-lock');
            if (body) body.classList.add('rv2-modal-lock');
        } else {
            if (html) html.classList.remove('rv2-modal-lock');
            if (body) body.classList.remove('rv2-modal-lock');
        }
    }

    function appendCacheBust(url) {
        var base = String(url || '');
        if (!base) return '';
        var sep = base.indexOf('?') === -1 ? '?' : '&';
        return base + sep + '_t=' + Date.now();
    }

    function clearOverlaysInContext(win, doc) {
        if (!doc) return;
        try {
            if (doc.documentElement) {
                doc.documentElement.classList.remove('rv2-modal-lock');
                if (doc.documentElement.style.overflow === 'hidden') {
                    doc.documentElement.style.overflow = '';
                }
            }
            if (doc.body) {
                doc.body.classList.remove('rv2-modal-lock');
                if (doc.body.style.overflow === 'hidden') {
                    doc.body.style.overflow = '';
                }
            }
            var modals = doc.querySelectorAll('#rv2ConfirmModal, .rv2-confirm-backdrop');
            for (var i = 0; i < modals.length; i++) {
                modals[i].classList.remove('is-open');
                modals[i].style.display = 'none';
                if (modals[i].parentNode) {
                    modals[i].parentNode.removeChild(modals[i]);
                }
            }
            var veils = doc.querySelectorAll('#ameProcessVeil, .ame-process-veil');
            for (var j = 0; j < veils.length; j++) {
                veils[j].classList.remove('is-on');
                veils[j].style.display = 'none';
            }
            if (win) {
                win.__rv2ConfirmModal = null;
                if (win.AmeSubmitWait && typeof win.AmeSubmitWait.hideVeil === 'function') {
                    win.AmeSubmitWait.hideVeil();
                }
            }
            if (doc.body) {
                void doc.body.offsetHeight;
            }
        } catch (e) {}
    }

    function clearAllOverlaysAndLocks() {
        clearOverlaysInContext(window, document);
        try {
            if (window.top && window.top !== window && window.top.document) {
                clearOverlaysInContext(window.top, window.top.document);
            }
        } catch (e) {}
    }

    function navigateTop(url) {
        var target = appendCacheBust(url);
        if (!target) return;
        try {
            target = new URL(target, window.location.href).href;
        } catch (e) {}

        // Tear down backdrop-filter overlays and overflow:hidden scroll locks
        // before navigation to prevent Chrome Android blank compositor layer.
        clearAllOverlaysAndLocks();

        var go = function () {
            try {
                if (window.top && window.top.location) {
                    window.top.location.href = target;
                    return;
                }
            } catch (err) {
                // Fall through to current window if top navigation is blocked.
            }
            window.location.href = target;
        };

        var raf = null;
        try {
            raf = (window.top && typeof window.top.requestAnimationFrame === 'function')
                ? window.top.requestAnimationFrame.bind(window.top)
                : (typeof window.requestAnimationFrame === 'function' ? window.requestAnimationFrame.bind(window) : null);
        } catch (e) {
            raf = typeof window.requestAnimationFrame === 'function' ? window.requestAnimationFrame.bind(window) : null;
        }

        if (raf) {
            var navigated = false;
            var runOnce = function () {
                if (navigated) return;
                navigated = true;
                go();
            };
            raf(runOnce);
            setTimeout(runOnce, 60);
        } else {
            setTimeout(go, 0);
        }
    }

    function setFormError(form, message) {
        var text = String(message || 'সংরক্ষণে সমস্যা হয়েছে। আবার চেষ্টা করুন।');
        if (!form) {
            alert(text);
            return;
        }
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
        if (!form) return;
        var buttons = form.querySelectorAll('button[type="submit"], input[type="submit"]');
        buttons.forEach(function (btn) {
            if (busy) {
                if (btn.tagName === 'BUTTON') {
                    if (!btn.dataset.ameOrigHtml) {
                        btn.dataset.ameOrigHtml = btn.innerHTML;
                    }
                    btn.innerHTML = '<span class="rv2-spin" aria-hidden="true"></span><span>সংরক্ষণ হচ্ছে...</span>';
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
        form.__ameConfirmed = false;
        form.removeAttribute('data-ame-submitted');
        setButtonsBusy(form, false);
        if (window.AmeSubmitWait && typeof window.AmeSubmitWait.hideVeil === 'function') {
            window.AmeSubmitWait.hideVeil();
        }
    }

    function getOrCreateModal(host) {
        ensureHostStyles(host.doc);
        if (host.win.__rv2ConfirmModal && host.doc.body.contains(host.win.__rv2ConfirmModal.backdrop)) {
            return host.win.__rv2ConfirmModal;
        }
        var stale = host.doc.getElementById('rv2ConfirmModal');
        if (stale && stale.parentNode) {
            stale.parentNode.removeChild(stale);
        }

        var backdrop = host.doc.createElement('div');
        backdrop.className = 'rv2-confirm-backdrop';
        backdrop.id = 'rv2ConfirmModal';
        backdrop.setAttribute('role', 'dialog');
        backdrop.setAttribute('aria-modal', 'true');
        backdrop.setAttribute('aria-labelledby', 'rv2ConfirmTitle');
        backdrop.innerHTML =
            '<div class="rv2-confirm-card" role="document">' +
                '<div class="rv2-confirm-head" id="rv2ConfirmHead">' +
                    '<div class="rv2-confirm-icon" id="rv2ConfirmIcon" aria-hidden="true">🧾</div>' +
                    '<div class="rv2-confirm-titles">' +
                        '<h2 class="rv2-confirm-title" id="rv2ConfirmTitle">বিক্রয় ফেরত নিশ্চিতকরণ</h2>' +
                        '<p class="rv2-confirm-sub" id="rv2ConfirmSub">সংরক্ষণের আগে মূল তথ্যগুলো এক নজরে যাচাই করুন।</p>' +
                    '</div>' +
                '</div>' +
                '<div class="rv2-confirm-body">' +
                    '<div class="rv2-confirm-grid">' +
                        '<div class="rv2-confirm-row">' +
                            '<span class="k">গ্রাহক</span>' +
                            '<span class="v" id="rv2ConfirmCustomer">—</span>' +
                        '</div>' +
                        '<div class="rv2-confirm-row">' +
                            '<span class="k" id="rv2ConfirmItemsLabel">মোট আইটেম / পরিমাণ</span>' +
                            '<span class="v" id="rv2ConfirmItems">—</span>' +
                        '</div>' +
                        '<div class="rv2-confirm-row is-amount" id="rv2ConfirmAmountRow">' +
                            '<span class="k" id="rv2ConfirmAmountLabel">মোট ফেরত টাকা</span>' +
                            '<span class="v" id="rv2ConfirmAmount">৳0.00</span>' +
                        '</div>' +
                        '<div class="rv2-confirm-row is-account">' +
                            '<span class="k" id="rv2ConfirmAccountLabel">অ্যাকাউন্ট / সমন্বয়</span>' +
                            '<span class="v" id="rv2ConfirmAccount">—</span>' +
                        '</div>' +
                    '</div>' +
                    '<div class="rv2-confirm-error" id="rv2ConfirmError" role="alert"></div>' +
                '</div>' +
                '<div class="rv2-confirm-actions">' +
                    '<button type="button" class="rv2-confirm-btn rv2-confirm-cancel" id="rv2ConfirmCancel">বাতিল করুন</button>' +
                    '<button type="button" class="rv2-confirm-btn rv2-confirm-ok" id="rv2ConfirmOk">হ্যাঁ, সংরক্ষণ ও মেমো দেখুন ✓</button>' +
                '</div>' +
            '</div>';
        host.doc.body.appendChild(backdrop);

        var modal = {
            host: host,
            backdrop: backdrop,
            card: backdrop.querySelector('.rv2-confirm-card'),
            head: backdrop.querySelector('#rv2ConfirmHead'),
            icon: backdrop.querySelector('#rv2ConfirmIcon'),
            title: backdrop.querySelector('#rv2ConfirmTitle'),
            sub: backdrop.querySelector('#rv2ConfirmSub'),
            customer: backdrop.querySelector('#rv2ConfirmCustomer'),
            itemsLabel: backdrop.querySelector('#rv2ConfirmItemsLabel'),
            items: backdrop.querySelector('#rv2ConfirmItems'),
            amountRow: backdrop.querySelector('#rv2ConfirmAmountRow'),
            amountLabel: backdrop.querySelector('#rv2ConfirmAmountLabel'),
            amount: backdrop.querySelector('#rv2ConfirmAmount'),
            accountLabel: backdrop.querySelector('#rv2ConfirmAccountLabel'),
            account: backdrop.querySelector('#rv2ConfirmAccount'),
            error: backdrop.querySelector('#rv2ConfirmError'),
            cancelBtn: backdrop.querySelector('#rv2ConfirmCancel'),
            okBtn: backdrop.querySelector('#rv2ConfirmOk'),
            busy: false,
            openerBtn: null,
            onCancel: null,
            onConfirm: null
        };

        modal.cancelBtn.addEventListener('click', function () {
            if (!modal.busy && typeof modal.onCancel === 'function') {
                modal.onCancel(true);
            }
        });

        backdrop.addEventListener('click', function (ev) {
            if (ev.target === backdrop && !modal.busy && typeof modal.onCancel === 'function') {
                modal.onCancel(true);
            }
        });

        modal.okBtn.addEventListener('click', function () {
            if (!modal.busy && typeof modal.onConfirm === 'function') {
                modal.onConfirm();
            }
        });

        if (!host.win.__rv2ModalKeyBound) {
            host.win.__rv2ModalKeyBound = true;
            host.doc.addEventListener('keydown', function (ev) {
                var current = host.win.__rv2ConfirmModal;
                if (ev.key === 'Escape' && current && current.backdrop.classList.contains('is-open') && !current.busy && typeof current.onCancel === 'function') {
                    current.onCancel(true);
                }
            });
        }

        host.win.__rv2ConfirmModal = modal;
        return modal;
    }

    function setModalIdle(modal) {
        if (!modal) return;
        modal.busy = false;
        modal.cancelBtn.disabled = false;
        modal.okBtn.disabled = false;
        modal.okBtn.removeAttribute('aria-busy');
        modal.okBtn.textContent = 'হ্যাঁ, সংরক্ষণ ও মেমো দেখুন ✓';
    }

    function closeModal(restoreFocus) {
        var host = getModalHost();
        var modal = host.win.__rv2ConfirmModal;
        if (!modal) {
            setHostScrollLock(host, false);
            return;
        }
        var opener = modal.openerBtn;
        var form = activeSubmit ? activeSubmit.form : null;
        modal.backdrop.classList.remove('is-open');
        modal.error.textContent = '';
        modal.error.classList.remove('is-show');
        modal.onCancel = null;
        modal.onConfirm = null;
        modal.openerBtn = null;
        setModalIdle(modal);
        setHostScrollLock(host, false);
        activeSubmit = null;
        if (form && !form.__ameRetSubmitting) {
            resetFormState(form);
        }
        if (restoreFocus && opener && typeof opener.focus === 'function') {
            try { opener.focus(); } catch (e) {}
        }
    }

    function parseJsonSafe(rawText) {
        var clean = String(rawText || '').replace(/^\uFEFF/, '').trim();
        if (!clean) return null;
        try {
            return JSON.parse(clean);
        } catch (e) {
            var start = clean.lastIndexOf('{"ok":');
            if (start === -1) {
                start = clean.lastIndexOf('{"success":');
            }
            if (start !== -1) {
                var end = clean.lastIndexOf('}');
                if (end > start) {
                    try {
                        return JSON.parse(clean.slice(start, end + 1));
                    } catch (e2) {}
                }
            }
            return null;
        }
    }

    function executeAjaxSubmit(form, modal) {
        if (!form) return;
        if (form.__ameRetSubmitting) {
            return;
        }
        form.__ameRetSubmitting = true;
        form.__ameConfirmed = true;
        form.setAttribute('data-ame-submitted', '1');
        clearFormError(form);
        setButtonsBusy(form, true);

        var actionUrl = '';
        var formData = null;
        try {
            var rawAction = form.getAttribute('action') || form.action || '';
            actionUrl = new URL(rawAction, window.location.href).href;
            formData = new FormData(form);
            formData.set('_ajax', '1');
        } catch (prepErr) {
            var prepMsg = 'ফর্ম পাঠাতে সমস্যা হয়েছে। আবার চেষ্টা করুন।';
            resetFormState(form);
            if (modal) {
                setModalIdle(modal);
                modal.error.textContent = prepMsg;
                modal.error.classList.add('is-show');
            } else {
                setFormError(form, prepMsg);
            }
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
                    return { res: res, data: parseJsonSafe(text) };
                });
            })
            .then(function (payload) {
                if (!payload) return;
                var res = payload.res;
                var data = payload.data;
                if (res.ok && data && (data.success === true || data.ok === true) && data.return_id) {
                    var dest = data.redirect || ('/modules/returns/v2/view.php?id=' + encodeURIComponent(String(data.return_id)));
                    if (modal) {
                        modal.okBtn.textContent = '✓ সংরক্ষণ হয়েছে, মেমো খোলা হচ্ছে...';
                    }
                    navigateTop(dest);
                    return;
                }
                var errMsg = (data && (data.message || data.error)) ||
                    (res.status === 403
                        ? 'নিরাপত্তা যাচাই ব্যর্থ হয়েছে (CSRF)। পেজ রিফ্রেশ করে আবার চেষ্টা করুন।'
                        : ('সংরক্ষণে সমস্যা হয়েছে (HTTP ' + res.status + ')। আবার চেষ্টা করুন।'));
                resetFormState(form);
                if (modal) {
                    setModalIdle(modal);
                    modal.error.textContent = errMsg;
                    modal.error.classList.add('is-show');
                }
                setFormError(form, errMsg);
            })
            .catch(function () {
                var netMsg = 'সার্ভারের সাথে সংযোগে সমস্যা হয়েছে। আবার চেষ্টা করুন।';
                resetFormState(form);
                if (modal) {
                    setModalIdle(modal);
                    modal.error.textContent = netMsg;
                    modal.error.classList.add('is-show');
                }
                setFormError(form, netMsg);
            });
    }

    window.ameReturnShowError = setFormError;
    window.ameReturnCloseConfirmModal = function () { closeModal(false); };

    window.ameReturnConfirmAndSubmit = function (form, event, summary) {
        if (event && typeof event.preventDefault === 'function') {
            event.preventDefault();
        }
        if (event && typeof event.stopPropagation === 'function') {
            event.stopPropagation();
        }
        if (!form || form.__ameRetSubmitting) {
            return;
        }
        form.removeAttribute('data-ame-submitted');
        if (window.AmeSubmitWait && typeof window.AmeSubmitWait.hideVeil === 'function') {
            window.AmeSubmitWait.hideVeil();
        }
        clearFormError(form);

        var host = getModalHost();
        var info = summary || {};
        var modal = getOrCreateModal(host);
        setModalIdle(modal);
        modal.error.textContent = '';
        modal.error.classList.remove('is-show');
        modal.openerBtn = (event && event.submitter) ? event.submitter : form.querySelector('button[type="submit"], input[type="submit"]');

        var isExchange = info.tone === 'exchange-in' || info.tone === 'exchange-out' || info.tone === 'exchange-even';
        modal.head.classList.toggle('is-exchange', isExchange);
        modal.icon.textContent = info.icon || (isExchange ? '🔄' : '🧾');
        modal.title.textContent = info.title || 'বিক্রয় ফেরত নিশ্চিতকরণ';
        modal.sub.textContent = info.subtitle || 'সংরক্ষণের আগে নিচের তথ্যগুলো যাচাই করুন। নিশ্চিত হলেই মেমো ওপেন হবে।';
        modal.customer.textContent = info.customer || 'রিটেল কাস্টমার (Retail)';
        modal.itemsLabel.textContent = info.itemsLabel || 'মোট আইটেম / পরিমাণ';
        modal.items.textContent = info.items || '—';
        modal.amountLabel.textContent = info.amountLabel || 'মোট ফেরত টাকা';
        modal.amount.textContent = info.amount || '৳0.00';
        modal.amountRow.classList.toggle('is-out', info.tone === 'exchange-out');
        modal.accountLabel.textContent = info.accountLabel || 'নির্বাচিত অ্যাকাউন্ট';
        modal.account.textContent = info.account || '—';

        activeSubmit = { form: form };
        modal.onCancel = function (restoreFocus) {
            closeModal(restoreFocus);
        };
        modal.onConfirm = function () {
            if (modal.busy || !activeSubmit) {
                return;
            }
            modal.busy = true;
            modal.error.textContent = '';
            modal.error.classList.remove('is-show');
            modal.cancelBtn.disabled = true;
            modal.okBtn.disabled = true;
            modal.okBtn.setAttribute('aria-busy', 'true');
            modal.okBtn.innerHTML = '<span class="rv2-spin" aria-hidden="true"></span><span>সংরক্ষণ হচ্ছে...</span>';
            executeAjaxSubmit(activeSubmit.form, modal);
        };

        // Ensure no stale inline offsets ever push the card away from center.
        modal.card.style.marginTop = '';
        modal.card.style.top = '';
        modal.backdrop.style.top = '';
        modal.backdrop.classList.add('is-open');
        setHostScrollLock(host, true);

        if (!host.isTop && window.self !== window.top) {
            try {
                modal.card.scrollIntoView({ block: 'center', behavior: 'instant' });
            } catch (e) {
                try { modal.card.scrollIntoView(true); } catch (e2) {}
            }
        }
        try {
            modal.okBtn.focus({ preventScroll: true });
        } catch (e) {
            try { modal.okBtn.focus(); } catch (e2) {}
        }
    };

    window.ameReturnSubmitAjax = function (form, event) {
        if (!form) return;
        if (event && typeof event.preventDefault === 'function') {
            event.preventDefault();
        }
        if (event && typeof event.stopPropagation === 'function') {
            event.stopPropagation();
        }
        executeAjaxSubmit(form, null);
    };

    window.addEventListener('pageshow', function (ev) {
        var host = getModalHost();
        if (host.win.__rv2ConfirmModal && host.win.__rv2ConfirmModal.backdrop.classList.contains('is-open')) {
            closeModal(false);
        } else {
            setHostScrollLock(host, false);
        }
        document.querySelectorAll('form[id]').forEach(function (form) {
            if (form.__ameRetSubmitting || (ev && ev.persisted)) {
                resetFormState(form);
            }
        });
    });
})();
</script>
