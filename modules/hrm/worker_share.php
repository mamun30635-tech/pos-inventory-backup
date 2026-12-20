<?php
require_once '../../includes/config.php';
require_once '../../includes/hrm_functions.php';
require_once '../../includes/account_functions.php';
ensure_hrm_schema($db);

$month = trim((string)($_GET['month'] ?? date('Y-m')));
if (!preg_match('/^\d{4}-\d{2}$/', $month)) {
    $month = date('Y-m');
}
$q = trim((string)($_GET['q'] ?? ''));
$flash_err = (string)($_GET['err'] ?? '');
$err_map = [
    'worker' => 'কর্মী পাওয়া যায়নি।',
    'account' => 'অ্যাকাউন্ট বেছে নিন।',
    'due' => 'বাকি সার্ভিস ভাগ নেই।',
    'csrf' => 'নিরাপত্তা যাচাই ব্যর্থ। আবার চেষ্টা করুন।',
    'balance' => 'অ্যাকাউন্টে টাকা কম।',
    'save' => 'পেমেন্ট সেভ হয়নি।',
];

$accounts = [];
$accs = $db->query("SELECT id, account_name, balance FROM accounts WHERE status='active' ORDER BY id ASC");
if ($accs) {
    while ($a = $accs->fetch_assoc()) {
        $accounts[] = $a;
    }
}
$default_account = 0;
foreach ($accounts as $a) {
    $name = strtolower((string)$a['account_name']);
    if ($default_account === 0 || str_contains($name, 'cash') || str_contains($name, 'ক্যাশ') || str_contains($name, 'নগদ')) {
        $default_account = (int)$a['id'];
        if (str_contains($name, 'cash') || str_contains($name, 'ক্যাশ') || str_contains($name, 'নগদ')) {
            break;
        }
    }
}

$sql = "SELECT id, name, phone, employee_code, service_share_percent, salary_type, payment_type
        FROM employees
        WHERE removed_at IS NULL AND status = 'active'";
