<?php
require_once '../../includes/config.php';
require_once '../../includes/hrm_functions.php';
require_once '../../includes/account_functions.php';
// এখন থেকে এই পেজ admin_only() দিয়ে নয়, config.php-এর ame_enforce_page_permission() → m-hrm গ্রানুলার পারমিশন দিয়ে সুরক্ষিত (মালিকের অনুরোধে — "কর্মী" পারমিশন থাকা অন্যান্য ইউজারও এই পুরো মডিউল ব্যবহার করতে পারবেন)।
ensure_hrm_schema($db);
$ame_can_advance = ame_hrm_can_advance($db);

$today = date('Y-m-d');
$work_date = trim((string)($_GET['d'] ?? ''));
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $work_date)) {
    $work_date = $today;
}
$q = trim((string)($_GET['q'] ?? ''));
$flash_ok = (string)($_GET['ok'] ?? '');
$flash_err = (string)($_GET['err'] ?? '');
$flash_name = (string)($_GET['name'] ?? '');
$flash_amt = (string)($_GET['amt'] ?? '');
$flash_prev = (string)($_GET['prev'] ?? '');
$flash_now = (string)($_GET['now'] ?? '');

$acc_saved = (int)($_SESSION['ame_advance_account_id'] ?? 0);
/** Sales/POS-এর মতোই — ক্যাশ, ব্যাংক, বিকাশসহ সব খোলা ব্যবসায়িক অ্যাকাউন্ট */
$accounts_open = ame_active_accounts($db);
$open_ids = [];
foreach ($accounts_open as $a) {
    $open_ids[(int)($a['id'] ?? 0)] = true;
}
$accounts = $accounts_open;
$closed_extra = [];
$acc_res = @$db->query(
    "SELECT id, account_name, balance, account_type, status
     FROM accounts
     ORDER BY account_name ASC, id ASC"
);
if ($acc_res) {
    while ($a = $acc_res->fetch_assoc()) {
        $aid = (int)($a['id'] ?? 0);
        if ($aid < 1 || isset($open_ids[$aid])) {
            continue;
        }
        $a['_closed'] = true;
        $closed_extra[] = $a;
    }
}
if ($closed_extra) {
    $accounts = array_merge($accounts, $closed_extra);
}
$selectable_ids = array_map(static fn(array $a): int => (int)$a['id'], $accounts_open);
if ($acc_saved <= 0 || !in_array($acc_saved, $selectable_ids, true)) {
    $acc_saved = 0;
    foreach ($accounts_open as $a) {
        if (!empty($a['is_default'])) {
            $acc_saved = (int)$a['id'];
            break;
        }
    }
    if ($acc_saved <= 0) {
        foreach ($accounts_open as $a) {
            $nm = strtolower((string)($a['account_name'] ?? ''));
            if (str_contains($nm, 'cash') || str_contains($nm, 'ক্যাশ') || str_contains($nm, 'নগদ')) {
                $acc_saved = (int)$a['id'];
                break;
            }
        }
    }
    if ($acc_saved <= 0 && $accounts_open) {
        $acc_saved = (int)$accounts_open[0]['id'];
    }
}

$sql = "SELECT e.id, e.name, e.phone, e.employee_code, e.designation, e.photo,
               COALESCE(e.advance_balance, 0) AS advance_balance,
               COALESCE((
                   SELECT SUM(ea.amount)
                   FROM employee_advances ea
                   WHERE ea.employee_id = e.id AND ea.kind = 'give' AND ea.advance_date = ?
                     AND (ea.status IS NULL OR ea.status = '' OR ea.status = 'posted')
               ), 0) AS today_give
        FROM employees e
        WHERE e.status = 'active'";
$types = 's';
$params = [$work_date];
if ($q !== '') {
    $sql .= " AND (e.name LIKE ? OR e.phone LIKE ? OR e.employee_code LIKE ?)";
    $like = '%' . $q . '%';
    $types .= 'sss';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}
$sql .= " ORDER BY e.name ASC";
$stmt = $db->prepare($sql);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$workers = $stmt->get_result();

$total_old = 0.0;
$today_total = 0.0;
$rows = [];
while ($w = $workers->fetch_assoc()) {
    $total_old += (float)$w['advance_balance'];
    $rows[] = $w;
}
$stmt->close();

