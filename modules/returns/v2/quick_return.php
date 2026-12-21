<?php
require_once __DIR__ . '/../../../includes/config.php';
require_once __DIR__ . '/../../../includes/account_functions.php';
require_once __DIR__ . '/../../../includes/return_v2_functions.php';
require_once __DIR__ . '/../sales_return_module.php';

ensure_return_v2_schema($db);
$accounts = ame_active_accounts($db);

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$return_workspace_embed = ($_GET['workspace_embed'] ?? '') === '1';
if (!$return_workspace_embed) {
    include __DIR__ . '/../../../partials/header.php';
    ame_sales_return_include_nav('quick');
}
?>
<?php if ($return_workspace_embed): ?><style>html, body { margin:0; padding:0; background:transparent; }</style><?php endif; ?>
<link rel="stylesheet" href="/assets/css/sales-return-module.css?v=<?php echo htmlspecialchars(AME_SALES_RETURN_MODULE_REV, ENT_QUOTES, 'UTF-8'); ?>">
<style>
    .qr-wrap { max-width: 520px; margin: 0 auto; padding: 14px; }
    .qr-hero { text-align: center; margin-bottom: 18px; }
    .qr-hero h2 { margin: 0; color: #991b1b; font-size: 1.25rem; }
    .qr-hero p { margin: 8px 0 0; color: #64748b; font-size: 0.85rem; line-height: 1.45; }
    .qr-step { background: #fff; border: 1px solid #fecaca; border-radius: 14px; padding: 16px; margin-bottom: 12px; box-shadow: 0 4px 16px rgba(220,38,38,0.06); }
    .qr-step-num { display: inline-block; background: #dc2626; color: #fff; font-weight: 800; font-size: 0.7rem; padding: 3px 8px; border-radius: 999px; margin-bottom: 8px; }
    .qr-step h3 { margin: 0 0 10px; font-size: 0.95rem; color: #0f172a; }
    .qr-input { width: 100%; padding: 12px 13px; border: 1.5px solid #e2e8f0; border-radius: 10px; font-size: 0.95rem; box-sizing: border-box; }
    .qr-input:disabled { background: #f8fafc; color: #94a3b8; }
    .qr-chip { display: none; margin-top: 10px; padding: 12px; background: #fef2f2; border-radius: 10px; border: 1px solid #fecaca; }
    .qr-chip.show { display: block; }
    .qr-results { position: relative; border: 1px solid #e2e8f0; border-radius: 10px; max-height: 220px; overflow: auto; display: none; margin-top: 8px; background: #fff; }
    .qr-results.open { display: block; }
    .qr-result-item { width: 100%; text-align: left; padding: 10px 12px; border: none; border-bottom: 1px solid #f1f5f9; background: #fff; cursor: pointer; font-size: 0.85rem; }
    .qr-result-item:hover { background: #fef2f2; }
    .qr-result-item small { display: block; color: #64748b; margin-top: 3px; }
    .qr-summary { display: none; }
    .qr-summary.show { display: block; }
    .qr-row { display: flex; justify-content: space-between; padding: 6px 0; font-size: 0.88rem; border-bottom: 1px dashed #f1f5f9; }
    .qr-submit { width: 100%; margin-top: 14px; padding: 15px; border: none; border-radius: 12px; font-weight: 800; font-size: 1rem; cursor: pointer;
        background: linear-gradient(135deg, #dc2626, #b91c1c); color: #fff; box-shadow: 0 6px 18px rgba(220,38,38,0.35); }
    .qr-submit:disabled { opacity: 0.45; cursor: not-allowed; box-shadow: none; }
    .qr-muted { font-size: 0.78rem; color: #94a3b8; margin-top: 8px; }
    .qr-price-modes { display: flex; flex-wrap: wrap; gap: 6px; align-items: center; margin: 10px 0 8px; }
    .qr-price-modes > span { font-size: 0.8rem; font-weight: 800; color: #0f172a; width: 100%; }
    .qr-price-modes button { flex: 1; min-width: 0; min-height: 38px; padding: 6px 8px; border-radius: 10px; border: 1.5px solid #cbd5e1; background: #fff; font-weight: 800; font-size: 0.8rem; cursor: pointer; color: #334155; }
    .qr-price-modes button.is-on { border-color: #dc2626; background: #fef2f2; color: #991b1b; box-shadow: 0 0 0 1px #fecaca; }
    .qr-price-note { display: none; margin: 0 0 8px; font-size: 0.75rem; font-weight: 700; color: #b45309; }
    .qr-price-note.show { display: block; }
    .qr-price-inp { width: 100px; text-align: right; padding: 6px 8px; border-radius: 8px; border: 1.5px solid #e2e8f0; font-weight: 700; }
    .qr-price-inp:focus { border-color: #dc2626; outline: none; }
</style>
<link rel="stylesheet" href="/modules/returns/v2/return-design.css?v=<?php echo htmlspecialchars(AME_SALES_RETURN_MODULE_REV . '-returns-v2', ENT_QUOTES, 'UTF-8'); ?>">

<div class="qr-wrap rv2-design">
    <div class="qr-hero">
        <h2>⚡ দ্রুত বিক্রয় ফেরত</h2>
        <p>① কাস্টমার বাছুন বা Retail Customer-এর জন্য ফাঁকা রাখুন → ② পণ্য বেছে নিন → ফেরত সম্পন্ন করে প্রিন্টযোগ্য মেমো তৈরি করুন</p>
    </div>

    <?php if (!empty($_SESSION['error'])): ?>
        <div style="background:#fef2f2;color:#b91c1c;padding:12px;border-radius:10px;margin-bottom:12px;font-size:0.88rem;">
            <?php echo htmlspecialchars((string)$_SESSION['error'], ENT_QUOTES, 'UTF-8'); unset($_SESSION['error']); ?>
        </div>
    <?php endif; ?>

    <form method="post" action="actions/quick_customer_return.php" id="quickReturnForm" target="_top">
        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">
        <input type="hidden" name="customer_id" id="qrCustomerId" value="">
        <input type="hidden" name="customer_name" id="qrCustomerName" value="Retail Customer">
        <input type="hidden" name="sale_id" id="qrSaleId" value="">
        <input type="hidden" name="product_id" id="qrProductId" value="">
        <input type="hidden" name="unit_price" id="qrUnitPrice" value="">
        <input type="hidden" name="sales_type" id="qrSalesType" value="retail">

        <div class="qr-step">
            <span class="qr-step-num">১</span>
            <h3>কাস্টমার (ঐচ্ছিক)</h3>
            <input type="text" class="qr-input" id="qrCustSearch" autocomplete="off" placeholder="নাম, ফোন বা কোড — Retail Customer হলে খালি রাখুন">
            <div class="qr-results" id="qrCustResults"></div>
            <div class="qr-chip" id="qrCustChip"><strong id="qrCustName"></strong><br><small id="qrCustBal"></small><button type="button" id="qrClearCustomer">কাস্টমার সরান</button></div>
        </div>

        <div class="qr-step">
            <span class="qr-step-num">২</span>
            <h3 id="qrProductHeading">পণ্য (ক্যাটালগ থেকে)</h3>
            <input type="text" class="qr-input" id="qrProdSearch" autocomplete="off" placeholder="পণ্যের নাম বা কোড লিখুন...">
            <div class="qr-results" id="qrProdResults"></div>
            <div class="qr-chip" id="qrProdChip"><strong id="qrProdName"></strong><br><small id="qrProdMeta"></small></div>
        </div>

        <div class="qr-step qr-summary" id="qrSummary">
            <span class="qr-step-num">৩</span>
            <h3>ফেরত নিশ্চিত করুন</h3>
            <div id="qrRetailAccountGroup">
                <label for="qrAccountSelect">Retail Customer ফেরত পেমেন্ট অ্যাকাউন্ট *</label>
                <select name="account_id" id="qrAccountSelect" required>
                    <?php echo ame_render_account_options($accounts, 0, 'যে অ্যাকাউন্ট থেকে ফেরত যাবে'); ?>
                </select>
                <p class="qr-muted">নিবন্ধিত কাস্টমার বাছলে তার ব্যালেন্সে সমন্বয় হবে; কাস্টমার না বাছলে নির্বাচিত অ্যাকাউন্ট থেকে ফেরত যাবে।</p>
            </div>
            <div class="qr-price-modes" id="qrPriceModes" role="group" aria-label="ফেরতের দামের ধরন">
                <span>ফেরতের দাম</span>
                <button type="button" data-qr-price="wholesale">পাইকারি</button>
                <button type="button" data-qr-price="retail" class="is-on">খুচরা</button>
                <button type="button" data-qr-price="dealer">ডিলার</button>
                <button type="button" data-qr-price="price">প্রাইস</button>
            </div>
            <p class="qr-price-note" id="qrPriceNote" role="status"></p>
            <div class="qr-row"><span>ফেরত পরিমাণ</span>
                <input type="number" name="qty" id="qrQty" min="0.01" step="0.01" value="1" style="width:80px;text-align:right;padding:6px;border-radius:8px;border:1px solid #e2e8f0;">
            </div>
            <div class="qr-row"><span>একক মূল্য</span>
                <span id="qrPriceShowWrap">
                    <input type="number" class="qr-price-inp" id="qrPriceInp" min="0" step="0.01" value="0" aria-label="একক মূল্য">
                    <span id="qrPriceShow" style="display:none;">৳0</span>
                </span>
            </div>
            <input type="hidden" name="reason" value="গ্রাহক ফেরত">
            <p class="qr-muted">সংরক্ষণ করলে: স্টক বাড়বে, ক্রেতার বকেয়া থেকে টাকা কমবে, ফেরত মেমো তৈরি — শেয়ার/প্রিন্ট করা যাবে।</p>
            <button type="submit" class="qr-submit" id="qrSubmitBtn" disabled>✓ ফেরত নিন ও মেমো দেখুন</button>
        </div>
    </form>
</div>

<script>
(function () {
    var state = { customerId: 0, customerName: 'Retail Customer', line: null, priceType: 'retail' };
    var qrTypeLabels = { wholesale: 'পাইকারি', retail: 'খুচরা', dealer: 'ডিলার', price: 'প্রাইস' };

    function qrUnitFor(line, type) {
        if (!line) return 0;
        var inv = Number(line.unit_price) || 0;
        if (type === 'wholesale') return Number(line.wholesale_price) || 0;
        if (type === 'dealer') return Number(line.dealer_price) || 0;
        if (type === 'price') return Number(line.ask_price) || inv;
        return Number(line.retail_price) || inv;
    }
    function qrShowPriceNote(msg) {
        var el = document.getElementById('qrPriceNote');
        if (!el) return;
        if (msg) { el.textContent = msg; el.classList.add('show'); } else { el.textContent = ''; el.classList.remove('show'); }
    }
    function qrSyncPriceUi() {
        var ln = state.line;
        if (!ln) return;
        var unit = qrUnitFor(ln, state.priceType);
        if (state.priceType !== 'price' && unit <= 0) {
            qrShowPriceNote((qrTypeLabels[state.priceType] || '') + ' দাম পণ্যে সেট নেই — প্রাইস বা অন্য ধরন বেছে নিন।');
        } else {
            qrShowPriceNote('');
        }
        var inp = document.getElementById('qrPriceInp');
        var hid = document.getElementById('qrUnitPrice');
        var show = document.getElementById('qrPriceShow');
        if (state.priceType === 'price') {
            inp.style.display = '';
            inp.readOnly = false;
            if (document.activeElement !== inp) inp.value = Number(ln.ask_price || ln.unit_price || 0).toFixed(2);
        } else {
            inp.style.display = '';
            inp.readOnly = true;
            inp.value = unit > 0 ? unit.toFixed(2) : '0.00';
        }
        var v = parseFloat(inp.value) || 0;
        hid.value = v;
        if (show) show.textContent = '৳' + v.toFixed(2);
        var salesEl = document.getElementById('qrSalesType');
        if (salesEl) salesEl.value = (state.priceType === 'retail') ? 'retail' : 'wholesale';
    }
    function qrSetPriceType(type) {
        state.priceType = type;
        document.querySelectorAll('#qrPriceModes [data-qr-price]').forEach(function (btn) {
            btn.classList.toggle('is-on', btn.getAttribute('data-qr-price') === type);
        });
        if (state.line && type !== 'price') {
            var u = qrUnitFor(state.line, type);
            if (u > 0) state.line.ask_price = u;
        }
        qrSyncPriceUi();
    }
    document.getElementById('qrPriceModes').addEventListener('click', function (ev) {
        var btn = ev.target.closest('[data-qr-price]');
        if (!btn || !state.line) return;
        qrSetPriceType(btn.getAttribute('data-qr-price'));
    });
    document.getElementById('qrPriceInp').addEventListener('input', function () {
        if (!state.line || state.priceType !== 'price') return;
        var v = parseFloat(this.value) || 0;
        state.line.ask_price = v;
        document.getElementById('qrUnitPrice').value = v;
    });
    var custIn = document.getElementById('qrCustSearch');
    var custBox = document.getElementById('qrCustResults');
    var prodIn = document.getElementById('qrProdSearch');
    var prodBox = document.getElementById('qrProdResults');
    var retailAccountGroup = document.getElementById('qrRetailAccountGroup');
    var accountSelect = document.getElementById('qrAccountSelect');
    var productHeading = document.getElementById('qrProductHeading');
    var productSearchVersion = 0;

    function syncCustomerMode() {
        var retail = !state.customerId;
        state.customerName = retail ? 'Retail Customer' : state.customerName;
        document.getElementById('qrCustomerName').value = state.customerName;
        retailAccountGroup.style.display = retail ? 'block' : 'none';
        accountSelect.required = retail;
        if (!retail) accountSelect.value = '';
        productHeading.textContent = retail ? 'পণ্য (ক্যাটালগ থেকে)' : 'পণ্য (কাস্টমারের মেমো থেকে)';
        prodIn.placeholder = retail ? 'পণ্যের নাম বা কোড লিখুন...' : 'পণ্যের নাম বা কোড...';
    }

    function closeProductResults() {
        clearTimeout(prodIn._t);
        productSearchVersion++;
        prodBox.classList.remove('open');
        prodBox.style.display = 'none';
        prodBox.innerHTML = '';
    }

    function esc(s) {
        return String(s || '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
    }
    function fmtBal(n) {
        var v = Number(n) || 0;
        if (v > 0.009) return 'বকেয়া ৳' + v.toFixed(2);
        if (v < -0.009) return 'জমা ৳' + Math.abs(v).toFixed(2);
        return 'সমান ৳0.00';
    }
    function bindSearch(input, box, kind, onPick) {
        var timer = null;
        var searchVersion = 0;
        var rows = [];
        function close() {
            clearTimeout(timer);
            searchVersion++;
            box.classList.remove('open');
            box.style.display = 'none';
            box.innerHTML = '';
        }
        input.addEventListener('input', function () {
            clearTimeout(timer);
            var version = ++searchVersion;
            var q = input.value.trim();
            if (!q) { close(); return; }
            timer = setTimeout(function () {
                fetch('actions/search_lookup.php?kind=' + kind + '&q=' + encodeURIComponent(q), { credentials: 'same-origin' })
                    .then(function (r) { return r.json(); })
                    .then(function (data) {
                        if (version !== searchVersion) return;
                        rows = data.rows || [];
                        box.innerHTML = rows.length
                            ? rows.map(function (row, i) {
                                return '<button type="button" class="qr-result-item" data-i="' + i + '">' + (kind === 'customer'
                                    ? esc(row.name) + '<small>' + esc((row.phone || '') + ' · ' + fmtBal(row.balance)) + '</small>'
                                    : esc(row.name)) + '</button>';
                            }).join('')
                            : '<div class="qr-result-item" style="cursor:default;">মিল নেই</div>';
                        box.style.display = 'block';
                        box.classList.add('open');
                    });
            }, 160);
        });
        box.addEventListener('click', function (ev) {
            var b = ev.target.closest('[data-i]');
            if (!b) return;
            var row = rows[Number(b.getAttribute('data-i'))];
            close();
            input.value = '';
            if (row) onPick(row);
        });
        document.addEventListener('click', function (ev) {
            if (!ev.target.closest('#' + input.id) && !ev.target.closest('#' + box.id)) close();
        });
    }

    bindSearch(custIn, custBox, 'customer', function (c) {
        state.customerId = Number(c.id) || 0;
        state.customerName = c.name || 'Retail Customer';
        document.getElementById('qrCustomerId').value = state.customerId;
        document.getElementById('qrCustName').textContent = c.name;
        document.getElementById('qrCustBal').textContent = fmtBal(c.balance);
        document.getElementById('qrCustChip').classList.add('show');
        syncCustomerMode();
        prodIn.focus();
        resetProduct();
    });

    document.getElementById('qrClearCustomer').addEventListener('click', function () {
        state.customerId = 0;
        state.customerName = 'Retail Customer';
        document.getElementById('qrCustomerId').value = '';
        document.getElementById('qrCustChip').classList.remove('show');
        syncCustomerMode();
        resetProduct();
    });

    prodIn.addEventListener('input', function () {
        var q = prodIn.value.trim();
        clearTimeout(prodIn._t);
        if (!q) { closeProductResults(); return; }
        var version = ++productSearchVersion;
        prodIn._t = setTimeout(function () {
            var searchUrl = state.customerId
                ? 'actions/search_customer_products.php?customer_id=' + state.customerId + '&q=' + encodeURIComponent(q)
                : 'actions/search_lookup.php?kind=product&q=' + encodeURIComponent(q);
            fetch(searchUrl, { credentials: 'same-origin' })
                .then(function (r) { return r.json(); })
                .then(function (data) {
                    if (version !== productSearchVersion) return;
                    var lines = state.customerId
                        ? (data.lines || [])
                        : (data.rows || []).map(function (row) {
                            return {
                                sale_id: null,
                                product_id: row.id,
                                product_name: row.name,
                                invoice_number: 'Retail Customer',
                                remaining: null,
                                unit_price: row.sale_price,
                                retail_price: row.sale_price,
                                wholesale_price: row.wholesale_price,
                                dealer_price: row.dealer_price,
                                ask_price: row.sale_price,
                                manual: true
                            };
                        });
                    prodBox.innerHTML = lines.length
                        ? lines.map(function (ln, i) {
                            var meta = ln.manual
                                ? 'Retail Customer · খুচরা ৳' + Number(ln.retail_price || ln.unit_price || 0).toFixed(2)
                                    + ' · পাইকারি ৳' + Number(ln.wholesale_price || 0).toFixed(2)
                                : 'মেমো ' + esc(ln.invoice_number) + ' · বাকি ' + Number(ln.remaining).toFixed(2)
                                    + ' · খুচরা ৳' + Number(ln.retail_price || ln.unit_price || 0).toFixed(2)
                                    + ' · পাইকারি ৳' + Number(ln.wholesale_price || 0).toFixed(2)
                                    + ' · ডিলার ৳' + Number(ln.dealer_price || 0).toFixed(2);
                            return '<button type="button" class="qr-result-item" data-li="' + i + '">' + esc(ln.product_name)
                                + '<small>' + meta + '</small></button>';
                        }).join('')
                        : '<div class="qr-result-item" style="cursor:default;">' + (state.customerId ? 'ফেরতযোগ্য পণ্য নেই' : 'কোনো পণ্য পাওয়া যায়নি') + '</div>';
                    prodBox._lines = lines;
                    prodBox.style.display = 'block';
                    prodBox.classList.add('open');
                });
        }, 180);
    });

    prodBox.addEventListener('click', function (ev) {
        var b = ev.target.closest('[data-li]');
        if (!b || !prodBox._lines) return;
        var ln = prodBox._lines[Number(b.getAttribute('data-li'))];
        if (!ln) return;
        closeProductResults();
        ln.ask_price = Number(ln.unit_price) || Number(ln.retail_price) || 0;
        state.line = ln;
        state.priceType = 'retail';
        document.querySelectorAll('#qrPriceModes [data-qr-price]').forEach(function (btn) {
            btn.classList.toggle('is-on', btn.getAttribute('data-qr-price') === 'retail');
        });
        document.getElementById('qrSaleId').value = ln.sale_id || '';
        document.getElementById('qrProductId').value = ln.product_id;
        document.getElementById('qrProdName').textContent = ln.product_name;
        document.getElementById('qrProdMeta').textContent = ln.manual
            ? 'Retail Customer · ক্যাটালগ পণ্য · খুচরা ৳' + Number(ln.retail_price || ln.unit_price || 0).toFixed(2)
            : 'মেমো ' + ln.invoice_number + ' · সর্বোচ্চ ' + Number(ln.remaining).toFixed(2)
                + ' · খুচরা ৳' + Number(ln.retail_price || ln.unit_price || 0).toFixed(2)
                + ' · পাইকারি ৳' + Number(ln.wholesale_price || 0).toFixed(2)
                + ' · ডিলার ৳' + Number(ln.dealer_price || 0).toFixed(2);
        document.getElementById('qrProdChip').classList.add('show');
        if (ln.manual) {
            document.getElementById('qrQty').removeAttribute('max');
            document.getElementById('qrQty').value = 1;
        } else {
            document.getElementById('qrQty').max = ln.remaining;
            document.getElementById('qrQty').value = Math.min(1, Number(ln.remaining));
        }
        document.getElementById('qrSummary').classList.add('show');
        document.getElementById('qrSubmitBtn').disabled = false;
        qrSyncPriceUi();
        prodIn.value = ln.product_name;
    });

    document.addEventListener('click', function (ev) {
        if (!ev.target.closest('#qrProdSearch') && !ev.target.closest('#qrProdResults')) closeProductResults();
    });

    function resetProduct() {
        state.line = null;
        state.priceType = 'retail';
        closeProductResults();
        qrShowPriceNote('');
        ['qrSaleId', 'qrProductId', 'qrUnitPrice'].forEach(function (id) { document.getElementById(id).value = ''; });
        document.getElementById('qrProdChip').classList.remove('show');
        document.getElementById('qrSummary').classList.remove('show');
        document.getElementById('qrSubmitBtn').disabled = true;
        document.getElementById('qrPriceInp').value = '0';
        prodIn.value = '';
    }
    syncCustomerMode();
})();
</script>

<?php if (!$return_workspace_embed) include __DIR__ . '/../../../partials/footer.php'; ?>