$types = '';
$params = [];
if ($q !== '') {
    $sql .= " AND (name LIKE ? OR phone LIKE ? OR employee_code LIKE ?)";
    $like = '%' . $q . '%';
    $types = 'sss';
    $params = [$like, $like, $like];
}
$sql .= ' ORDER BY name ASC LIMIT 400';
$stmt = $db->prepare($sql);
if ($types !== '') {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$res = $stmt->get_result();

include '../../partials/header.php';
?>
<link rel="stylesheet" href="/assets/css/worker-share.css?v=<?php echo htmlspecialchars(AME_ASSET_VERSION, ENT_QUOTES, 'UTF-8'); ?>">
<style>
.ws-wrap { padding:12px 10px 36px; }
.ws-head { display:flex; justify-content:space-between; gap:12px; flex-wrap:wrap; align-items:flex-end; margin-bottom:12px; }
.ws-head h1 { margin:0; font-size:22px; color:#0b1e4d; }
.ws-head p { margin:4px 0 0; color:#64748b; font-size:13px; }
.ws-nav a { background:#EFE6D4; color:#3D2A12; text-decoration:none; padding:8px 12px; border-radius:8px; font-weight:700; font-size:13px; border:1px solid #D4C4A8; margin-left:6px; }
.ws-bar { display:grid; grid-template-columns:1fr .6fr auto; gap:8px; background:#fff; border:1px solid #e2e8f0; border-radius:14px; padding:12px; margin-bottom:12px; }
.ws-bar label { display:block; font-size:11px; font-weight:700; color:#475569; margin-bottom:4px; }
.ws-bar input { width:100%; box-sizing:border-box; border:1px solid #dbe4f0; border-radius:10px; padding:10px; }
.ws-go { border:1px solid #D4C4A8; border-radius:10px; padding:12px 16px; font-weight:800; background:#EFE6D4; color:#3D2A12; cursor:pointer; align-self:end; }
.ws-tbl { width:100%; border-collapse:collapse; background:#fff; border-radius:14px; overflow:hidden; }
.ws-tbl th, .ws-tbl td { text-align:left; padding:10px 8px; border-bottom:1px solid #e2e8f0; font-size:13px; vertical-align:middle; }
.ws-tbl th { background:#EFE6D4; color:#3D2A12; }
.ws-pay { display:flex; gap:6px; flex-wrap:wrap; align-items:center; }
.ws-pay select { padding:6px; border-radius:8px; border:1px solid #cbd5e1; }
.ws-pay button { background:#15803d; color:#fff; border:0; border-radius:8px; padding:8px 10px; font-weight:800; cursor:pointer; }
@media (max-width:800px) { .ws-bar { grid-template-columns:1fr; } }
</style>
<div class="ws-wrap">
    <div class="ws-head">
        <div>
            <h1>সার্ভিস ভাগ</h1>
            <p>মেরামত কমিশনের বাকি টাকা মাস ধরে হিসাব ও পরিশোধ। দৈনিক বেতন আলাদা বেতন পাতায়।</p>
        </div>
        <div class="ws-nav">
            <a href="index.php">ড্যাশবোর্ড</a>
            <a href="pay_salary.php">বেতন প্রদান</a>
            <a href="work_ledger.php">কাজের হিসাব</a>
        </div>
    </div>
    <?php if (isset($err_map[$flash_err])): ?>
    <div class="ws-flash err" style="background:#fef2f2;color:#991b1b;padding:10px 12px;border-radius:10px;margin-bottom:10px;font-weight:700;">
        <?php echo htmlspecialchars($err_map[$flash_err], ENT_QUOTES, 'UTF-8'); ?>
    </div>
    <?php endif; ?>
    <form class="ws-bar" method="get">
        <div><label>খোঁজ</label><input type="search" name="q" value="<?php echo htmlspecialchars($q, ENT_QUOTES, 'UTF-8'); ?>"></div>
        <div><label>মাস</label><input type="month" name="month" value="<?php echo htmlspecialchars($month, ENT_QUOTES, 'UTF-8'); ?>"></div>
        <button class="ws-go" type="submit">দেখুন</button>
    </form>
    <div style="overflow-x:auto;">
    <table class="ws-tbl">
        <thead>
            <tr>
                <th>কর্মী</th>
                <th>ভাগ</th>
                <th>বাকি</th>
                <th>একশন</th>
            </tr>
        </thead>
        <tbody>
        <?php
        $n = 0;
        while ($e = $res->fetch_assoc()):
            $due = function_exists('get_pending_commission') ? (float)get_pending_commission($db, (int)$e['id']) : 0;
            $n++;
        ?>
            <tr>
                <td>
                    <b><?php echo htmlspecialchars((string)$e['name'], ENT_QUOTES, 'UTF-8'); ?></b><br>
                    <small><?php echo htmlspecialchars((string)($e['employee_code'] ?? ''), ENT_QUOTES, 'UTF-8'); ?> · <?php echo htmlspecialchars((string)($e['phone'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></small>
                </td>
                <td><?php echo rtrim(rtrim(number_format((float)($e['service_share_percent'] ?? 50), 2), '0'), '.'); ?>%</td>
                <td><b>৳ <?php echo number_format($due, 2); ?></b></td>
                <td>
                    <div class="ws-pay">
                        <a href="edit_worker_share.php?id=<?php echo (int)$e['id']; ?>&amp;month=<?php echo urlencode($month); ?>">এডিট</a>
                        <a href="worker_statement.php?id=<?php echo (int)$e['id']; ?>&amp;month=<?php echo urlencode($month); ?>">হিসাব</a>
                        <?php if ($due > 0.009 && $accounts): ?>
                        <form action="process_worker_share.php" method="post" onsubmit="return confirm('৳ <?php echo number_format($due, 2); ?> সার্ভিস ভাগ দেবেন?');" style="display:flex;gap:6px;align-items:center;margin:0;">
                            <?php echo csrf_field(); ?>
                            <input type="hidden" name="employee_id" value="<?php echo (int)$e['id']; ?>">
                            <input type="hidden" name="month" value="<?php echo htmlspecialchars($month, ENT_QUOTES, 'UTF-8'); ?>">
                            <input type="hidden" name="payout_date" value="<?php echo date('Y-m-d'); ?>">
                            <select name="account_id" required>
                                <?php foreach ($accounts as $a): ?>
                                <option value="<?php echo (int)$a['id']; ?>" <?php echo ((int)$a['id'] === $default_account) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars((string)$a['account_name'], ENT_QUOTES, 'UTF-8'); ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                            <button type="submit">ভাগ দিন</button>
                        </form>
                        <?php endif; ?>
                    </div>
                </td>
            </tr>
        <?php endwhile; $stmt->close(); ?>
        <?php if ($n === 0): ?>
            <tr><td colspan="4" style="text-align:center;color:#64748b;padding:24px;">কোনো কর্মী নেই।</td></tr>
        <?php endif; ?>
        </tbody>
    </table>
    </div>
</div>
<?php include '../../partials/footer.php'; ?>