$day_lines_by_emp = [];
$day_stmt = $db->prepare(
    "SELECT ea.id, ea.employee_id, ea.kind, ea.amount, ea.note, ea.created_at,
            ea.previous_balance, ea.current_balance, ea.account_id,
            COALESCE(ac.account_name, '') AS account_name
     FROM employee_advances ea
     LEFT JOIN accounts ac ON ac.id = ea.account_id
     WHERE ea.advance_date = ?
       AND (ea.status IS NULL OR ea.status = '' OR ea.status = 'posted')
     ORDER BY ea.id ASC"
);
if ($day_stmt) {
    $day_stmt->bind_param('s', $work_date);
    $day_stmt->execute();
    $day_res = $day_stmt->get_result();
    while ($ln = $day_res->fetch_assoc()) {
        $eid = (int)$ln['employee_id'];
        $day_lines_by_emp[$eid][] = $ln;
    }
    $day_stmt->close();
}

$kpi_stmt = $db->prepare(
    "SELECT COALESCE(SUM(amount), 0) AS t
     FROM employee_advances
     WHERE kind = 'give' AND advance_date = ?
       AND (status IS NULL OR status = '' OR status = 'posted')"
);
if ($kpi_stmt) {
    $kpi_stmt->bind_param('s', $work_date);
    $kpi_stmt->execute();
    $kpi_row = $kpi_stmt->get_result()->fetch_assoc();
    $today_total = round((float)($kpi_row['t'] ?? $today_total), 2);
    $kpi_stmt->close();
}

$adv_kind_label = static function (string $kind): string {
    return match ($kind) {
        'give' => 'অগ্রিম দেওয়া',
        'collect' => 'ফেরত নেওয়া',
        'adjust' => 'সাবেক ঠিক',
        'salary_cut' => 'বেতন কর্তন',
        default => $kind,
    };
};

