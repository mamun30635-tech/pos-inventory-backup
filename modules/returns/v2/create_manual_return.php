<?php
if (!headers_sent()) {
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Pragma: no-cache');
    header('Expires: 0');
}
require_once __DIR__ . '/../../../includes/config.php';
require_once __DIR__ . '/../../../includes/account_functions.php';
require_once __DIR__ . '/../../../includes/return_v2_functions.php';
ensure_return_v2_schema($db);

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$accounts = ame_active_accounts($db);

require_once __DIR__ . '/../sales_return_module.php';
$return_workspace_embed = ($_GET['workspace_embed'] ?? '') === '1';
if (!$return_workspace_embed) {
    include __DIR__ . '/../../../partials/header.php';
    ame_sales_return_include_nav('manual');
}
?>
<style>
    .mr-wrap { padding: 15px; width: 100%; max-width: 100%; margin: 0; }
    .mr-card { background:#fff; border-radius:18px; box-shadow: 0 12px 40px rgba(11,30,77,0.12); overflow:visible; }
    .mr-header { background: linear-gradient(135deg, #0B1E4D, #0091EA); color:#fff; padding: 20px 24px; border-radius:18px 18px 0 0; }
    .mr-header h2 { margin:0; font-size:18px; }
    .mr-body { padding: 22px 24px 26px; }

    .mr-group { margin-bottom: 16px; position: relative; }
    .mr-group label { display:block; font-weight:700; font-size:12.5px; color:#0B1E4D; margin-bottom:6px; }
    .mr-group input, .mr-group select, .mr-group textarea {
        width:100%; padding:11px 13px; border:1.5px solid #CFE3F7; border-radius:10px; font-size:14px; box-sizing:border-box;
    }
    .mr-group input:focus, .mr-group select:focus, .mr-group textarea:focus {
        outline:none; border-color:#0091EA; box-shadow:0 0 0 4px rgba(0,145,234,0.12);
    }

    .mr-results {
        position:absolute; left:0; right:0; top:calc(100% + 4px); background:#fff;
        border:1.5px solid #CFE3F7; border-radius:12px; box-shadow:0 12px 28px rgba(11,30,77,0.15);
        max-height:220px; overflow-y:auto; z-index:30; display:none;
    }
    .mr-results.open { display:block; }
    .mr-result-item { display:block; width:100%; padding:9px 13px; cursor:pointer; border:0; border-bottom:1px solid #F1F5F9; background:#fff; color:inherit; text-align:left; font-size:13px; }
    .mr-result-item:hover { background:#EAF4FF; }
    .mr-result-item small { color:#64748B; display:block; font-size:11px; }

    .mr-selected-chip {
        display:none; align-items:center; justify-content:space-between; gap:8px;
        background:#EAF4FF; border:1.5px solid #CFE3F7; border-radius:10px; padding:9px 12px; margin-top:8px; font-size:13px;
    }
    .mr-selected-chip.show { display:flex; }
    .mr-selected-chip button { border:none; background:none; color:#C62828; font-weight:800; cursor:pointer; }

    .mr-row { display:flex; gap:10px; }
    .mr-row .mr-group { flex:1; }

    .mr-total-box { background:#0A0E27; color:#fff; border-radius:12px; padding:12px; text-align:center; margin-bottom:16px; }
    .mr-total-box .amt { font-size:20px; font-weight:800; color:#22D3EE; }

    .mr-submit-btn { width:100%; padding:14px; border:none; border-radius:12px; background: linear-gradient(135deg,#0B1E4D,#0091EA); color:#fff; font-weight:800; font-size:15px; cursor:pointer; }
</style>
<?php if (empty($GLOBALS['ame_return_design_css_loaded'])): $GLOBALS['ame_return_design_css_loaded'] = true; ?>
<link rel="stylesheet" href="/modules/returns/v2/return-design.css?v=<?php echo htmlspecialchars(AME_SALES_RETURN_MODULE_REV . '-returns-v2-tabsfix-20261221', ENT_QUOTES, 'UTF-8'); ?>">
<?php endif; ?>
<?php if ($return_workspace_embed): $mrAccAssetVer = defined('AME_ASSET_VERSION') ? AME_ASSET_VERSION : AME_SALES_RETURN_MODULE_REV; ?>
<link rel="stylesheet" href="/assets/css/ame-account-select.css?v=<?php echo htmlspecialchars($mrAccAssetVer, ENT_QUOTES, 'UTF-8'); ?>">
<script src="/assets/js/ame-account-select.js?v=<?php echo htmlspecialchars($mrAccAssetVer, ENT_QUOTES, 'UTF-8'); ?>" defer></script>
<?php endif; ?>

<div class="mr-wrap rv2-design">
    <div class="mr-card">
        <div class="mr-header"><h2>✍️ Manual Return (ইনভয়েস ছাড়া)</h2></div>
        <div class="mr-body">
            <?php if (!empty($_SESSION['error'])): ?>
                <div style="background:#FFEBEE; color:#C62828; padding:12px 16px; border-radius:10px; margin-bottom:16px; font-size:13px;">
                    <?php echo htmlspecialchars($_SESSION['error']); unset($_SESSION['error']); ?>
                </div>
            <?php endif; ?>

            <form action="actions/save_manual_return.php" method="POST" id="manualForm" target="_top" data-confirm="custom" data-ame-allow-resubmit="1">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                <input type="hidden" name="customer_id" id="customerIdInput">
                <input type="hidden" name="customer_name" id="customerNameInput" value="রিটেল কাস্টমার">
                <input type="hidden" name="product_id" id="productIdInput">
                <input type="hidden" name="product_name" id="productNameInput">

                <div class="mr-group">
                    <label>👤 কাস্টমার (ঐচ্ছিক — Retail হলে খালি রাখুন)</label>
                    <input type="text" id="custSearch" autocomplete="off" placeholder="নাম বা ফোন দিয়ে খুঁজুন...">
                    <div class="mr-results" id="custResults"></div>
                    <div class="mr-selected-chip" id="custChip">
                        <span id="custChipText"></span>
                        <button type="button" onclick="clearCustomer()">✕</button>
                    </div>
                </div>

                <div class="mr-group">
                    <label for="prodSearch">📦 পণ্য *</label>
                    <input type="text" id="prodSearch" autocomplete="off" placeholder="পণ্যের নাম, আইডি, কোড বা বারকোড দিয়ে খুঁজুন...">
                    <div class="mr-results" id="prodResults"></div>
                    <div class="mr-selected-chip" id="prodChip">
                        <span id="prodChipText"></span>
                        <button type="button" onclick="clearProduct()" aria-label="পণ্য সরান">✕</button>
                    </div>
                </div>

                <div class="mr-row">
                    <div class="mr-group">
                        <label for="qtyInput">পরিমাণ *</label>
                        <input type="number" name="qty" id="qtyInput" step="0.01" min="0.01" value="1" required oninput="calcTotal()">
                    </div>
                    <div class="mr-group">
                        <label for="priceInput">রিটার্ন মূল্য (প্রতি ইউনিট) *</label>
                        <input type="number" name="unit_price" id="priceInput" step="0.01" min="0" required oninput="calcTotal()">
                    </div>
                </div>

                <div class="mr-total-box">
                    <div class="mr-total-lbl" style="font-size:13px; font-weight:700; color:#1e293b;">মোট রিটার্ন পরিমাণ</div>
                    <div class="amt" id="totalDisplay">৳0.00</div>
                </div>

                <div class="mr-row">
                    <div class="mr-group">
                        <label for="mrSalesType">বিক্রয়ের ধরন</label>
                        <select name="sales_type" id="mrSalesType">
                            <option value="retail">Retail</option>
                            <option value="wholesale">Wholesale</option>
                        </select>
                    </div>
                </div>

                <div class="mr-group">
                    <label for="mrAccountSelect">💳 কোন একাউন্ট থেকে ফেরতের টাকা মাইনাস (−) হবে *</label>
                    <input type="hidden" name="refund_method" id="mrRefundMethod" value="cash_refund">
                    <input type="hidden" name="posted_account_id" id="mrPostedAccountId" value="">
                    <select class="ame-account-select" data-ame-account-select="1" data-ame-direction="pay" name="account_id" id="mrAccountSelect" required>
                        <option value="">যে অ্যাকাউন্ট থেকে ফেরত যাবে</option>
                        <?php foreach ($accounts as $acc):
                            $accId = (int)($acc['id'] ?? 0);
                            if ($accId < 1) continue;
                            $accType = ame_account_payment_method($acc);
                            $accMethod = $accType === 'bank' ? 'bank_transfer' : ($accType === 'mobile' ? 'mobile_banking' : 'cash_refund');
                            $accLabel = ame_account_option_label($acc);
                        ?>
                        <option value="<?php echo $accId; ?>" data-type="<?php echo htmlspecialchars((string)($acc['account_type'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>" data-method="<?php echo htmlspecialchars($accMethod, ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($accLabel, ENT_QUOTES, 'UTF-8'); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="mr-group">
                    <label for="mrReason">ফেরতের কারণ *</label>
                    <textarea name="reason" id="mrReason" rows="2" required maxlength="255" placeholder="যেমন: পণ্য ত্রুটিপূর্ণ"></textarea>
                </div>

                <button type="submit" class="mr-submit-btn">✅ বিক্রয় ফেরত সংরক্ষণ করুন</button>
            </form>

            <div style="margin-top:16px; text-align:center;">
                <a href="dashboard.php" class="mr-back-link" style="color:#1d4ed8; text-decoration:none; font-size:14.5px; font-weight:700;">← ড্যাশবোর্ডে ফিরে যান</a>
            </div>
        </div>
    </div>
</div>

<script>
function mrEscape(value) {
    return String(value || '').replace(/[&<>"']/g, function (char) {
        return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[char];
    });
}

function setupRemoteSearch(inputId, resultsId, kind, onSelect, formatFn) {
    var input = document.getElementById(inputId);
    var results = document.getElementById(resultsId);
    var timer = null;
    var requestCounter = 0;
    var currentRows = [];

    function closeResults() {
        clearTimeout(timer);
        requestCounter++;
        results.classList.remove('open');
        results.style.display = 'none';
        results.innerHTML = '';
        currentRows = [];
    }

    function openResults(html) {
        results.innerHTML = html;
        results.style.display = 'block';
        results.classList.add('open');
    }

    input.addEventListener('input', function () {
        clearTimeout(timer);
        var q = input.value.trim();
        if (q === '') {
            closeResults();
            return;
        }
        var requestId = ++requestCounter;
        timer = setTimeout(function () {
            var url = 'actions/search_lookup.php?kind=' + encodeURIComponent(kind) + '&q=' + encodeURIComponent(q) + '&limit=80';
            fetch(url, { credentials: 'same-origin', headers: { 'Accept': 'application/json' } })
                .then(function (res) {
                    if (!res.ok) throw new Error('HTTP ' + res.status);
                    return res.json();
                })
                .then(function (data) {
                    if (requestId !== requestCounter || input.value.trim() !== q) return;
                    if (!data || data.ok === false) {
                        openResults('<div class="mr-result-item" style="color:#b91c1c;font-weight:700;">সার্চ লোড হয়নি। আবার চেষ্টা করুন।</div>');
                        return;
                    }
                    var matches = Array.isArray(data.rows) ? data.rows : [];
                    currentRows = matches;
                    if (matches.length === 0) {
                        openResults('<div class="mr-result-item" style="color:#334155;font-weight:600;cursor:default;">কোনো ফলাফল পাওয়া যায়নি</div>');
                        return;
                    }
                    var html = matches.map(function (item, idx) {
                        return '<button type="button" class="mr-result-item" data-i="' + idx + '">' + formatFn(item) + '</button>';
                    }).join('');
                    openResults(html);
                })
                .catch(function () {
                    if (requestId !== requestCounter) return;
                    openResults('<div class="mr-result-item" style="color:#b91c1c;font-weight:700;">সার্ভার সংযোগ সমস্যা। আবার লিখুন।</div>');
                });
        }, 160);
    });

    input.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            closeResults();
        }
    });

    results.addEventListener('click', function (e) {
        var result = e.target.closest('.mr-result-item[data-i]');
        if (!result) return;
        var item = currentRows[parseInt(result.getAttribute('data-i'), 10)];
        if (!item) return;
        closeResults();
        input.value = '';
        onSelect(item);
    });

    document.addEventListener('click', function (e) {
        if (!e.target.closest('#' + inputId) && !e.target.closest('#' + resultsId)) {
            closeResults();
        }
    });

    return closeResults;
}

function syncMrCustomerBalanceOption(hasCustomer) {
    var sel = document.getElementById('mrAccountSelect');
    if (!sel) return;
    var existing = sel.querySelector('option[value="customer_balance"]');
    if (hasCustomer) {
        if (!existing) {
            var opt = document.createElement('option');
            opt.value = 'customer_balance';
            opt.setAttribute('data-type', 'due');
            opt.setAttribute('data-method', 'customer_balance');
            opt.textContent = 'গ্রাহক ব্যালেন্স সমন্বয় (বকেয়া থেকে বাদ)';
            sel.appendChild(opt);
        }
        sel.required = false;
    } else {
        if (existing) {
            if (sel.value === 'customer_balance') {
                sel.value = '';
                document.getElementById('mrPostedAccountId').value = '';
                document.getElementById('mrRefundMethod').value = 'cash_refund';
            }
            existing.remove();
        }
        sel.required = true;
    }
}

setupRemoteSearch('custSearch', 'custResults', 'customer', function (c) {
    document.getElementById('customerIdInput').value = c.id;
    document.getElementById('customerNameInput').value = c.name;
    document.getElementById('custChipText').textContent = c.name + ' (' + (c.phone || 'N/A') + ')';
    document.getElementById('custChip').classList.add('show');
    syncMrCustomerBalanceOption(true);
}, function (c) {
    var meta = [];
    if (c.phone) meta.push(c.phone);
    if (c.code) meta.push(c.code);
    meta.push('ID: ' + Number(c.id));
    return mrEscape(c.name) + '<small>' + mrEscape(meta.join(' • ')) + '</small>';
});

document.getElementById('custSearch').addEventListener('input', function () {
    if (this.value.trim() !== '') clearCustomer();
});
document.getElementById('prodSearch').addEventListener('input', function () {
    if (this.value.trim() !== '') clearProductSelection();
});

var closeProductResults = setupRemoteSearch('prodSearch', 'prodResults', 'product', function (p) {
    document.getElementById('productIdInput').value = p.id;
    document.getElementById('productNameInput').value = p.name;
    var chipMeta = 'ID: ' + Number(p.id) + (p.code ? ' • কোড: ' + p.code : '') + ' • স্টক: ' + Number(p.stock);
    document.getElementById('prodChipText').textContent = p.name + ' (' + chipMeta + ')';
    document.getElementById('prodChip').classList.add('show');
    document.getElementById('priceInput').value = Number(p.sale_price || 0);
    if (!document.getElementById('qtyInput').value || parseFloat(document.getElementById('qtyInput').value) <= 0) {
        document.getElementById('qtyInput').value = '1';
    }
    calcTotal();
}, function (p) {
    var meta = ['ID: ' + Number(p.id)];
    if (p.code) meta.push('কোড: ' + p.code);
    if (p.barcode && p.barcode !== p.code) meta.push('বারকোড: ' + p.barcode);
    meta.push('মূল্য: ৳' + Number(p.sale_price || 0).toFixed(2));
    meta.push('স্টক: ' + Number(p.stock || 0));
    return mrEscape(p.name) + '<small>' + mrEscape(meta.join(' • ')) + '</small>';
});

function clearCustomer() {
    document.getElementById('customerIdInput').value = '';
    document.getElementById('customerNameInput').value = 'রিটেল কাস্টমার';
    document.getElementById('custChip').classList.remove('show');
    var sel = document.getElementById('mrAccountSelect');
    if (sel && sel.value === 'customer_balance') {
        sel.removeAttribute('data-ame-locked');
        sel.removeAttribute('data-ame-user');
    }
    syncMrCustomerBalanceOption(false);
}
function clearProductSelection() {
    document.getElementById('productIdInput').value = '';
    document.getElementById('productNameInput').value = '';
    document.getElementById('prodChip').classList.remove('show');
}
function clearProduct() {
    if (closeProductResults) closeProductResults();
    clearProductSelection();
}

function calcTotal() {
    var qty = parseFloat(document.getElementById('qtyInput').value) || 0;
    var price = parseFloat(document.getElementById('priceInput').value) || 0;
    document.getElementById('totalDisplay').textContent = '৳' + (qty * price).toFixed(2);
}

function mrInferMethod(option) {
    if (!option) return 'cash_refund';
    var explicit = option.getAttribute('data-method');
    if (explicit) return explicit;
    var txt = String(option.textContent || '').toLowerCase();
    if (txt.indexOf('bank') !== -1 || txt.indexOf('ব্যাংক') !== -1 || txt.indexOf('ডাচ') !== -1 || txt.indexOf('dutch') !== -1) {
        return 'bank_transfer';
    }
    if (txt.indexOf('mobile') !== -1 || txt.indexOf('bkash') !== -1 || txt.indexOf('nagad') !== -1 || txt.indexOf('rocket') !== -1 || txt.indexOf('বিকাশ') !== -1 || txt.indexOf('রকেট') !== -1 || txt.indexOf('মোবাইল') !== -1) {
        return 'mobile_banking';
    }
    return 'cash_refund';
}

document.getElementById('mrAccountSelect').addEventListener('change', function () {
    var val = String(this.value || '').trim();
    if (val === 'customer_balance') {
        document.getElementById('mrPostedAccountId').value = '';
        document.getElementById('mrRefundMethod').value = 'customer_balance';
        return;
    }
    document.getElementById('mrPostedAccountId').value = val;
    if (val !== '') {
        var opt = this.options[this.selectedIndex];
        document.getElementById('mrRefundMethod').value = mrInferMethod(opt);
    } else {
        document.getElementById('mrRefundMethod').value = 'cash_refund';
    }
});

document.getElementById('manualForm').addEventListener('submit', function (e) {
    if (!document.getElementById('productIdInput').value) {
        e.preventDefault();
        alert('একটি পণ্য নির্বাচন করুন।');
        document.getElementById('prodSearch').focus();
        return;
    }
    var sel = document.getElementById('mrAccountSelect');
    var posted = document.getElementById('mrPostedAccountId');
    var cid = document.getElementById('customerIdInput');
    var method = document.getElementById('mrRefundMethod');
    var rawVal = sel ? String(sel.value || '').trim() : '';
    if (rawVal === 'customer_balance' && cid && cid.value) {
        if (method) method.value = 'customer_balance';
        if (posted) posted.value = '';
    } else {
        var chosenAcc = (rawVal && rawVal !== 'customer_balance') ? rawVal : (posted && posted.value ? posted.value : '');
        if ((!cid || !cid.value) && !chosenAcc) {
            e.preventDefault();
            alert('⚠️ কোন একাউন্ট থেকে ফেরতের টাকা মাইনাস হবে তা নির্বাচন করুন।');
            if (sel) sel.focus();
            return;
        }
        if (method && method.value !== 'customer_balance' && !chosenAcc) {
            e.preventDefault();
            alert('⚠️ কোন একাউন্ট থেকে ফেরতের টাকা মাইনাস হবে তা নির্বাচন করুন।');
            if (sel) sel.focus();
            return;
        }
    }
    var name = document.getElementById('customerNameInput');
    if (name && name.value.trim() === '') {
        name.value = 'রিটেল কাস্টমার';
    }
    e.preventDefault();
    e.stopPropagation();
    var prodName = (document.getElementById('productNameInput') && document.getElementById('productNameInput').value.trim()) || 'নির্বাচিত পণ্য';
    var qtyVal = parseFloat(document.getElementById('qtyInput') ? document.getElementById('qtyInput').value : '0') || 0;
    var priceVal = parseFloat(document.getElementById('priceInput') ? document.getElementById('priceInput').value : '0') || 0;
    var totalAmt = qtyVal * priceVal;
    var custName = (name && name.value.trim()) ? name.value.trim() : 'রিটেল কাস্টমার (Retail)';
    var accText = 'গ্রাহক ব্যালেন্স সমন্বয়';
    if (sel && sel.value === 'customer_balance') {
        accText = 'গ্রাহক ব্যালেন্স সমন্বয়';
    } else if (sel && sel.selectedIndex >= 0 && sel.options[sel.selectedIndex]) {
        accText = String(sel.options[sel.selectedIndex].textContent || '').trim() || 'নির্বাচিত অ্যাকাউন্ট';
    }
    var summary = {
        title: 'বিক্রয় ফেরত নিশ্চিতকরণ',
        subtitle: 'হাতে লেখা ফেরতের তথ্য যাচাই করুন। নিশ্চিত করলে সাথে সাথেই মেমো ওপেন হবে।',
        icon: '✍️',
        tone: 'return',
        customer: custName,
        itemsLabel: 'পণ্য ও পরিমাণ',
        items: prodName + ' · পরিমাণ: ' + Number(qtyVal.toFixed(2)),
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
</script>
<?php include __DIR__ . '/partials/instant_submit_js.php'; ?>
<?php if (!$return_workspace_embed) include __DIR__ . '/../../../partials/footer.php'; ?>
