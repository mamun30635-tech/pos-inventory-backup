<?php
require_once '../../includes/config.php';
require_once '../../includes/hrm_functions.php';
// এখন থেকে এই পেজ admin_only() দিয়ে নয়, config.php-এর ame_enforce_page_permission() → m-hrm গ্রানুলার পারমিশন দিয়ে সুরক্ষিত (মালিকের অনুরোধে — "কর্মী" পারমিশন থাকা অন্যান্য ইউজারও এই পুরো মডিউল ব্যবহার করতে পারবেন)।
ensure_hrm_schema($db);

$id = (int)($_GET['id'] ?? 0);
$stmt = $db->prepare("SELECT id, name, employee_code, designation, COALESCE(advance_balance, 0) AS advance_balance FROM employees WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$e = $stmt->get_result()->fetch_assoc();
$stmt->close();
if (!$e) {
    die('❌ কর্মী পাওয়া যায়নি। <a href="advance.php">ফিরে যান</a>');
}

// তারিখ-রেঞ্জ ফিল্টার — শুধু কোন এন্ট্রিগুলো দেখানো হবে তা বাছাই করে; প্রতিটা এন্ট্রির
// previous_balance/current_balance আগে থেকেই DB-তে সংরক্ষিত (লেনদেনের সময় হিসাব হয়েছে),
// তাই ফিল্টার করলেও এই সংখ্যাগুলো কখনো পুনরায় হিসাব বা পরিবর্তন হয় না।
$today = date('Y-m-d');
$from = trim((string) ($_GET['from'] ?? date('Y-m-01')));
$to = trim((string) ($_GET['to'] ?? $today));
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $from)) {
    $from = date('Y-m-01');
}
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $to)) {
    $to = $today;
}
if ($from > $to) {
    [$from, $to] = [$to, $from];
}

$lines = [];
$q = $db->prepare(
    "SELECT advance_date, kind, amount, previous_balance, current_balance, note, created_at
     FROM employee_advances WHERE employee_id = ? AND advance_date BETWEEN ? AND ? ORDER BY id DESC LIMIT 200"
);
$q->bind_param("iss", $id, $from, $to);
$q->execute();
$res = $q->get_result();
while ($r = $res->fetch_assoc()) {
    $lines[] = $r;
}
$q->close();

$kind_label = [
    'give' => 'অগ্রিম নিয়েছে',
    'collect' => 'ফেরত দিয়েছে',
    'salary_cut' => 'বেতন থেকে কর্তন',
    'adjust' => 'সাবেক সরাসরি ঠিক',
];

$shop = function_exists('shop_name') ? shop_name() : 'Shop Management';
$shop_addr = function_exists('shop_address') ? shop_address() : '';
$shop_ph = function_exists('shop_phone') ? shop_phone() : '';
$ame_slip = [
    'target' => '#ame-slip',
    'file' => 'advance-ledger-' . $id . '-' . $from . '-to-' . $to,
    'title' => $shop . ' · ' . ame_l('অগ্রিমের খাতা', 'Advance ledger'),
    'text' => implode("\n", array_filter([
        $shop,
        ame_l('অগ্রিমের খাতা', 'Advance ledger'),
        $e['name'] . ' · ' . ($e['employee_code'] ?: ''),
        $from . ' — ' . $to,
    ])),
    'shop' => $shop,
];

