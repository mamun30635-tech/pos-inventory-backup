'use strict';

/*
 * POS Draft Interface Controller
 */

(function () {
    let draftIdInput = document.getElementById(
        'currentDraftId'
    );

    const saveButton = document.getElementById(
        'saveDraftButton'
    );

    const openButton = document.getElementById(
        'openDraftsButton'
    );

    const closeButton = document.getElementById(
        'closeDraftsButton'
    );

    const drawer = document.getElementById(
        'draftDrawer'
    );

    let listBox = document.getElementById(
        'draftList'
    );

    const noteInput = document.getElementById(
        'draftNote'
    );

    const currentLabel = document.getElementById(
        'currentDraftLabel'
    );

    let paymentRowsBox = document.getElementById(
        'posPaymentRows'
    );

    const paymentTemplate = document.getElementById(
        'posPaymentRowTemplate'
    );

    if (!draftIdInput) {
        draftIdInput = document.createElement('input');
        draftIdInput.type = 'hidden';
        draftIdInput.id = 'currentDraftId';
        document.body.appendChild(draftIdInput);
    }

    if (!saveButton || !drawer) {
        window.ameSaveCurrentDraft = function () {
            window.alert('ড্রাফট সেভ করা যায়নি। পাতা রিফ্রেশ করুন।');
        };
        return;
    }

    if (!paymentRowsBox) {
        paymentRowsBox = document.querySelector('.pos-payment-rows')
            || document.createElement('div');
    }

    const initialPaymentRow = paymentRowsBox
        .querySelector('.pos-payment-row')
        ?.cloneNode(true);

    const isEnglish = (typeof window.AME_LANG === 'string' && window.AME_LANG !== '')
        ? window.AME_LANG === 'en'
        : document.querySelector(
            'a[href*="switch_language.php?lang=bn"]'
        ) !== null;

    const words = isEnglish
        ? {
            saving: 'Saving draft...',
            saved: 'Draft saved successfully.',
            savedTitle: 'Draft saved',
            savedHint: 'The memo is stored. Start the next sale when you are ready.',
            continueBtn: 'Start new sale',
            copyBtn: 'Copy',
            copiedBtn: 'Copied',
            ticketLabel: 'Draft no.',
            loading: 'Loading drafts...',
            loadingMore: 'Loading more...',
            empty: 'No active drafts were found.',
            failed: 'The draft operation failed.',
            load: 'Edit Draft',
            cancel: 'Cancel',
            customer: 'Customer',
            total: 'Total',
            updated: 'Updated',
            confirmCancel: 'Are you sure you want to cancel this draft?',
            activeDraft: 'Editing',
            invalidResponse: 'The server returned an invalid response.',
            completeLoading: 'Loading completed sales...',
            completeEmpty: 'No completed sales were found.',
            completeFailed: 'Completed sales could not be loaded.',
            print: 'Print',
            share: 'Share',
            soldAt: 'Date',
            edit: 'Edit',
            finish: 'Complete',
            walkin: 'Walk-in'
        }
        : {
            saving: 'ড্রাফট সংরক্ষণ হচ্ছে...',
            saved: 'ড্রাফট সফলভাবে সংরক্ষণ হয়েছে।',
            savedTitle: 'ড্রাফট সংরক্ষিত',
            savedHint: 'মেমো সেভ হয়েছে। নতুন বিক্রয় শুরু করতে পারেন।',
            continueBtn: 'নতুন বিক্রয় শুরু করুন',
            copyBtn: 'কপি',
            copiedBtn: 'কপি হয়েছে',
            ticketLabel: 'ড্রাফট নং',
            loading: 'ড্রাফট তালিকা লোড হচ্ছে...',
            loadingMore: 'আরও লোড হচ্ছে...',
            empty: 'কোনো সক্রিয় ড্রাফট পাওয়া যায়নি।',
            failed: 'ড্রাফট কার্যক্রম সম্পন্ন করা যায়নি।',
            load: 'ড্রাফট সম্পাদনা',
            cancel: 'বাতিল',
            customer: 'ক্রেতা',
            total: 'মোট',
            updated: 'সর্বশেষ পরিবর্তন',
            confirmCancel: 'আপনি কি এই ড্রাফট বাতিল করতে চান?',
            activeDraft: 'সম্পাদনাধীন',
            invalidResponse: 'সার্ভার থেকে সঠিক উত্তর পাওয়া যায়নি।',
            completeLoading: 'সম্পূর্ণ বিক্রয় লোড হচ্ছে...',
            completeEmpty: 'কোনো সম্পূর্ণ বিক্রয় পাওয়া যায়নি।',
            completeFailed: 'সম্পূর্ণ বিক্রয় লোড করা যায়নি।',
            print: 'প্রিন্ট',
            share: 'শেয়ার',
            soldAt: 'তারিখ',
            edit: 'এডিট',
            finish: 'কমপ্লিট',
            walkin: 'খুচরা ক্রেতা'
        };

    let draftCache = [];
    let draftCacheValid = false;
    const DRAFT_BATCH_SIZE = 16;
    const DRAFT_PAGE_SIZE = 20;
    let draftRenderCount = 0;
    let draftHasMore = false;
    let draftNextOffset = 0;
    let draftSentinel = null;
    let draftObserver = null;
    let draftListBound = false;
    let draftBusy = false;
    let draftListLoading = false;
    let draftPageLoading = false;
    let draftAppending = false;

    function draftListNode() {
        if (!listBox || !listBox.isConnected) {
            listBox = document.getElementById('draftList');
        }
        return listBox;
    }

    function element(id) {
        return document.getElementById(id);
    }

    function number(value) {
        const parsed = Number.parseFloat(value);
        return Number.isFinite(parsed) ? parsed : 0;
    }

    async function jsonRequest(url, options = {}) {
        const headers = Object.assign({
            'Accept': 'application/json',
            'X-CSRF-Token': window.AME_CSRF_TOKEN || '',
            'X-Requested-With': 'fetch'
        }, options.headers || {});
        const response = await fetch(url, {
            credentials: 'same-origin',
            cache: 'no-store',
            ...options,
            headers: headers
        });

        const responseText = await response.text();
        let result;

        try {
            result = JSON.parse(responseText);
        } catch (error) {
            if (response.status === 401 || /login\.php/i.test(responseText)) {
                throw new Error(isEnglish ? 'Please sign in again.' : 'আবার সাইন ইন করুন।');
            }
            if (response.status === 403) {
                throw new Error(isEnglish
                    ? 'You do not have permission for this action.'
                    : 'এই কাজের অনুমতি নেই।');
            }
            throw new Error(words.invalidResponse);
        }

        if (!response.ok || result.status !== 'success') {
            throw new Error(
                (result && result.message) ? result.message : words.failed
            );
        }

        return result;
    }

    function collectPayments() {
        const deskFirst = number(element('deskPaid')?.value);
        const deskSecond = number(element('deskPaid2')?.value);
        if (
            (deskFirst > 0 || deskSecond > 0)
            && typeof window.ameSyncDeskPaid === 'function'
        ) {
            window.ameSyncDeskPaid();
        }

        const payments = [];

        paymentRowsBox
            .querySelectorAll('.pos-payment-row')
            .forEach(function (row) {
                const account = row.querySelector(
                    '.pos-payment-account'
                );

                const amount = row.querySelector(
                    '.pos-payment-amount'
                );

                const reference = row.querySelector(
                    '.pos-payment-reference'
                );

                const accountId = Number(
                    account?.value || 0
                );

                const paymentAmount = number(
                    amount?.value
                );

                if (
                    accountId > 0
                    && paymentAmount > 0
                ) {
                    payments.push({
                        account_id: accountId,
                        amount: paymentAmount,
                        reference_number:
                            reference?.value.trim() || ''
                    });
                }
            });

        return payments;
    }

    function currentCustomerType() {
        return document.querySelector(
            'input[name="cus_type"]:checked'
        )?.value || 'Retail';
    }

    function selectedCustomerId() {
        return Number(element('customer_id')?.value || 0);
    }

    function applyDraftCustomer(draft) {
        var customerSelect = element('customer_id');
        var customerId = Number(draft && draft.customer_id ? draft.customer_id : 0);
        var registered = customerId > 0
            || String((draft && draft.customer_type) || '').toLowerCase() === 'registered';

        if (customerSelect && customerId > 0) {
            var id = String(customerId);
            var existing = customerSelect.querySelector('option[value="' + id + '"]');
            if (!existing) {
                existing = document.createElement('option');
                existing.value = id;
                customerSelect.appendChild(existing);
            }
            var name = String((draft && draft.customer_name) || (existing.dataset && existing.dataset.name) || '').trim();
            if (!name && existing.textContent) {
                name = existing.textContent.split(' - ')[0].split(' (')[0].trim();
            }
            var code = String((draft && draft.customer_code) || (existing.dataset && existing.dataset.code) || id);
            var phone = String((draft && draft.customer_phone) || (existing.dataset && existing.dataset.phone) || '');
            var due = Number((draft && draft.customer_due) || (existing.dataset && existing.dataset.due) || 0).toFixed(2);
            if (!name) {
                name = code || ('#' + id);
            }
            existing.value = id;
            existing.dataset.name = name;
            existing.dataset.code = code;
            existing.dataset.phone = phone;
            existing.dataset.alt = String((draft && draft.customer_alt) || (existing.dataset && existing.dataset.alt) || '');
            existing.dataset.due = due;
            existing.dataset.credit = Number((draft && draft.customer_credit) || (existing.dataset && existing.dataset.credit) || 0).toFixed(2);
            var wholesaleFlag = !!(
                draft
                && (
                    draft.customer_always_wholesale
                    || draft.always_wholesale
                    || draft.alwaysWholesale
                )
            );
            if (wholesaleFlag) {
                existing.dataset.alwaysWholesale = '1';
            } else if (
                draft
                && (
                    Object.prototype.hasOwnProperty.call(draft, 'customer_always_wholesale')
                    || Object.prototype.hasOwnProperty.call(draft, 'always_wholesale')
                    || Object.prototype.hasOwnProperty.call(draft, 'alwaysWholesale')
                )
            ) {
                existing.dataset.alwaysWholesale = '0';
            }
            if (!existing.dataset.isCustomer) {
                existing.dataset.isCustomer = '1';
            }
            existing.textContent = name;
            customerSelect.value = id;
            if (customerSelect.value !== id) {
                customerSelect.value = id;
            }
        } else if (customerSelect) {
            customerSelect.value = '';
        }

        var retailRadio = element('posRetailCustomerMode');
        var registeredRadio = element('posRegisteredCustomerMode');
        var hasRegistered = Boolean(customerSelect && customerSelect.value);
        if (retailRadio && registeredRadio) {
            registeredRadio.checked = hasRegistered || registered;
            retailRadio.checked = !registeredRadio.checked;
        }

        var toolbarRetail = document.querySelector('input[name="cus_type_toolbar"][value="Retail"]');
        var toolbarRegistered = document.querySelector('input[name="cus_type_toolbar"][value="Registered"]');
        var toolbarSupplier = document.querySelector('input[name="cus_type_toolbar"][value="Supplier"]');
        var pickedSupplier = false;
        if (hasRegistered && customerSelect) {
            var pickedOpt = customerSelect.options[customerSelect.selectedIndex];
            pickedSupplier = !!(pickedOpt && pickedOpt.dataset && pickedOpt.dataset.isSupplier === '1'
                && pickedOpt.dataset.isCustomer === '0');
        }
        if (toolbarRetail && toolbarRegistered) {
            if ((hasRegistered || registered) && pickedSupplier && toolbarSupplier) {
                toolbarSupplier.checked = true;
                toolbarRetail.checked = false;
            } else {
                toolbarRegistered.checked = hasRegistered || registered;
                toolbarRetail.checked = !toolbarRegistered.checked;
            }
        }

        if (customerSelect) {
            customerSelect.dispatchEvent(new Event('change'));
        }
        paintDraftCustomerField(draft);
    }

    function paintDraftCustomerField(draft) {
        var customerId = Number(draft && draft.customer_id ? draft.customer_id : 0);
        var infoField = element('posCustomerInfoField');
        var customerSelect = element('customer_id');
        if (customerId <= 0 || !infoField || !customerSelect) {
            return;
        }
        var opt = customerSelect.options[customerSelect.selectedIndex];
        if (!opt || String(opt.value) !== String(customerId)) {
            return;
        }
        var name = String((opt.dataset && opt.dataset.name) || '').trim();
        if (!name) {
            return;
        }
        if (!String(infoField.value || '').trim()) {
            infoField.value = name;
        }
        infoField.classList.add('has-customer');
    }

    function buildDraftRequest() {
        const customerId = selectedCustomerId();
        const registered = customerId > 0 || currentCustomerType() === 'Registered';

        return {
            action: 'save',
            csrf_token: window.AME_CSRF_TOKEN || '',
            draft_id: Number(
                draftIdInput.value || 0
            ),
            cart: typeof window.ameGetCart === 'function'
                ? window.ameGetCart()
                : (typeof cart !== 'undefined' && Array.isArray(cart) ? cart : []),
            customer_id: registered
                ? customerId
                : null,
            customer_type: registered
                ? 'Registered'
                : 'Retail',
            guest_customer_name: registered
                ? ''
                : (
                    element('guestCustomerName')?.value
                    || ''
                ).trim(),
            guest_customer_phone: registered
                ? ''
                : (
                    element('guestCustomerPhone')?.value
                    || ''
                ).trim(),
            guest_customer_note: registered
                ? ''
                : (
                    element('guestCustomerNote')?.value
                    || ''
                ).trim(),
            discount: number(
                element('discount')?.value
            ),
            vat_percent: number(
                element('vat-per')?.value
            ),
            rounding: number(
                element('rounding')?.value
            ),
            services: (function () {
                try {
                    return typeof window.ameCollectServices === 'function'
                        ? window.ameCollectServices(false)
                        : [];
                } catch (error) {
                    return [];
                }
            })(),
            service_amount: number(
                element('service_amount')?.value
            ),
            payments: collectPayments(),
            exchange: typeof window.ameGetExchange === 'function'
                ? window.ameGetExchange()
                : [],
            adjust_due: Boolean(
                element('adjust-due')?.checked
            ),
            draft_note: (
                noteInput?.value || ''
            ).trim(),
            // গাড়ির নম্বর — আগে এখানে পাঠানোই হতো না, তাই Draft সেভ হওয়ার পর
            // এডিট করার জন্য আবার লোড করলে ফিল্ডটা খালি দেখাত।
            vehicle_no: (
                element('posVehicleNo')?.value || ''
            ).trim(),
            sale_date: (
                element('ameSaleDate')?.value || ''
            ).trim(),
            price_mode: (typeof selectedPriceMode === 'function'
                ? selectedPriceMode()
                : ((document.querySelector('input[name="price_mode"]:checked') || {}).value || 'retail'))
        };
    }

    function restoreDraftPriceMode(mode) {
        var wanted = String(mode || 'retail').toLowerCase();
        if (wanted !== 'wholesale' && wanted !== 'dealer') {
            wanted = 'retail';
        }
        var radio = document.querySelector(
            'input[name="price_mode"][value="' + wanted + '"]'
        );
        if (radio && !radio.disabled) {
            radio.checked = true;
        }
        if (wanted !== 'retail' && typeof window.togglePriceModes === 'function') {
            window.togglePriceModes(true);
        } else if (wanted !== 'retail' && typeof togglePriceModes === 'function') {
            togglePriceModes(true);
        }
    }

    function showDraftNotice(options) {
        return new Promise(function (resolve) {
            var done = false;
            function finish() {
                if (done) {
                    return;
                }
                done = true;
                overlay.hidden = true;
                resolve();
            }

            var overlay = document.getElementById('ameDraftToast');
            if (!overlay) {
                overlay = document.createElement('div');
                overlay.id = 'ameDraftToast';
                overlay.className = 'ame-draft-toast';
                overlay.setAttribute('role', 'alertdialog');
                overlay.setAttribute('aria-modal', 'true');
                overlay.innerHTML =
                    '<div class="ame-draft-ticket">'
                    + '<div class="ame-draft-ticket-bar"></div>'
                    + '<div class="ame-draft-ticket-body">'
                    + '<div class="ame-draft-stamp" aria-hidden="true">'
                    + '<svg viewBox="0 0 48 48">'
                    + '<path class="ame-draft-check" d="M12 25 L21 34 L36 15"></path>'
                    + '</svg></div>'
                    + '<h3 class="ame-draft-title"></h3>'
                    + '<p class="ame-draft-hint"></p>'
                    + '<div class="ame-draft-code" hidden>'
                    + '<b></b>'
                    + '<button type="button" class="ame-draft-copy"></button>'
                    + '</div>'
                    + '<button type="button" class="ame-draft-ok"></button>'
                    + '</div></div>';
                document.body.appendChild(overlay);
            }

            var ticket = overlay.querySelector('.ame-draft-ticket');
            var stampPath = overlay.querySelector('.ame-draft-check');
            var titleEl = overlay.querySelector('.ame-draft-title');
            var hintEl = overlay.querySelector('.ame-draft-hint');
            var codeWrap = overlay.querySelector('.ame-draft-code');
            var codeEl = overlay.querySelector('.ame-draft-code b');
            var copyBtn = overlay.querySelector('.ame-draft-copy');
            var okBtn = overlay.querySelector('.ame-draft-ok');
            var isError = Boolean(options && options.error);

            ticket.classList.toggle('is-error', isError);
            titleEl.textContent = (options && options.title) || words.savedTitle;
            hintEl.textContent = (options && options.hint) || words.savedHint;
            okBtn.textContent = (options && options.ok) || words.continueBtn;

            if (stampPath) {
                stampPath.setAttribute(
                    'd',
                    isError ? 'M16 16 L32 32 M32 16 L16 32' : 'M12 25 L21 34 L36 15'
                );
                stampPath.style.animation = 'none';
                void stampPath.offsetWidth;
                stampPath.style.animation = '';
            }

            var code = (options && options.code) || '';
            if (code) {
                codeEl.textContent = (words.ticketLabel ? words.ticketLabel + ' · ' : '') + code;
                copyBtn.textContent = words.copyBtn;
                codeWrap.hidden = false;
                copyBtn.onclick = function (event) {
                    event.stopPropagation();
                    var text = code;
                    var copied = function () {
                        copyBtn.textContent = words.copiedBtn;
                    };
                    if (navigator.clipboard && navigator.clipboard.writeText) {
                        navigator.clipboard.writeText(text).then(copied).catch(copied);
                    } else {
                        copied();
                    }
                };
            } else {
                codeWrap.hidden = true;
            }

            ticket.style.animation = 'none';
            overlay.hidden = false;
            void ticket.offsetWidth;
            ticket.style.animation = '';
            overlay.setAttribute('aria-label', titleEl.textContent);
            okBtn.focus();
            okBtn.onclick = finish;
            overlay.onclick = function (event) {
                if (event.target === overlay && isError) {
                    finish();
                }
            };

            if (!isError) {
                window.setTimeout(finish, (options && options.autoMs) || 2600);
            }
        });
    }

    async function saveDraft() {
        if (draftBusy) {
            return;
        }

        draftBusy = true;

        const oldText = saveButton.textContent;
        saveButton.disabled = true;
        saveButton.textContent =
            '⏳ ' + words.saving;

        try {
            const result = await jsonRequest(
                'draft_api.php',
                {
                    method: 'POST',
                    headers: {
                        'Content-Type':
                            'application/json; charset=UTF-8'
                    },
                    body: JSON.stringify(
                        buildDraftRequest()
                    )
                }
            );

            var savedNumber = result.draft_number || '';

            if (typeof window.ameClearPosSale === 'function') {
                window.ameClearPosSale();
            }

            invalidateDraftListCache();
            await showDraftNotice({
                title: words.savedTitle,
                hint: words.savedHint,
                code: savedNumber,
                ok: words.continueBtn
            });
            window.location.replace('pos.php?new=' + Date.now());
            return;
        } catch (error) {
            await showDraftNotice({
                error: true,
                title: words.failed,
                hint: error.message || words.failed,
                ok: isEnglish ? 'OK' : 'ঠিক আছে'
            });
        } finally {
            draftBusy = false;
            saveButton.disabled = false;
            saveButton.textContent = oldText;
        }
    }

    function showDrawer() {
        drawer.classList.add('open');
        drawer.setAttribute('aria-hidden', 'false');
        bindDraftListEvents();
        const box = draftListNode();
        if (draftCacheValid) {
            if (
                box
                && !box.querySelector('.ame-memo-card')
                && !box.querySelector('.ame-memo-empty')
                && !box.querySelector('.ame-memo-loading')
            ) {
                paintDraftPage();
            }
            return;
        }
        loadDraftList(false);
    }

    function hideDrawer() {
        drawer.classList.remove('open');
        drawer.setAttribute('aria-hidden', 'true');
    }

    function makeText(tag, text, className = '') {
        const node = document.createElement(tag);
        node.textContent = text;

        if (className) {
            node.className = className;
        }

        return node;
    }

    function formatSaleTime(value) {
        if (!value) {
            return '';
        }

        const parsed = new Date(String(value).replace(' ', 'T'));

        if (Number.isNaN(parsed.getTime())) {
            return String(value);
        }

        const day = String(parsed.getDate()).padStart(2, '0');
        const month = String(parsed.getMonth() + 1).padStart(2, '0');
        const year = String(parsed.getFullYear()).slice(-2);
        let hours = parsed.getHours();
        const minutes = String(parsed.getMinutes()).padStart(2, '0');
        const meridian = hours >= 12 ? 'pm' : 'am';

        hours = hours % 12;
        if (hours === 0) {
            hours = 12;
        }

        return day
            + '/'
            + month
            + '/'
            + year
            + ' '
            + String(hours).padStart(2, '0')
            + ':'
            + minutes
            + ' '
            + meridian;
    }

    function tableMessageRow(text) {
        const row = document.createElement('tr');
        const cell = document.createElement('td');
        cell.colSpan = 2;
        cell.className = 'pos-draft-empty';
        cell.textContent = text;
        row.appendChild(cell);
        return row;
    }

    function boardMessage(text) {
        const p = document.createElement('p');
        p.className = 'ame-memo-empty';
        p.textContent = text;
        return p;
    }

    function fillBoard(box, node) {
        if (!box) {
            return;
        }
        teardownDraftSentinel();
        box.replaceChildren();
        box.appendChild(node);
    }

    function loadingNode(text) {
        const wrap = document.createElement('div');
        wrap.className = 'ame-memo-loading';
        wrap.setAttribute('role', 'status');
        wrap.setAttribute('aria-live', 'polite');
        const spin = document.createElement('span');
        spin.className = 'ame-memo-spinner';
        spin.setAttribute('aria-hidden', 'true');
        const p = document.createElement('p');
        p.className = 'ame-memo-empty';
        p.textContent = text || words.loading;
        wrap.append(spin, p);
        return wrap;
    }

    function invalidateDraftListCache() {
        draftCacheValid = false;
        draftCache = [];
        draftHasMore = false;
        draftNextOffset = 0;
        draftRenderCount = 0;
    }

    function memoActs(kind, item) {
        const bar = document.createElement('div');
        bar.className = 'ame-memo-acts';
        if (kind === 'draft') {
            bar.classList.add('is-edit-only');
            const loadButton = document.createElement('button');
            loadButton.type = 'button';
            loadButton.className = 'ame-memo-edit';
            loadButton.dataset.draftId = String(item.id);
            loadButton.textContent = words.load;
            bar.appendChild(loadButton);
            return bar;
        }
        const printLink = document.createElement('a');
        printLink.href = 'invoice.php?id=' + encodeURIComponent(item.id);
        printLink.target = '_blank';
        printLink.rel = 'noopener';
        printLink.textContent = words.print;
        const shareLink = document.createElement('a');
        shareLink.href = 'invoice.php?id=' + encodeURIComponent(item.id) + '&share=1';
        shareLink.target = '_blank';
        shareLink.rel = 'noopener';
        shareLink.textContent = words.share;
        bar.append(printLink, shareLink);
        return bar;
    }

    function draftWho(draft) {
        const name = String((draft && draft.customer_name) || '').trim();
        if (name && name !== '-' && name.toLowerCase() !== 'retail customer') {
            return name;
        }
        const code = String((draft && draft.customer_code) || '').trim();
        if (code) {
            return code;
        }
        if (draft && Number(draft.customer_id) > 0) {
            return '#' + Number(draft.customer_id);
        }
        return words.walkin;
    }

    function openDraftMemo(draftId) {
        hideCompleteDrawer();
        loadDraft(draftId);
    }

    var highlightDraftId = '';

    function bindDraftListEvents() {
        const box = draftListNode();
        if (!box || draftListBound) {
            return;
        }
        draftListBound = true;
        box.addEventListener('click', onDraftListClick);
        box.addEventListener('keydown', onDraftListKey);
        box.addEventListener('scroll', onDraftListScroll, { passive: true });
    }

    function onDraftListClick(event) {
        const edit = event.target.closest('.ame-memo-edit');
        if (edit && draftListNode() && draftListNode().contains(edit)) {
            event.preventDefault();
            event.stopPropagation();
            openDraftMemo(edit.dataset.draftId);
            return;
        }
        const card = event.target.closest('.ame-memo-card');
        if (!card || event.target.closest('a, button')) {
            return;
        }
        event.preventDefault();
        openDraftMemo(card.dataset.draftId);
    }

    function onDraftListKey(event) {
        if (event.key !== 'Enter' && event.key !== ' ') {
            return;
        }
        const card = event.target.closest('.ame-memo-card');
        if (!card || event.target.closest('a, button')) {
            return;
        }
        event.preventDefault();
        openDraftMemo(card.dataset.draftId);
    }

    function onDraftListScroll() {
        const box = draftListNode();
        if (!box) {
            return;
        }
        if (box.scrollTop + box.clientHeight + 96 < box.scrollHeight) {
            return;
        }
        if (draftRenderCount < draftCache.length) {
            appendDraftBatch();
            return;
        }
        if (draftHasMore) {
            loadDraftNextPage();
        }
    }

    function teardownDraftSentinel() {
        if (draftObserver && draftSentinel) {
            try {
                draftObserver.unobserve(draftSentinel);
            } catch (error) {
                /* ignore */
            }
        }
        if (draftSentinel && draftSentinel.parentNode) {
            draftSentinel.parentNode.removeChild(draftSentinel);
        }
        draftSentinel = null;
    }

    function ensureDraftSentinel(box) {
        if (!box || (draftRenderCount >= draftCache.length && !draftHasMore)) {
            teardownDraftSentinel();
            return;
        }
        if (!draftSentinel) {
            draftSentinel = document.createElement('div');
            draftSentinel.className = 'ame-memo-sentinel';
            draftSentinel.setAttribute('aria-hidden', 'true');
        }
        if (draftSentinel.parentNode !== box) {
            box.appendChild(draftSentinel);
        }
        if (!('IntersectionObserver' in window)) {
            return;
        }
        if (!draftObserver) {
            draftObserver = new IntersectionObserver(function (entries) {
                if (!entries.some(function (entry) { return entry.isIntersecting; })) {
                    return;
                }
                if (draftRenderCount < draftCache.length) {
                    appendDraftBatch();
                    return;
                }
                if (draftHasMore) {
                    loadDraftNextPage();
                }
            }, { root: box, rootMargin: '120px' });
        }
        draftObserver.observe(draftSentinel);
    }

    function buildDraftCard(draft) {
        const card = document.createElement('article');
        card.className = 'ame-memo-card';
        card.dataset.draftId = String(draft.id);
        if (
            highlightDraftId
            && String(draft.id) === String(highlightDraftId)
        ) {
            card.classList.add('is-reopened-highlight');
        }
        card.tabIndex = 0;
        card.setAttribute('role', 'button');
        const inv = String(draft.invoice_number || '').trim();
        const who = draftWho(draft);
        card.setAttribute('aria-label', words.edit + ' · ' + (inv || who));
        const idLine = document.createElement('div');
        idLine.className = 'ame-memo-id';
        idLine.textContent = inv || ('#' + draft.id);
        const whoLine = document.createElement('div');
        whoLine.className = 'ame-memo-who';
        whoLine.textContent = who;
        const when = formatSaleTime(draft.updated_at || draft.sale_date || '');
        if (when) {
            const timeLine = document.createElement('div');
            timeLine.className = 'ame-memo-meta';
            timeLine.textContent = when;
            card.append(idLine, whoLine, timeLine, memoActs('draft', draft));
            return card;
        }
        card.append(idLine, whoLine, memoActs('draft', draft));
        return card;
    }

    function paintDraftPage() {
        const box = draftListNode();
        if (!box) {
            return;
        }
        bindDraftListEvents();
        teardownDraftSentinel();
        box.replaceChildren();
        draftRenderCount = 0;

        if (draftCache.length === 0) {
            fillBoard(box, boardMessage(words.empty));
            return;
        }

        appendDraftBatch();
    }

    function appendDraftBatch() {
        const box = draftListNode();
        if (draftAppending || !box || draftRenderCount >= draftCache.length) {
            if (draftRenderCount >= draftCache.length && !draftHasMore) {
                teardownDraftSentinel();
            } else if (box && draftHasMore) {
                ensureDraftSentinel(box);
            }
            return;
        }

        draftAppending = true;
        const frag = document.createDocumentFragment();
        const end = Math.min(draftCache.length, draftRenderCount + DRAFT_BATCH_SIZE);
        for (let i = draftRenderCount; i < end; i++) {
            frag.appendChild(buildDraftCard(draftCache[i]));
        }
        if (draftSentinel && draftSentinel.parentNode === box) {
            box.insertBefore(frag, draftSentinel);
        } else {
            box.appendChild(frag);
        }
        draftRenderCount = end;
        draftAppending = false;

        if (draftRenderCount < draftCache.length) {
            ensureDraftSentinel(box);
            if (box.scrollHeight <= box.clientHeight + 48) {
                window.requestAnimationFrame(appendDraftBatch);
            }
        } else if (draftHasMore) {
            ensureDraftSentinel(box);
            if (box.scrollHeight <= box.clientHeight + 48) {
                loadDraftNextPage();
            }
        } else {
            teardownDraftSentinel();
        }
    }

    function applyDraftPage(result, replace) {
        const drafts = Array.isArray(result && result.drafts) ? result.drafts : [];
        draftHasMore = Boolean(result && result.has_more);
        if (replace) {
            draftCache = drafts;
            draftNextOffset = drafts.length;
            draftCacheValid = true;
            paintDraftPage();
            return;
        }
        if (drafts.length === 0) {
            draftHasMore = false;
            teardownDraftSentinel();
            return;
        }
        draftCache = draftCache.concat(drafts);
        draftNextOffset = draftCache.length;
        appendDraftBatch();
    }

    async function loadDraftNextPage() {
        if (!draftHasMore || draftListLoading || draftPageLoading) {
            return;
        }
        draftPageLoading = true;
        if (draftSentinel) {
            draftSentinel.classList.add('is-loading');
            draftSentinel.setAttribute('aria-label', words.loadingMore);
            draftSentinel.removeAttribute('aria-hidden');
        }
        try {
            const result = await jsonRequest(
                'draft_query.php?action=list&limit='
                + DRAFT_PAGE_SIZE
                + '&offset='
                + encodeURIComponent(String(draftNextOffset))
            );
            applyDraftPage(result, false);
        } catch (error) {
            draftHasMore = false;
            teardownDraftSentinel();
        } finally {
            draftPageLoading = false;
            if (draftSentinel) {
                draftSentinel.classList.remove('is-loading');
                draftSentinel.removeAttribute('aria-label');
                draftSentinel.setAttribute('aria-hidden', 'true');
            }
        }
    }

    async function loadDraftList(silent) {
        const box = draftListNode();
        if (!box || draftListLoading) {
            return;
        }
        if (draftCacheValid && silent) {
            return;
        }
        bindDraftListEvents();
        draftListLoading = true;
        if (!silent) {
            draftCache = [];
            draftRenderCount = 0;
            draftHasMore = false;
            draftNextOffset = 0;
            fillBoard(box, loadingNode(words.loading));
        }

        try {
            const result = await jsonRequest(
                'draft_query.php?action=list&limit='
                + DRAFT_PAGE_SIZE
                + '&offset=0'
            );

            applyDraftPage(result, true);
        } catch (error) {
            invalidateDraftListCache();
            fillBoard(box, boardMessage(error.message || words.failed));
        } finally {
            draftListLoading = false;
        }
    }

    function resetPaymentRows(payments) {
        paymentRowsBox.replaceChildren();

        const rows = (
            Array.isArray(payments)
            && payments.length > 0
        )
            ? payments
            : [null];

        rows.forEach(function (payment, index) {
            let row;

            if (index === 0 && initialPaymentRow) {
                row = initialPaymentRow.cloneNode(true);
            } else {
                const fragment = paymentTemplate
                    .content
                    .cloneNode(true);

                row = fragment.querySelector(
                    '.pos-payment-row'
                );
            }

            if (!row) {
                return;
            }

            const account = row.querySelector(
                '.pos-payment-account'
            );

            const amount = row.querySelector(
                '.pos-payment-amount'
            );

            const reference = row.querySelector(
                '.pos-payment-reference'
            );

            if (payment) {
                account.value = payment.account_id;
                amount.value = payment.amount;
                reference.value =
                    payment.reference_number || '';
            } else {
                account.value = '';
                amount.value = '0';
                reference.value = '';
            }

            paymentRowsBox.appendChild(row);
        });
    }

    function applyDraft(draft) {
        draftIdInput.value = draft.id;

        const registered = Number(draft.customer_id || 0) > 0;
        applyDraftCustomer(draft);

        const guestName = element('guestCustomerName');
        const guestPhone = element('guestCustomerPhone');
        const guestNote = element('guestCustomerNote');
        const guestNameModal = element('guestCustomerNameModal');
        const infoField = element('posCustomerInfoField');

        if (!registered) {
            var guestValue = draft.guest_customer_name || '';
            if (guestName) {
                guestName.value = guestValue;
            }
            if (guestNameModal) {
                guestNameModal.value = guestValue;
            }
            if (infoField && !infoField.readOnly) {
                infoField.value = guestValue;
            }
        }

        if (guestPhone) {
            guestPhone.value = registered
                ? ''
                : (draft.guest_customer_phone || '');
        }

        if (guestNote) {
            guestNote.value = registered
                ? ''
                : (draft.guest_customer_note || '');
        }

        element('discount').value =
            number(draft.discount);

        element('vat-per').value =
            number(draft.vat_percent);

        element('rounding').value =
            number(draft.rounding);

        element('adjust-due').checked =
            Boolean(draft.adjust_due);

        if (noteInput) {
            noteInput.value = draft.draft_note || '';
        }

        // গাড়ির নম্বর — Draft লোড করার সময় আগে এই ফিল্ডটা পূরণ করাই হতো না
        var vehicleNoField = element('posVehicleNo');
        if (vehicleNoField) {
            vehicleNoField.value = draft.vehicle_no || '';
        }

        var saleDateField = element('ameSaleDate');
        var keptDate = String(draft.sale_date || '').slice(0, 10);
        if (saleDateField && /^\d{4}-\d{2}-\d{2}$/.test(keptDate)) {
            saleDateField.value = keptDate;
        }

        var loadedServices = Array.isArray(draft.services) && draft.services.length
            ? draft.services
            : (draft.service ? [draft.service] : []);

        if (typeof window.ameSetServiceRows === 'function') {
            window.ameSetServiceRows(loadedServices);
        } else if (element('service_amount')) {
            var serviceSum = 0;
            loadedServices.forEach(function (row) {
                serviceSum += number(row.amount);
            });
            element('service_amount').value = serviceSum > 0
                ? serviceSum.toFixed(2)
                : '';
        }

        var loadedCart = (draft.items || []).map(function (item) {
            const savedPrice = number(item.saved_price);
            const isCustom = !!item.is_custom;
            const salePrice = isCustom ? savedPrice : (number(item.sale_price) || savedPrice);
            const wholesalePrice = isCustom ? savedPrice : number(item.wholesale_price);
            const dealerPrice = isCustom ? savedPrice : number(item.dealer_price);

            return {
                id: isCustom ? null : Number(item.id),
                sku: item.sku || '',
                name: item.name,
                qty: number(item.qty),
                stock: isCustom ? null : number(item.stock),
                current_price: savedPrice,
                is_custom: isCustom,
                price_locked: true,
                unit: item.unit || '',
                sale_price: salePrice,
                wholesale_price: wholesalePrice > 0 ? wholesalePrice : salePrice,
                dealer_price: dealerPrice > 0 ? dealerPrice : salePrice
            };
        });

        restoreDraftPriceMode(draft.price_mode);

        if (typeof window.ameSetCart === 'function') {
            window.ameSetCart(loadedCart);
        } else {
            cart = loadedCart;
        }

        // প্রাইস টাইপ রিস্টোরের পর পাইকারি-লক কাস্টমারের নিয়ম আবার চালু।
        // ১২% গ্লোবাল ডিসকাউন্ট চালু থাকলে পাইকারি ক্রেতাও খুচরায় থাকে (PR #27)।
        // লক করা ড্রাফট লাইনের রেট তখনই বদলায় যখন এই নিয়ম কার্ট রিপ্রাইস করে।
        if (typeof window.ameApplyAlwaysWholesalePriceMode === 'function') {
            window.ameApplyAlwaysWholesalePriceMode();
        }

        if (typeof window.ameSetExchange === 'function') {
            window.ameSetExchange(draft.exchange || []);
        }

        resetPaymentRows(draft.payments);
        renderCart();

        if (typeof window.ameApplyDeskDiscount === 'function') {
            window.ameApplyDeskDiscount(number(draft.discount));
        } else if (element('discount')) {
            element('discount').value = number(draft.discount);
        }

        if (typeof window.ameApplyDeskPayments === 'function') {
            window.ameApplyDeskPayments(draft.payments || []);
        }

        if (typeof window.calculateAll === 'function') {
            window.calculateAll();
        } else {
            calculateAll();
        }

        paintDraftCustomerField(draft);

        if (currentLabel) {
            currentLabel.textContent =
                words.activeDraft
                + ': '
                + draft.draft_number;

            currentLabel.hidden = false;
        }

        if (draftIcon && typeof setRecentChoice === 'function') {
            setRecentChoice(draftIcon);
        }
        if (typeof window.amePosSyncMemoButton === 'function') {
            window.amePosSyncMemoButton(true);
        }

        if (!window.__ameKeepDraftDrawerOpen) {
            hideDrawer();
        }
    }

    async function loadDraft(draftId) {
        try {
            const result = await jsonRequest(
                'draft_query.php?action=load&id='
                + encodeURIComponent(draftId)
            );

            if (!result || !result.draft) {
                throw new Error(words.failed);
            }

            invalidateDraftListCache();
            applyDraft(result.draft);
        } catch (error) {
            alert(error.message || words.failed);
        }
    }

    window.ameLoadDraft = loadDraft;
    window.ameSaveCurrentDraft = saveDraft;

    async function cancelDraft(draftId) {
        if (window.ameConfirm) {
            var okCancel = await window.ameConfirm(words.confirmCancel);
            if (!okCancel) {
                return;
            }
        } else if (!confirm(words.confirmCancel)) {
            return;
        }

        try {
            await jsonRequest('draft_api.php', {
                method: 'POST',
                headers: {
                    'Content-Type':
                        'application/json; charset=UTF-8'
                },
                body: JSON.stringify({
                    action: 'cancel',
                    csrf_token: window.AME_CSRF_TOKEN || '',
                    draft_id: Number(draftId)
                })
            });

            if (
                Number(draftIdInput.value)
                === Number(draftId)
            ) {
                draftIdInput.value = '';

                if (currentLabel) {
                    currentLabel.hidden = true;
                    currentLabel.textContent = '';
                }
            }

            invalidateDraftListCache();
            loadDraftList();
        } catch (error) {
            alert(error.message || words.failed);
        }
    }

    saveButton.addEventListener(
        'click',
        saveDraft
    );

    openButton?.addEventListener(
        'click',
        function () {
            hideFlyout();
            hideCompleteDrawer();
            showDrawer();
        }
    );

    var termHist = document.getElementById('amePosTermHist');
    var recentToggle = document.getElementById('amePosRecentToggle');
    var recentCurrent = document.getElementById('amePosRecentCurrent');
    var flyout = document.getElementById('amePosRecentFlyout');
    var draftIcon = document.getElementById('amePosRecentDraft');
    var completeIcon = document.getElementById('amePosRecentComplete');
    var completeDrawer = document.getElementById('completeDrawer');
    var completeList = document.getElementById('completeList');
    var closeComplete = document.getElementById('closeCompleteButton');

    function setRecentChoice(button) {
        if (recentCurrent && button) {
            recentCurrent.textContent = button.textContent.trim();
        }
        if (!flyout) {
            return;
        }
        flyout.querySelectorAll('.ame-pos-recent-option').forEach(function (option) {
            option.classList.toggle('is-active', option === button);
        });
        var mode = document.getElementById('amePosSaleMode');
        if (mode) {
            mode.value = (button === draftIcon) ? 'draft' : 'complete';
        }
        if (typeof window.amePosSyncMemoButton === 'function') {
            window.amePosSyncMemoButton(button === draftIcon);
        }
    }

    function pinFlyoutCenter(el) {
        if (!el) {
            return;
        }
        if (el.parentNode !== document.body) {
            document.body.appendChild(el);
        }
        var pin = {
            position: 'fixed',
            inset: '0px',
            top: '0px',
            left: '0px',
            right: '0px',
            bottom: '0px',
            width: '100vw',
            height: '100dvh',
            'max-width': 'none',
            'min-width': '0px',
            margin: '0px',
            padding: '18px',
            display: 'flex',
            'flex-direction': 'column',
            'align-items': 'center',
            'justify-content': 'center',
            gap: '12px',
            background: 'rgba(15, 23, 42, 0.58)',
            'z-index': '5000012',
            'box-sizing': 'border-box'
        };
        Object.keys(pin).forEach(function (key) {
            el.style.setProperty(key, pin[key], 'important');
        });
    }

    function hideFlyout() {
        if (!flyout) {
            return;
        }
        flyout.classList.remove('is-open');
        flyout.setAttribute('hidden', 'hidden');
        flyout.removeAttribute('style');
        if (recentToggle) {
            recentToggle.setAttribute('aria-expanded', 'false');
        }
    }

    function openFlyout() {
        if (!flyout) {
            return;
        }
        pinFlyoutCenter(flyout);
        flyout.classList.add('is-open');
        flyout.removeAttribute('hidden');
        if (recentToggle) {
            recentToggle.setAttribute('aria-expanded', 'true');
        }
    }

    function toggleFlyout() {
        if (flyout && flyout.classList.contains('is-open')) {
            hideFlyout();
            return;
        }
        openFlyout();
    }

    function hideCompleteDrawer() {
        if (!completeDrawer) {
            return;
        }
        completeDrawer.classList.remove('open');
        completeDrawer.setAttribute('aria-hidden', 'true');
        completeDrawer.setAttribute('hidden', 'hidden');
    }

    function renderCompleteList(sales) {
        if (!completeList) {
            return;
        }

        completeList.replaceChildren();

        if (!Array.isArray(sales) || sales.length === 0) {
            fillBoard(completeList, boardMessage(words.completeEmpty));
            return;
        }

        sales.forEach(function (sale) {
            var card = document.createElement('article');
            card.className = 'ame-memo-card is-complete';
            var idLine = document.createElement('div');
            idLine.className = 'ame-memo-id';
            idLine.textContent = sale.invoice_number || ('#' + sale.id);
            var whoLine = document.createElement('div');
            whoLine.className = 'ame-memo-who';
            whoLine.textContent = sale.customer_name || words.walkin;
            var meta = document.createElement('div');
            meta.className = 'ame-memo-meta';
            meta.textContent = formatSaleTime(sale.sold_at) + ' · ৳' + number(sale.grand_total).toFixed(2);
            card.append(idLine, whoLine, meta, memoActs('complete', sale));
            completeList.appendChild(card);
        });
    }

    async function showCompleteDrawer() {
        hideFlyout();
        hideDrawer();
        if (!completeDrawer || !completeList) {
            window.location.href = 'history.php';
            return;
        }

        completeDrawer.removeAttribute('hidden');
        completeDrawer.classList.add('open');
        completeDrawer.setAttribute('aria-hidden', 'false');
        fillBoard(completeList, boardMessage(words.completeLoading));

        try {
            var result = await jsonRequest('history_query.php');
            renderCompleteList(result.sales);
        } catch (error) {
            fillBoard(completeList, boardMessage(error.message || words.completeFailed));
        }
    }

    if (termHist) {
        termHist.addEventListener('click', function (event) {
            event.preventDefault();
            event.stopPropagation();
            hideFlyout();
            hideCompleteDrawer();
            showDrawer();
        });
    }

    if (recentToggle) {
        recentToggle.addEventListener('click', function (event) {
            event.preventDefault();
            event.stopPropagation();
            toggleFlyout();
        });
    }

    if (draftIcon) {
        draftIcon.addEventListener('click', function (event) {
            event.preventDefault();
            setRecentChoice(draftIcon);
            hideFlyout();
            hideCompleteDrawer();
            showDrawer();
        });
    }

    if (completeIcon) {
        completeIcon.addEventListener('click', function (event) {
            event.preventDefault();
            setRecentChoice(completeIcon);
            hideFlyout();
            showCompleteDrawer();
        });
    }

    window.ameOpenDraftList = function () {
        hideFlyout();
        hideCompleteDrawer();
        showDrawer();
    };

    /** রি-ওপেন / ড্রাফটে আনুন — সাম্প্রতিক বিক্রয় = ড্রাফট + তালিকা খোলা */
    window.amePosEnterDraftModule = function (openList) {
        if (draftIcon) {
            setRecentChoice(draftIcon);
        }
        if (typeof window.amePosSyncMemoButton === 'function') {
            window.amePosSyncMemoButton(true);
        }
        hideFlyout();
        hideCompleteDrawer();
        if (openList !== false) {
            showDrawer();
        }
    };

    window.ameOpenCompleteList = function () {
        hideFlyout();
        showCompleteDrawer();
    };

    window.amePosIsDraftMemo = function () {
        var mode = document.getElementById('amePosSaleMode');
        if (mode && String(mode.value || '').toLowerCase() === 'draft') {
            return true;
        }
        return Boolean(draftIcon && draftIcon.classList.contains('is-active'));
    };

    window.amePosSetCompleteMemo = function () {
        if (typeof window.amePosSetCompleteMode === 'function') {
            window.amePosSetCompleteMode();
            return;
        }
        if (completeIcon) {
            setRecentChoice(completeIcon);
        }
        if (typeof window.amePosSyncMemoButton === 'function') {
            window.amePosSyncMemoButton(false);
        }
        var mode = document.getElementById('amePosSaleMode');
        if (mode) {
            mode.value = 'complete';
        }
    };

    closeButton?.addEventListener(
        'click',
        hideDrawer
    );

    closeComplete?.addEventListener(
        'click',
        hideCompleteDrawer
    );

    drawer.addEventListener('click', function (event) {
        if (event.target === drawer) {
            hideDrawer();
        }
    });

    if (completeDrawer) {
        completeDrawer.addEventListener('click', function (event) {
            if (event.target === completeDrawer) {
                hideCompleteDrawer();
            }
        });
    }

    if (flyout) {
        flyout.addEventListener('click', function (event) {
            if (event.target === flyout) {
                hideFlyout();
            }
        });
    }

    document.addEventListener('click', function (event) {
        if (!flyout || !recentToggle) {
            return;
        }
        if (
            !flyout.contains(event.target)
            && event.target !== recentToggle
            && !recentToggle.contains(event.target)
        ) {
            hideFlyout();
        }
    });

    window.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') {
            hideDrawer();
            hideCompleteDrawer();
            hideFlyout();
        }
    });

    var urlParams = new URLSearchParams(window.location.search);
    var pendingDraft = urlParams.get('draft');
    highlightDraftId = pendingDraft || '';
    var openDrafts = urlParams.get('open_drafts');
    var reopenedFromInvoice = urlParams.get('reopened') === '1';
    var enterDraftModule = openDrafts === '1' || reopenedFromInvoice;

    function cleanReopenQueryFromUrl() {
        if (!enterDraftModule || !window.history || !window.history.replaceState) {
            return;
        }
        var clean = new URL(window.location.href);
        clean.searchParams.delete('open_drafts');
        clean.searchParams.delete('reopened');
        window.history.replaceState({}, '', clean.pathname + clean.search + clean.hash);
    }

    if (pendingDraft && enterDraftModule) {
        window.__ameKeepDraftDrawerOpen = true;
        if (typeof window.amePosEnterDraftModule === 'function') {
            window.amePosEnterDraftModule(false);
        }
    }

    if (pendingDraft) {
        loadDraft(pendingDraft).finally(function () {
            window.__ameKeepDraftDrawerOpen = false;
            loadDraftList().finally(function () {
                if (enterDraftModule) {
                    if (typeof window.amePosEnterDraftModule === 'function') {
                        window.amePosEnterDraftModule(true);
                    } else {
                        showDrawer();
                    }
                    cleanReopenQueryFromUrl();
                }
            });
        });
    } else if (enterDraftModule) {
        if (typeof window.amePosEnterDraftModule === 'function') {
            window.amePosEnterDraftModule(true);
        } else {
            showDrawer();
        }
        cleanReopenQueryFromUrl();
    }
})();