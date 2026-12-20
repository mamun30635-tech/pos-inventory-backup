<?php
require_once '../../includes/config.php';
require_once '../../includes/hrm_functions.php';
if (is_file('../../includes/staff_duty.php')) {
    require_once '../../includes/staff_duty.php';
}
if (is_file('../../includes/attendance_functions.php')) {
    require_once '../../includes/attendance_functions.php';
}
ensure_hrm_schema($db);

$id = (int)($_GET['id'] ?? 0);
$ym = trim((string)($_GET['month'] ?? date('Y-m')));
if (!preg_match('/^\d{4}-\d{2}$/', $ym)) {
    $ym = date('Y-m');
}
$day = array_key_exists('day', $_GET) ? trim((string)$_GET['day']) : date('Y-m-d');
if ($day !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $day)) {
    $day = date('Y-m-d');
}
if ($day !== '') {
    $ym = substr($day, 0, 7);
}
$data = ame_worker_statement($db, $id, $ym, $day);
if (!$data) {
    die('❌ কর্মী পাওয়া যায়নি। <a href="pay_salary.php">বেতন প্রদান</a>');
}
$emp = $data['employee'];
$ok = (string)($_GET['ok'] ?? '');
$wmode = ame_staff_pay_mode($emp);
$isDay = $day !== '';
$dayLabel = $isDay ? date('d/m/Y', strtotime($day)) : date('F Y', strtotime($ym . '-01'));
$payDate = $isDay ? $day : date('Y-m-d');

$dutyOn = false;
if (function_exists('ame_staff_is_duty_active') && $payDate === date('Y-m-d')) {
    $dutyOn = ame_staff_is_duty_active($db, $id);
}
if (!$dutyOn && function_exists('get_attendance_row')) {
    $att = get_attendance_row($db, $id, $payDate);
    $dutyOn = $att && in_array((string)($att['status'] ?? ''), ['Present', 'Late'], true);
}

$jobs = function_exists('ame_staff_month_jobs') ? ame_staff_month_jobs($db, $id, $ym, $isDay ? $day : '') : ['jobs' => [], 'work_total' => 0, 'share_total' => 0];
$dayPending = 0.0;
foreach (($jobs['jobs'] ?? []) as $jobLine) {
    $st = strtolower(trim((string)($jobLine['status'] ?? 'pending')));
    if (!in_array($st, ['paid', 'reversed', 'cancelled'], true)) {
        $dayPending += (float)($jobLine['share'] ?? 0);
    }
}
if ($wmode === 'daily') {
    $net = $dutyOn ? round((float)($emp['salary'] ?? 0), 2) : 0.0;
} elseif ($wmode === 'monthly') {
    $net = round((float)($emp['salary'] ?? 0), 2);
} else {
    $net = max(0, $dayPending);
}

$paid_by_emp = [];
$paid_stmt = $db->prepare("SELECT * FROM salaries WHERE employee_id = ? AND (month_year = ? OR payment_date = ?) AND (status IS NULL OR status NOT IN ('reversed','cancelled'))");
if ($paid_stmt) {
    $paid_stmt->bind_param('iss', $id, $ym, $payDate);
    $paid_stmt->execute();
    $pr = $paid_stmt->get_result();
    while ($row = $pr->fetch_assoc()) {
        $paid_by_emp[$id][] = $row;
    }
    $paid_stmt->close();
}
$paid = function_exists('ame_staff_paid_salary_row')
    ? ame_staff_paid_salary_row($paid_by_emp, $id, $wmode, $ym, $payDate)
    : null;

$salaries = [];
$salSql = $isDay
    ? "SELECT s.*, a.account_name FROM salaries s LEFT JOIN accounts a ON a.id = s.account_id WHERE s.employee_id = ? AND s.payment_date = ? ORDER BY s.id DESC"
    : "SELECT s.*, a.account_name FROM salaries s LEFT JOIN accounts a ON a.id = s.account_id WHERE s.employee_id = ? AND s.month_year = ? ORDER BY s.id DESC";
