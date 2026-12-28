<?php
if (!empty($_SERVER['DOCUMENT_ROOT']) && is_file($_SERVER['DOCUMENT_ROOT'] . '/ame_if_boot.php')) {
    require_once $_SERVER['DOCUMENT_ROOT'] . '/ame_if_boot.php';
}
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/customer_schema.php';
ensure_customer_tables($db);

$cust_id = (int)($_GET['id'] ?? 0);
$ame_body_class = 'ame-supplier-statement ame-customer-statement';
$from = trim((string)($_GET['from'] ?? ''));
$to = trim((string)($_GET['to'] ?? ''));
if ($from !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $from)) {
    $from = '';
}
if ($to !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $to)) {
    $to = '';
}

$ame_stmt_taka = static function (float $n): string {
    $sign = $n < -0.009 ? '−' : '';
    return $sign . '৳' . number_format(abs($n), 2);
};

if ($cust_id <= 0) {
    $pick_live = function_exists('ame_customer_live_sql') ? ame_customer_live_sql($db) : 'purged_at IS NULL';
    $pick_stmt = $db->query(
        'SELECT id, customer_code, name, phone, receivable_balance FROM customers WHERE is_customer = 1 AND '
        . $pick_live . ' ORDER BY name ASC LIMIT 500'
    );
    $pick_list = $pick_stmt ? $pick_stmt->fetch_all(MYSQLI_ASSOC) : [];
    include __DIR__ . '/../../partials/header.php';
    ?>
    <link rel="stylesheet" href="/assets/css/supplier-statement.css?v=<?php echo htmlspecialchars(defined('AME_ASSET_VERSION') ? AME_ASSET_VERSION : '1', ENT_QUOTES, 'UTF-8'); ?>">
    <div class="sst-pick">
        <div class="card">
            <p class="sst-kicker">কাস্টমার</p>
            <h3>হিসাব বিবরণী</h3>
            <p class="sst-lead">নাম, কোড বা ফোন দিয়ে খুঁজুন। সাবেক + চার্জ − পরিশোধ = মোট। শেয়ার, ডাউনলোড ও দেখুন এই স্টেটমেন্টেই কাজ করে।</p>
            <input type="text" id="searchBox" placeholder="নাম, কোড বা ফোন নম্বর দিয়ে খুঁজুন..." autocomplete="off">
            <div id="resultsList" class="sst-pick-list"></div>
            <div id="emptyMsg" class="sst-empty" style="display:none;">কোনো কাস্টমার পাওয়া যায়নি।</div>
            <a href="index.php" class="sst-btn back">তালিকায় ফিরুন</a>
        </div>
    </div>
    <script>
        const AME_ALL_CUSTOMERS = <?php echo json_encode(array_map(static function ($p) {
            return [
                'id' => (int)$p['id'],
                'name' => $p['name'],
                'phone' => $p['phone'] ?? '',
                'code' => $p['customer_code'] ?? '',
                'balance' => (float)$p['receivable_balance'],
            ];
        }, $pick_list), JSON_UNESCAPED_UNICODE); ?>;
        const searchBox = document.getElementById('searchBox');
        const resultsList = document.getElementById('resultsList');
        const emptyMsg = document.getElementById('emptyMsg');
        function renderRows(list) {
            resultsList.innerHTML = '';
            emptyMsg.style.display = list.length === 0 ? 'block' : 'none';
            list.slice(0, 100).forEach(function (c) {
                const row = document.createElement('button');
                row.type = 'button';
                row.className = 'row';
                const who = document.createElement('span');
                const name = document.createElement('b');
                name.textContent = c.name || '';
                const phone = document.createElement('small');
                phone.textContent = (c.code ? c.code + ' · ' : '') + (c.phone || 'ফোন নেই');
                who.appendChild(name);
                who.appendChild(phone);
                const bal = document.createElement('span');
                const amount = Number(c.balance) || 0;
                bal.className = 'bal' + (amount > 0.009 ? ' owe' : (amount < -0.009 ? ' advance' : ' zero'));
                const sign = amount < -0.009 ? '−' : '';
                bal.textContent = sign + '৳' + Math.abs(amount).toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2});
                row.appendChild(who);
                row.appendChild(bal);
                row.addEventListener('click', function () { window.location.href = 'statement.php?id=' + c.id; });
                resultsList.appendChild(row);
            });
        }
        searchBox.addEventListener('input', function () {
            const q = this.value.trim().toLowerCase();
            if (q === '') { renderRows(AME_ALL_CUSTOMERS); return; }
            renderRows(AME_ALL_CUSTOMERS.filter(function (c) {
                return (c.name || '').toLowerCase().includes(q)
                    || (c.phone || '').includes(q)
                    || (c.code || '').toLowerCase().includes(q);
            }));
        });
        renderRows(AME_ALL_CUSTOMERS);
    </script>
    <?php
    include __DIR__ . '/../../partials/footer.php';
    exit();
}

