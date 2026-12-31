<?php
if (!empty($_SERVER['DOCUMENT_ROOT']) && is_file($_SERVER['DOCUMENT_ROOT'] . '/ame_if_boot.php')) {
    require_once $_SERVER['DOCUMENT_ROOT'] . '/ame_if_boot.php';
}
require_once '../../includes/config.php';
require_once '../../includes/purchase_functions.php';
require_once '../../includes/supplier_settlement.php';

ensure_purchase_schema($db);

$sup_id = (int)($_GET['id'] ?? 0);
$ame_body_class = 'ame-supplier-statement';
$supplier_theme = <<<'CSS'
<style>
:is(.sst-page,.sst-pick) { color:#111827; }
:is(.sst-page,.sst-pick) :is(.card,.sst-paper,.sst-box,.sst-kpi,.sst-filter,.sst-total-hero,.sst-table-wrap,.sst-formula,input,.sst-return-report) { background:#f0fdf4 !important; border-color:#15803d !important; color:#111827 !important; }
:is(.sst-page,.sst-pick) :is(h1,h2,h3,p,label,small,th,td,.lbl,.sub,.v,.sst-minus,.advance,.zero) { color:#111827 !important; border-color:#15803d; }
:is(.sst-page,.sst-pick) a { color:#0f5132; }
:is(.sst-page,.sst-pick) :is(.sst-btn,button,.sst-kind,.sst-new-chip) { background:#15803d !important; border-color:#0f5132 !important; color:#fff !important; }
:is(.sst-page,.sst-pick) :is(.owe,.sst-plus,.debit .v,.closing:not(.ok):not(.zero) .v,.supplier-warning) { color:#b91c1c !important; }
.sst-page .supplier-warning { border:1px solid #b91c1c; background:#f0fdf4; padding:8px; margin:0 0 12px; }
.sst-page tr.supplier-duplicate > td { box-shadow:inset 0 2px #b91c1c; }
.sst-page .supplier-actions { display:inline-flex; gap:4px; margin:3px; position:relative; z-index:2; pointer-events:auto; }
.sst-page .supplier-actions button { padding:2px 6px; font-size:11px; cursor:pointer; }
.sst-work { margin-top:8px; font-size:12px; }
.sst-work > b { display:block; margin-bottom:4px; }
.sst-work-table { width:100%; border-collapse:collapse; }
.sst-work-table th, .sst-work-table td { padding:2px 6px; border:1px solid #15803d; }
.sst-work-table th { text-align:left; background:#f0fdf4; }
body.ame-supplier-statement :is(.sst-page,.sst-pick) :is(.sst-btn,button,a[role="button"],a[download],a[class*="btn"],a[class*="share"],a[class*="download"]) {
    background:#15803d !important; background-image:none !important; border-color:#0f5132 !important; color:#fff !important;
}
body.ame-supplier-statement :is(.sst-page,.sst-pick) :is(.sst-btn,button,a[role="button"],a[download],a[class*="btn"],a[class*="share"],a[class*="download"]) * { color:#fff !important; }
body.ame-supplier-statement :is(.sst-page,.sst-pick) :is(h1,h2,h3,h4,h5,h6,label,.lbl,.sub) { color:#111827 !important; }
body.ame-supplier-statement .sst-page .sst-total-hero { background:#f0fdf4 !important; background-image:none !important; border-color:#15803d !important; }
body.ame-supplier-statement :is(.sst-page,.sst-pick) :is(.sst-bank-bar,thead th) { background:#15803d !important; background-image:none !important; border-color:#0f5132 !important; }
body.ame-supplier-statement :is(.sst-page,.sst-pick) thead th { color:#fff !important; }
body.ame-supplier-statement :is(.sst-page,.sst-pick) :is(.owe,.sst-plus,.debit .v,.closing:not(.ok):not(.zero) .v,.supplier-warning) { color:#b91c1c !important; }
@media print { .supplier-actions { display:none !important; } }
</style>
CSS;
$from = trim((string)($_GET['from'] ?? ''));
$to = trim((string)($_GET['to'] ?? ''));
if ($from !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $from)) {
    $from = '';
}
if ($to !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $to)) {
    $to = '';
}
if ($from !== '' && $to !== '' && $from > $to) {
    [$from, $to] = [$to, $from];
}

$ame_stmt_taka = static function (float $n): string {
    $sign = $n < -0.009 ? '−' : '';
    return $sign . '৳' . number_format(abs($n), 2);
};

if ($sup_id <= 0) {
    if (!function_exists('ame_supplier_live_sql')) {
        require_once '../../includes/supplier_functions.php';
    }
    ame_supplier_schema_boot($db);
    $live = ame_supplier_live_sql($db);
    $pick_stmt = $db->query("SELECT id, name, phone, total_due FROM suppliers WHERE {$live} ORDER BY name ASC LIMIT 500");
    $pick_list = $pick_stmt ? $pick_stmt->fetch_all(MYSQLI_ASSOC) : [];
    include '../../partials/header.php';
    ?>
    <link rel="stylesheet" href="/assets/css/supplier-statement.css?v=<?php echo htmlspecialchars(defined('AME_ASSET_VERSION') ? AME_ASSET_VERSION : '1', ENT_QUOTES, 'UTF-8'); ?>">
    <?php echo $supplier_theme; ?>
    <div class="sst-pick">
        <div class="card">
            <p class="sst-kicker">সাপ্লায়ার</p>
            <h3>হিসাব বিবরণী</h3>
            <p class="sst-lead">নাম বা ফোন দিয়ে খুঁজুন। সাবেক + ক্রয় − পরিশোধ = মোট। তালিকা ও মেমোর সংখ্যা একই থাকে।</p>
            <input type="text" id="searchBox" placeholder="নাম বা ফোন নম্বর দিয়ে খুঁজুন..." autocomplete="off">
            <div id="resultsList" class="sst-pick-list"></div>
            <div id="emptyMsg" class="sst-empty" style="display:none;">কোনো সাপ্লায়ার পাওয়া যায়নি।</div>
            <a href="list.php" class="sst-btn back">তালিকায় ফিরুন</a>
        </div>
    </div>
    <script>
        const AME_ALL_SUPPLIERS = <?php echo json_encode(array_map(static function ($p) {
            return [
                'id' => (int)$p['id'],
                'name' => $p['name'],
                'phone' => $p['phone'] ?? '',
                'balance' => (float)$p['total_due'],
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
                phone.textContent = c.phone || 'ফোন নেই';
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
            if (q === '') { renderRows(AME_ALL_SUPPLIERS); return; }
            renderRows(AME_ALL_SUPPLIERS.filter(function (c) {
                return c.name.toLowerCase().includes(q) || (c.phone || '').includes(q);
            }));
        });
        renderRows(AME_ALL_SUPPLIERS);
    </script>
    <?php
    include '../../partials/footer.php';
    exit();
}

$sup_stmt = $db->prepare('SELECT * FROM suppliers WHERE id = ?');
$sup_stmt->bind_param('i', $sup_id);
$sup_stmt->execute();
$sup_info = $sup_stmt->get_result()->fetch_assoc();
$sup_stmt->close();

if (!$sup_info) {
    die('❌ সাপ্লায়ার খুঁজে পাওয়া যায়নি। <a href="list.php">ফিরে যান</a>');
}

$book = ame_supplier_account_book($db, $sup_id);
$closing = (float)$book['closing'];
$supplier_total = round($closing, 2);
$sheet_all = function_exists('ame_supplier_statement_sheet')
    ? ame_supplier_statement_sheet($book)
    : array_reverse($book['rows']);

require_once __DIR__ . '/../customers/customer_ledger_functions.php';
$linked_customer_id = function_exists('ame_party_linked_customer_id')
    ? ame_party_linked_customer_id($db, $sup_id)
    : 0;
$unified = null;
if ($linked_customer_id > 0 && function_exists('ame_party_unified_statement')) {
    $unified = ame_party_unified_statement($db, $linked_customer_id, $sup_id, '', '', 'customer');
    $closing = (float)$unified['live_balance'];
    $sheet_all = function_exists('ame_party_unified_sheet')
        ? ame_party_unified_sheet($unified)
        : [];
}

$supplier_total = round((float)($sup_info['total_due'] ?? $closing), 2);
$balance_offset = $supplier_total - $closing;
$closing = $supplier_total;

// Normalize the sheet before calculating running balances and period totals.
if (count($sheet_all) > 1) {
    $first = $sheet_all[0];
    $last = $sheet_all[count($sheet_all) - 1];
    $first_date = (string)($first['txn_at'] ?? $first['created_at'] ?? '');
    $last_date = (string)($last['txn_at'] ?? $last['created_at'] ?? '');
    $reverse = $first_date > $last_date;
    if ($first_date === $last_date) {
        $next = $sheet_all[1];
        $reverse = abs((float)($first['previous'] ?? 0) - (float)($next['total'] ?? 0))
            < abs((float)($first['total'] ?? 0) - (float)($next['previous'] ?? 0));
    }
    if ($reverse) {
        $sheet_all = array_reverse($sheet_all);
    }
    usort($sheet_all, static function (array $a, array $b): int {
        return strcmp(
            (string)($a['txn_at'] ?? $a['created_at'] ?? ''),
            (string)($b['txn_at'] ?? $b['created_at'] ?? '')
        );
    });
}
$running = $closing;
foreach ($sheet_all as $row) {
    $running -= (float)($row['plus'] ?? $row['debit'] ?? 0) - (float)($row['minus'] ?? $row['credit'] ?? 0);
}
foreach ($sheet_all as &$row) {
    $row['previous'] = $running;
    $running += (float)($row['plus'] ?? $row['debit'] ?? 0) - (float)($row['minus'] ?? $row['credit'] ?? 0);
    $row['total'] = $running;
}
unset($row);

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

$empty_period_balance = (float)(is_array($unified) ? ($unified['opening'] ?? 0) : ($book['opening'] ?? 0)) + $balance_offset;
foreach ($sheet_all as $row) {
    $day = substr((string)($row['txn_at'] ?? $row['created_at'] ?? ''), 0, 10);
    if (($to === '' || $day === '' || $day <= $to) && isset($row['total'])) {
        $empty_period_balance = (float)$row['total'];
    }
}
$opening_show = $rows !== [] ? (float)$rows[0]['previous'] : $empty_period_balance;
$closing_show = $rows !== [] ? (float)$rows[count($rows) - 1]['total'] : $empty_period_balance;
$purch_show = 0.0;
$pay_show = 0.0;
$ret_show = 0.0;
foreach ($rows as $row) {
    $row_kind = (string)($row['kind'] ?? '');
    $row_plus = (float)($row['plus'] ?? $row['debit'] ?? 0);
    $row_minus = (float)($row['minus'] ?? $row['credit'] ?? 0);
    if ($row_kind === 'return') {
        $ret_show += $row_minus;
        $purch_show += $row_plus;
    } else {
        $purch_show += $row_plus;
        $pay_show += $row_minus;
    }
}
$purch_show = round($purch_show, 2);
$pay_show = round($pay_show, 2);
$ret_show = round($ret_show, 2);

$shop_name = function_exists('shop_name') ? shop_name() : 'Aponshop';
$shop_addr = function_exists('shop_address') ? shop_address() : '';
$shop_ph = function_exists('shop_phone') ? shop_phone() : '';
$acct_no = 'SUP-' . str_pad((string)$sup_id, 6, '0', STR_PAD_LEFT);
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
$rows = array_reverse($rows);

$sst_error = (string) ($_SESSION['spay_error'] ?? '');
$sst_ok = (string) ($_SESSION['spay_ok'] ?? '');
unset($_SESSION['spay_error'], $_SESSION['spay_ok']);
$duplicate_counts = [];
foreach ($rows as $row) {
    $day = substr((string)($row['txn_at'] ?? $row['created_at'] ?? ''), 0, 10);
    $amount = max(abs((float)($row['plus'] ?? $row['debit'] ?? 0)), abs((float)($row['minus'] ?? $row['credit'] ?? 0)));
    if ($day !== '' && $amount > 0.009) {
        $key = $day . '|' . number_format($amount, 2, '.', '');
        $duplicate_counts[$key] = ($duplicate_counts[$key] ?? 0) + 1;
    }
}
$dup_groups = [];
foreach ($rows as $row) {
    if ((string) ($row['kind'] ?? '') !== 'payment') {
        continue;
    }
    $amt = round((float) ($row['minus'] ?? $row['credit'] ?? 0), 2);
    $day = substr((string) ($row['txn_at'] ?? $row['created_at'] ?? ''), 0, 10);
    if ($amt <= 0.009 || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $day)) {
        continue;
    }
    $key = $day . '|' . number_format($amt, 2, '.', '');
    if (!isset($dup_groups[$key])) {
        $dup_groups[$key] = ['day' => $day, 'amount' => $amt, 'n' => 0];
    }
    $dup_groups[$key]['n']++;
}
$dup_groups = array_values(array_filter($dup_groups, static function (array $g): bool {
    return (int) $g['n'] >= 2;
}));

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
];
$statement_heading = function_exists('ame_party_statement_heading')
    ? ame_party_statement_heading($linked_customer_id > 0, 'supplier')
    : ($linked_customer_id > 0
        ? ['কাস্টমার + সাপ্লায়ার স্টেটমেন্ট', 'Customer + supplier statement']
        : ['সাপ্লায়ার স্টেটমেন্ট', 'Supplier statement']);

$close_class = 'closing';
if ($supplier_total > 0.009) {
    $close_class .= '';
    $supplier_total_word = 'মোট বকেয়া';
} elseif ($supplier_total < -0.009) {
    $close_class .= ' ok';
    $supplier_total_word = 'অগ্রিম জমা';
} else {
    $close_class .= ' zero';
    $supplier_total_word = 'হিসাব সমান';
}
$period_differs = abs($supplier_total - $closing_show) > 0.009;

$ame_slip = [
    'target' => '#ame-slip',
    'file' => 'supplier-statement-' . $acct_no,
    'title' => $shop_name . ' · ' . $statement_heading[0] . ' · ' . (string)($sup_info['name'] ?? ''),
    'text' => implode("\n", array_filter([
        $shop_name,
        $statement_heading[0],
        (string)($sup_info['name'] ?? ''),
        'অ্যাকাউন্ট: ' . $acct_no,
        'সময়কাল: ' . $period_label,
        'সাবেক: ' . $ame_stmt_taka($opening_show),
        'ক্রয়: ' . $ame_stmt_taka($purch_show),
        'পরিশোধ: ' . $ame_stmt_taka($pay_show),
        'ফেরত: ' . $ame_stmt_taka($ret_show),
        'সাপ্লায়ারের মোট টাকা: ' . $ame_stmt_taka($supplier_total),
    ])),
    'shop' => $shop_name,
];

include '../../partials/header.php';
?>
<link rel="stylesheet" href="/assets/css/supplier-statement.css?v=<?php echo htmlspecialchars(defined('AME_ASSET_VERSION') ? AME_ASSET_VERSION : '1', ENT_QUOTES, 'UTF-8'); ?>">
<?php echo $supplier_theme; ?>
<div class="sst-page">
    <?php if ($linked_customer_id > 0): ?>
    <div class="supplier-warning">লিংকড কাস্টমার + সাপ্লায়ার প্রোফাইল — উভয় মডিউলের লেনদেন এখানে একত্রে দেখায়, তাই একই এন্ট্রি দুইবার করবেন না।</div>
    <?php endif; ?>
    <div class="sst-toolbar no-print">
        <a href="list.php" class="sst-btn back">তালিকায় ফিরুন</a>
        <div class="sst-toolbar-actions">
            <a href="profile.php?id=<?php echo $sup_id; ?>" class="sst-btn profile">প্রোফাইল</a>
            <a href="pay.php?id=<?php echo $sup_id; ?>" class="sst-btn pay">পেমেন্ট</a>
            <a href="ledger.php?id=<?php echo $sup_id; ?>" class="sst-btn ledger">লেজার</a>
        </div>
    </div>

    <form class="sst-filter no-print" method="GET">
        <input type="hidden" name="id" value="<?php echo $sup_id; ?>">
        <div>
            <label for="from">শুরুর তারিখ</label>
            <input type="date" id="from" name="from" value="<?php echo htmlspecialchars($from, ENT_QUOTES, 'UTF-8'); ?>">
        </div>
        <div>
            <label for="to">শেষ তারিখ</label>
            <input type="date" id="to" name="to" value="<?php echo htmlspecialchars($to, ENT_QUOTES, 'UTF-8'); ?>">
        </div>
        <button type="submit">ফিল্টার</button>
        <a class="reset" href="statement.php?id=<?php echo $sup_id; ?>">সব সময়কাল</a>
    </form>

    <?php include __DIR__ . '/../../partials/customer_slip_share.php'; ?>

    <div id="ame-slip" class="sst-paper">
        <div class="sst-bank-bar"></div>
        <div class="sst-total-hero <?php echo $close_class; ?>">
            <div>
                <div class="lbl"><?php echo $linked_customer_id > 0 ? 'পার্টির মোট টাকা' : 'সাপ্লায়ারের মোট টাকা'; ?></div>
                <div class="sub"><?php echo htmlspecialchars($supplier_total_word, ENT_QUOTES, 'UTF-8'); ?> · <?php echo $linked_customer_id > 0 ? 'কাস্টমার তালিকার নেট ব্যালেন্সের সাথে একই' : 'তালিকার বকেয়ার সাথে একই'; ?><?php echo $period_differs ? ' · তারিখ ফিল্টার এই অঙ্ক কাটে না' : ''; ?></div>
            </div>
            <div class="v"><?php echo $ame_stmt_taka($supplier_total); ?></div>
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
                <h3><?php echo htmlspecialchars((string)($sup_info['name'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></h3>
                <p>
                    অ্যাকাউন্ট: <span class="sst-acct"><?php echo htmlspecialchars($acct_no, ENT_QUOTES, 'UTF-8'); ?></span><br>
                    ফোন: <?php echo htmlspecialchars((string)($sup_info['phone'] ?? '—'), ENT_QUOTES, 'UTF-8'); ?>
                    <?php if (!empty($sup_info['address'])): ?><br><?php echo htmlspecialchars((string)$sup_info['address'], ENT_QUOTES, 'UTF-8'); ?><?php endif; ?>
                </p>
                <?php if ($linked_customer_id > 0): ?>
                <p class="cdesk-linked" style="margin:8px 0 0;">
                    <span class="cdesk-linked-badge">কাস্টমার + সাপ্লায়ার (লিংকড পার্টি)</span>
                    <a href="/modules/customers/ledger.php?id=<?php echo (int)$linked_customer_id; ?>">কাস্টমার লেজার</a>
                </p>
                <?php endif; ?>
            </div>
            <div class="sst-box">
                <div class="lbl">সারসংক্ষেপ / Summary</div>
                <p><?php echo count($rows); ?>টি লেনদেন · <?php echo htmlspecialchars($period_label, ENT_QUOTES, 'UTF-8'); ?></p>
                <p class="sst-hint">সর্বশেষ লেনদেন উপরে। তারিখ ফিল্টার শুধু এই তালিকা ছাঁটে।</p>
            </div>
        </div>

        <div class="sst-kpis">
            <div class="sst-kpi">
                <div class="lbl">সাবেক ব্যালেন্স</div>
                <div class="v"><?php echo $ame_stmt_taka($opening_show); ?></div>
            </div>
            <div class="sst-kpi debit">
                <div class="lbl"><?php echo !empty($linked_customer_id) ? 'মোট চার্জ / ডেবিট' : 'ক্রয় (+)'; ?></div>
                <div class="v"><?php echo $ame_stmt_taka($purch_show); ?></div>
            </div>
            <div class="sst-kpi credit">
                <div class="lbl"><?php echo !empty($linked_customer_id) ? 'মোট পেমেন্ট / ক্রেডিট' : 'পরিশোধ (−)'; ?></div>
                <div class="v"><?php echo $ame_stmt_taka($pay_show); ?></div>
            </div>
            <div class="sst-kpi credit">
                <div class="lbl">ফেরত (−)</div>
                <div class="v"><?php echo $ame_stmt_taka($ret_show); ?></div>
            </div>
            <div class="sst-kpi <?php echo $close_class; ?>">
                <div class="lbl">মোট টাকা</div>
                <div class="v"><?php echo $ame_stmt_taka($supplier_total); ?></div>
            </div>
        </div>
        <p class="sst-formula">সাবেক <?php echo $ame_stmt_taka($opening_show); ?> + ক্রয় <?php echo $ame_stmt_taka($purch_show); ?> − পরিশোধ <?php echo $ame_stmt_taka($pay_show); ?> − ফেরত <?php echo $ame_stmt_taka($ret_show); ?> = <?php echo $period_differs ? 'এই সময়কাল' : 'মোট'; ?> <b><?php echo abs($closing_show) < 0.009 ? '= ' . $ame_stmt_taka(0) : $ame_stmt_taka($closing_show); ?></b><?php if ($period_differs): ?> · সাপ্লায়ারের মোট টাকা <b><?php echo $ame_stmt_taka($supplier_total); ?></b><?php endif; ?></p>
        <?php if ($sst_error !== ''): ?>
        <div class="sst-dup-msg is-err no-print"><?php echo htmlspecialchars($sst_error, ENT_QUOTES, 'UTF-8'); ?></div>
        <?php endif; ?>
        <?php if ($sst_ok !== ''): ?>
        <div class="sst-dup-msg is-ok no-print"><?php echo htmlspecialchars($sst_ok, ENT_QUOTES, 'UTF-8'); ?></div>
        <?php endif; ?>
        <?php foreach ($dup_groups as $gi => $g):
            $dup_when = date('d-m-Y', strtotime($g['day']));
        ?>
        <form class="sst-dup-void no-print" id="<?php echo $gi === 0 ? 'sstDupVoid' : 'sstDupVoid' . (int) $gi; ?>" method="post" action="settlement_action.php">
            <?php echo csrf_field(); ?>
            <input type="hidden" name="action" value="reverse_day">
            <input type="hidden" name="supplier_id" value="<?php echo (int) $sup_id; ?>">
            <input type="hidden" name="pay_day" value="<?php echo htmlspecialchars($g['day'], ENT_QUOTES, 'UTF-8'); ?>">
            <input type="hidden" name="pay_amount" value="<?php echo htmlspecialchars(number_format((float) $g['amount'], 2, '.', ''), ENT_QUOTES, 'UTF-8'); ?>">
            <p class="sst-dup-title">একই দিনে একই পরিমাণ <?php echo (int) $g['n']; ?>বার</p>
            <p class="sst-dup-copy"><?php echo htmlspecialchars($dup_when, ENT_QUOTES, 'UTF-8'); ?> তারিখে ৳<?php echo number_format((float) $g['amount'], 2); ?> পরিশোধ <?php echo (int) $g['n']; ?>বার হয়েছে। সবগুলো বাতিল করলে টাকা অ্যাকাউন্টে ফিরবে, বকেয়া বেড়ে যাবে।</p>
            <input type="hidden" name="reason" value="একই দিনে একই পরিমাণ একাধিকবার কেটেছে">
            <?php
            if (function_exists('ame_pay_sec_box')) {
                echo ame_pay_sec_box(
                    'supplier_day_reverse',
                    (int) $sup_id,
                    'এই পাঁচবারের মতো ভুল পেমেন্ট একসাথে বাতিল করতে কোড লিখুন।',
                    'Type the code to reverse every same-amount payment from this day.'
                );
            }
            ?>
            <button class="sst-dup-go" type="submit">৳<?php echo number_format((float) $g['amount'], 2); ?> × <?php echo (int) $g['n']; ?> বাতিল করুন</button>
        </form>
        <?php endforeach; ?>

        <?php
        $return_rows = array_values(array_filter($rows, static function ($row): bool {
            return (string)($row['kind'] ?? '') === 'return';
        }));
        if ($return_rows):
        ?>
        <div class="sst-return-report">
            <div class="sst-return-title">ক্রয় ফেরত</div>
            <?php foreach ($return_rows as $ret_row):
                $ret_prev = (float)($ret_row['previous'] ?? 0);
                $ret_amt = (float)($ret_row['minus'] ?? $ret_row['credit'] ?? 0);
                $ret_total = (float)($ret_row['total'] ?? $ret_row['balance'] ?? ($ret_prev - $ret_amt));
                $ret_pct = $ret_prev > 0.009 ? round(($ret_amt / $ret_prev) * 100, 2) : 0.0;
                $ret_id = (int)($ret_row['return_id'] ?? 0);
                $ret_href = $ret_id > 0 ? '/modules/purchase/returns/view.php?id=' . $ret_id : '';
                $ret_equal = abs($ret_total) < 0.009;
            ?>
            <div class="sst-return-line">
                <?php if ($ret_href !== ''): ?><a href="<?php echo htmlspecialchars($ret_href, ENT_QUOTES, 'UTF-8'); ?>"><?php endif; ?>
                <?php echo htmlspecialchars((string)($ret_row['note'] ?? 'ক্রয় ফেরত'), ENT_QUOTES, 'UTF-8'); ?>
                <?php if ($ret_href !== ''): ?></a><?php endif; ?>
                <div>সাবেক <?php echo $ame_stmt_taka($ret_prev); ?> − ফেরত <?php echo $ame_stmt_taka($ret_amt); ?> = মোট <?php echo $ret_equal ? '= ' . $ame_stmt_taka(0) : $ame_stmt_taka($ret_total); ?><?php echo $ret_pct > 0 ? ' · ' . rtrim(rtrim(number_format($ret_pct, 2), '0'), '.') . '%' : ''; ?></div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <div class="sst-table-wrap">
            <table class="sst-table sst-sheet">
                <thead>
                    <tr>
                        <th>মেমো</th>
                        <th>তারিখ</th>
                        <th class="r">সাবেক</th>
                        <th class="r"><?php echo !empty($linked_customer_id) ? 'ডেবিট (+)' : 'ক্রয় (+)'; ?></th>
                        <th class="r"><?php echo !empty($linked_customer_id) ? 'ক্রেডিট (−)' : 'পরিশোধ (−)'; ?></th>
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
                        $pay_id = (int)($row['settlement_id'] ?? 0);
                        $ledger_id = (int)($row['ledger_id'] ?? 0);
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
                        } elseif ($kind === 'payment' && $pay_id > 0) {
                            $view_href = '/modules/suppliers/receipt.php?id=' . $pay_id;
                            $print_href = $view_href . '&print=1';
                            $share_href = $view_href . '&share=1';
                        } elseif ($kind === 'return' && (int)($row['return_id'] ?? 0) > 0) {
                            $view_href = '/modules/purchase/returns/view.php?id=' . (int)$row['return_id'];
                            $print_href = $view_href;
                            $share_href = $view_href;
                        } elseif ($memo_ok && ($kind === 'purchase' || $kind === 'payment')) {
                            $view_href = '/modules/purchase/memo_digital.php?memo=' . rawurlencode($memo);
                            $print_href = $view_href . '&do=print';
                            $share_href = $view_href . '&do=share';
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
                        $source = strtolower($party_kind . ' ' . $kind . ' ' . (string)($row['module_type'] ?? '') . ' ' . $ref_no . ' ' . $memo);
                        if (str_contains($source, 'spay') || str_starts_with(strtoupper($ref_no !== '' ? $ref_no : $memo), 'SP-') || str_contains($source, 'supplier_payment')) {
                            $source_label = 'সাপ্লায়ার পেমেন্ট';
                        } elseif (str_contains($source, 'customer_payment')) {
                            $source_label = 'কাস্টমার পেমেন্ট';
                        } elseif (str_contains($source, 'payment')) {
                            $source_label = $linked_customer_id > 0 && $plus <= 0 ? 'কাস্টমার পেমেন্ট' : 'সাপ্লায়ার পেমেন্ট';
                        } elseif (str_contains($source, 'sale')) {
                            $source_label = 'বিক্রয়';
                        } elseif (str_contains($source, 'return')) {
                            $source_label = 'ফেরত';
                        } elseif (str_contains($source, 'purchase')) {
                            $source_label = 'ক্রয়';
                        } else {
                            $source_label = $kind_bn !== '' ? $kind_bn : 'লেনদেন';
                        }
                        $dup_key = substr($when, 0, 10) . '|' . number_format(max(abs($plus), abs($minus)), 2, '.', '');
                        $receipt = [
                            'shop' => $shop_name, 'address' => $shop_addr, 'phone' => $shop_ph,
                            'type' => $source_label === 'বিক্রয়' ? 'বিক্রয় ইনভয়েস' : ($source_label === 'ক্রয়' ? 'ক্রয় মেমো' : $source_label),
                            'reference' => $label, 'date' => $ts ? date('d-m-Y', $ts) : $when,
                            'party' => (string)($sup_info['name'] ?? ''), 'mobile' => (string)($sup_info['phone'] ?? ''),
                            'previous' => $ame_stmt_taka($prev), 'debit' => $ame_stmt_taka($plus),
                            'credit' => $ame_stmt_taka($minus), 'amount' => $ame_stmt_taka($plus - $minus),
                            'balance' => $ame_stmt_taka($total),
                            'user' => (string)($_SESSION['full_name'] ?? $_SESSION['username'] ?? 'APONSHOP'),
                            'work' => array_map(static function (array $work): array {
                                return [
                                    'name' => (string)($work['engineer_name'] ?? ''),
                                    'description' => (string)($work['service_type'] ?? ''),
                                    'amount' => number_format((float)($work['amount'] ?? 0), 2),
                                ];
                            }, $workLines),
                        ];
                    ?>
                    <tr class="sst-row<?php echo $view_href !== '' ? ' sst-row-open' : ''; ?><?php echo $idx === 0 ? ' sst-newest' : ''; ?><?php echo ($duplicate_counts[$dup_key] ?? 0) > 1 ? ' supplier-duplicate' : ''; ?>"<?php if ($view_href !== ''): ?> data-href="<?php echo htmlspecialchars($view_href, ENT_QUOTES, 'UTF-8'); ?>"<?php endif; ?>>
                        <td class="memo">
                            <span class="sst-kind"><?php echo htmlspecialchars($source_label, ENT_QUOTES, 'UTF-8'); ?></span>
                            <?php if ($view_href !== ''): ?>
                                <a href="<?php echo htmlspecialchars($view_href, ENT_QUOTES, 'UTF-8'); ?>">#<?php echo htmlspecialchars($label, ENT_QUOTES, 'UTF-8'); ?></a>
                                <span class="sst-memo-acts no-print">
                                    <?php if ($kind === 'payment' && $pay_id > 0): ?>
                                    <a class="sst-memo-void" href="<?php echo htmlspecialchars($view_href . '#spReverse', ENT_QUOTES, 'UTF-8'); ?>">বাতিল</a>
                                    <?php elseif ($kind === 'payment' && $dup_groups): ?>
                                    <a class="sst-memo-void" href="#sstDupVoid">বাতিল</a>
                                    <?php endif; ?>
                                </span>
                            <?php else: ?>
                                <?php echo htmlspecialchars($label !== '' ? ($memo_ok || $ref_no !== '' ? '#' . $label : $label) : '—', ENT_QUOTES, 'UTF-8'); ?>
                                <?php if ($kind === 'payment' && ($pay_id > 0 || $ledger_id > 0 || $dup_groups)): ?>
                                <span class="sst-memo-acts no-print">
                                    <?php if ($pay_id > 0): ?>
                                    <a class="sst-memo-void" href="/modules/suppliers/receipt.php?id=<?php echo $pay_id; ?>#spReverse">বাতিল</a>
                                    <?php else: ?>
                                    <a class="sst-memo-void" href="#sstDupVoid">বাতিল</a>
                                    <?php endif; ?>
                                </span>
                                <?php endif; ?>
                            <?php endif; ?>
                            <span class="supplier-actions no-print" data-receipt="<?php echo htmlspecialchars((string)json_encode($receipt, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE), ENT_QUOTES, 'UTF-8'); ?>">
                                <button type="button" data-action="share">শেয়ার</button><button type="button" data-action="print">প্রিন্ট</button>
                            </span>
                            <?php
                            if ($workLines):
                            ?>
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
                        <td colspan="3"><?php echo $period_differs ? 'এই সময়কালের মোট' : 'সাপ্লায়ারের মোট টাকা'; ?></td>
                        <td class="r"><?php echo ame_statement_signed_amount($purch_show, '+'); ?></td>
                        <td class="r"><?php echo ame_statement_signed_amount($pay_show + $ret_show, '-'); ?></td>
                        <td class="r"><?php echo number_format($closing_show, 2); ?></td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div class="sst-legal">
            <div>
                এই বিবরণী কম্পিউটারে তৈরি। সাবেক + ক্রয় − পরিশোধ = মোট। নতুন লেনদেন উপরে।<br>
                সাপ্লায়ারের মোট টাকা = তালিকার বকেয়া। প্রতিটি সারির সাবেক = নিচের সারির মোট।
            </div>
            <div>
                প্রস্তুত: <?php echo htmlspecialchars((string)($_SESSION['full_name'] ?? $_SESSION['username'] ?? 'APONSHOP'), ENT_QUOTES, 'UTF-8'); ?><br>
                <strong><?php echo htmlspecialchars($supplier_total_word, ENT_QUOTES, 'UTF-8'); ?>: <?php echo $ame_stmt_taka($supplier_total); ?></strong>
            </div>
        </div>
    </div>
</div>
<script>
function supplierReceipt(data) {
    function esc(value) {
        return String(value == null || value === '' ? '—' : value).replace(/[&<>"']/g, function (c) {
            return {'&':'&amp;', '<':'&lt;', '>':'&gt;', '"':'&quot;', "'":'&#39;'}[c];
        });
    }
    var css = 'body{margin:0;background:#fff;color:#111827;font-family:Arial,sans-serif;font-size:16px;font-weight:700}' +
        '.receipt{box-sizing:border-box;width:100%;padding:24px;background:#fff;color:#111827;font-family:Arial,sans-serif;font-size:16px;font-weight:700}' +
        '.head{text-align:center;padding-bottom:16px;border-bottom:2px dashed #15803d}' +
        '.head h1{margin:0 0 8px;color:#15803d;font-size:30px;line-height:1.35;font-weight:800}.discount{margin:0 0 12px;color:#15803d;font-size:15px;line-height:1.5;font-weight:800}' +
        '.shop{margin:5px 0;color:#111827;font-size:16px;font-weight:800}.badge{display:inline-block;margin-top:10px;padding:4px 18px;border-radius:999px;background:#15803d;color:#fff;font-weight:700}' +
        '.info,.summary{margin-top:16px}.pair{display:flex;justify-content:space-between;gap:16px;padding:11px 0;border-bottom:1px solid #e5e7eb;color:#111827;font-size:16px;font-weight:700}' +
        '.pair span:first-child{font-weight:800}.pair span:last-child{text-align:right;font-weight:800;overflow-wrap:anywhere}' +
        '.items,.work-table{width:100%;margin-top:16px;border-collapse:collapse;font-weight:700}.items th,.items td,.work-table th,.work-table td{padding:9px 6px;border-bottom:1px solid #e5e7eb;text-align:left;color:#111827;font-weight:700}' +
        '.items thead,.work-table thead{background:#f9fafb;color:#111827;font-weight:800}.items th:nth-child(n+3),.items td:nth-child(n+3),.work-table th:last-child,.work-table td:last-child{text-align:right}' +
        '.items td:last-child,.work-table td:last-child,.summary .pair span:last-child{color:#b91c1c;font-weight:800}' +
        '.footer{text-align:center;margin-top:22px;padding-top:14px;border-top:1px dashed #e5e7eb}.thanks{color:#15803d;font-size:17px;font-weight:800}.footer-user{margin-top:6px;color:#111827;font-weight:800}';
    var itemLines = Array.isArray(data.items) ? data.items.filter(function (item) {
        var qty = item.quantity != null ? item.quantity : item.qty;
        var rate = item.rate != null ? item.rate : item.price;
        return qty != null && rate != null && String(qty).trim() !== '' && String(rate).trim() !== '' &&
            String(qty).trim() !== '-' && String(rate).trim() !== '-';
    }) : [];
    var itemsTable = '';
    if (itemLines.length) {
        itemsTable = '<table class="items"><thead><tr><th>নং</th><th>বিবরণ</th><th>পরিমাণ</th><th>দর</th><th>মোট</th></tr></thead><tbody>' +
            itemLines.map(function (item, index) {
                var qty = item.quantity != null ? item.quantity : item.qty;
                var rate = item.rate != null ? item.rate : item.price;
                return '<tr><td>' + (index + 1) + '</td><td>' + esc(item.name || item.description) + '</td><td>' + esc(qty) + '</td><td>' + esc(rate) + '</td><td>' + esc(item.total != null ? item.total : item.amount) + '</td></tr>';
            }).join('') + '</tbody></table>';
    }
    var workTable = '';
    if (data.work && data.work.length) {
        workTable = '<table class="work-table"><thead><tr><th>নং</th><th>ইঞ্জিনিয়ার</th><th>কাজের বিবরণ</th><th>টাকা</th></tr></thead><tbody>' +
            data.work.map(function (work, index) {
                return '<tr><td>' + (index + 1) + '</td><td>' + esc(work.name) + '</td><td>' + esc(work.description) + '</td><td>' + esc(work.amount) + '</td></tr>';
            }).join('') + '</tbody></table>';
    }
    var phone = '01760866090 / ০১৭৬০৮৬৬০৯০';
    var html = '<div class="receipt"><div class="head"><h1>&gt;সাইয়্যিদিল আ\'ইয়াদ শরীফ মোবারক হো</h1>' +
        '<p class="discount">প্রতি আরবি মাসের ১২ তারিখ মাগরিব থেকে ২৪ ঘণ্টা ১২% বিশেষ ডিসকাউন্ট সমস্ত পণ্য ও সেবার উপর</p>' +
        '<p class="shop">মা ইঞ্জিনিয়ারিং ওয়ার্কশপ এন্ড মামুন ট্রেডার্স</p><p class="shop">২ নং ব্রিজ রোড পাসপোর্ট অফিস সংলগ্ন</p><p class="shop">' + esc(phone) + '</p>' +
        '<span class="badge">' + esc(data.type) + '</span></div>' +
        '<div class="info"><div class="pair"><span>ইনভয়েস/মেমো</span><span>' + esc(data.reference) + '</span></div>' +
        '<div class="pair"><span>তারিখ</span><span>' + esc(data.date) + '</span></div>' +
        '<div class="pair"><span>ক্রেতা/সাপ্লায়ার</span><span>' + esc(data.party) + '</span></div>' +
        '<div class="pair"><span>মোবাইল</span><span>' + esc(data.mobile) + '</span></div></div>' +
        itemsTable + workTable +
        '<div class="summary"><div class="pair"><span>সাবেক বাকি</span><span>' + esc(data.previous) + '</span></div>' +
        '<div class="pair"><span>মোট টাকা</span><span>' + esc(data.amount) + '</span></div>' +
        '<div class="pair"><span>দোকান পাবে / অবশিষ্ট বকেয়া</span><span>' + esc(data.balance) + '</span></div></div>' +
        '<div class="footer"><div class="thanks">ধন্যবাদ, আবার আসবেন!</div><div class="footer-user">ইউজার: ' + esc(data.user) + '</div></div></div>';
    return {css: css, html: html};
}
function supplierReceiptText(data) {
    var lines = [data.shop, data.address, data.phone, data.type,
        'ইনভয়েস/মেমো: ' + data.reference, 'তারিখ: ' + data.date,
        'পার্টি: ' + data.party, 'মোবাইল: ' + data.mobile];
    (data.work || []).forEach(function (work) {
        lines.push(work.name + ' · ' + work.description + ': ' + work.amount);
    });
    lines.push('সাবেক বাকি: ' + data.previous, 'মোট টাকা: ' + data.amount, 'অবশিষ্ট বকেয়া: ' + data.balance,
        'ধন্যবাদ, আবার আসবেন!', 'ইউজার: ' + data.user);
    return lines.filter(Boolean).join('\n');
}
function supplierReceiptPNG(receipt) {
    return new Promise(function (resolve, reject) {
        var host = document.createElement('div');
        host.style.cssText = 'position:fixed;left:-10000px;top:0;width:760px;background:#fff;z-index:-1';
        var style = document.createElement('style');
        style.textContent = receipt.css;
        host.appendChild(style);
        var content = document.createElement('div');
        content.innerHTML = receipt.html;
        host.appendChild(content);
        document.body.appendChild(host);
        var width = Math.max(760, content.scrollWidth || 760);
        var height = Math.max(500, content.scrollHeight || 500);
        var svg = '<svg xmlns="http://www.w3.org/2000/svg" xmlns:xhtml="http://www.w3.org/1999/xhtml" width="' + width + '" height="' + height + '">' +
            '<foreignObject width="100%" height="100%"><xhtml:div xmlns:xhtml="http://www.w3.org/1999/xhtml" style="width:' + width + 'px;background:#fff">' +
            '<xhtml:style>' + receipt.css + '<\/xhtml:style>' + receipt.html.replace(/<div/g, '<xhtml:div').replace(/<\/div>/g, '<\/xhtml:div>').replace(/<table/g, '<xhtml:table').replace(/<\/table>/g, '<\/xhtml:table>').replace(/<thead/g, '<xhtml:thead').replace(/<\/thead>/g, '<\/xhtml:thead>').replace(/<tbody/g, '<xhtml:tbody').replace(/<\/tbody>/g, '<\/xhtml:tbody>').replace(/<tr/g, '<xhtml:tr').replace(/<\/tr>/g, '<\/xhtml:tr>').replace(/<th/g, '<xhtml:th').replace(/<\/th>/g, '<\/xhtml:th>').replace(/<td/g, '<xhtml:td').replace(/<\/td>/g, '<\/xhtml:td').replace(/<h1/g, '<xhtml:h1').replace(/<\/h1>/g, '<\/xhtml:h1>').replace(/<p/g, '<xhtml:p').replace(/<\/p>/g, '<\/xhtml:p>').replace(/<span/g, '<xhtml:span').replace(/<\/span>/g, '<\/xhtml:span>') +
            '<\/xhtml:div><\/foreignObject><\/svg>';
        var blobUrl = URL.createObjectURL(new Blob([svg], {type: 'image/svg+xml;charset=utf-8'}));
        var image = new Image();
        image.onload = function () {
            try {
                var canvas = document.createElement('canvas');
                canvas.width = width * 2;
                canvas.height = height * 2;
                var context = canvas.getContext('2d');
                context.scale(2, 2);
                context.fillStyle = '#fff';
                context.fillRect(0, 0, width, height);
                context.drawImage(image, 0, 0, width, height);
                canvas.toBlob(function (png) {
                    URL.revokeObjectURL(blobUrl);
                    host.remove();
                    if (!png) { reject(new Error('PNG তৈরি করা যায়নি')); return; }
                    resolve(new File([png], 'receipt.png', {type: 'image/png'}));
                }, 'image/png');
            } catch (error) {
                URL.revokeObjectURL(blobUrl);
                host.remove();
                reject(error);
            }
        };
        image.onerror = function () {
            URL.revokeObjectURL(blobUrl);
            host.remove();
            reject(new Error('রসিদ PNG করা যায়নি'));
        };
        image.src = blobUrl;
    });
}
// On-page preview with PNG download and print actions.
function supplierReceiptModal(receipt, autoPrint, preparedPng) {
    var old = document.getElementById('ame-receipt-modal');
    if (old) old.remove();
    var modal = document.createElement('div');
    modal.id = 'ame-receipt-modal';
    modal.className = 'no-print';
    modal.style.cssText = 'position:fixed;top:0;right:0;bottom:0;left:0;z-index:2147483647;background:rgba(17,24,39,.75);display:flex;flex-direction:column;align-items:center;padding:10px;box-sizing:border-box';
    var bar = document.createElement('div');
    bar.style.cssText = 'display:flex;gap:8px;margin-bottom:8px;flex-wrap:wrap;justify-content:center';
    var frame = document.createElement('iframe');
    frame.title = 'রসিদ';
    frame.style.cssText = 'flex:1;width:100%;max-width:800px;min-height:0;border:0;background:#fff';
    var cachedPng = preparedPng || null;
    var pngReady = !!preparedPng;

    function printFrame() {
        try {
            frame.contentWindow.focus();
            frame.contentWindow.print();
        } catch (error) {
            console.error(error);
            alert('এই ব্রাউজারে প্রিন্ট করা যাচ্ছে না। Chrome-এ পেজটি খুলুন।');
        }
    }
    function downloadPNG() {
        supplierReceiptPNG(receipt).then(function (file) {
            var url = URL.createObjectURL(file);
            var link = document.createElement('a');
            link.href = url;
            link.download = 'receipt.png';
            document.body.appendChild(link);
            link.click();
            link.remove();
            window.setTimeout(function () { URL.revokeObjectURL(url); }, 1500);
        }).catch(function (error) {
            console.error(error);
            alert('PNG ডাউনলোড করা যায়নি। প্রিন্ট অপশন ব্যবহার করুন।');
        });
    }
    function shareFromModal() {
        if (!navigator.share || !cachedPng || !navigator.canShare || !navigator.canShare({files: [cachedPng]})) {
            alert('ছবি প্রস্তুত হচ্ছে। অনুগ্রহ করে একটু অপেক্ষা করে আবার চাপ দিন।');
            return;
        }
        try {
            // This handler runs directly from the user's modal-button tap.
            navigator.share({files: [cachedPng], title: 'লেনদেনের রসিদ'}).catch(function (error) {
                if (!error || error.name !== 'AbortError') console.error(error);
            });
        } catch (error) {
            console.error(error);
        }
    }

    [
        ['ডাউনলোড (PNG)', downloadPNG],
        ['প্রিন্ট', printFrame],
        ['ছবি শেয়ার করুন', shareFromModal],
        ['বন্ধ করুন', function () { modal.remove(); }]
    ].forEach(function (item) {
        var button = document.createElement('button');
        button.type = 'button';
        button.textContent = item[0];
        button.style.cssText = 'background:#15803d;color:#fff;border:1px solid #fff;border-radius:999px;padding:8px 18px;font-weight:700;cursor:pointer' + (item[0] === 'ছবি শেয়ার করুন' ? ';font-size:16px;padding:12px 24px;box-shadow:0 2px 8px rgba(21,128,61,.35)' : '');
        button.addEventListener('click', item[1]);
        bar.appendChild(button);
    });

    frame.onload = function () {
        if (autoPrint) window.setTimeout(printFrame, 200);
    };
    frame.srcdoc = '<!doctype html><html lang="bn"><head><meta charset="utf-8"><title>রসিদ</title><style>' + receipt.css + '<\/style><\/head><body>' + receipt.html + '<\/body><\/html>';
    modal.appendChild(bar);
    modal.appendChild(frame);
    document.body.appendChild(modal);

    // Prepare the image before a later modal Share tap, preserving that tap's user gesture.
    supplierReceiptPNG(receipt).then(function (file) {
        cachedPng = file;
        pngReady = true;
    }).catch(function (error) {
        console.error(error);
    });
}
function supplierShareFallback(receipt) {
    supplierReceiptModal(receipt, false);
}
// Pre-render on pointer down so the PNG is usually ready by the subsequent click,
// while navigator.share itself is still called synchronously inside the click handler.
if (!window.ameSupplierReceiptPrewarmBound) {
    window.ameSupplierReceiptPrewarmBound = true;
    document.addEventListener('pointerdown', function (event) {
        var target = event.target;
        var button = target && target.closest ? target.closest('.supplier-actions button[data-action="share"]') : null;
        if (!button || window.ameSupplierReceiptPngCache) return;
        try {
            var wrapper = button.closest('.supplier-actions');
            var data = JSON.parse(wrapper.getAttribute('data-receipt') || '{}');
            var receipt = supplierReceipt(data);
            supplierReceiptPNG(receipt).then(function (file) {
                window.ameSupplierReceiptPngCache = file;
            }).catch(function (error) {
                console.error(error);
            });
        } catch (error) {
            console.error(error);
        }
    }, true);
}
if (!window.ameSupplierReceiptBound) {
    window.ameSupplierReceiptBound = true;
    document.addEventListener('click', function (event) {
        var target = event.target;
        var button = target && target.closest ? target.closest('.supplier-actions button[data-action]') : null;
        if (!button) return;
        event.preventDefault();
        event.stopPropagation();

        try {
            var wrapper = button.closest('.supplier-actions');
            if (!wrapper) throw new Error('Receipt action wrapper not found');
            var data = JSON.parse(wrapper.getAttribute('data-receipt') || '{}');
            var receipt = supplierReceipt(data);
            var summaryText = supplierReceiptText(data);
            receipt.summaryText = summaryText;

            if (button.getAttribute('data-action') === 'print') {
                supplierReceiptModal(receipt, true);
                return;
            }

            if (button.getAttribute('data-action') !== 'share') return;

            var cached = window.ameSupplierReceiptPngCache || null;
            if (!navigator.share) {
                // Text is used only when the browser has no Web Share API at all.
                alert(summaryText);
                return;
            }
            if (cached && navigator.canShare && navigator.canShare({files: [cached]})) {
                navigator.share({files: [cached], title: 'লেনদেনের রসিদ'}).catch(function (error) {
                    if (!error || error.name !== 'AbortError') console.error(error);
                });
                return;
            }

            // Do not downgrade to text while the PNG is still rendering.
            (async function () {
                try {
                    var readyFile = await supplierReceiptPNG(receipt);
                    window.ameSupplierReceiptPngCache = readyFile;
                    if (navigator.canShare && navigator.canShare({files: [readyFile]})) {
                        try {
                            await navigator.share({files: [readyFile], title: 'লেনদেনের রসিদ'});
                            return;
                        } catch (shareError) {
                            if (shareError && shareError.name === 'AbortError') return;
                            // The awaited render may consume transient activation; offer a fresh tap.
                            supplierReceiptModal(receipt, false, readyFile);
                            return;
                        }
                    }
                    // File sharing is genuinely unsupported: use readable multiline text.
                    navigator.share({title: 'লেনদেনের রসিদ', text: summaryText}).catch(function (error) {
                        if (!error || error.name !== 'AbortError') console.error(error);
                    });
                } catch (renderError) {
                    console.error(renderError);
                    supplierShareFallback(receipt);
                }
            })();
            return;
        } catch (err) {
            console.error(err);
        }
    }, true);
}

</script>
<?php include '../../partials/footer.php'; ?>