$salStmt = $db->prepare($salSql);
if ($salStmt) {
    if ($isDay) {
        $salStmt->bind_param('is', $id, $day);
    } else {
        $salStmt->bind_param('is', $id, $ym);
    }
    $salStmt->execute();
    $sr = $salStmt->get_result();
    while ($row = $sr->fetch_assoc()) {
        $salaries[] = $row;
    }
    $salStmt->close();
}

$accounts = [];
$default_account = 0;
$accs = $db->query("SELECT id, account_name, balance FROM accounts WHERE status='active' ORDER BY id ASC");
if ($accs) {
    while ($a = $accs->fetch_assoc()) {
        $accounts[] = $a;
        $name = strtolower((string)$a['account_name']);
        if ($default_account === 0 || str_contains($name, 'cash') || str_contains($name, 'ক্যাশ') || str_contains($name, 'নগদ')) {
            $default_account = (int)$a['id'];
        }
    }
}

$openSale = (int)($_GET['sale'] ?? 0);
$dutyFrom = $isDay ? $day : ($ym . '-01');
$dutyTo = $isDay ? $day : date('Y-m-t', strtotime($dutyFrom));
if ($dutyTo > date('Y-m-d')) {
    $dutyTo = date('Y-m-d');
}
$dutyBook = (is_file('../../includes/staff_duty.php') && function_exists('ame_staff_duty_daybook'))
    ? ame_staff_duty_daybook($db, $id, $dutyFrom, $dutyTo)
    : [];