include '../../partials/header.php';
?>
<style>
    .lg-wrap { padding: 15px; max-width: 720px; margin: 0 auto; }
    .lg-card { background: #fff; border-radius: 14px; padding: 16px; box-shadow: 0 2px 10px rgba(0,0,0,.06); }
    .lg-bal { background: #fff7ed; border-radius: 12px; padding: 14px; text-align: center; margin: 12px 0; }
    .lg-bal small { display: block; color: #9a3412; font-weight: 800; }
    .lg-bal b { font-size: 26px; color: #c2410c; }
    table.lg-table { width: 100%; border-collapse: collapse; font-size: 13px; }
    table.lg-table th { text-align: left; padding: 8px 4px; border-bottom: 2px solid #e2e8f0; }
    table.lg-table td { padding: 10px 4px; border-bottom: 1px solid #f1f5f9; }
    .num { text-align: right; }
    .give { color: #b45309; font-weight: 800; }
    .back { color: #15803d; font-weight: 800; }
    .lg-nav { display: flex; gap: 8px; margin-top: 14px; }
    .lg-nav a { flex: 1; text-align: center; padding: 12px; border-radius: 10px; text-decoration: none; font-weight: 800; font-size: 13px; }
</style>
<div class="lg-wrap">
    <form method="get" class="no-print" style="display:flex;flex-wrap:wrap;gap:10px;align-items:flex-end;margin-bottom:12px;">
        <input type="hidden" name="id" value="<?php echo (int) $id; ?>">
        <label style="display:flex;flex-direction:column;font-size:12px;color:#64748b;font-weight:700;">
            <?php echo ame_pair('শুরু', 'From'); ?>
            <input type="date" name="from" value="<?php echo htmlspecialchars($from, ENT_QUOTES, 'UTF-8'); ?>" style="padding:8px;border:1.5px solid #ddd;border-radius:8px;">
        </label>
        <label style="display:flex;flex-direction:column;font-size:12px;color:#64748b;font-weight:700;">
            <?php echo ame_pair('শেষ', 'To'); ?>
            <input type="date" name="to" value="<?php echo htmlspecialchars($to, ENT_QUOTES, 'UTF-8'); ?>" style="padding:8px;border:1.5px solid #ddd;border-radius:8px;">
        </label>
        <button type="submit" style="padding:9px 16px;background:#EFE6D4;color:#3D2A12;border:1px solid #D4C4A8;border-radius:8px;font-weight:800;"><?php echo ame_pair('ফিল্টার', 'Filter'); ?></button>
    </form>
    <?php include __DIR__ . '/../../partials/customer_slip_share.php'; ?>
    <div class="lg-card" id="ame-slip">
        <div class="wdr-shop-head" style="text-align:center;margin-bottom:8px;">
            <p style="margin:0;font-size:18px;font-weight:800;color:#0B1E4D;"><?php echo htmlspecialchars($shop, ENT_QUOTES, 'UTF-8'); ?></p>
            <?php if ($shop_addr !== ''): ?><p style="margin:2px 0 0;font-size:12px;color:#555;"><?php echo htmlspecialchars($shop_addr, ENT_QUOTES, 'UTF-8'); ?></p><?php endif; ?>
            <?php if ($shop_ph !== ''): ?><p style="margin:2px 0 0;font-size:12px;color:#555;"><?php echo ame_pair('ফোন', 'Phone'); ?>: <?php echo htmlspecialchars($shop_ph, ENT_QUOTES, 'UTF-8'); ?></p><?php endif; ?>
        </div>
        <h3 style="margin:0 0 4px;">অগ্রিমের খাতা</h3>
        <p style="margin:0;color:#64748b;"><?php echo htmlspecialchars($e['name'] . ' · ' . ($e['employee_code'] ?: ''), ENT_QUOTES, 'UTF-8'); ?></p>
        <p style="margin:2px 0 0;color:#64748b;font-size:12px;"><?php echo htmlspecialchars($from . ' — ' . $to, ENT_QUOTES, 'UTF-8'); ?></p>
        <div class="lg-bal">
            <small>এখন সাবেক (ওল্ড)</small>
            <b>৳ <?php echo number_format((float)$e['advance_balance'], 2); ?></b>
        </div>
        <?php if (!$lines): ?>
            <p style="text-align:center;color:#888;">এই সময়ে কোনো অগ্রিম নেই।</p>
        <?php else: ?>
            <table class="lg-table">
                <thead><tr><th>তারিখ</th><th>কাজ</th><th class="num">টাকা</th><th class="num">সাবেক → এখন</th></tr></thead>
                <tbody>
                <?php foreach ($lines as $ln):
                    $give = ($ln['kind'] === 'give');
                    $adjust = ($ln['kind'] === 'adjust');
                    ?>
                    <tr>
                        <td><?php echo htmlspecialchars(date('d M', strtotime($ln['advance_date'])), ENT_QUOTES, 'UTF-8'); ?><br>
                            <small><?php echo htmlspecialchars((string)$ln['note'], ENT_QUOTES, 'UTF-8'); ?></small></td>
                        <td><?php echo htmlspecialchars($kind_label[$ln['kind']] ?? $ln['kind'], ENT_QUOTES, 'UTF-8'); ?></td>
                        <td class="num <?php echo $adjust ? '' : ($give ? 'give' : 'back'); ?>">
                            <?php
                            if ($adjust) {
                                echo '৳ ' . number_format((float)$ln['amount'], 2);
                            } else {
                                echo ($give ? '+' : '−') . ' ৳ ' . number_format((float)$ln['amount'], 2);
                            }
                            ?>
                        </td>
                        <td class="num"><?php echo number_format((float)$ln['previous_balance'], 2); ?> → <?php echo number_format((float)$ln['current_balance'], 2); ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
    <div class="lg-nav no-print">
        <a href="advance.php" style="background:#eef3fb;color:#0b1e4d;">সকালের অগ্রিম</a>
        <a href="pay_salary.php?id=<?php echo (int)$id; ?>" style="background:#EFE6D4;color:#3D2A12;border:1px solid #D4C4A8;">বিকালে বেতন</a>
    </div>
</div>
<?php include '../../partials/footer.php'; ?>
