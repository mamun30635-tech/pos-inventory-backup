<?php
if (!headers_sent()) {
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Pragma: no-cache');
    header('Expires: 0');
}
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
<style>
    .qr-wrap { width: 100%; max-width: 100%; margin: 0; padding: 14px; }
    .qr-hero { text-align: center; margin-bottom: 18px; }
    .qr-hero h2 { margin: 0; color: #991b1b; font-size: 1.25rem; }
    .qr-hero p { margin: 8px 0 0; color: #64748b; font-size: 0.85rem; line-height: 1.45; }
    .qr-step { position: relative; background: #fff; border: 1px solid #fecaca; border-radius: 14px; padding: 16px; margin-bottom: 12px; box-shadow: 0 4px 16px rgba(220,38,38,0.06); overflow: visible; }
    .qr-step:focus-within { z-index: 25; }
    .qr-search-wrap { position: relative; }
    .qr-step-num { display: inline-block; background: #dc2626; color: #fff; font-weight: 800; font-size: 0.78rem; padding: 3px 10px; border-radius: 999px; margin-bottom: 8px; }
    .qr-step h3 { margin: 0 0 10px; font-size: 1rem; color: #0f172a; font-weight: 800; }
    .qr-input { width: 100%; padding: 12px 13px; border: 1.5px solid #94a3b8; border-radius: 10px; font-size: 1rem; color: #0f172a; font-weight: 600; box-sizing: border-box; }
    .qr-input:disabled { background: #f1f5f9; color: #475569; }
    .qr-chip { display: none; margin-top: 10px; padding: 12px; background: #fef2f2; border-radius: 10px; border: 1px solid #fecaca; color: #0f172a; }
    .qr-chip.show { display: block; }
    .qr-chip button { margin-top: 8px; padding: 6px 12px; border: 1.5px solid #dc2626; border-radius: 8px; background: #fff; color: #991b1b; font-weight: 800; cursor: pointer; }
    .qr-results { position: absolute; left: 0; right: 0; top: calc(100% + 4px); border: 1.5px solid #64748b; border-radius: 10px; max-height: 280px; overflow-y: auto; display: none; background: #fff; z-index: 1200; box-shadow: 0 10px 26px rgba(15, 23, 42, 0.16); }
    .qr-results.open { display: block; }
    .qr-result-item { width: 100%; text-align: left; padding: 10px 13px; border: none; border-bottom: 1px solid #e2e8f0; background: #fff; color: #0f172a; font-weight: 700; cursor: pointer; font-size: 0.95rem; }
    .qr-result-item:hover { background: #eff6ff; }
    .qr-result-item small { display: block; color: #334155; font-weight: 600; font-size: 0.84rem; margin-top: 3px; }
    .qr-summary { display: none; }
    .qr-summary.show { display: block; }
    .qr-row { display: flex; justify-content: space-between; align-items: center; padding: 8px 0; font-size: 0.96rem; font-weight: 700; color: #0f172a; border-bottom: 1px dashed #cbd5e1; }
    .qr-submit { width: 100%; margin-top: 14px; padding: 15px; border: none; border-radius: 12px; font-weight: 800; font-size: 1.05rem; cursor: pointer;
        background: linear-gradient(135deg, #059669, #047857); color: #fff; box-shadow: 0 6px 18px rgba(5,150,105,0.28); }
    .qr-submit:disabled { background: #64748b; color: #ffffff; cursor: not-allowed; box-shadow: none; }
    .qr-muted { font-size: 0.86rem; font-weight: 600; color: #334155; margin-top: 8px; line-height: 1.45; }
    .qr-price-modes { display: flex; flex-wrap: wrap; gap: 6px; align-items: center; margin: 10px 0 8px; }
    .qr-price-modes > span { font-size: 0.92rem; font-weight: 800; color: #0f172a; width: 100%; }
    .qr-price-modes button { flex: 1; min-width: 0; min-height: 40px; padding: 6px 8px; border-radius: 10px; border: 1.5px solid #64748b; background: #fff; font-weight: 800; font-size: 0.9rem; cursor: pointer; color: #0f172a; }
    .qr-price-modes button.is-on { border-color: #1d4ed8; background: #dbeafe; color: #1e3a8a; box-shadow: 0 0 0 1px #93c5fd; }
    .qr-price-note { display: none; margin: 0 0 8px; font-size: 0.85rem; font-weight: 700; color: #92400e; }
    .qr-price-note.show { display: block; }
    .qr-price-inp { width: 112px; text-align: right; padding: 6px 8px; border-radius: 8px; border: 1.5px solid #94a3b8; color: #0f172a; font-weight: 800; }
    .qr-price-inp:focus { border-color: #1d4ed8; outline: none; }
</style>
<?php if (empty($GLOBALS['ame_return_design_css_loaded'])): $GLOBALS['ame_return_design_css_loaded'] = true; ?>
<link rel="stylesheet" href="/modules/returns/v2/return-design.css?v=<?php echo htmlspecialchars(AME_SALES_RETURN_MODULE_REV . '-returns-v2-modal-center-20261221', ENT_QUOTES, 'UTF-8'); ?>">
<?php endif; ?>
<?php if ($return_workspace_embed): $qrAccAssetVer = defined('AME_ASSET_VERSION') ? AME_ASSET_VERSION : AME_SALES_RETURN_MODULE_REV; ?>
<link rel="stylesheet" href="/assets/css/ame-account-select.css?v=<?php echo htmlspecialchars($qrAccAssetVer, ENT_QUOTES, 'UTF-8'); ?>">
<script src="/assets/js/ame-account-select.js?v=<?php echo htmlspecialchars($qrAccAssetVer, ENT_QUOTES, 'UTF-8'); ?>" defer></script>
<?php endif; ?>

<div class="qr-wrap rv2-design">
    <div class="qr-hero">
        <h2>⚡ দ্রুত বিক্রয় ফেরত</h2>
        <p>① কাস্টমার বাছুন বা Retail Customer-এর জন্য ফাঁকা রাখুন → ② পণ্য বেছে নিন → ফেরত সম্পন্ন করে প্রিন্টযোগ্য মেমো তৈরি করুন</p>
    </div>

    <?php if (!empty($_SESSION['error'])): ?>
        <div style="background:#fef2f2;color:#991b1b;border:1px solid #fca5a5;padding:12px 14px;border-radius:10px;margin-bottom:12px;font-size:0.95rem;font-weight:700;">
            <?php echo htmlspecialchars((string)$_SESSION['error'], ENT_QUOTES, 'UTF-8'); unset($_SESSION['error']); ?>
        </div>
    <?php endif; ?>

    <form method="post" action="actions/quick_customer_return.php" id="quickReturnForm" target="_top" data-confirm="custom" data-ame-allow-resubmit="1">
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
            <div class="qr-search-wrap">
                <input type="text" class="qr-input" id="qrCustSearch" autocomplete="off" placeholder="নাম, ফোন বা কোড — Retail Customer হলে খালি রাখুন">
                <div class="qr-results" id="qrCustResults"></div>
            </div>
            <div class="qr-chip" id="qrCustChip"><strong id="qrCustName"></strong><br><small id="qrCustBal"></small><br><button type="button" id="qrClearCustomer">কাস্টমার সরান</button></div>
        </div>

        <div class="qr-step">
            <span class="qr-step-num">২</span>
            <h3 id="qrProductHeading">পণ্য (ক্যাটালগ থেকে)</h3>
            <div class="qr-search-wrap">
                <input type="text" class="qr-input" id="qrProdSearch" autocomplete="off" placeholder="পণ্যের নাম, আইডি, কোড বা বারকোড লিখুন...">
                <div class="qr-results" id="qrProdResults"></div>
            </div>
            <div class="qr-chip" id="qrProdChip"><strong id="qrProdName"></strong><br><small id="qrProdMeta"></small></div>
        </div>

        <div class="qr-step qr-summary" id="qrSummary">
            <span class="qr-step-num">৩</span>
            <h3>ফেরত নিশ্চিত করুন</h3>
            <div id="qrRetailAccountGroup">
                <label for="qrAccountSelect" style="display:block;font-weight:800;font-size:0.95rem;color:#0f172a;margin-bottom:6px;">Retail Customer ফেরত পেমেন্ট অ্যাকাউন্ট *</label>
                <select class="ame-account-select" data-ame-account-select="1" data-ame-direction="pay" name="account_id" id="qrAccountSelect" required>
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
            rows = [];
        }
        input.addEventListener('input', function () {
            clearTimeout(timer);
            var version = ++searchVersion;
            var q = input.value.trim();
            if (!q) { close(); return; }
            timer = setTimeout(function () {
                fetch('actions/search_lookup.php?kind=' + encodeURIComponent(kind) + '&q=' + encodeURIComponent(q) + '&limit=80', { credentials: 'same-origin', headers: { 'Accept': 'application/json' } })
                    .then(function (r) {
                        if (!r.ok) throw new Error('HTTP ' + r.status);
                        return r.json();
                    })
                    .then(function (data) {
                        if (version !== searchVersion) return;
                        if (!data || data.ok === false) {
                            box.innerHTML = '<div class="qr-result-item" style="cursor:default;color:#991b1b;">সার্চ লোড হয়নি। আবার চেষ্টা করুন।</div>';
                            box.style.display = 'block';
                            box.classList.add('open');
                            return;
                        }
                        rows = Array.isArray(data.rows) ? data.rows : [];
                        box.innerHTML = rows.length
                            ? rows.map(function (row, i) {
                                return '<button type="button" class="qr-result-item" data-i="' + i + '">' + (kind === 'customer'
                                    ? esc(row.name) + '<small>' + esc((row.phone || '') + (row.code ? ' · ' + row.code : '') + ' · ' + fmtBal(row.balance)) + '</small>'
                                    : esc(row.name)) + '</button>';
                            }).join('')
                            : '<div class="qr-result-item" style="cursor:default;color:#334155;">মিল নেই</div>';
                        box.style.display = 'block';
                        box.classList.add('open');
                    })
                    .catch(function () {
                        if (version !== searchVersion) return;
                        box.innerHTML = '<div class="qr-result-item" style="cursor:default;color:#991b1b;">সার্ভার সংযোগ সমস্যা। আবার লিখুন।</div>';
                        box.style.display = 'block';
                        box.classList.add('open');
                    });
            }, 160);
        });
        input.addEventListener('keydown', function (ev) {
            if (ev.key === 'Escape') close();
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
                ? 'actions/search_customer_products.php?customer_id=' + encodeURIComponent(String(state.customerId)) + '&q=' + encodeURIComponent(q)
                : 'actions/search_lookup.php?kind=product&q=' + encodeURIComponent(q) + '&limit=80';
            fetch(searchUrl, { credentials: 'same-origin', headers: { 'Accept': 'application/json' } })
                .then(function (r) {
                    if (!r.ok) throw new Error('HTTP ' + r.status);
                    return r.json();
                })
                .then(function (data) {
                    if (version !== productSearchVersion) return;
                    if (!data || data.ok === false || data.status === 'error') {
                        prodBox.innerHTML = '<div class="qr-result-item" style="cursor:default;color:#991b1b;">' + esc((data && data.message) || 'পণ্য লোড হয়নি। আবার চেষ্টা করুন।') + '</div>';
                        prodBox.style.display = 'block';
                        prodBox.classList.add('open');
                        return;
                    }
                    var lines = state.customerId
                        ? (Array.isArray(data.lines) ? data.lines : [])
                        : (Array.isArray(data.rows) ? data.rows : []).map(function (row) {
                            return {
                                sale_id: null,
                                product_id: row.id,
                                product_name: row.name,
                                code: row.code || '',
                                barcode: row.barcode || '',
                                stock: row.stock,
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
                            var metaParts = [];
                            if (ln.manual) {
                                metaParts.push('ID: ' + Number(ln.product_id));
                                if (ln.code) metaParts.push('কোড: ' + esc(ln.code));
                                if (ln.barcode && ln.barcode !== ln.code) metaParts.push('বারকোড: ' + esc(ln.barcode));
                                metaParts.push('স্টক: ' + Number(ln.stock || 0));
                                metaParts.push('খুচরা ৳' + Number(ln.retail_price || ln.unit_price || 0).toFixed(2));
                                metaParts.push('পাইকারি ৳' + Number(ln.wholesale_price || 0).toFixed(2));
                            } else {
                                metaParts.push('মেমো ' + esc(ln.invoice_number));
                                metaParts.push('বাকি ' + Number(ln.remaining).toFixed(2));
                                metaParts.push('খুচরা ৳' + Number(ln.retail_price || ln.unit_price || 0).toFixed(2));
                                metaParts.push('পাইকারি ৳' + Number(ln.wholesale_price || 0).toFixed(2));
                                metaParts.push('ডিলার ৳' + Number(ln.dealer_price || 0).toFixed(2));
                            }
                            return '<button type="button" class="qr-result-item" data-li="' + i + '">' + esc(ln.product_name)
                                + '<small>' + metaParts.join(' · ') + '</small></button>';
                        }).join('')
                        : '<div class="qr-result-item" style="cursor:default;color:#334155;">' + (state.customerId ? 'এই ক্রেতার মেমোতে ফেরতযোগ্য পণ্য নেই' : 'কোনো পণ্য পাওয়া যায়নি') + '</div>';
                    prodBox._lines = lines;
                    prodBox.style.display = 'block';
                    prodBox.classList.add('open');
                })
                .catch(function () {
                    if (version !== productSearchVersion) return;
                    prodBox.innerHTML = '<div class="qr-result-item" style="cursor:default;color:#991b1b;">সার্ভার সংযোগ সমস্যা। আবার লিখুন।</div>';
                    prodBox.style.display = 'block';
                    prodBox.classList.add('open');
                });
        }, 160);
    });

    prodIn.addEventListener('keydown', function (ev) {
        if (ev.key === 'Escape') closeProductResults();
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
            ? ('ID: ' + Number(ln.product_id) + (ln.code ? ' · কোড: ' + ln.code : '') + ' · স্টক: ' + Number(ln.stock || 0) + ' · খুচরা ৳' + Number(ln.retail_price || ln.unit_price || 0).toFixed(2))
            : ('মেমো ' + ln.invoice_number + ' · সর্বোচ্চ ' + Number(ln.remaining).toFixed(2)
                + ' · খুচরা ৳' + Number(ln.retail_price || ln.unit_price || 0).toFixed(2)
                + ' · পাইকারি ৳' + Number(ln.wholesale_price || 0).toFixed(2)
                + ' · ডিলার ৳' + Number(ln.dealer_price || 0).toFixed(2));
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
    var qrForm = document.getElementById('quickReturnForm');
    if (qrForm) {
        qrForm.addEventListener('submit', function (e) {
            if (!document.getElementById('qrProductId').value) {
                e.preventDefault();
                alert('একটি পণ্য নির্বাচন করুন।');
                return;
            }
            if (!state.customerId && accountSelect && !String(accountSelect.value || '').trim()) {
                e.preventDefault();
                alert('Retail Customer ফেরতের জন্য পেমেন্ট অ্যাকাউন্ট নির্বাচন করুন।');
                accountSelect.focus();
                return;
            }
            e.preventDefault();
            e.stopPropagation();
            var prodLabel = (document.getElementById('qrProdName') && document.getElementById('qrProdName').textContent.trim()) || 'নির্বাচিত পণ্য';
            var qtyVal = parseFloat(document.getElementById('qrQty') ? document.getElementById('qrQty').value : '0') || 0;
            var priceVal = parseFloat(document.getElementById('qrUnitPrice') ? document.getElementById('qrUnitPrice').value : '0') || 0;
            if (!priceVal) {
                priceVal = parseFloat(document.getElementById('qrPriceInp') ? document.getElementById('qrPriceInp').value : '0') || 0;
            }
            var totalAmt = qtyVal * priceVal;
            var custName = state.customerId ? (state.customerName || 'নিবন্ধিত কাস্টমার') : 'রিটেল কাস্টমার (Retail)';
            var accText = 'গ্রাহক ব্যালেন্স সমন্বয়';
            if (!state.customerId && accountSelect && accountSelect.selectedIndex >= 0 && accountSelect.options[accountSelect.selectedIndex]) {
                accText = String(accountSelect.options[accountSelect.selectedIndex].textContent || '').trim() || 'নির্বাচিত অ্যাকাউন্ট';
            }
            var summary = {
                title: 'দ্রুত ফেরত নিশ্চিতকরণ',
                subtitle: 'ফেরতের তথ্য যাচাই করুন। নিশ্চিত করলে সাথে সাথেই মেমো ওপেন হবে।',
                icon: '⚡',
                tone: 'return',
                customer: custName,
                itemsLabel: 'পণ্য ও পরিমাণ',
                items: prodLabel + ' · পরিমাণ: ' + Number(qtyVal.toFixed(2)),
                amountLabel: 'মোট ফেরত টাকা',
                amount: '৳' + totalAmt.toFixed(2),
                accountLabel: 'অ্যাকাউন্ট / সমন্বয়',
                account: accText
            };
            if (typeof window.ameReturnConfirmAndSubmit === 'function') {
                window.ameReturnConfirmAndSubmit(this, e, summary);
            } else if (typeof window.ameReturnSubmitAjax === 'function') {
                window.ameReturnSubmitAjax(this, e);
            }
        });
    }
    syncCustomerMode();
})();
</script>
<?php include __DIR__ . '/partials/instant_submit_js.php'; ?>
<?php if (!$return_workspace_embed) include __DIR__ . '/../../../partials/footer.php'; ?>