$book = [];
foreach ($dutyBook as $dr) {
    $on = (($dr['duty_label'] ?? '') === 'ডিউটি অন');
    $attCredit = ($wmode === 'daily' && $on) ? round((float)($emp['salary'] ?? 0), 2) : 0.0;
    $book[] = [
        'sort' => (string)($dr['date'] ?? '') . ' 00:00:00',
        'date' => (string)($dr['date'] ?? ''),
        'kind' => 'duty',
        'memo' => '',
        'sale_id' => 0,
        'party' => '',
        'desc' => 'হাজিরা · ' . (string)($dr['duty_label'] ?? ''),
        'detail' => trim((string)($dr['salary_label'] ?? '') . ' ' . (string)($dr['notes'] ?? '')),
        'credit' => $attCredit,
        'debit' => 0.0,
        'status' => (string)($dr['duty_label'] ?? ''),
    ];
}
$workLines = $data['lines'] ?: [];
if (!$workLines && !empty($jobs['jobs'])) {
    foreach ($jobs['jobs'] as $job) {
        $workLines[] = [
            'created_at' => $isDay ? $day : (string)($job['at'] ?? ''),
            'invoice_number' => (string)($job['invoice'] ?? ''),
            'sale_id' => (int)($job['sale_id'] ?? 0),
            'party_name' => (string)($job['house'] ?? ''),
            'service_type' => (string)($job['job'] ?? 'সার্ভিস'),
            'service_amount' => (float)($job['amount'] ?? 0),
            'commission_amount' => (float)($job['share'] ?? 0),
            'status' => (string)($job['status'] ?? ''),
        ];
    }
}
foreach ($workLines as $line) {
    $party = trim((string)($line['party_name'] ?? ''));
    if ($party === '') {
        $party = trim((string)($line['customer_name'] ?? ''));
    }
    if ($party === '') {
        $party = trim((string)($line['guest_customer_name'] ?? ''));
    }
    if ($party === '') {
        $party = 'অজানা গ্রাহক';
    }
    $share = (float)($line['commission_amount'] ?? 0);
    $credit = ($wmode === 'percentage') ? $share : 0.0;
    $book[] = [
        'sort' => (string)($line['created_at'] ?? $day),
        'date' => substr((string)($line['created_at'] ?? $day), 0, 10),
        'kind' => 'work',
        'memo' => (string)($line['invoice_number'] ?? ''),
        'sale_id' => (int)($line['sale_id'] ?? 0),
        'party' => $party,
        'desc' => trim((string)($line['service_type'] ?? 'সার্ভিস')),
        'detail' => 'বিল ৳ ' . number_format((float)($line['service_amount'] ?? 0), 2)
            . ' · ভাগ ৳ ' . number_format($share, 2),
        'credit' => $credit,
        'debit' => 0.0,
        'status' => (string)($line['status'] ?? ''),
        'amount' => (float)($line['service_amount'] ?? 0),
        'share' => $share,
        'phone' => (string)($line['customer_phone'] ?? ''),
        'address' => (string)($line['customer_address'] ?? ''),
        'vehicle' => (string)($line['vehicle_no'] ?? ''),
    ];
}
foreach ($data['payouts'] as $p) {
    $book[] = [
        'sort' => (string)($p['payout_date'] ?? '') . ' 12:00:00',
        'date' => substr((string)($p['payout_date'] ?? ''), 0, 10),
        'kind' => 'payout',
        'memo' => '',
        'sale_id' => 0,
        'party' => '',
        'desc' => 'সার্ভিস ভাগ পরিশোধ' . (trim((string)($p['account_name'] ?? '')) !== '' ? ' · ' . $p['account_name'] : ''),
        'detail' => (string)($p['note'] ?? ''),
        'credit' => 0.0,
        'debit' => (float)($p['amount'] ?? 0),
        'status' => 'paid',
    ];
}
foreach ($salaries as $s) {
    $book[] = [
        'sort' => (string)($s['payment_date'] ?? '') . ' 18:00:00',
        'date' => (string)($s['payment_date'] ?? ''),
        'kind' => 'salary',
        'memo' => (string)($s['id'] ?? ''),
        'sale_id' => 0,
        'party' => '',
        'desc' => 'বেতন উত্তোলন' . (trim((string)($s['account_name'] ?? '')) !== '' ? ' · ' . $s['account_name'] : ''),
        'detail' => (string)($s['notes'] ?? $s['month_year'] ?? ''),
        'credit' => 0.0,
        'debit' => (float)($s['amount'] ?? 0),
        'status' => (string)($s['status'] ?? 'paid'),
        'salary_id' => (int)($s['id'] ?? 0),
    ];
}
usort($book, static function ($a, $b): int {
    return strcmp((string)$a['sort'], (string)$b['sort']);
});
$bal = 0.0;
$sumCr = 0.0;
$sumDr = 0.0;
foreach ($book as &$row) {
    $bal = round($bal + (float)$row['credit'] - (float)$row['debit'], 2);
    $row['balance'] = $bal;
    $sumCr += (float)$row['credit'];
    $sumDr += (float)$row['debit'];
}
unset($row);

$saleDetail = null;
if ($openSale > 0) {
    foreach ($book as $row) {
        if ((int)($row['sale_id'] ?? 0) === $openSale) {
            $saleDetail = $saleDetail ?? $row;
            if (!isset($saleDetail['lines'])) {
                $saleDetail['lines'] = [];
            }
            $saleDetail['lines'][] = $row;
        }
    }
}

$spChip = static function (string $d) use ($id): string {
    return 'worker_statement.php?' . http_build_query([
        'id' => $id,
        'month' => substr($d, 0, 7),
        'day' => $d,
    ]);
};
$memoUrl = static function (int $saleId) use ($id, $ym, $day, $isDay): string {
    $q = ['id' => $id, 'month' => $ym, 'sale' => $saleId];
    if ($isDay) {
        $q['day'] = $day;
    }
    return 'worker_statement.php?' . http_build_query($q) . '#memo';
};