$cust_stmt = $db->prepare('SELECT * FROM customers WHERE id = ?');
$cust_stmt->bind_param('i', $cust_id);
$cust_stmt->execute();
$cust_info = $cust_stmt->get_result()->fetch_assoc();
$cust_stmt->close();

if (!$cust_info) {
    die('❌ কাস্টমার খুঁজে পাওয়া যায়নি। <a href="index.php">ফিরে যান</a>');
}

$linked_supplier_id = function_exists('ame_party_linked_supplier_id')
    ? ame_party_linked_supplier_id($db, $cust_info)
    : 0;
$unified = null;
if ($linked_supplier_id > 0 && function_exists('ame_party_unified_statement')) {
    $unified = ame_party_unified_statement($db, $cust_id, $linked_supplier_id, '', '', 'customer');
} elseif (function_exists('ame_customer_statement')) {
    $unified = ame_customer_statement($db, $cust_id, '', '');
} else {
    $unified = ['rows' => [], 'live_balance' => (float)($cust_info['receivable_balance'] ?? 0), 'opening' => 0.0];
}

$closing = (float)($unified['live_balance'] ?? $cust_info['receivable_balance'] ?? 0);
$customer_total = round($closing, 2);
$sheet_all = function_exists('ame_party_unified_sheet')
    ? ame_party_unified_sheet($unified)
    : [];

$rows = [];
foreach ($sheet_all as $row) {
    $day = substr((string)($row['txn_at'] ?? $row['created_at'] ?? ''), 0, 10);
    if ($from !== '' && $day !== '' && $day < $from) {
        continue;
    }
    if ($to !== '' && $day !== '' && $day > $to) {
        continue;
    }
    $rows[] = $row;
}

$opening_show = $rows !== []
    ? (float)$rows[0]['previous']
    : (float)($unified['opening'] ?? $closing);
$closing_show = $rows !== [] ? (float)$rows[count($rows) - 1]['total'] : $closing;
$charg_show = 0.0;
$pay_show = 0.0;
$ret_show = 0.0;
foreach ($rows as $row) {
    $row_kind = (string)($row['party_kind'] ?? $row['kind'] ?? '');
    $row_plus = (float)($row['plus'] ?? $row['debit'] ?? 0);
    $row_minus = (float)($row['minus'] ?? $row['credit'] ?? 0);
    if ($row_kind === 'return' || (function_exists('ame_ledger_is_return') && ame_ledger_is_return((string)($row['kind'] ?? '')))) {
        $ret_show += $row_minus;
        $charg_show += $row_plus;
    } else {
        $charg_show += $row_plus;
        $pay_show += $row_minus;
    }
}
$charg_show = round($charg_show, 2);
$pay_show = round($pay_show, 2);
$ret_show = round($ret_show, 2);

