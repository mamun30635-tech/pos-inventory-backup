(function () {
    'use strict';

    var state = {
        customer: null,
        returns: [],
        exchanges: [],
        registerFilter: 'all'
    };

    function byId(id) { return document.getElementById(id); }
    function money(value) { return '৳' + (Number(value) || 0).toFixed(2); }
    function escapeHtml(value) {
        return String(value || '').replace(/[&<>"']/g, function (char) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[char];
        });
    }
    function lineTotal(line) {
        return Math.round((Number(line.qty) || 0) * (Number(line.unit_price) || 0) * 100) / 100;
    }
    function sum(lines) {
        return Math.round(lines.reduce(function (total, line) { return total + lineTotal(line); }, 0) * 100) / 100;
    }
    function preferredPrice(product) {
        var type = byId('urSalesType').value;
        if (type === 'wholesale' && Number(product.wholesale_price) > 0) return Number(product.wholesale_price);
        return Number(product.sale_price) || 0;
    }

    function setupSearch(inputId, resultsId, kind, onSelect) {
        var input = byId(inputId);
        var results = byId(resultsId);
        var timer = null;
        var requestId = 0;
        var current = [];

        function close() {
            clearTimeout(timer);
            requestId++;
            current = [];
            results.innerHTML = '';
            results.classList.remove('is-open');
        }
        input.addEventListener('input', function () {
            clearTimeout(timer);
            var query = input.value.trim();
            if (!query) { close(); return; }
            var ownRequest = ++requestId;
            timer = setTimeout(function () {
                fetch('actions/search_lookup.php?kind=' + encodeURIComponent(kind) + '&q=' + encodeURIComponent(query) + '&limit=80', {
                    credentials: 'same-origin',
                    headers: { Accept: 'application/json' }
                }).then(function (response) {
                    if (!response.ok) throw new Error('HTTP ' + response.status);
                    return response.json();
                }).then(function (payload) {
                    if (ownRequest !== requestId) return;
                    current = payload && Array.isArray(payload.rows) ? payload.rows : [];
                    if (!current.length) {
                        results.innerHTML = '<button type="button" disabled>কোনো ফল পাওয়া যায়নি</button>';
                    } else {
                        results.innerHTML = current.map(function (row, index) {
                            var meta = kind === 'customer'
                                ? [row.phone || '', row.code || '', 'বকেয়া ' + money(row.balance)].filter(Boolean).join(' · ')
                                : [(row.code || ('ID ' + row.id)), 'স্টক ' + Number(row.stock || 0).toFixed(2), money(row.sale_price)].join(' · ');
                            return '<button type="button" data-result-index="' + index + '"><strong>' + escapeHtml(row.name) + '</strong><small>' + escapeHtml(meta) + '</small></button>';
                        }).join('');
                    }
                    results.classList.add('is-open');
                }).catch(function () {
                    if (ownRequest !== requestId) return;
                    results.innerHTML = '<button type="button" disabled>সার্চ লোড করা যায়নি</button>';
                    results.classList.add('is-open');
                });
            }, 170);
        });
        results.addEventListener('click', function (event) {
            var button = event.target.closest('[data-result-index]');
            if (!button) return;
            var row = current[Number(button.getAttribute('data-result-index'))];
            close();
            input.value = '';
            if (row) onSelect(row);
        });
        input.addEventListener('keydown', function (event) {
            if (event.key === 'Escape') close();
        });
        document.addEventListener('click', function (event) {
            if (!event.target.closest('#' + inputId) && !event.target.closest('#' + resultsId)) close();
        });
    }

    function paidAmount() {
        return Math.round(Math.max(0, Number(byId('urPaidAmount').value) || 0) * 100) / 100;
    }

    function setAccountDirection(direction) {
        var account = byId('urAccount');
        if (!account) return;
        account.setAttribute('data-ame-direction', direction === 'pay' ? 'pay' : 'receive');
    }

    function setCustomer(customer) {
        state.customer = customer || null;
        if (state.customer) {
            byId('urCustomerId').value = state.customer.id;
            byId('urCustomerName').value = state.customer.name;
            byId('urCustomerSelectedText').textContent = state.customer.name + ' · ' + (state.customer.phone || 'ফোন নেই') + ' · বকেয়া ' + money(state.customer.balance);
            byId('urCustomerSelected').classList.add('is-visible');
        } else {
            byId('urCustomerId').value = '';
            byId('urCustomerName').value = 'রিটেইল কাস্টমার';
            byId('urCustomerSelected').classList.remove('is-visible');
        }
        calculate();
    }

    function addProduct(side, product) {
        var lines = side === 'return' ? state.returns : state.exchanges;
        var existing = lines.find(function (line) { return Number(line.product_id) === Number(product.id); });
        if (existing) {
            existing.qty = Math.round((Number(existing.qty) + 1) * 100) / 100;
        } else {
            lines.push({
                product_id: Number(product.id),
                name: String(product.name || ''),
                code: String(product.code || ''),
                stock: Number(product.stock) || 0,
                stock_known: product.stock !== undefined && product.stock !== null,
                qty: 1,
                unit_price: preferredPrice(product),
                return_to_stock: true,
                product: product
            });
        }
        renderLines(side);
    }

    function renderLines(side) {
        var lines = side === 'return' ? state.returns : state.exchanges;
        var body = byId(side === 'return' ? 'urReturnBody' : 'urExchangeBody');
        var count = byId(side === 'return' ? 'urReturnCount' : 'urExchangeCount');
        count.textContent = lines.length + ' লাইন';
        if (!lines.length) {
            body.innerHTML = '<tr class="ur-empty"><td colspan="6">সার্চ করে ' + (side === 'return' ? 'ফেরত' : 'বদলি') + ' পণ্য যোগ করুন</td></tr>';
            calculate();
            return;
        }
        body.innerHTML = lines.map(function (line, index) {
            return '<tr>' +
                '<td class="ur-line-product"><strong>' + escapeHtml(line.name) + '</strong><small>' + escapeHtml(line.code || ('ID ' + line.product_id)) + (line.stock_known ? ' · স্টক ' + line.stock.toFixed(2) : '') + '</small></td>' +
                '<td><input type="number" min="0.01" step="0.01" value="' + line.qty + '" data-side="' + side + '" data-index="' + index + '" data-field="qty" aria-label="পরিমাণ"></td>' +
                '<td><input type="number" min="0" step="0.01" value="' + Number(line.unit_price).toFixed(2) + '" data-side="' + side + '" data-index="' + index + '" data-field="unit_price" aria-label="দর"></td>' +
                '<td><input type="checkbox" ' + (line.return_to_stock ? 'checked' : '') + ' data-side="' + side + '" data-index="' + index + '" data-field="return_to_stock" aria-label="স্টক সমন্বয়"></td>' +
                '<td data-line-total="' + side + '-' + index + '">' + money(lineTotal(line)) + '</td>' +
                '<td><button type="button" class="ur-remove" data-remove-side="' + side + '" data-remove-index="' + index + '" aria-label="লাইন সরান">×</button></td>' +
                '</tr>';
        }).join('');
        calculate();
    }

    function calculate() {
        var returnTotal = sum(state.returns);
        var exchangeTotal = sum(state.exchanges);
        var goodsDiff = Math.round((exchangeTotal - returnTotal) * 100) / 100;
        var due = state.customer ? Number(state.customer.balance || 0) : 0;
        var paidInput = byId('urPaidAmount');
        var paid = paidAmount();
        var maxCash = Math.abs(goodsDiff);
        if (paid > maxCash) {
            paid = maxCash;
            paidInput.value = paid.toFixed(2);
        }
        var remainingDue;
        var cashSigned = 0;
        if (goodsDiff > 0.005) {
            setAccountDirection('receive');
            cashSigned = paid;
            remainingDue = Math.round((due + goodsDiff - paid) * 100) / 100;
            byId('urAccountLabel').textContent = 'জমা অ্যাকাউন্ট';
            byId('urPaidLabel').textContent = 'জমা পরিমাণ';
            byId('urCashLineLabel').textContent = 'নগদ জমা';
            byId('urAccountHelp').textContent = 'বদলি বেশি — টাকা এই অ্যাকাউন্টে জমা হবে। বাকিটা বকেয়ায় যাবে।';
            byId('urPaidHelp').textContent = state.customer
                ? '০ রাখলে বাড়তি টাকা বকেয়া/Receivable-এ যোগ হবে।'
                : 'রিটেইল কাস্টমারের বাড়তি টাকা পুরোপুরি এই অ্যাকাউন্টে জমা দিন।';
            byId('urNetNote').textContent = state.customer
                ? 'পূর্বের বকেয়া + বাড়তি বদলি − নগদ জমা = নতুন বকেয়া'
                : 'বাড়তি বদলির পুরো টাকা অ্যাকাউন্টে জমা দিন';
        } else if (goodsDiff < -0.005) {
            setAccountDirection('pay');
            cashSigned = -paid;
            remainingDue = Math.round((due + goodsDiff + paid) * 100) / 100;
            byId('urAccountLabel').textContent = 'রিফান্ড অ্যাকাউন্ট';
            byId('urPaidLabel').textContent = 'রিফান্ড পরিমাণ';
            byId('urCashLineLabel').textContent = 'নগদ রিফান্ড';
            byId('urAccountHelp').textContent = 'ফেরত বেশি — রিফান্ড এই অ্যাকাউন্ট থেকে যাবে। না দিলে বকেয়া কমবে।';
            byId('urPaidHelp').textContent = state.customer
                ? '০ রাখলে পুরো ফেরত বকেয়া/Receivable থেকে সমন্বয় হবে।'
                : 'রিটেইল কাস্টমারের রিফান্ড পুরোপুরি এই অ্যাকাউন্ট থেকে দিন।';
            byId('urNetNote').textContent = state.customer
                ? 'পূর্বের বকেয়া − ফেরত উদ্বৃত্ত + নগদ রিফান্ড = নতুন বকেয়া'
                : 'ফেরত উদ্বৃত্ত পুরোপুরি অ্যাকাউন্ট থেকে রিফান্ড করুন';
        } else {
            setAccountDirection('receive');
            remainingDue = due;
            if (paid > 0) {
                paid = 0;
                paidInput.value = '0';
            }
            byId('urAccountLabel').textContent = 'পেমেন্ট অ্যাকাউন্ট';
            byId('urPaidLabel').textContent = 'পেমেন্ট/রিফান্ড পরিমাণ';
            byId('urCashLineLabel').textContent = 'নগদ জমা/রিফান্ড';
            byId('urAccountHelp').textContent = 'ফেরত ও বদলি সমান হলে নগদ লাগে না।';
            byId('urPaidHelp').textContent = 'পণ্যের পার্থক্য শূন্য — নগদ সমন্বয় লাগবে না।';
            byId('urNetNote').textContent = 'মোট ফেরত − মোট বদলি = ০';
        }
        byId('urReturnTotal').textContent = money(returnTotal);
        byId('urExchangeTotal').textContent = money(exchangeTotal);
        byId('urPreviousDue').textContent = money(due);
        byId('urCashLine').textContent = money(Math.abs(cashSigned));
        byId('urNetTotal').textContent = money(remainingDue);
        byId('urNetLabel').textContent = 'লেনদেনের পর বকেয়া';
        byId('urReturnJson').value = JSON.stringify(state.returns.map(payloadLine));
        byId('urExchangeJson').value = JSON.stringify(state.exchanges.map(payloadLine));
    }
    function payloadLine(line) {
        return {
            product_id: line.product_id,
            qty: Number(line.qty) || 0,
            unit_price: Number(line.unit_price) || 0,
            return_to_stock: !!line.return_to_stock
        };
    }

    setupSearch('urCustomerSearch', 'urCustomerResults', 'customer', setCustomer);
    setupSearch('urReturnSearch', 'urReturnResults', 'product', function (product) { addProduct('return', product); });
    setupSearch('urExchangeSearch', 'urExchangeResults', 'product', function (product) { addProduct('exchange', product); });
    var invoiceProducts = [];
    byId('urInvoiceLoad').addEventListener('click', function () {
        var reference = byId('urInvoice').value.trim();
        if (!reference) {
            alert('ইনভয়েস বা মেমো নম্বর লিখুন।');
            byId('urInvoice').focus();
            return;
        }
        var button = this;
        button.disabled = true;
        button.textContent = 'লোড হচ্ছে…';
        fetch('actions/search_invoice.php?invoice_no=' + encodeURIComponent(reference), {
            credentials: 'same-origin',
            headers: { Accept: 'application/json' }
        }).then(function (response) {
            if (!response.ok) throw new Error('HTTP ' + response.status);
            return response.json();
        }).then(function (payload) {
            if (!payload || payload.status !== 'success') {
                throw new Error((payload && payload.message) || 'মেমো পাওয়া যায়নি।');
            }
            byId('urInvoice').value = payload.sale.invoice_number || reference;
            byId('urSalesType').value = payload.sale.sales_type || 'retail';
            if (payload.sale.customer_id) {
                setCustomer({
                    id: payload.sale.customer_id,
                    name: payload.sale.customer_name,
                    phone: payload.sale.customer_phone || '',
                    balance: Number(payload.sale.customer_balance) || 0
                });
            } else {
                setCustomer(null);
            }
            invoiceProducts = (payload.items || []).filter(function (item) {
                return Number(item.sold_qty) - Number(item.already_returned) > .0009;
            });
            var box = byId('urInvoiceItems');
            box.hidden = false;
            box.innerHTML = '<p>ফেরতযোগ্য পণ্য—ক্লিক করে তালিকায় যোগ করুন:</p>' + invoiceProducts.map(function (item, index) {
                var remaining = Number(item.sold_qty) - Number(item.already_returned);
                return '<button type="button" data-invoice-product="' + index + '">' + escapeHtml(item.product_name) + ' · সর্বোচ্চ ' + remaining.toFixed(2) + '</button>';
            }).join('');
            if (!invoiceProducts.length) {
                box.innerHTML = '<p>এই মেমোতে আর কোনো ফেরতযোগ্য পণ্য নেই।</p>';
            }
        }).catch(function (error) {
            alert(error.message || 'মেমো লোড করা যায়নি।');
        }).then(function () {
            button.disabled = false;
            button.textContent = 'মেমো লোড';
        });
    });
    byId('urInvoiceItems').addEventListener('click', function (event) {
        var button = event.target.closest('[data-invoice-product]');
        if (!button) return;
        var item = invoiceProducts[Number(button.getAttribute('data-invoice-product'))];
        if (!item) return;
        addProduct('return', {
            id: item.product_id,
            name: item.product_name,
            sale_price: item.unit_price,
            wholesale_price: item.wholesale_price,
            stock: null
        });
    });
    byId('urCustomerClear').addEventListener('click', function () { setCustomer(null); });
    byId('urAccount').addEventListener('change', calculate);
    byId('urPaidAmount').addEventListener('input', calculate);
    byId('urSalesType').addEventListener('change', function () {
        state.returns.concat(state.exchanges).forEach(function (line) {
            line.unit_price = preferredPrice(line.product);
        });
        renderLines('return');
        renderLines('exchange');
    });

    byId('unifiedReturnForm').addEventListener('input', function (event) {
        var field = event.target.getAttribute('data-field');
        if (!field) return;
        var lines = event.target.getAttribute('data-side') === 'return' ? state.returns : state.exchanges;
        var line = lines[Number(event.target.getAttribute('data-index'))];
        if (!line) return;
        if (field === 'return_to_stock') line[field] = event.target.checked;
        else line[field] = Math.max(0, Number(event.target.value) || 0);
        var totalCell = document.querySelector('[data-line-total="' + event.target.getAttribute('data-side') + '-' + event.target.getAttribute('data-index') + '"]');
        if (totalCell) totalCell.textContent = money(lineTotal(line));
        calculate();
    });
    byId('unifiedReturnForm').addEventListener('click', function (event) {
        var button = event.target.closest('[data-remove-side]');
        if (!button) return;
        var side = button.getAttribute('data-remove-side');
        var lines = side === 'return' ? state.returns : state.exchanges;
        lines.splice(Number(button.getAttribute('data-remove-index')), 1);
        renderLines(side);
    });
    byId('unifiedReturnForm').addEventListener('submit', function (event) {
        calculate();
        if (!state.returns.length && !state.exchanges.length) {
            event.preventDefault();
            alert('অন্তত একটি ফেরত বা বদলি পণ্য যোগ করুন।');
            byId('urReturnSearch').focus();
            return;
        }
        var invalid = state.returns.concat(state.exchanges).some(function (line) {
            return Number(line.qty) <= 0 || Number(line.unit_price) < 0;
        });
        if (invalid) {
            event.preventDefault();
            alert('সব লাইনের পরিমাণ ও দর সঠিক দিন।');
            return;
        }
        var difference = sum(state.exchanges) - sum(state.returns);
        var paid = paidAmount();
        if (paid > Math.abs(difference) + .001) {
            event.preventDefault();
            alert('নগদ পরিমাণ পণ্যের পার্থক্যের চেয়ে বেশি হতে পারে না।');
            byId('urPaidAmount').focus();
            return;
        }
        if (paid >= .005 && !byId('urAccount').value) {
            event.preventDefault();
            alert(difference > 0 ? 'জমার অ্যাকাউন্ট নির্বাচন করুন।' : 'রিফান্ডের অ্যাকাউন্ট নির্বাচন করুন।');
            byId('urAccount').focus();
            return;
        }
        if (Math.abs(difference) >= .005 && !state.customer && paid + .001 < Math.abs(difference)) {
            event.preventDefault();
            alert(difference > 0 ? 'রিটেইল কাস্টমারের বাড়তি টাকা পুরোপুরি জমা দিন।' : 'রিটেইল কাস্টমারের রিফান্ড পুরোপুরি দিন।');
            byId('urPaidAmount').focus();
            return;
        }
        if (Math.abs(difference) >= .005 && !state.customer && !byId('urAccount').value) {
            event.preventDefault();
            alert(difference > 0 ? 'বাড়তি টাকা জমার অ্যাকাউন্ট নির্বাচন করুন।' : 'রিফান্ড দেওয়ার অ্যাকাউন্ট নির্বাচন করুন।');
            byId('urAccount').focus();
            return;
        }
        var submit = this.querySelector('[type=submit]');
        submit.disabled = true;
        submit.textContent = 'সংরক্ষণ হচ্ছে…';
    });

    function applyRegisterFilter(filter) {
        state.registerFilter = filter;
        document.querySelectorAll('[data-filter]').forEach(function (button) {
            button.classList.toggle('is-active', button.getAttribute('data-filter') === filter);
        });
        var query = byId('urRegisterSearch').value.trim().toLowerCase();
        var date = byId('urRegisterDate').value;
        var today = new Date();
        var todayString = today.getFullYear() + '-' + String(today.getMonth() + 1).padStart(2, '0') + '-' + String(today.getDate()).padStart(2, '0');
        var visible = 0;
        byId('urRegisterTable').querySelectorAll('tbody tr[data-source]').forEach(function (row) {
            var match = true;
            if (filter === 'pending') match = row.getAttribute('data-status') === 'pending_approval';
            else if (filter === 'exchange') match = row.getAttribute('data-kind') === 'exchange';
            else if (filter === 'legacy') match = row.getAttribute('data-source') === 'legacy';
            else if (filter === 'today') match = row.getAttribute('data-source') === 'current' && row.getAttribute('data-date') === todayString;
            else if (filter === 'wholesale' || filter === 'retail') {
                match = row.getAttribute('data-source') === 'current' && row.getAttribute('data-date') === todayString && row.getAttribute('data-sales') === filter;
            } else match = row.getAttribute('data-source') === 'current';
            if (query && row.getAttribute('data-search').indexOf(query) === -1) match = false;
            if (date && row.getAttribute('data-date') !== date) match = false;
            row.hidden = !match;
            if (match) visible++;
        });
        byId('urNoRows').hidden = visible !== 0;
    }
    document.querySelectorAll('[data-filter]').forEach(function (button) {
        button.addEventListener('click', function () { applyRegisterFilter(button.getAttribute('data-filter')); });
    });
    document.querySelectorAll('[data-register-filter]').forEach(function (button) {
        button.addEventListener('click', function () {
            applyRegisterFilter(button.getAttribute('data-register-filter'));
            byId('transaction-register').scrollIntoView({ behavior: 'smooth', block: 'start' });
        });
    });
    byId('urRegisterSearch').addEventListener('input', function () { applyRegisterFilter(state.registerFilter); });
    byId('urRegisterDate').addEventListener('change', function () { applyRegisterFilter(state.registerFilter); });
    byId('urPrint').addEventListener('click', function () { window.print(); });

    setCustomer(null);
    applyRegisterFilter('all');
    if (new URLSearchParams(window.location.search).get('focus') === 'return-form') {
        byId('return-form').scrollIntoView({ block: 'start' });
    }
}());
