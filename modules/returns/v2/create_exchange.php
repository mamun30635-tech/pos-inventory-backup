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

$accounts = ame_active_accounts($db);

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

require_once __DIR__ . '/../sales_return_module.php';
$return_workspace_embed = ($_GET['workspace_embed'] ?? '') === '1';
if (!$return_workspace_embed) {
    include __DIR__ . '/../../../partials/header.php';
    ame_sales_return_include_nav('exchange');
}
?>
<?php $exCssVer = defined('AME_ASSET_VERSION') ? AME_ASSET_VERSION : AME_SALES_RETURN_MODULE_REV; ?>
<link rel="stylesheet" href="/assets/css/exchange-desk.css?v=<?php echo htmlspecialchars($exCssVer, ENT_QUOTES, 'UTF-8'); ?>">
<?php if (empty($GLOBALS['ame_return_design_css_loaded'])): $GLOBALS['ame_return_design_css_loaded'] = true; ?>
<link rel="stylesheet" href="/modules/returns/v2/return-design.css?v=<?php echo htmlspecialchars(AME_SALES_RETURN_MODULE_REV . '-returns-v2-tabsfix-20261221', ENT_QUOTES, 'UTF-8'); ?>">
<?php endif; ?>
<?php if ($return_workspace_embed): ?>
<link rel="stylesheet" href="/assets/css/ame-account-select.css?v=<?php echo htmlspecialchars($exCssVer, ENT_QUOTES, 'UTF-8'); ?>">
<script src="/assets/js/ame-account-select.js?v=<?php echo htmlspecialchars($exCssVer, ENT_QUOTES, 'UTF-8'); ?>" defer></script>
<?php endif; ?>

