<?php
require_once '../../includes/config.php';
require_once '../../includes/hrm_functions.php';
ensure_hrm_schema($db);

$id = (int) ($_GET['id'] ?? 0);
$stmt = $db->prepare("SELECT * FROM employees WHERE id = ? AND removed_at IS NULL LIMIT 1");
$stmt->bind_param('i', $id);
$stmt->execute();
$emp = $stmt->get_result()->fetch_assoc();
$stmt->close();
if (!$emp) {
    $_SESSION['user_flash'] = 'কর্মী পাওয়া যায়নি।';
    $_SESSION['user_flash_ok'] = false;
    header('Location: employee_list.php');
    exit;
}

$held = round((float) ($emp['shop_deposit_balance'] ?? 0), 2);
$flash_ok = (string) ($_GET['ok'] ?? '');
$flash_err = (string) ($_GET['err'] ?? '');
$flash_amt = (string) ($_GET['amt'] ?? '');
$flash_now = (string) ($_GET['now'] ?? '');

$accounts = [];
$acc_res = $db->query("SELECT id, account_name, balance FROM accounts WHERE status='active' ORDER BY account_name ASC");
if ($acc_res) {
    while ($a = $acc_res->fetch_assoc()) {
        $accounts[] = $a;
    }
}
$prefer = 0;
foreach ($accounts as $a) {
    $name = mb_strtolower((string) $a['account_name'], 'UTF-8');
    if (str_contains($name, 'নগদ') || str_contains($name, 'ক্যাশ') || str_contains($name, 'cash')) {
        $prefer = (int) $a['id'];
        break;
    }
}
$saved = (int) ($_SESSION['ame_shop_deposit_account_id'] ?? 0);
if ($saved <= 0) {
    $saved = $prefer;
}

$hist = $db->prepare(
    "SELECT d.amount, d.kind, d.deposit_date, d.note, d.current_balance, a.account_name
     FROM employee_shop_deposits d
     LEFT JOIN accounts a ON a.id = d.account_id
     WHERE d.employee_id = ?
     ORDER BY d.id DESC
     LIMIT 12"
);
$hist->bind_param('i', $id);
$hist->execute();
$rows = $hist->get_result();
$token = bin2hex(random_bytes(16));