$shop_name = function_exists('shop_name') ? shop_name() : 'Aponshop';
$shop_addr = function_exists('shop_address') ? shop_address() : '';
$shop_ph = function_exists('shop_phone') ? shop_phone() : '';
$code = trim((string)($cust_info['customer_code'] ?? ''));
$acct_no = $code !== '' ? $code : ('CUS-' . str_pad((string)$cust_id, 6, '0', STR_PAD_LEFT));
$period_label = 'শুরু থেকে আজ';
if ($from !== '' && $to !== '') {
    $period_label = date('d-m-Y', strtotime($from)) . ' — ' . date('d-m-Y', strtotime($to));
} elseif ($from !== '') {
    $period_label = date('d-m-Y', strtotime($from)) . ' থেকে';
} elseif ($to !== '') {
    $period_label = date('d-m-Y', strtotime($to)) . ' পর্যন্ত';
} elseif ($rows) {
    $first_day = substr((string)($rows[0]['txn_at'] ?? ''), 0, 10);
    $last_day = substr((string)($rows[count($rows) - 1]['txn_at'] ?? ''), 0, 10);
    if ($first_day !== '') {
        $period_label = date('d-m-Y', strtotime($first_day)) . ' — ' . date('d-m-Y', strtotime($last_day ?: 'now'));
    }
}

$rows = array_values(array_reverse($rows));

$kind_label = [
    'purchase' => 'ক্রয়',
    'payment' => 'পরিশোধ',
    'opening' => 'প্রারম্ভিক',
    'return' => 'ফেরত',
    'adjustment' => 'সমন্বয়',
    'reversal' => 'বাতিল',
    'sales' => 'বিক্রয়',
    'sale' => 'বিক্রয়',
    'বিক্রয়' => 'বিক্রয়',
    'সার্ভিসিং' => 'সার্ভিসিং',
    'rental' => 'ভাড়া',
    'deposit' => 'জামানত',
];
$statement_heading = function_exists('ame_party_statement_heading')
    ? ame_party_statement_heading($linked_supplier_id > 0, 'customer')
    : ($linked_supplier_id > 0
        ? ['কাস্টমার + সাপ্লায়ার স্টেটমেন্ট', 'Customer + supplier statement']
        : ['কাস্টমার স্টেটমেন্ট', 'Customer statement']);

$close_class = 'closing';
if ($customer_total > 0.009) {
    $customer_total_word = 'মোট বকেয়া';
} elseif ($customer_total < -0.009) {
    $close_class .= ' ok';
    $customer_total_word = 'অগ্রিম জমা';
} else {
    $close_class .= ' zero';
    $customer_total_word = 'হিসাব সমান';
}
$period_differs = abs($customer_total - $closing_show) > 0.009;

$ame_slip = [
    'target' => '#ame-slip',
    'file' => 'customer-statement-' . $acct_no,
    'title' => $shop_name . ' · ' . $statement_heading[0] . ' · ' . (string)($cust_info['name'] ?? ''),
    'text' => implode("\n", array_filter([
        $shop_name,
        $statement_heading[0],
        (string)($cust_info['name'] ?? ''),
        'অ্যাকাউন্ট: ' . $acct_no,
        'সময়কাল: ' . $period_label,
        'সাবেক: ' . $ame_stmt_taka($opening_show),
        'চার্জ: ' . $ame_stmt_taka($charg_show),
        'পরিশোধ: ' . $ame_stmt_taka($pay_show),
        'ফেরত: ' . $ame_stmt_taka($ret_show),
        'কাস্টমারের মোট টাকা: ' . $ame_stmt_taka($customer_total),
    ])),
    'shop' => $shop_name,
];