<div class="ex-page rv2-design">
    <div class="ex-panel">
        <div class="ex-panel-head">
            <h1>পণ্য বদল (এক্সচেঞ্জ)</h1>
            <p>একই লেনদেনে একাধিক পণ্য ফেরত নিন এবং একাধিক পণ্য দিন — স্টক ও কাস্টমার ব্যালেন্স একসাথে সমন্বয় হবে।</p>
        </div>
        <div class="ex-panel-body">
            <?php if (!empty($_SESSION['error'])): ?>
                <div class="ex-alert err"><?php echo htmlspecialchars((string) $_SESSION['error']); unset($_SESSION['error']); ?></div>
            <?php endif; ?>

            <form action="actions/save_exchange.php" method="post" id="exchangeForm" target="_top" data-confirm="custom" data-ame-allow-resubmit="1">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">
                <input type="hidden" name="customer_id" id="customerIdInput" value="">
                <input type="hidden" name="customer_name" id="customerNameInput" value="Retail Customer">
                <input type="hidden" name="return_items_json" id="returnItemsJson" value="[]">
                <input type="hidden" name="replacement_items_json" id="replaceItemsJson" value="[]">
                <input type="hidden" name="adjustment" id="adjustmentInput" value="0">
                <input type="hidden" name="sales_type" id="salesTypeInput" value="retail">
                <input type="hidden" name="refund_method" id="exRefundMethod" value="customer_balance">
                <input type="hidden" name="posted_account_id" id="exPostedAccountId" value="">

                <div class="ex-field">
                    <label>কাস্টমার (ঐচ্ছিক)</label>
                    <input type="text" id="custSearch" autocomplete="off" placeholder="নাম বা ফোন দিয়ে খুঁজুন…">
                    <div class="ex-drop" id="custResults"></div>
                    <small>কাস্টমার না বাছলে Retail Customer হিসেবে সংরক্ষণ হবে।</small>
                    <div class="ex-chip" id="custChip">
                        <span id="custChipText"></span>
                        <button type="button" id="custClear">সরান</button>
                    </div>
                </div>

                <div class="ex-price-box">
                    <div class="ex-price-bar" id="exPriceModes" role="group" aria-label="দামের ধরন">
                        <span>ফেরত ও বদলি — উভয় পণ্যে একই দামের ধরন</span>
                        <button type="button" data-ex-price="wholesale">পাইকারি</button>
                        <button type="button" data-ex-price="retail" class="is-on">খুচরা</button>
                        <button type="button" data-ex-price="dealer">ডিলার</button>
                        <button type="button" data-ex-price="price">প্রাইস</button>
                    </div>
                    <p class="ex-note" id="exPriceNote"></p>
                </div>

                <div class="ex-split-grid">
                    <section class="ex-block return" aria-labelledby="exReturnTitle">
                        <h2 id="exReturnTitle">কাস্টমার ফেরত দিচ্ছে</h2>
                        <div class="ex-add-row">
                            <div class="ex-field">
                                <label>পণ্য যোগ</label>
                                <input type="text" id="returnProdSearch" autocomplete="off" placeholder="নাম, আইডি বা কোড…">
                                <div class="ex-drop" id="returnProdResults"></div>
                            </div>
                            <button type="button" class="ex-add-btn" id="returnAddBtn">+ লাইন</button>
                        </div>
                        <div class="ex-table-wrap">
                            <table class="ex-table" aria-label="ফেরত পণ্য">
                                <thead>
                                    <tr>
                                        <th style="width:28px">#</th>
                                        <th>পণ্য</th>
                                        <th>পরিমাণ</th>
                                        <th>দর/ইউনিট</th>
                                        <th>মোট</th>
                                        <th></th>
                                    </tr>
                                </thead>
                                <tbody id="returnBody"><tr class="ex-empty"><td colspan="6">উপরে সার্চ করে লাইন যোগ করুন</td></tr></tbody>
                            </table>
                        </div>
                    </section>

                    <section class="ex-block give" aria-labelledby="exGiveTitle">
                        <h2 id="exGiveTitle">কাস্টমারকে দেওয়া হবে</h2>
                        <div class="ex-add-row">
                            <div class="ex-field">
                                <label>পণ্য যোগ</label>
                                <input type="text" id="giveProdSearch" autocomplete="off" placeholder="নাম, আইডি বা কোড…">
                                <div class="ex-drop" id="giveProdResults"></div>
                            </div>
                            <button type="button" class="ex-add-btn give" id="giveAddBtn">+ লাইন</button>
                        </div>
                        <div class="ex-table-wrap">
                            <table class="ex-table" aria-label="বদলি পণ্য">
                                <thead>
                                    <tr>
                                        <th style="width:28px">#</th>
                                        <th>পণ্য</th>
                                        <th>পরিমাণ</th>
                                        <th>দর/ইউনিট</th>
                                        <th>মোট</th>
                                        <th></th>
                                    </tr>
                                </thead>
                                <tbody id="giveBody"><tr class="ex-empty"><td colspan="6">উপরে সার্চ করে লাইন যোগ করুন</td></tr></tbody>
                            </table>
                        </div>
                    </section>
                </div>

                <div class="ex-totals">
                    <div class="row"><span>ফেরত মোট</span><span id="oldValueDisplay">৳0.00</span></div>
                    <div class="row"><span>বদলি মোট</span><span id="newValueDisplay">৳0.00</span></div>
                    <div class="final" id="finalResultDisplay">সমান মূল্য — কোনো সমন্বয় লাগবে না</div>
                    <div class="ex-bal" id="exBalanceBox">
                        <div class="row"><span>সাবেক ব্যালেন্স</span><span id="exPrevDue">—</span></div>
                        <div class="row"><span>এক্সচেঞ্জ সমন্বয়</span><span id="exAdjLine">৳0.00</span></div>
                        <div class="row" style="font-weight:800;"><span>মেমো শেষে সর্বমোট</span><span id="exAfterDue">—</span></div>
                        <div class="ex-bal-note" id="exBalAccountNote" style="display:none;"></div>
                    </div>
                </div>

                <div class="ex-field ex-account-box" id="exAccountBox" style="display:none;">
                    <label for="exAccountSelect" id="exAccountLabel">কোন অ্যাকাউন্টে বাড়তি টাকা জমা হবে (+) *</label>
                    <select class="ame-account-select" data-ame-account-select="1" data-ame-direction="receive" name="account_id" id="exAccountSelect">
                        <option value="">অ্যাকাউন্ট নির্বাচন করুন</option>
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

                <div class="ex-field">
                    <label>এক্সচেঞ্জের কারণ *</label>
                    <textarea name="reason" rows="2" required maxlength="255" placeholder="যেমন: সাইজ পরিবর্তন, ভুল মডেল"></textarea>
                </div>

                <button type="submit" class="ex-submit">এক্সচেঞ্জ সম্পন্ন (স্টক + ব্যালেন্স)</button>
            </form>
            <p style="margin:14px 0 0;text-align:center;"><a href="dashboard.php" style="color:#00838f;font-size:0.85rem;text-decoration:none;font-weight:700;">← ড্যাশবোর্ডে ফিরুন</a></p>
        </div>
    </div>