include '../../partials/header.php';
?>
<div style="padding:15px; max-width:640px; margin:0 auto;">
    <p style="margin:0 0 10px;"><a href="employee_list.php" style="color:#0b1e4d; font-weight:700; text-decoration:none;">← কর্মী তালিকা</a></p>
    <h3 style="margin:0 0 6px; color:#0b1e4d;">দোকানে টাকা জমা</h3>
    <p style="margin:0 0 12px; color:#334155;">
        <b><?php echo htmlspecialchars((string) $emp['name'], ENT_QUOTES, 'UTF-8'); ?></b>
        <?php if (!empty($emp['employee_code'])): ?>
            · <?php echo htmlspecialchars((string) $emp['employee_code'], ENT_QUOTES, 'UTF-8'); ?>
        <?php endif; ?>
    </p>

    <?php if ($flash_ok === 'deposit' || $flash_ok === 'withdraw'): ?>
        <div style="padding:12px; border-radius:12px; margin-bottom:12px; background:#e7f7ef; color:#0e8f52; font-weight:700;">
            <?php echo $flash_ok === 'deposit' ? 'জমা হয়েছে' : 'জমা থেকে ফেরত হয়েছে'; ?>
            ৳<?php echo htmlspecialchars($flash_amt, ENT_QUOTES, 'UTF-8'); ?>।
            এখন জমা ৳<?php echo htmlspecialchars($flash_now, ENT_QUOTES, 'UTF-8'); ?>।
        </div>
    <?php elseif ($flash_err !== ''): ?>
        <div style="padding:12px; border-radius:12px; margin-bottom:12px; background:#fdecea; color:#b71c1c; font-weight:700;">
            <?php echo htmlspecialchars($flash_err, ENT_QUOTES, 'UTF-8'); ?>
        </div>
    <?php endif; ?>

    <div style="background:#EFE6D4; color:#3D2A12; border:1px solid #D4C4A8; border-radius:14px; padding:16px; margin-bottom:12px;">
        <small style="opacity:.85;">এই কর্মীর দোকানে রাখা টাকা</small>
        <div style="font-size:28px; font-weight:800;">৳ <?php echo number_format($held, 2); ?></div>
    </div>

    <form method="post" action="process_shop_deposit.php" style="background:#fff; border-radius:14px; padding:14px; box-shadow:0 2px 8px rgba(0,0,0,.06);">
        <?php echo csrf_field(); ?>
        <input type="hidden" name="employee_id" value="<?php echo (int) $emp['id']; ?>">
        <input type="hidden" name="idempotency_token" value="<?php echo htmlspecialchars($token, ENT_QUOTES, 'UTF-8'); ?>">
        <label style="display:block; font-weight:800; font-size:13px; margin-bottom:6px;">কোন অ্যাকাউন্টে জমা হবে</label>
        <select name="account_id" style="width:100%; box-sizing:border-box; padding:11px; border:1.5px solid #dbe4f0; border-radius:10px; margin-bottom:10px;">
            <?php if (!$accounts): ?>
                <option value="">অ্যাকাউন্ট নেই</option>
            <?php endif; ?>
            <?php foreach ($accounts as $a): ?>
                <option value="<?php echo (int) $a['id']; ?>" <?php echo $saved === (int) $a['id'] ? 'selected' : ''; ?>>
                    <?php echo htmlspecialchars((string) $a['account_name'], ENT_QUOTES, 'UTF-8'); ?>
                </option>
            <?php endforeach; ?>
        </select>
        <label style="display:block; font-weight:800; font-size:13px; margin-bottom:6px;">টাকার পরিমাণ</label>
        <input type="number" name="amount" min="0.01" step="0.01" required inputmode="decimal" placeholder="0.00" style="width:100%; box-sizing:border-box; padding:11px; border:1.5px solid #dbe4f0; border-radius:10px; margin-bottom:10px; font-size:18px; font-weight:800;">
        <label style="display:block; font-weight:800; font-size:13px; margin-bottom:6px;">নোট (ঐচ্ছিক)</label>
        <input type="text" name="note" maxlength="255" placeholder="যেমন: আজকের বিক্রির টাকা" style="width:100%; box-sizing:border-box; padding:11px; border:1.5px solid #dbe4f0; border-radius:10px; margin-bottom:12px;">
        <div style="display:flex; gap:8px; flex-wrap:wrap;">
            <button type="submit" name="kind" value="deposit" style="flex:1; min-width:140px; padding:12px; border:1px solid #D4C4A8; border-radius:10px; background:#EFE6D4; color:#3D2A12; font-weight:800; cursor:pointer;">জমা রাখুন</button>
            <?php if ($held > 0.009): ?>
            <button type="submit" name="kind" value="withdraw" style="flex:1; min-width:140px; padding:12px; border:0; border-radius:10px; background:#e8f5e9; color:#1b5e20; font-weight:800; cursor:pointer;">জমা থেকে ফেরত</button>
            <?php endif; ?>
        </div>
    </form>

    <h4 style="margin:16px 0 8px;">সাম্প্রতিক জমা</h4>
    <div style="background:#fff; border-radius:14px; overflow:auto;">
        <table style="width:100%; border-collapse:collapse; font-size:13px;">
            <thead>
                <tr style="background:#f8fafc; text-align:left;">
                    <th style="padding:8px;">তারিখ</th>
                    <th style="padding:8px;">ধরন</th>
                    <th style="padding:8px; text-align:right;">টাকা</th>
                    <th style="padding:8px; text-align:right;">জমা</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!$rows || $rows->num_rows === 0): ?>
                    <tr><td colspan="4" style="padding:14px; color:#64748b;">এখনো কোনো জমা নেই।</td></tr>
                <?php endif; ?>
                <?php if ($rows): while ($r = $rows->fetch_assoc()): ?>
                    <tr style="border-top:1px solid #eef2f7;">
                        <td style="padding:8px;"><?php echo htmlspecialchars((string) $r['deposit_date'], ENT_QUOTES, 'UTF-8'); ?></td>
                        <td style="padding:8px;">
                            <?php echo ($r['kind'] ?? '') === 'withdraw' ? 'ফেরত' : 'জমা'; ?>
                            <?php if (!empty($r['account_name'])): ?>
                                <br><small style="color:#64748b;"><?php echo htmlspecialchars((string) $r['account_name'], ENT_QUOTES, 'UTF-8'); ?></small>
                            <?php endif; ?>
                        </td>
                        <td style="padding:8px; text-align:right; font-weight:800;"><?php echo number_format((float) $r['amount'], 2); ?></td>
                        <td style="padding:8px; text-align:right;"><?php echo number_format((float) $r['current_balance'], 2); ?></td>
                    </tr>
                <?php endwhile; endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php include '../../partials/footer.php'; ?>