include '../../partials/header.php';
?>
<link rel="stylesheet" href="/assets/css/worker-share.css?v=<?php echo htmlspecialchars(AME_ASSET_VERSION, ENT_QUOTES, 'UTF-8'); ?>">
<link rel="stylesheet" href="/assets/css/ame-salary-day.css?v=<?php echo htmlspecialchars(AME_ASSET_VERSION, ENT_QUOTES, 'UTF-8'); ?>">
<style>
.ws-stmt { padding:12px 10px 36px; }
.ws-stmt h1 { margin:0; font-size:22px; color:#0b1e4d; }
.ws-kpis { display:grid; grid-template-columns:repeat(4,minmax(0,1fr)); gap:8px; margin:12px 0; }
.ws-kpis div { background:#fff; border:1px solid #e2e8f0; border-radius:14px; padding:12px; }
.ws-kpis small { color:#64748b; font-size:11px; }
.ws-kpis b { display:block; font-size:18px; color:#0b1e4d; }
.ws-tbl { width:100%; border-collapse:collapse; background:#fff; }
.ws-tbl th, .ws-tbl td { padding:8px; border-bottom:1px solid #e2e8f0; font-size:13px; text-align:left; }
.ws-tbl th { background:#EFE6D4; color:#3D2A12; }
.ws-nav a { background:#EFE6D4; color:#3D2A12; text-decoration:none; padding:8px 12px; border-radius:8px; font-weight:700; font-size:13px; border:1px solid #D4C4A8; margin-right:6px; }
@media (max-width:800px) { .ws-kpis { grid-template-columns:1fr 1fr; } }
</style>
<div class="ws-stmt">
    <div style="display:flex;justify-content:space-between;gap:10px;flex-wrap:wrap;align-items:flex-end;">
        <div>
            <h1><?php echo htmlspecialchars((string)$emp['name'], ENT_QUOTES, 'UTF-8'); ?></h1>
            <p style="margin:4px 0 0;color:#64748b;">
                কাজের স্টেটমেন্ট · <?php echo htmlspecialchars($dayLabel, ENT_QUOTES, 'UTF-8'); ?>
                · <?php echo htmlspecialchars((string)($emp['employee_code'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>
                · <span class="sd-type sd-type-<?php echo htmlspecialchars($wmode, ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars(ame_staff_pay_label($wmode), ENT_QUOTES, 'UTF-8'); ?></span>
            </p>
        </div>
        <div class="ws-nav">
            <a href="pay_salary.php?mode=all&amp;month=<?php echo urlencode($ym); ?>&amp;pay_date=<?php echo urlencode($payDate); ?>">সব কর্মীর বেতন</a>
            <a href="pay_salary.php?id=<?php echo (int)$id; ?>&amp;month=<?php echo urlencode($ym); ?>&amp;pay_date=<?php echo urlencode($payDate); ?>">বেতন প্রদান</a>
            <a href="work_ledger.php?id=<?php echo (int)$id; ?>&amp;month=<?php echo urlencode($ym); ?>&amp;day=<?php echo urlencode($payDate); ?>">কাজের হিসাব</a>
        </div>
    </div>
    <?php if ($ok === 'paid'): ?>
    <div style="margin:12px 0;padding:10px 12px;background:#ecfdf5;color:#166534;border-radius:10px;font-weight:700;">পেমেন্ট হয়েছে।</div>
    <?php endif; ?>
    <form method="get" style="margin:12px 0;display:flex;gap:8px;align-items:end;flex-wrap:wrap;">
        <input type="hidden" name="id" value="<?php echo (int)$id; ?>">
        <div><label style="display:block;font-size:11px;font-weight:700;">মাস</label><input type="month" name="month" value="<?php echo htmlspecialchars($ym, ENT_QUOTES, 'UTF-8'); ?>"></div>
        <div><label style="display:block;font-size:11px;font-weight:700;">দৈনিক তারিখ</label><input type="date" name="day" value="<?php echo htmlspecialchars($isDay ? $day : '', ENT_QUOTES, 'UTF-8'); ?>"></div>
        <button type="submit" style="background:#EFE6D4;border:1px solid #D4C4A8;border-radius:8px;padding:10px 14px;font-weight:800;">দেখুন</button>
        <a class="ws-nav" href="worker_statement.php?id=<?php echo (int)$id; ?>&amp;month=<?php echo urlencode($ym); ?>&amp;day=">পুরো মাস</a>
    </form>
    <div class="sd-cal" aria-label="মাসের তারিখ">
        <?php
        $calDays = (int) date('t', strtotime($ym . '-01'));
        for ($d = 1; $d <= $calDays; $d++) {
            $ds = sprintf('%s-%02d', $ym, $d);
            $on = $isDay && $ds === $day ? ' on' : '';
            echo '<a class="' . $on . '" href="' . htmlspecialchars($spChip($ds), ENT_QUOTES, 'UTF-8') . '">' . $d . '</a>';
        }
        ?>
    </div>
    <p class="sd-date-line">নির্বাচিত · <b><?php echo htmlspecialchars($dayLabel, ENT_QUOTES, 'UTF-8'); ?></b>
        · হাজিরা: <b><?php echo $dutyOn ? 'উপস্থিত' : 'নেই'; ?></b></p>
    <div class="ws-kpis">
        <div><small>কাজের বিল</small><b>৳ <?php echo number_format((float)($jobs['work_total'] ?? $data['service_total']), 2); ?></b></div>
        <div><small><?php echo $wmode === 'percentage' ? 'পার্সেন্ট পাওনা' : 'নির্ধারিত বেতন'; ?></small><b>৳ <?php echo number_format($net, 2); ?></b></div>
        <div><small>এই তারিখে দেওয়া বেতন</small><b>৳ <?php echo number_format($paid ? (float)$paid['amount'] : 0, 2); ?></b></div>
        <div><small>বাকি</small><b>৳ <?php echo number_format($paid ? 0 : $net, 2); ?></b></div>
    </div>
    <?php if ($isDay): ?>
    <div class="ws-paybox">
        <h2><?php echo $paid ? 'এই তারিখের বেতন দেওয়া হয়েছে' : 'এই তারিখের বেতন দিন'; ?></h2>
        <?php if ($paid): ?>
            <p>৳ <?php echo number_format((float)$paid['amount'], 2); ?> · <a href="salary_receipt.php?id=<?php echo (int)$paid['id']; ?>">রিসিট</a></p>
        <?php else: ?>
            <p>ধরন: <?php echo htmlspecialchars(ame_staff_pay_label($wmode), ENT_QUOTES, 'UTF-8'); ?>
                <?php if ($wmode === 'percentage'): ?>
                    · ভাগ <?php echo rtrim(rtrim(number_format((float)($emp['service_share_percent'] ?? 50), 2), '0'), '.'); ?>%
                <?php else: ?>
                    · হার ৳ <?php echo number_format((float)($emp['salary'] ?? 0), 2); ?>
                <?php endif; ?>
                · হাতে পাবে <b>৳ <?php echo number_format($net, 2); ?></b>
            </p>
            <form action="process_salary.php" method="post" onsubmit="return confirm('৳ <?php echo number_format($net, 2); ?> বেতন সাবমিট করবেন?');">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8'); ?>">
                <input type="hidden" name="classic_month" value="<?php echo $wmode === 'monthly' ? '1' : '0'; ?>">
                <input type="hidden" name="pay_scope" value="<?php echo $wmode === 'monthly' ? 'all' : 'today'; ?>">
                <input type="hidden" name="mode" value="<?php echo htmlspecialchars($wmode, ENT_QUOTES, 'UTF-8'); ?>">
                <input type="hidden" name="employee_id" value="<?php echo (int)$id; ?>">
                <input type="hidden" name="month_year" value="<?php echo htmlspecialchars($ym, ENT_QUOTES, 'UTF-8'); ?>">
                <input type="hidden" name="pay_date" value="<?php echo htmlspecialchars($payDate, ENT_QUOTES, 'UTF-8'); ?>">
                <input type="hidden" name="payment_method" value="cash">
                <?php if ($wmode === 'daily'): ?>
                <input type="hidden" name="days" value="<?php echo $dutyOn ? '1' : '0'; ?>">
                <?php endif; ?>
                <label>অ্যাকাউন্ট
                    <select name="account_id" required>
                        <?php if (!$accounts): ?><option value="">আগে অ্যাকাউন্ট খুলুন</option><?php endif; ?>
                        <?php foreach ($accounts as $a): ?>
                        <option value="<?php echo (int)$a['id']; ?>" <?php echo ((int)$a['id'] === $default_account) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars((string)$a['account_name'], ENT_QUOTES, 'UTF-8'); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <button type="submit" <?php echo $accounts ? '' : 'disabled'; ?>>বেতন সাবমিট</button>
            </form>
        <?php endif; ?>
    </div>
    <?php endif; ?>
    <?php if ($saleDetail): ?>
    <div class="ws-detail" id="memo">
        <h3>মেমো বিস্তারিত</h3>
        <dl>
            <dt>মেমো</dt>
            <dd><?php echo htmlspecialchars((string)($saleDetail['memo'] ?: ('#' . $openSale)), ENT_QUOTES, 'UTF-8'); ?></dd>
            <dt>গ্রাহক / গাড়ি</dt>
            <dd><?php echo htmlspecialchars((string)$saleDetail['party'], ENT_QUOTES, 'UTF-8'); ?></dd>
            <?php if (!empty($saleDetail['phone'])): ?>
            <dt>মোবাইল</dt>
            <dd><?php echo htmlspecialchars((string)$saleDetail['phone'], ENT_QUOTES, 'UTF-8'); ?></dd>
            <?php endif; ?>
            <?php if (!empty($saleDetail['address'])): ?>
            <dt>ঠিকানা</dt>
            <dd><?php echo htmlspecialchars((string)$saleDetail['address'], ENT_QUOTES, 'UTF-8'); ?></dd>
            <?php endif; ?>
            <?php if (!empty($saleDetail['vehicle'])): ?>
            <dt>গাড়ি নং</dt>
            <dd><?php echo htmlspecialchars((string)$saleDetail['vehicle'], ENT_QUOTES, 'UTF-8'); ?></dd>
            <?php endif; ?>
            <dt>কাজ</dt>
            <dd><?php echo htmlspecialchars((string)$saleDetail['desc'], ENT_QUOTES, 'UTF-8'); ?></dd>
            <dt>বিল</dt>
            <dd>৳ <?php echo number_format((float)($saleDetail['amount'] ?? 0), 2); ?></dd>
            <dt>কর্মী ভাগ</dt>
            <dd>৳ <?php echo number_format((float)($saleDetail['share'] ?? $saleDetail['credit'] ?? 0), 2); ?></dd>
            <dt>স্ট্যাটাস</dt>
            <dd><?php echo htmlspecialchars((string)($saleDetail['status'] ?: '—'), ENT_QUOTES, 'UTF-8'); ?></dd>
        </dl>
        <?php if ($openSale > 0): ?>
        <p style="margin:12px 0 0;"><a class="ws-memo" href="/modules/sales/invoice.php?id=<?php echo $openSale; ?>">পূর্ণ মেমো খুলুন</a></p>
        <?php endif; ?>
    </div>
    <?php endif; ?>

    <div class="ws-bank">
        <div class="ws-bank-head">
            <div>
                <small>ACCOUNT STATEMENT</small>
                <b><?php echo htmlspecialchars((string)$emp['name'], ENT_QUOTES, 'UTF-8'); ?></b>
                <small><?php echo htmlspecialchars((string)($emp['employee_code'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>
                    · <?php echo htmlspecialchars(ame_staff_pay_label($wmode), ENT_QUOTES, 'UTF-8'); ?>
                    · <?php echo htmlspecialchars($dayLabel, ENT_QUOTES, 'UTF-8'); ?></small>
            </div>
            <div class="bal">
                <small>ব্যালেন্স</small>
                <b>৳ <?php echo number_format($bal, 2); ?></b>
            </div>
        </div>
        <div style="overflow-x:auto;">
        <table>
            <thead>
                <tr>
                    <th>তারিখ</th>
                    <th>বিবরণ</th>
                    <th>মেমো</th>
                    <th class="num">ক্রেডিট (+)</th>
                    <th class="num">ডেবিট (−)</th>
                    <th class="num">ব্যালেন্স</th>
                </tr>
            </thead>
            <tbody>
            <?php if (!$book): ?>
                <tr><td colspan="6" style="text-align:center;color:#64748b;padding:24px;">এই সময়ে কাজ, হাজিরা বা বেতনের এন্ট্রি নেই।</td></tr>
            <?php endif; ?>
            <?php foreach ($book as $row): ?>
                <?php
                $sid = (int)($row['sale_id'] ?? 0);
                $on = $sid > 0 && $sid === $openSale;
                $dateBn = $row['date'] !== '' ? date('d/m/Y', strtotime((string)$row['date'])) : '—';
                ?>
                <tr class="<?php echo $on ? 'ws-on' : ''; ?>" <?php echo $on ? 'id="memo-row"' : ''; ?>>
                    <td><?php echo htmlspecialchars($dateBn, ENT_QUOTES, 'UTF-8'); ?></td>
                    <td>
                        <?php if ($row['party'] !== ''): ?>
                            <span class="ws-party"><?php echo htmlspecialchars((string)$row['party'], ENT_QUOTES, 'UTF-8'); ?></span>
                        <?php endif; ?>
                        <span class="ws-sub"><?php echo htmlspecialchars((string)$row['desc'], ENT_QUOTES, 'UTF-8'); ?><?php
                            echo $row['detail'] !== '' ? ' · ' . htmlspecialchars((string)$row['detail'], ENT_QUOTES, 'UTF-8') : '';
                        ?></span>
                    </td>
                    <td>
                        <?php if ($sid > 0 && $row['memo'] !== ''): ?>
                            <a class="ws-memo" href="<?php echo htmlspecialchars($memoUrl($sid), ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars((string)$row['memo'], ENT_QUOTES, 'UTF-8'); ?></a>
                        <?php elseif (!empty($row['salary_id'])): ?>
                            <a class="ws-memo" href="salary_receipt.php?id=<?php echo (int)$row['salary_id']; ?>">বেতন #<?php echo (int)$row['salary_id']; ?></a>
                        <?php else: ?>
                            —
                        <?php endif; ?>
                    </td>
                    <td class="cr"><?php echo (float)$row['credit'] > 0.009 ? number_format((float)$row['credit'], 2) : ''; ?></td>
                    <td class="dr"><?php echo (float)$row['debit'] > 0.009 ? number_format((float)$row['debit'], 2) : ''; ?></td>
                    <td class="num">৳ <?php echo number_format((float)$row['balance'], 2); ?></td>
                </tr>
            <?php endforeach; ?>
            <?php if ($book): ?>
                <tr class="foot">
                    <td></td>
                    <td colspan="2">সময়ের মোট</td>
                    <td class="cr"><?php echo number_format($sumCr, 2); ?></td>
                    <td class="dr"><?php echo number_format($sumDr, 2); ?></td>
                    <td class="num">৳ <?php echo number_format($bal, 2); ?></td>
                </tr>
            <?php endif; ?>
            </tbody>
        </table>
        </div>
    </div>
</div>
<?php include '../../partials/footer.php'; ?>