include __DIR__ . '/../../partials/header.php';
?>
<link rel="stylesheet" href="/assets/css/supplier-statement.css?v=<?php echo htmlspecialchars(defined('AME_ASSET_VERSION') ? AME_ASSET_VERSION : '1', ENT_QUOTES, 'UTF-8'); ?>">
<style>
.sst-work { margin-top: 8px; font-size: 12px; }
.sst-work > b { display: block; margin-bottom: 4px; }
.sst-work-table { width: 100%; border-collapse: collapse; }
.sst-work-table th, .sst-work-table td { padding: 2px 6px; border: 1px solid #dbe3f0; }
.sst-work-table th { text-align: left; background: #f1f5fb; }
.sst-kind.sales, .sst-kind.sale { background: #7c2d12; }
</style>
<div class="sst-page">
    <div class="sst-toolbar no-print">
        <a href="index.php" class="sst-btn back">তালিকায় ফিরুন</a>
        <div class="sst-toolbar-actions">
            <a href="profile.php?id=<?php echo (int)$cust_id; ?>" class="sst-btn profile">প্রোফাইল</a>
            <a href="payment-receive.php?id=<?php echo (int)$cust_id; ?>" class="sst-btn pay">পেমেন্ট</a>
            <a href="ledger.php?id=<?php echo (int)$cust_id; ?>" class="sst-btn ledger">লেজার</a>
        </div>
    </div>

    <form class="sst-filter no-print" method="GET">
        <input type="hidden" name="id" value="<?php echo (int)$cust_id; ?>">
        <div>
            <label for="from">শুরুর তারিখ</label>
            <input type="date" id="from" name="from" value="<?php echo htmlspecialchars($from, ENT_QUOTES, 'UTF-8'); ?>">
        </div>
        <div>
            <label for="to">শেষ তারিখ</label>
            <input type="date" id="to" name="to" value="<?php echo htmlspecialchars($to, ENT_QUOTES, 'UTF-8'); ?>">
        </div>
        <button type="submit">ফিল্টার</button>
        <a class="reset" href="statement.php?id=<?php echo (int)$cust_id; ?>">সব সময়কাল</a>
    </form>

    <?php include __DIR__ . '/../../partials/customer_slip_share.php'; ?>

    <div id="ame-slip" class="sst-paper">
        <div class="sst-bank-bar"></div>
        <div class="sst-total-hero <?php echo $close_class; ?>">
            <div>
                <div class="lbl"><?php echo $linked_supplier_id > 0 ? 'পার্টির মোট টাকা' : 'কাস্টমারের মোট টাকা'; ?></div>
                <div class="sub"><?php echo htmlspecialchars($customer_total_word, ENT_QUOTES, 'UTF-8'); ?> · কাস্টমার তালিকার নেট ব্যালেন্সের সাথে একই<?php echo $period_differs ? ' · তারিখ ফিল্টার এই অঙ্ক কাটে না' : ''; ?></div>
            </div>
            <div class="v"><?php echo $ame_stmt_taka($customer_total); ?></div>
        </div>
        <div class="sst-head">
            <div class="sst-brand">
                <div><?php echo function_exists('shop_print_logo_tag') ? shop_print_logo_tag(52) : ''; ?></div>
                <div>
                    <h1><?php echo htmlspecialchars($shop_name, ENT_QUOTES, 'UTF-8'); ?></h1>
                    <?php if ($shop_addr !== ''): ?><p><?php echo htmlspecialchars($shop_addr, ENT_QUOTES, 'UTF-8'); ?></p><?php endif; ?>
                    <?php if ($shop_ph !== ''): ?><p>ফোন: <?php echo htmlspecialchars($shop_ph, ENT_QUOTES, 'UTF-8'); ?></p><?php endif; ?>
                </div>
            </div>
            <div class="sst-doc">
                <div class="kicker"><?php echo htmlspecialchars($statement_heading[1], ENT_QUOTES, 'UTF-8'); ?></div>
                <h2><?php echo htmlspecialchars($statement_heading[0], ENT_QUOTES, 'UTF-8'); ?></h2>
                <table>
                    <tr><td>স্টেটমেন্ট নং</td><td><?php echo htmlspecialchars($acct_no . '-' . date('Ymd'), ENT_QUOTES, 'UTF-8'); ?></td></tr>
                    <tr><td>ইস্যুর তারিখ</td><td><?php echo date('d-m-Y h:i A'); ?></td></tr>
                    <tr><td>সময়কাল</td><td><?php echo htmlspecialchars($period_label, ENT_QUOTES, 'UTF-8'); ?></td></tr>
                    <tr><td>মুদ্রা</td><td>BDT (৳)</td></tr>
                </table>
            </div>
        </div>

        <div class="sst-parties">
            <div class="sst-box">
                <div class="lbl">অ্যাকাউন্টধারী / Account holder</div>
                <h3><?php echo htmlspecialchars((string)($cust_info['name'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></h3>
                <p>
                    অ্যাকাউন্ট: <span class="sst-acct"><?php echo htmlspecialchars($acct_no, ENT_QUOTES, 'UTF-8'); ?></span><br>
                    ফোন: <?php echo htmlspecialchars((string)($cust_info['phone'] ?? '—'), ENT_QUOTES, 'UTF-8'); ?>
                    <?php if (!empty($cust_info['address'])): ?><br><?php echo htmlspecialchars((string)$cust_info['address'], ENT_QUOTES, 'UTF-8'); ?><?php endif; ?>
                </p>
                <?php if ($linked_supplier_id > 0): ?>
                <p>কাস্টমার + সাপ্লায়ার লিংকড পার্টি · <a href="/modules/suppliers/statement.php?id=<?php echo (int)$linked_supplier_id; ?>">সাপ্লায়ার স্টেটমেন্ট</a></p>
                <?php endif; ?>
            </div>
            <div class="sst-box">
                <div class="lbl">সারসংক্ষেপ / Summary</div>
                <p><?php echo count($rows); ?>টি লেনদেন · <?php echo htmlspecialchars($period_label, ENT_QUOTES, 'UTF-8'); ?></p>
                <p class="sst-hint">সর্বশেষ লেনদেন উপরে। শেয়ার / ডাউনলোড / দেখুন এই পাতায়।</p>
            </div>
        </div>

        <div class="sst-kpis">
            <div class="sst-kpi">
                <div class="lbl">সাবেক ব্যালেন্স</div>
                <div class="v"><?php echo $ame_stmt_taka($opening_show); ?></div>
            </div>
            <div class="sst-kpi debit">
                <div class="lbl">চার্জ (+)</div>
                <div class="v"><?php echo $ame_stmt_taka($charg_show); ?></div>
            </div>
            <div class="sst-kpi credit">
                <div class="lbl">পরিশোধ (−)</div>
                <div class="v"><?php echo $ame_stmt_taka($pay_show); ?></div>
            </div>
            <div class="sst-kpi credit">
                <div class="lbl">ফেরত (−)</div>
                <div class="v"><?php echo $ame_stmt_taka($ret_show); ?></div>
            </div>
            <div class="sst-kpi <?php echo $close_class; ?>">
                <div class="lbl">মোট টাকা</div>
                <div class="v"><?php echo $ame_stmt_taka($customer_total); ?></div>
            </div>
        </div>
        <p class="sst-formula">সাবেক <?php echo $ame_stmt_taka($opening_show); ?> + চার্জ <?php echo $ame_stmt_taka($charg_show); ?> − পরিশোধ <?php echo $ame_stmt_taka($pay_show); ?> − ফেরত <?php echo $ame_stmt_taka($ret_show); ?> = <?php echo $period_differs ? 'এই সময়কাল' : 'মোট'; ?> <b><?php echo abs($closing_show) < 0.009 ? '= ' . $ame_stmt_taka(0) : $ame_stmt_taka($closing_show); ?></b><?php if ($period_differs): ?> · কাস্টমারের মোট টাকা <b><?php echo $ame_stmt_taka($customer_total); ?></b><?php endif; ?></p>

        <div class="sst-table-wrap">
            <table class="sst-table sst-sheet">
                <thead>
                    <tr>
                        <th>মেমো</th>
                        <th>তারিখ</th>
                        <th class="r">সাবেক</th>
                        <th class="r">ডেবিট (+)</th>
                        <th class="r">ক্রেডিট (−)</th>
                        <th class="r">মোট</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!$rows): ?>
                    <tr><td colspan="6" class="sst-empty">এই সময়কালে কোনো লেনদেন নেই।</td></tr>
                    <?php else: foreach ($rows as $idx => $row):
                        $kind = (string)($row['kind'] ?? '');
                        $memo = trim((string)($row['memo_no'] ?? $row['ref'] ?? ''));
                        $ref_no = trim((string)($row['ref_no'] ?? ''));
                        $plus = (float)($row['plus'] ?? $row['debit'] ?? 0);
                        $minus = (float)($row['minus'] ?? $row['credit'] ?? 0);
                        $prev = (float)($row['previous'] ?? 0);
                        $total = (float)($row['total'] ?? $row['balance'] ?? 0);
                        $when = (string)($row['txn_at'] ?? $row['created_at'] ?? '');
                        $ts = strtotime($when);
                        $memo_ok = $memo !== '' && $memo !== 'N/A';
                        $label = $memo_ok ? $memo : ($ref_no !== '' ? $ref_no : ($kind_label[$kind] ?? 'লেনদেন'));
                        $print_href = '';
                        $view_href = '';
                        $share_href = '';
                        $memo_href = is_array($row['memo_href'] ?? null) ? $row['memo_href'] : [];
                        if ($memo_href === [] && function_exists('ame_party_row_memo_href')) {
                            $memo_href = ame_party_row_memo_href($row);
                        }
                        if (!empty($memo_href['view'])) {
                            $view_href = (string)$memo_href['view'];
                            $print_href = (string)($memo_href['print'] ?? $view_href);
                            $share_href = (string)($memo_href['share'] ?? $view_href);
                        }
                        $party_kind = (string)($row['party_kind'] ?? '');
                        if ($party_kind === '' && function_exists('ame_party_ledger_kind')) {
                            $party_kind = ame_party_ledger_kind($row);
                        }
                        $workLines = is_array($row['work_lines'] ?? null) ? $row['work_lines'] : [];
                        if ($workLines) {
                            $kind_bn = 'সার্ভিসিং';
                            $party_kind = $party_kind !== '' ? $party_kind : 'sales';
                        } else {
                            $kind_bn = $kind_label[$party_kind] ?? $kind_label[strtolower($kind)] ?? ($kind_label[$kind] ?? '');
                            if ($kind_bn === '' && function_exists('ame_party_ledger_caption')) {
                                $kind_bn = ame_party_ledger_caption([
                                    'module_type' => $kind,
                                    'ref_no' => $ref_no !== '' ? $ref_no : $memo,
                                    'description' => '',
                                ]);
                            }
                            if ($kind_bn === $kind || $kind_bn === 'লেনদেন' || ($kind_bn !== '' && !preg_match('/\p{Bengali}/u', $kind_bn))) {
                                $kind_bn = $kind_label[strtolower($kind)] ?? ($kind_label[$kind] ?? $kind_bn);
                            }
                        }
                        $kind_css = preg_match('/^[a-z_]+$/', $party_kind) ? $party_kind : strtolower($kind);
                    ?>
                    <tr class="sst-row<?php echo $view_href !== '' ? ' sst-row-open' : ''; ?><?php echo $idx === 0 ? ' sst-newest' : ''; ?>"<?php if ($view_href !== ''): ?> data-href="<?php echo htmlspecialchars($view_href, ENT_QUOTES, 'UTF-8'); ?>"<?php endif; ?>>
                        <td class="memo">
                            <?php if ($kind_bn !== ''): ?>
                                <span class="sst-kind <?php echo htmlspecialchars($kind_css !== '' ? $kind_css : $kind, ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($kind_bn, ENT_QUOTES, 'UTF-8'); ?></span>
                            <?php endif; ?>
                            <?php if ($view_href !== ''): ?>
                                <a href="<?php echo htmlspecialchars($view_href, ENT_QUOTES, 'UTF-8'); ?>">#<?php echo htmlspecialchars($label, ENT_QUOTES, 'UTF-8'); ?></a>
                                <span class="sst-memo-acts no-print">
                                    <a class="sst-memo-share" href="<?php echo htmlspecialchars($share_href, ENT_QUOTES, 'UTF-8'); ?>">শেয়ার</a>
                                    <a class="sst-memo-print" href="<?php echo htmlspecialchars($print_href, ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener">প্রিন্ট</a>
                                </span>
                            <?php else: ?>
                                <?php echo htmlspecialchars($label !== '' ? ($memo_ok || $ref_no !== '' ? '#' . $label : $label) : '—', ENT_QUOTES, 'UTF-8'); ?>
                            <?php endif; ?>
                            <?php if ($workLines): ?>
                              <div class="sst-work">
                                <b>ইঞ্জিনিয়ার ও কাজের বিল</b>
                                <table class="sst-work-table">
                                  <thead>
                                    <tr>
                                      <th>কর্মী</th>
                                      <th>কাজের বিবরণ</th>
                                      <th class="r">টাকা</th>
                                    </tr>
                                  </thead>
                                  <tbody>
                                    <?php foreach ($workLines as $work):
                                        $wname = trim((string)($work['engineer_name'] ?? ''));
                                        $wtype = trim((string)($work['service_type'] ?? ''));
                                    ?>
                                    <tr>
                                      <td><?php echo htmlspecialchars($wname !== '' ? $wname : '—', ENT_QUOTES, 'UTF-8'); ?></td>
                                      <td><?php echo htmlspecialchars($wtype !== '' ? $wtype : 'কাজের বিল', ENT_QUOTES, 'UTF-8'); ?></td>
                                      <td class="r"><?php echo number_format((float)($work['amount'] ?? 0), 2); ?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                  </tbody>
                                </table>
                              </div>
                            <?php endif; ?>
                        </td>
                        <td><?php if ($idx === 0): ?><span class="sst-new-chip">নতুন</span><?php endif; ?><?php echo $ts ? date('d-m-Y', $ts) : '—'; ?></td>
                        <td class="r"><?php echo number_format($prev, 2); ?></td>
                        <td class="r sst-plus"><?php echo ame_statement_signed_amount($plus, '+'); ?></td>
                        <td class="r sst-minus"><?php echo ame_statement_signed_amount($minus, '-'); ?></td>
                        <td class="r sst-total"><?php echo abs($total) < 0.009 ? '= ' . number_format(0, 2) : number_format($total, 2); ?></td>
                    </tr>
                    <?php endforeach; endif; ?>
                    <tr class="sst-foot-row">
                        <td colspan="3">কাস্টমারের মোট টাকা</td>
                        <td class="r"><?php echo ame_statement_signed_amount($charg_show, '+'); ?></td>
                        <td class="r"><?php echo ame_statement_signed_amount($pay_show, '-'); ?></td>
                        <td class="r"><?php echo number_format($customer_total, 2); ?></td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div class="sst-legal">
            <div>
                এই বিবরণী কম্পিউটারে তৈরি। সাবেক + চার্জ − পরিশোধ = মোট। নতুন লেনদেন উপরে।<br>
                কাস্টমারের মোট টাকা = তালিকার নেট ব্যালেন্স। প্রতিটি সারির সাবেক = নিচের সারির মোট।
            </div>
            <div>
                প্রস্তুত: <?php echo htmlspecialchars((string)($_SESSION['full_name'] ?? $_SESSION['username'] ?? 'APONSHOP'), ENT_QUOTES, 'UTF-8'); ?><br>
                <strong><?php echo htmlspecialchars($customer_total_word, ENT_QUOTES, 'UTF-8'); ?>: <?php echo $ame_stmt_taka($customer_total); ?></strong>
            </div>
        </div>
    </div>
</div>
<script>
document.querySelectorAll('tr.sst-row-open[data-href]').forEach(function (tr) {
    tr.addEventListener('click', function (e) {
        if (e.target.closest('a, button')) {
            return;
        }
        var href = tr.getAttribute('data-href');
        if (href) {
            window.location.href = href;
        }
    });
});
</script>
<?php include __DIR__ . '/../../partials/footer.php'; ?>