include '../../partials/header.php';
?>
<style>
    .adv-wrap { padding: 15px; max-width: 720px; margin: 0 auto; }
    .adv-hero { background: #EFE6D4; color: #3D2A12; border: 1px solid #D4C4A8; border-radius: 16px; padding: 18px; margin-bottom: 12px; }
    .adv-hero h3 { margin: 0 0 6px; font-size: 20px; }
    .adv-hero p { margin: 0; color: #5C4630; font-size: 13px; line-height: 1.45; }
    .adv-kpis { display: grid; grid-template-columns: 1fr 1fr; gap: 8px; margin-top: 14px; }
    .adv-kpi { background: rgba(255,255,255,.12); border-radius: 12px; padding: 10px; }
    .adv-kpi small { display: block; font-size: 11px; opacity: .85; }
    .adv-kpi b { font-size: 26px; }
    .adv-flash { padding: 12px; border-radius: 12px; margin-bottom: 12px; font-weight: 700; font-size: 13px; }
    .adv-flash.ok { background: #e7f7ef; color: #0e8f52; }
    .adv-flash.err { background: #fdecea; color: #b71c1c; }
    .adv-bar { background: #fff; border-radius: 14px; padding: 12px; margin-bottom: 12px; box-shadow: 0 2px 8px rgba(0,0,0,.06); }
    .adv-bar label { display: block; font-size: 12px; font-weight: 800; margin-bottom: 6px; }
    .adv-bar select, .adv-bar input[type=search] {
        width: 100%; box-sizing: border-box; padding: 11px 12px; border: 1.5px solid #dbe4f0; border-radius: 10px;
    }
    .adv-card {
        background: #fff; border-radius: 14px; padding: 12px; margin-bottom: 10px;
        box-shadow: 0 2px 8px rgba(0,0,0,.05);
    }
    .adv-head { display: flex; gap: 10px; align-items: center; margin-bottom: 10px; }
    .adv-head img { width: 42px; height: 42px; border-radius: 50%; object-fit: cover; background: #eee; }
    .adv-head b { display: block; font-size: 15px; }
    .adv-head small { color: #64748b; }
    .adv-old { margin-left: auto; text-align: right; }
    .adv-old small { display: block; font-size: 10px; color: #64748b; font-weight: 800; }
    .adv-old strong, .adv-old button.adv-old-amt {
        color: #9a3412; font-size: 22px; background: #ffedd5; border-radius: 8px; padding: 2px 8px;
        border: 2px dashed transparent; font-weight: 900; line-height: 1.2;
    }
    .adv-old button.adv-old-amt { cursor: pointer; font-family: inherit; }
    .adv-old button.adv-old-amt:hover, .adv-old button.adv-old-amt:focus {
        border-color: #ea580c; outline: none;
    }
    .adv-old input.adv-old-input {
        width: 110px; box-sizing: border-box; text-align: right;
        font-size: 20px; font-weight: 900; color: #9a3412;
        border: 3px solid #ea580c; border-radius: 8px; padding: 4px 8px;
        background: #fff;
    }
    .adv-old-hint { font-size: 9px; color: #ea580c; font-weight: 800; display: block; margin-top: 2px; }
    .adv-old-actions { display: flex; gap: 4px; justify-content: flex-end; margin-top: 6px; }
    .adv-old-actions button {
        min-height: 36px; padding: 6px 10px; border-radius: 8px; font-weight: 900; font-size: 13px; cursor: pointer; border: 0;
    }
    .adv-old-save { background: #0a8f3c; color: #fff; }
    .adv-old-cancel { background: #e2e8f0; color: #334155; }
    .adv-stmt { margin-top: 10px; border-top: 1px dashed #e2e8f0; padding-top: 8px; }
    .adv-stmt summary {
        cursor: pointer; font-weight: 900; font-size: 14px; color: #0b1e4d; list-style: none;
        display: flex; align-items: center; justify-content: space-between;
    }
    .adv-stmt summary::-webkit-details-marker { display: none; }
    .adv-stmt-table { width: 100%; border-collapse: collapse; margin-top: 8px; font-size: 12px; }
    .adv-stmt-table th, .adv-stmt-table td { padding: 6px 4px; border-bottom: 1px solid #f1f5f9; text-align: left; vertical-align: top; }
    .adv-stmt-table th { font-size: 10px; text-transform: uppercase; color: #64748b; }
    .adv-stmt-table .num { text-align: right; white-space: nowrap; font-weight: 800; }
    .adv-stmt-table .give { color: #0a8f3c; }
    .adv-stmt-table .back { color: #c2410c; }
    .adv-stmt-table .adj { color: #7c3aed; }
    .adv-stmt-empty { font-size: 12px; color: #94a3b8; margin: 6px 0 0; }
    .adv-acc-off { color: #94a3b8; font-size: 11px; }
    .adv-chips { display: flex; gap: 6px; margin-bottom: 8px; }
    .adv-date input[type=date] {
        width: 100%; box-sizing: border-box; min-height: 56px; padding: 8px 12px;
        border: 3px solid #0b1e4d; border-radius: 12px; background: #fff7d6;
        color: #111; font-size: 22px; font-weight: 900;
    }
    .adv-chips button {
        flex: 1; min-height: 52px; padding: 8px; border: 0; border-radius: 12px;
        color: #fff; font-size: 20px; font-weight: 900; cursor: pointer;
    }
    .adv-chips button:nth-child(1) { background: #0b57d0; }
    .adv-chips button:nth-child(2) { background: #0b7a32; }
    .adv-chips button:nth-child(3) { background: #e65100; }
    .adv-amt { width: 100%; box-sizing: border-box; min-height: 52px; padding: 11px 12px; border: 3px solid #0b1e4d; border-radius: 12px; margin-bottom: 8px; font-size: 22px; font-weight: 900; color: #111; background: #fff; }
    .adv-actions { display: grid; grid-template-columns: 1.3fr 1fr auto; gap: 6px; }
    .adv-actions button, .adv-actions a {
        min-height: 52px; padding: 12px 8px; border: 0; border-radius: 12px; font-weight: 900; font-size: 17px;
        text-align: center; text-decoration: none; cursor: pointer; color: #fff;
    }
    .adv-give { background: #0a8f3c; color: #fff; }
    .adv-back { background: #d32f2f; color: #fff; }
    .adv-back:disabled { background: #9ca3af; color: #fff; cursor: not-allowed; }
    .adv-book { background: #4c1d95; color: #fff; line-height: 1.6; }
    .adv-date label { font-size: 16px; color: #0b1e4d; }
    .adv-today { font-size: 16px; color: #0b57d0; font-weight: 900; margin: 0 0 8px; }
    .adv-empty { text-align: center; color: #888; padding: 28px 12px; background: #fff; border-radius: 14px; }
    @media (max-width: 480px) {
        .adv-actions { grid-template-columns: 1fr 1fr; }
        .adv-book { grid-column: 1 / -1; }
    }
</style>

<div class="adv-wrap">
    <div class="adv-hero">
        <h3>সকালের অগ্রিম</h3>
        <p>কর্মী এসে ৳২০০ নিল — সেই টাকা তার নামে সাবেক (ওল্ড) হয়ে থাকবে। বিকালে বেতন দিলে এই অগ্রিম দেখাবে ও কর্তন হবে।</p>
        <div class="adv-kpis">
            <div class="adv-kpi"><small>সব কর্মীর সাবেক</small><b>৳ <?php echo number_format($total_old, 2); ?></b></div>
            <div class="adv-kpi"><small><?php echo $work_date === $today ? 'আজকে দেওয়া' : 'এই তারিখে দেওয়া'; ?></small><b>৳ <?php echo number_format($today_total, 2); ?></b></div>
        </div>
    </div>

    <?php if ($flash_ok === 'give' || $flash_ok === 'collect' || $flash_ok === 'set'): ?>
        <div class="adv-flash ok">
            <?php
            if ($flash_ok === 'give') {
                echo 'অগ্রিম দেওয়া হয়েছে';
            } elseif ($flash_ok === 'collect') {
                echo 'অগ্রিম ফেরত নেওয়া হয়েছে';
            } else {
                echo 'সাবেক ঠিক করা হয়েছে';
            }
            ?>
            <?php if ($flash_ok !== 'set'): ?>
                — <?php echo htmlspecialchars($flash_name, ENT_QUOTES, 'UTF-8'); ?>
                ৳<?php echo htmlspecialchars($flash_amt, ENT_QUOTES, 'UTF-8'); ?>।
            <?php else: ?>
                — <?php echo htmlspecialchars($flash_name, ENT_QUOTES, 'UTF-8'); ?>।
            <?php endif; ?>
            সাবেক <?php echo htmlspecialchars($flash_prev, ENT_QUOTES, 'UTF-8'); ?> → এখন <?php echo htmlspecialchars($flash_now, ENT_QUOTES, 'UTF-8'); ?>।
        </div>
    <?php elseif ($flash_err !== ''): ?>
        <div class="adv-flash err"><?php echo htmlspecialchars($flash_err, ENT_QUOTES, 'UTF-8'); ?></div>
    <?php endif; ?>

    <div class="adv-bar">
        <label for="advAccount">টাকা কোন অ্যাকাউন্ট থেকে যাবে / ফেরত যাবে</label>
        <select id="advAccount" class="ame-account-select" data-ame-account-select="1" data-ame-direction="pay" autocomplete="off">
            <?php if (!$accounts): ?>
                <option value="">অ্যাকাউন্ট নেই — আগে অ্যাকাউন্ট মডিউলে যোগ করুন</option>
            <?php endif; ?>
            <?php foreach ($accounts as $a):
                $aid = (int)($a['id'] ?? 0);
                if ($aid < 1) {
                    continue;
                }
                $closed = !empty($a['_closed']);
                $type = strtolower(trim((string)($a['account_type'] ?? '')));
                $label = ame_account_option_label($a);
                if ($closed) {
                    $label .= ' — বন্ধ (নির্বাচন করা যাবে না)';
                }
                ?>
                <option value="<?php echo $aid; ?>"
                        data-type="<?php echo htmlspecialchars($type, ENT_QUOTES, 'UTF-8'); ?>"
                        data-bal="<?php echo htmlspecialchars((string)ame_account_spendable_amount($a), ENT_QUOTES, 'UTF-8'); ?>"
                    <?php echo $acc_saved === $aid ? ' selected' : ''; ?>
                    <?php echo $closed ? ' disabled' : ''; ?>>
                    <?php echo htmlspecialchars($label, ENT_QUOTES, 'UTF-8'); ?>
                </option>
            <?php endforeach; ?>
        </select>
        <?php if (count($accounts_open) < 2 && count($accounts) >= 1): ?>
            <p class="adv-acc-off" style="margin:8px 0 0;font-size:12px;color:#64748b;">
                মোট <?php echo count($accounts_open); ?>টি সক্রিয় অ্যাকাউন্ট দেখা যাচ্ছে। ব্যাংক/বিকাশ যোগ করতে অ্যাকাউন্ট মডিউল ব্যবহার করুন।
            </p>
        <?php endif; ?>
    </div>

    <form method="GET" class="adv-bar adv-date" id="advDateForm" style="margin-top:0;">
        <label for="advDate">অগ্রিমের তারিখ</label>
        <input type="date" id="advDate" name="d" value="<?php echo htmlspecialchars($work_date, ENT_QUOTES, 'UTF-8'); ?>" required>
        <?php if ($q !== ''): ?>
            <input type="hidden" name="q" value="<?php echo htmlspecialchars($q, ENT_QUOTES, 'UTF-8'); ?>">
        <?php endif; ?>
    </form>

    <form method="GET" class="adv-bar" style="margin-top:0;">
        <input type="hidden" name="d" value="<?php echo htmlspecialchars($work_date, ENT_QUOTES, 'UTF-8'); ?>">
        <input type="search" name="q" value="<?php echo htmlspecialchars($q, ENT_QUOTES, 'UTF-8'); ?>" placeholder="নাম, ফোন বা ID খুঁজুন">
    </form>

    <?php if (!$rows): ?>
        <div class="adv-empty">সক্রিয় কর্মী নেই। আগে কর্মী তালিকায় যোগ করুন।</div>
    <?php endif; ?>

    <?php foreach ($rows as $w):
        $photo = !empty($w['photo']) ? '/uploads/employees/' . rawurlencode($w['photo']) : '/assets/img/user-placeholder.png';
        $wid = (int)$w['id'];
        $old = (float)$w['advance_balance'];
        ?>
        <div class="adv-card">
            <div class="adv-head">
                <img src="<?php echo htmlspecialchars($photo, ENT_QUOTES, 'UTF-8'); ?>" alt="" onerror="this.style.display='none'">
                <div>
                    <b><?php echo htmlspecialchars($w['name'], ENT_QUOTES, 'UTF-8'); ?></b>
                    <small><?php echo htmlspecialchars(($w['designation'] ?: '') . ' · ' . ($w['employee_code'] ?: ''), ENT_QUOTES, 'UTF-8'); ?></small>
                </div>
                <div class="adv-old" data-adv-old-wrap>
                    <small>সাবেক</small>
                    <?php if (!empty($ame_can_advance)): ?>
                        <button type="button" class="adv-old-amt" data-adv-old-btn
                                data-emp="<?php echo $wid; ?>"
                                data-balance="<?php echo htmlspecialchars(number_format($old, 2, '.', ''), ENT_QUOTES, 'UTF-8'); ?>"
                                title="ক্লিক করে সাবেক পরিবর্তন করুন">
                            ৳ <?php echo number_format($old, 2); ?>
                        </button>
                        <span class="adv-old-hint">ট্যাপ করে ঠিক করুন</span>
                        <form action="process_advance_balance.php" method="POST" class="adv-old-form" data-adv-old-form style="display:none;">
                            <?php echo csrf_field(); ?>
                            <input type="hidden" name="employee_id" value="<?php echo $wid; ?>">
                            <input type="hidden" name="advance_date" value="<?php echo htmlspecialchars($work_date, ENT_QUOTES, 'UTF-8'); ?>">
                            <input class="adv-old-input" type="number" name="new_balance" min="0" step="0.01"
                                   value="<?php echo htmlspecialchars(number_format($old, 2, '.', ''), ENT_QUOTES, 'UTF-8'); ?>"
                                   inputmode="decimal" aria-label="নতুন সাবেক">
                            <div class="adv-old-actions">
                                <button type="submit" class="adv-old-save">সাবমিট</button>
                                <button type="button" class="adv-old-cancel" data-adv-old-cancel>বাতিল</button>
                            </div>
                        </form>
                    <?php else: ?>
                        <strong>৳ <?php echo number_format($old, 2); ?></strong>
                    <?php endif; ?>
                </div>
            </div>
            <?php if ((float)$w['today_give'] > 0): ?>
                <p class="adv-today"><?php echo $work_date === $today ? 'আজকে নিয়েছে' : 'এই তারিখে নিয়েছে'; ?> ৳ <?php echo number_format((float)$w['today_give'], 2); ?></p>
            <?php endif; ?>
            <?php if (empty($ame_can_advance)): ?>
                <p class="adv-today">অগ্রিম দেওয়া শুধু অ্যাডমিনের। নিয়মিত বেতন বেতন পাতা থেকে দিন।</p>
            <?php else: ?>
            <form action="process_advance.php" method="POST" data-ame-once="1" data-adv-pay="1">
                <?php echo csrf_field(); ?>
                <input type="hidden" name="employee_id" value="<?php echo $wid; ?>">
                <input type="hidden" name="account_id" class="adv-acc-copy" value="<?php echo $acc_saved > 0 ? (int)$acc_saved : ''; ?>">
                <input type="hidden" name="advance_date" class="adv-date-copy" value="<?php echo htmlspecialchars($work_date, ENT_QUOTES, 'UTF-8'); ?>">
                <input type="hidden" name="idempotency_token" value="<?php echo htmlspecialchars(bin2hex(random_bytes(16)), ENT_QUOTES, 'UTF-8'); ?>">
                <div class="adv-chips">
                    <button type="button" onclick="this.form.amount.value='100'">৳১০০</button>
                    <button type="button" onclick="this.form.amount.value='200'">৳২০০</button>
                    <button type="button" onclick="this.form.amount.value='500'">৳৫০০</button>
                </div>
                <input class="adv-amt" type="number" name="amount" min="0.01" step="0.01" value="200" required>
                <div class="adv-actions">
                    <button class="adv-give" type="submit" name="kind" value="give">অগ্রিম দিন</button>
                    <button class="adv-back" type="submit" name="kind" value="collect" <?php echo $old <= 0 ? 'disabled' : ''; ?>>ফেরত নিন</button>
                    <a class="adv-book" href="advance_ledger.php?id=<?php echo $wid; ?>">খাতা</a>
                </div>
            </form>
            <?php endif; ?>
            <?php
            $stmt_lines = $day_lines_by_emp[$wid] ?? [];
            $stmt_count = count($stmt_lines);
            ?>
            <details class="adv-stmt"<?php echo $stmt_count > 0 ? ' open' : ''; ?>>
                <summary>
                    <span><?php echo $work_date === $today ? 'আজকের' : 'এই তারিখের'; ?> স্টেটমেন্ট</span>
                    <span><?php echo $stmt_count; ?>টি লেনদেন</span>
                </summary>
                <?php if (!$stmt_lines): ?>
                    <p class="adv-stmt-empty">এই তারিখে কোনো অগ্রিম/ফেরত লেনদেন নেই।</p>
                <?php else: ?>
                    <table class="adv-stmt-table">
                        <thead>
                        <tr>
                            <th>সময়</th>
                            <th>কাজ</th>
                            <th class="num">টাকা</th>
                            <th>অ্যাকাউন্ট</th>
                            <th class="num">সাবেক → এখন</th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($stmt_lines as $ln):
                            $k = (string)$ln['kind'];
                            $cls = $k === 'give' ? 'give' : ($k === 'collect' ? 'back' : 'adj');
                            $sign = $k === 'give' ? '+' : ($k === 'collect' ? '−' : '↔');
                            $t = $ln['created_at'] ?? '';
                            $hm = $t !== '' ? date('h:i A', strtotime($t)) : '—';
                            $acc_nm = trim((string)$ln['account_name']);
                            if ($k === 'adjust') {
                                $acc_nm = '—';
                            }
                            ?>
                            <tr>
                                <td><?php echo htmlspecialchars($hm, ENT_QUOTES, 'UTF-8'); ?></td>
                                <td><?php echo htmlspecialchars($adv_kind_label($k), ENT_QUOTES, 'UTF-8'); ?></td>
                                <td class="num <?php echo $cls; ?>"><?php echo $sign; ?> ৳ <?php echo number_format((float)$ln['amount'], 2); ?></td>
                                <td><?php echo htmlspecialchars($acc_nm !== '' ? $acc_nm : '—', ENT_QUOTES, 'UTF-8'); ?></td>
                                <td class="num"><?php echo number_format((float)$ln['previous_balance'], 2); ?> → <?php echo number_format((float)$ln['current_balance'], 2); ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </details>
        </div>
    <?php endforeach; ?>
</div>
<script>
(function () {
    var sel = document.getElementById('advAccount');
    var dateBox = document.getElementById('advDate');
    function sync() {
        var v = sel ? sel.value : '';
        document.querySelectorAll('.adv-acc-copy').forEach(function (el) { el.value = v; });
        var day = dateBox ? dateBox.value : '';
        document.querySelectorAll('.adv-date-copy').forEach(function (el) { el.value = day; });
    }
    if (sel) sel.addEventListener('change', sync);
    if (dateBox) {
        dateBox.addEventListener('change', function () {
            sync();
            var form = document.getElementById('advDateForm');
            if (form) form.submit();
        });
    }
    sync();
})();
(function () {
    document.querySelectorAll('[data-adv-old-btn]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var wrap = btn.closest('[data-adv-old-wrap]');
            if (!wrap) return;
            var form = wrap.querySelector('[data-adv-old-form]');
            var input = form && form.querySelector('.adv-old-input');
            if (!form || !input) return;
            btn.style.display = 'none';
            var hint = wrap.querySelector('.adv-old-hint');
            if (hint) hint.style.display = 'none';
            form.style.display = 'block';
            input.focus();
            input.select();
        });
    });
    function closeOldEditor(form) {
        if (!form) return;
        form.style.display = 'none';
        var wrap = form.closest('[data-adv-old-wrap]');
        var btn = wrap && wrap.querySelector('[data-adv-old-btn]');
        if (btn) btn.style.display = '';
        var hint = wrap && wrap.querySelector('.adv-old-hint');
        if (hint) hint.style.display = '';
    }
    document.querySelectorAll('[data-adv-old-cancel]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            closeOldEditor(btn.closest('[data-adv-old-form]'));
        });
    });
    document.querySelectorAll('[data-adv-old-form]').forEach(function (form) {
        form.addEventListener('submit', function (e) {
            var input = form.querySelector('.adv-old-input');
            if (!input) return;
            var v = parseFloat(input.value);
            if (isNaN(v) || v < 0) {
                e.preventDefault();
                input.focus();
                return;
            }
            input.value = v.toFixed(2);
        });
        var input = form.querySelector('.adv-old-input');
        if (input) {
            input.addEventListener('keydown', function (e) {
                if (e.key === 'Escape') {
                    e.preventDefault();
                    closeOldEditor(form);
                }
            });
        }
    });
})();
(function () {
    var sel = document.getElementById('advAccount');
    document.querySelectorAll('form[data-adv-pay]').forEach(function (form) {
        form.addEventListener('submit', function (e) {
            var acc = form.querySelector('.adv-acc-copy');
            var accVal = acc ? String(acc.value || '').trim() : '';
            if (!accVal) {
                e.preventDefault();
                alert('উপরে «টাকা কোন অ্যাকাউন্ট থেকে যাবে» থেকে অ্যাকাউন্ট বাছাই করুন।');
                if (sel) sel.focus();
                return;
            }
            var amtEl = form.querySelector('[name="amount"]');
            var amt = amtEl ? parseFloat(amtEl.value) : 0;
            if (isNaN(amt) || amt <= 0) {
                e.preventDefault();
                alert('সঠিক টাকার পরিমাণ লিখুন (০.০১ এর বেশি)।');
                if (amtEl) amtEl.focus();
                return;
            }
            if (amtEl) amtEl.value = amt.toFixed(2);
            var kind = e.submitter && e.submitter.value ? e.submitter.value : 'give';
            if (kind === 'collect') {
                var ok = confirm('ফেরত নেওয়া হচ্ছে ৳' + amt.toFixed(2) + ' — নিশ্চিত?');
                if (!ok) e.preventDefault();
            }
        });
    });
})();
</script>
<?php include '../../partials/footer.php'; ?>