</div>

<script>
(function () {
    var exState = { priceType: 'retail', custBalance: null, returnPick: null, givePick: null };
    var exReturnLines = [];
    var exGiveLines = [];
    var exSearchClosers = {};

    function esc(s) {
        return String(s || '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
    }
    function exFmtBal(n) {
        var v = Number(n) || 0;
        if (v > 0.009) return 'বকেয়া ৳' + v.toFixed(2);
        if (v < -0.009) return 'জমা ৳' + Math.abs(v).toFixed(2);
        return '৳0.00';
    }
    function exNormProduct(row) {
        return {
            id: Number(row.id),
            name: String(row.name || ''),
            sale_price: Number(row.sale_price) || 0,
            wholesale_price: Number(row.wholesale_price) || 0,
            dealer_price: Number(row.dealer_price) || 0,
            stock: Number(row.stock) || 0
        };
    }
    function exUnitPrice(p, type) {
        if (!p) return 0;
        if (type === 'wholesale') return p.wholesale_price;
        if (type === 'dealer') return p.dealer_price;
        if (type === 'price') return Number(p.ask_price) || p.sale_price;
        return p.sale_price;
    }
    function exLineTotal(line) {
        return Math.round((Number(line.qty) || 0) * (Number(line.unit_price) || 0) * 100) / 100;
    }
    function exSumLines(lines) {
        var t = 0;
        lines.forEach(function (l) { t += exLineTotal(l); });
        return Math.round(t * 100) / 100;
    }

    function exApplyGlobalPrices() {
        var t = exState.priceType;
        document.getElementById('salesTypeInput').value = (t === 'retail') ? 'retail' : 'wholesale';
        var miss = [];
        [exReturnLines, exGiveLines].forEach(function (cart) {
            cart.forEach(function (line) {
                var u = exUnitPrice(line.product, t);
                if (t !== 'price') {
                    if (u <= 0) miss.push(line.product.name);
                    else line.unit_price = u;
                }
            });
        });
        var note = document.getElementById('exPriceNote');
        if (miss.length) {
            note.textContent = 'কিছু পণ্যে ওই দাম সেট নেই — «প্রাইস» বা অন্য ধরন বেছে নিন।';
            note.classList.add('show');
        } else {
            note.textContent = '';
            note.classList.remove('show');
        }
        exRenderAll();
    }
    function exSetPriceType(type) {
        exState.priceType = type;
        document.querySelectorAll('#exPriceModes [data-ex-price]').forEach(function (btn) {
            btn.classList.toggle('is-on', btn.getAttribute('data-ex-price') === type);
        });
        exApplyGlobalPrices();
    }
    document.getElementById('exPriceModes').addEventListener('click', function (ev) {
        var btn = ev.target.closest('[data-ex-price]');
        if (btn) exSetPriceType(btn.getAttribute('data-ex-price'));
    });

    function setupRemoteSearch(inputId, dropId, kind, onSelect, formatRow) {
        var input = document.getElementById(inputId);
        var drop = document.getElementById(dropId);
        var timer = null;
        var searchVersion = 0;
        var rows = [];
        function close() {
            clearTimeout(timer);
            searchVersion++;
            drop.classList.remove('open');
            drop.style.display = 'none';
            drop.innerHTML = '';
            rows = [];
        }
        exSearchClosers[inputId] = close;
        input.addEventListener('input', function () {
            clearTimeout(timer);
            var version = ++searchVersion;
            var q = input.value.trim();
            if (q.length < 1) { close(); return; }
            timer = setTimeout(function () {
                fetch('actions/search_lookup.php?kind=' + encodeURIComponent(kind) + '&q=' + encodeURIComponent(q) + '&limit=80', { credentials: 'same-origin', headers: { 'Accept': 'application/json' } })
                    .then(function (r) {
                        if (!r.ok) throw new Error('HTTP ' + r.status);
                        return r.json();
                    })
                    .then(function (data) {
                        if (version !== searchVersion) return;
                        if (!data || data.ok === false) {
                            drop.innerHTML = '<button type="button" disabled style="color:#991b1b;font-weight:700;">সার্চ লোড হয়নি</button>';
                        } else {
                            rows = Array.isArray(data.rows) ? data.rows : [];
                            if (!rows.length) {
                                drop.innerHTML = '<button type="button" disabled style="color:#334155;font-weight:600;">মিল নেই</button>';
                            } else {
                                drop.innerHTML = rows.map(function (row, i) {
                                    return '<button type="button" data-ri="' + i + '">' + formatRow(row) + '</button>';
                                }).join('');
                            }
                        }
                        drop.style.display = 'block';
                        drop.classList.add('open');
                    })
                    .catch(function () {
                        if (version !== searchVersion) return;
                        drop.innerHTML = '<button type="button" disabled style="color:#991b1b;font-weight:700;">সার্ভার সংযোগ সমস্যা</button>';
                        drop.style.display = 'block';
                        drop.classList.add('open');
                    });
            }, 160);
        });
        input.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') close();
        });
        drop.addEventListener('click', function (ev) {
            var el = ev.target.closest('[data-ri]');
            if (!el) return;
            var row = rows[Number(el.getAttribute('data-ri'))];
            close();
            input.value = '';
            if (row) onSelect(exNormProduct(row));
        });
        document.addEventListener('click', function (e) {
            if (!e.target.closest('#' + inputId) && !e.target.closest('#' + dropId)) {
                close();
            }
        });
    }

    function fmtProd(p) {
        var meta = ['ID ' + Number(p.id)];
        if (p.code) meta.push(esc(p.code));
        meta.push('খু ৳' + Number(p.sale_price || 0).toFixed(0));
        meta.push('স্টক ' + Number(p.stock || 0).toFixed(2));
        return esc(p.name) + '<small>' + meta.join(' · ') + '</small>';
    }

    setupRemoteSearch('returnProdSearch', 'returnProdResults', 'product', function (p) {
        exState.returnPick = p;
        exAddLine('return');
    }, fmtProd);
    setupRemoteSearch('giveProdSearch', 'giveProdResults', 'product', function (p) {
        exState.givePick = p;
        exAddLine('give');
    }, fmtProd);

    function syncExCustomerBalanceOption(hasCustomer) {
        var sel = document.getElementById('exAccountSelect');
        if (!sel) return;
        var existing = sel.querySelector('option[value="customer_balance"]');
        if (hasCustomer) {
            if (!existing) {
                var opt = document.createElement('option');
                opt.value = 'customer_balance';
                opt.setAttribute('data-type', 'due');
                opt.setAttribute('data-method', 'customer_balance');
                opt.textContent = 'গ্রাহক ব্যালেন্স সমন্বয় (বকেয়া/জমায় যুক্ত হবে)';
                sel.appendChild(opt);
            }
        } else if (existing) {
            if (sel.value === 'customer_balance') {
                sel.value = '';
                sel.removeAttribute('data-ame-locked');
                sel.removeAttribute('data-ame-user');
                document.getElementById('exPostedAccountId').value = '';
                document.getElementById('exRefundMethod').value = 'cash_refund';
            }
            existing.remove();
        }
    }

    function exInferMethod(option) {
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

    setupRemoteSearch('custSearch', 'custResults', 'customer', function (c) {
        document.getElementById('customerIdInput').value = c.id;
        document.getElementById('customerNameInput').value = c.name;
        exState.custBalance = Number(c.balance);
        document.getElementById('custChipText').textContent = c.name + ' · ' + exFmtBal(c.balance);
        document.getElementById('custChip').classList.add('show');
        syncExCustomerBalanceOption(true);
        calcExchange();
    }, function (c) {
        return esc(c.name) + '<small>' + esc(c.phone || '') + ' · ' + exFmtBal(c.balance) + '</small>';
    });

    document.getElementById('custClear').addEventListener('click', function () {
        exState.custBalance = null;
        document.getElementById('customerIdInput').value = '';
        document.getElementById('customerNameInput').value = 'Retail Customer';
        document.getElementById('custChip').classList.remove('show');
        syncExCustomerBalanceOption(false);
        calcExchange();
    });

    function exMakeLine(product, defaultQty) {
        var p = Object.assign({}, product);
        p.ask_price = exUnitPrice(p, exState.priceType) || p.sale_price;
        var unit = exUnitPrice(p, exState.priceType);
        if (unit <= 0 && exState.priceType !== 'price') unit = p.sale_price;
        return {
            product_id: p.id,
            product: p,
            qty: defaultQty || 1,
            unit_price: unit > 0 ? unit : 0
        };
    }

    function exAddLine(side) {
        var inputId = side === 'return' ? 'returnProdSearch' : 'giveProdSearch';
        if (exSearchClosers[inputId]) exSearchClosers[inputId]();
        var pick = side === 'return' ? exState.returnPick : exState.givePick;
        if (!pick) {
            alert(side === 'return' ? 'ফেরত পণ্য বেছে নিন (সার্চ থেকে)।' : 'বদলি পণ্য বেছে নিন (সার্চ থেকে)।');
            return;
        }
        var cart = side === 'return' ? exReturnLines : exGiveLines;
        var hit = cart.find(function (l) { return l.product_id === pick.id; });
        if (hit) {
            hit.qty = Math.round((hit.qty + 1) * 100) / 100;
        } else {
            cart.push(exMakeLine(pick, 1));
        }
        if (side === 'return') exState.returnPick = null; else exState.givePick = null;
        exRenderAll();
    }
    document.getElementById('returnAddBtn').addEventListener('click', function () { exAddLine('return'); });
    document.getElementById('giveAddBtn').addEventListener('click', function () { exAddLine('give'); });

    function exRenderBody(bodyId, lines, side) {
        var body = document.getElementById(bodyId);
        if (!lines.length) {
            body.innerHTML = '<tr class="ex-empty"><td colspan="6">উপরে সার্চ করে লাইন যোগ করুন</td></tr>';
            return;
        }
        body.innerHTML = '';
        lines.forEach(function (line, idx) {
            var tr = document.createElement('tr');
            var priceReadonly = exState.priceType !== 'price';
            tr.innerHTML =
                '<td>' + (idx + 1) + '</td>' +
                '<td><b>' + esc(line.product.name) + '</b>' +
                (side === 'give' ? '<br><small style="color:#334155;font-weight:600;">স্টক ' + line.product.stock.toFixed(2) + '</small>' : '') +
                '</td>' +
                '<td><input type="number" min="0.01" step="0.01" value="' + line.qty + '" data-side="' + side + '" data-idx="' + idx + '" data-f="qty"></td>' +
                '<td><input type="number" min="0" step="0.01" value="' + line.unit_price.toFixed(2) + '" data-side="' + side + '" data-idx="' + idx + '" data-f="unit_price"' + (priceReadonly ? ' readonly' : '') + '></td>' +
                '<td class="ex-line-total">৳' + exLineTotal(line).toFixed(2) + '</td>' +
                '<td><button type="button" class="ex-del" data-side="' + side + '" data-idx="' + idx + '">✕</button></td>';
            body.appendChild(tr);
        });
        body.querySelectorAll('input').forEach(function (inp) {
            inp.addEventListener('input', function () {
                var cart = this.getAttribute('data-side') === 'return' ? exReturnLines : exGiveLines;
                var row = cart[Number(this.getAttribute('data-idx'))];
                if (!row) return;
                var v = parseFloat(this.value) || 0;
                if (this.getAttribute('data-f') === 'qty') row.qty = v > 0 ? v : 0;
                else row.unit_price = v >= 0 ? v : 0;
                calcExchange();
                var tr = this.closest('tr');
                if (tr) tr.querySelector('td:nth-child(5)').textContent = '৳' + exLineTotal(row).toFixed(2);
            });
        });
        body.querySelectorAll('.ex-del').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var cart = this.getAttribute('data-side') === 'return' ? exReturnLines : exGiveLines;
                cart.splice(Number(this.getAttribute('data-idx')), 1);
                exRenderAll();
            });
        });
    }

    function exRenderAll() {
        exRenderBody('returnBody', exReturnLines, 'return');
        exRenderBody('giveBody', exGiveLines, 'give');
        calcExchange();
    }

    function calcExchange() {
        var oldValue = exSumLines(exReturnLines);
        var newValue = exSumLines(exGiveLines);
        var diff = Math.round((newValue - oldValue) * 100) / 100;
        document.getElementById('oldValueDisplay').textContent = '৳' + oldValue.toFixed(2);
        document.getElementById('newValueDisplay').textContent = '৳' + newValue.toFixed(2);
        document.getElementById('adjustmentInput').value = diff.toFixed(2);
        document.getElementById('returnItemsJson').value = JSON.stringify(exReturnLines.map(function (l) {
            return { product_id: l.product_id, qty: l.qty, unit_price: l.unit_price };
        }));
        document.getElementById('replaceItemsJson').value = JSON.stringify(exGiveLines.map(function (l) {
            return { product_id: l.product_id, qty: l.qty, unit_price: l.unit_price };
        }));
        var resultEl = document.getElementById('finalResultDisplay');
        if (diff > 0.005) {
            resultEl.className = 'final pay';
            resultEl.textContent = 'কাস্টমার বাড়তি দেবেন: ৳' + diff.toFixed(2);
        } else if (diff < -0.005) {
            resultEl.className = 'final credit';
            resultEl.textContent = 'কাস্টমার ক্রেডিট: ৳' + Math.abs(diff).toFixed(2);
        } else {
            resultEl.className = 'final';
            resultEl.textContent = 'সমান মূল্য — কোনো সমন্বয় লাগবে না';
        }
        var accBox = document.getElementById('exAccountBox');
        var accLabel = document.getElementById('exAccountLabel');
        var accSel = document.getElementById('exAccountSelect');
        var postedEl = document.getElementById('exPostedAccountId');
        var methodEl = document.getElementById('exRefundMethod');
        var cid = parseInt(document.getElementById('customerIdInput').value || '0', 10);

        if (accBox && accLabel && accSel) {
            if (diff > 0.005) {
                accBox.style.display = 'block';
                accBox.classList.add('is-receive');
                accBox.classList.remove('is-pay');
                accLabel.textContent = 'কোন অ্যাকাউন্টে বাড়তি টাকা জমা হবে (+) *';
                accSel.setAttribute('data-ame-direction', 'receive');
                accSel.disabled = false;
                accSel.required = true;
            } else if (diff < -0.005) {
                accBox.style.display = 'block';
                accBox.classList.add('is-pay');
                accBox.classList.remove('is-receive');
                accLabel.textContent = 'কোন অ্যাকাউন্ট থেকে ফেরতের টাকা যাবে (-) *';
                accSel.setAttribute('data-ame-direction', 'pay');
                accSel.disabled = false;
                accSel.required = true;
            } else {
                accBox.style.display = 'none';
                accBox.classList.remove('is-receive', 'is-pay');
                accSel.required = false;
                if (postedEl) postedEl.value = '';
                if (methodEl) methodEl.value = 'customer_balance';
            }
        }

        var balBox = document.getElementById('exBalanceBox');
        var balNote = document.getElementById('exBalAccountNote');
        if (balBox && cid > 0 && exState.custBalance !== null) {
            var prev = Number(exState.custBalance) || 0;
            var pickedVal = accSel ? String(accSel.value || '').trim() : '';
            var settledByAccount = Math.abs(diff) > 0.005 && pickedVal !== '' && pickedVal !== 'customer_balance';
            var after = settledByAccount ? prev : (prev + diff);
            balBox.classList.add('show');
            document.getElementById('exPrevDue').textContent = exFmtBal(prev);
            document.getElementById('exAdjLine').textContent = settledByAccount
                ? '৳0.00 (অ্যাকাউন্টে পরিশোধ/জমা)'
                : ((diff >= 0 ? '+' : '') + '৳' + diff.toFixed(2));
            document.getElementById('exAfterDue').textContent = exFmtBal(after);
            if (balNote) {
                if (settledByAccount) {
                    balNote.textContent = 'পার্থক্য নির্বাচিত অ্যাকাউন্টে সরাসরি সমন্বয় হবে — গ্রাহক বকেয়ায় যোগ/বিয়োগ হবে না।';
                    balNote.style.display = 'block';
                } else {
                    balNote.textContent = '';
                    balNote.style.display = 'none';
                }
            }
        } else if (balBox) {
            balBox.classList.remove('show');
            if (balNote) {
                balNote.textContent = '';
                balNote.style.display = 'none';
            }
        }
    }

    var exAccSelectEl = document.getElementById('exAccountSelect');
    if (exAccSelectEl) {
        exAccSelectEl.addEventListener('change', function () {
            var val = String(this.value || '').trim();
            var postedEl = document.getElementById('exPostedAccountId');
            var methodEl = document.getElementById('exRefundMethod');
            if (val === 'customer_balance') {
                if (postedEl) postedEl.value = '';
                if (methodEl) methodEl.value = 'customer_balance';
            } else if (val !== '') {
                if (postedEl) postedEl.value = val;
                var opt = this.options[this.selectedIndex];
                if (methodEl) methodEl.value = exInferMethod(opt);
            } else {
                if (postedEl) postedEl.value = '';
                if (methodEl) methodEl.value = 'customer_balance';
            }
            calcExchange();
        });
    }

    document.getElementById('exchangeForm').addEventListener('submit', function (e) {
        calcExchange();
        if (!exReturnLines.length || !exGiveLines.length) {
            e.preventDefault();
            alert('ফেরত ও বদলি — উভয় পক্ষে অন্তত একটি পণ্যের লাইন থাকতে হবে।');
            return;
        }
        var bad = exReturnLines.some(function (l) { return l.qty <= 0 || l.unit_price < 0; })
            || exGiveLines.some(function (l) { return l.qty <= 0 || l.unit_price < 0; });
        if (bad) {
            e.preventDefault();
            alert('পরিমাণ ও দর সঠিক দিন।');
            return;
        }
        var diff = parseFloat(document.getElementById('adjustmentInput').value || '0') || 0;
        var cid = parseInt(document.getElementById('customerIdInput').value || '0', 10);
        var accSel = document.getElementById('exAccountSelect');
        var postedEl = document.getElementById('exPostedAccountId');
        var methodEl = document.getElementById('exRefundMethod');
        if (Math.abs(diff) > 0.005) {
            if (accSel) accSel.disabled = false;
            var rawVal = accSel ? String(accSel.value || '').trim() : '';
            if (rawVal === 'customer_balance') {
                if (cid <= 0) {
                    e.preventDefault();
                    alert('গ্রাহক ব্যালেন্স সমন্বয়ের জন্য আগে নিবন্ধিত কাস্টমার নির্বাচন করুন।');
                    if (accSel) accSel.focus();
                    return;
                }
                if (postedEl) postedEl.value = '';
                if (methodEl) methodEl.value = 'customer_balance';
            } else if (rawVal !== '') {
                if (postedEl) postedEl.value = rawVal;
                if (methodEl) methodEl.value = exInferMethod(accSel.options[accSel.selectedIndex]);
            } else {
                e.preventDefault();
                alert(diff > 0.005
                    ? '⚠️ কোন অ্যাকাউন্টে বাড়তি টাকা জমা হবে তা নির্বাচন করুন।'
                    : '⚠️ কোন অ্যাকাউন্ট থেকে ফেরতের টাকা যাবে তা নির্বাচন করুন।');
                if (accSel) accSel.focus();
                return;
            }
        } else {
            if (postedEl) postedEl.value = '';
            if (methodEl) methodEl.value = 'customer_balance';
        }
        if (!document.getElementById('customerNameInput').value.trim()) {
            document.getElementById('customerNameInput').value = 'Retail Customer';
        }
        e.preventDefault();
        e.stopPropagation();
        var custName = document.getElementById('customerNameInput').value.trim() || 'রিটেল কাস্টমার (Retail)';
        var retQty = exReturnLines.reduce(function (s, l) { return s + (Number(l.qty) || 0); }, 0);
        var giveQty = exGiveLines.reduce(function (s, l) { return s + (Number(l.qty) || 0); }, 0);
        var amtLabel = 'পার্থক্য / সমন্বয়';
        var amtText = '৳0.00 (সমান মূল্য)';
        var accLabel = 'অ্যাকাউন্ট / সমন্বয়';
        var accText = 'সমান মূল্য — কোনো সমন্বয় নেই';
        var tone = 'exchange-even';
        if (Math.abs(diff) > 0.005) {
            if (diff > 0.005) {
                amtLabel = 'বাড়তি টাকা জমা (+)';
                amtText = '+৳' + diff.toFixed(2);
                accLabel = 'জমার অ্যাকাউন্ট';
                tone = 'exchange-in';
            } else {
                amtLabel = 'কাস্টমার ক্রেডিট / ফেরত (−)';
                amtText = '−৳' + Math.abs(diff).toFixed(2);
                accLabel = 'ফেরতের অ্যাকাউন্ট';
                tone = 'exchange-out';
            }
            if (accSel && accSel.value === 'customer_balance') {
                accText = 'গ্রাহক ব্যালেন্স সমন্বয়';
            } else if (accSel && accSel.selectedIndex >= 0 && accSel.options[accSel.selectedIndex]) {
                accText = String(accSel.options[accSel.selectedIndex].textContent || '').trim() || 'নির্বাচিত অ্যাকাউন্ট';
            }
        }
        var summary = {
            title: 'পণ্য এক্সচেঞ্জ নিশ্চিতকরণ',
            subtitle: 'বদল ও ফেরতের তথ্য যাচাই করুন। নিশ্চিত করলে সাথে সাথেই মেমো ওপেন হবে।',
            icon: '🔄',
            tone: tone,
            customer: custName,
            itemsLabel: 'ফেরত / বদলি আইটেম',
            items: 'ফেরত ' + exReturnLines.length + 'টি (' + Number(retQty.toFixed(2)) + ') · বদলি ' + exGiveLines.length + 'টি (' + Number(giveQty.toFixed(2)) + ')',
            amountLabel: amtLabel,
            amount: amtText,
            accountLabel: accLabel,
            account: accText
        };
        if (typeof window.ameReturnConfirmAndSubmit === 'function') {
            window.ameReturnConfirmAndSubmit(this, e, summary);
        } else if (typeof window.ameReturnSubmitAjax === 'function') {
            window.ameReturnSubmitAjax(this, e);
        }
    });

    var params = new URLSearchParams(window.location.search);
    var cid = parseInt(params.get('customer_id') || '0', 10);
    if (cid > 0) {
        fetch('actions/search_lookup.php?kind=customer&q=' + cid + '&limit=5', { credentials: 'same-origin' })
            .then(function (r) { return r.json(); })
            .then(function (data) {
                var found = (data.rows || []).find(function (c) { return Number(c.id) === cid; }) || (data.rows || [])[0];
                if (!found) return;
                document.getElementById('customerIdInput').value = found.id;
                document.getElementById('customerNameInput').value = found.name;
                exState.custBalance = Number(found.balance);
                document.getElementById('custChipText').textContent = found.name + ' · ' + exFmtBal(found.balance);
                document.getElementById('custChip').classList.add('show');
                syncExCustomerBalanceOption(true);
                calcExchange();
            });
    }
})();
</script>
<?php include __DIR__ . '/partials/instant_submit_js.php'; ?>
<?php if (!$return_workspace_embed) include __DIR__ . '/../../../partials/footer.php'; ?>