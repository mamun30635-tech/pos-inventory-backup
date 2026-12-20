<?php
require_once '../../includes/config.php';
require_once '../../includes/hrm_functions.php';
ensure_hrm_schema($db);
$id = (int)($_GET['id'] ?? 0);
$stmt = $db->prepare('SELECT s.*, e.name, e.employee_code, e.designation FROM salaries s JOIN employees e ON e.id = s.employee_id WHERE s.id = ?');
$stmt->bind_param('i', $id);
$stmt->execute();
$row = $stmt->get_result()->fetch_assoc();
$stmt->close();
if (!$row) {
    die('রিসিট পাওয়া যায়নি।');
}
$shop = function_exists('shop_name') ? shop_name() : 'Shop Management';
$gross = round((float)$row['base_amount'] + (float)$row['bonus_amount'] + (float)$row['snacks_amount'] + (float)$row['commission_amount'], 2);
?>
<!doctype html>
<html lang="bn">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>বেতন রসিদ</title>
<style>
body { font-family: sans-serif; margin: 0; background: #f8fafc; }
.rc { max-width: 720px; margin: 16px auto; background: #fff; border: 1px solid #e2e8f0; border-radius: 16px; padding: 20px; }
h1 { margin: 0; color: #0b1e4d; }
table { width: 100%; border-collapse: collapse; margin-top: 12px; }
td { padding: 8px 0; border-bottom: 1px solid #e2e8f0; }
.btns { display: flex; gap: 8px; margin-top: 16px; }
button, a { border: 1px solid #D4C4A8; background: #EFE6D4; color: #3D2A12; padding: 10px 14px; border-radius: 10px; text-decoration: none; }
@media print { .btns { display: none; } body { background: #fff; } .rc { border: 0; } }
</style>
</head>
<body>
<div class="rc">
    <h1><?php echo htmlspecialchars($shop, ENT_QUOTES, 'UTF-8'); ?></h1>
    <p>বেতন রসিদ · #<?php echo (int)$row['id']; ?></p>
    <table>
        <tr><td>কর্মী</td><td><?php echo htmlspecialchars($row['name'] . ' (' . ($row['employee_code'] ?? '') . ')', ENT_QUOTES, 'UTF-8'); ?></td></tr>
        <tr><td>পদবি</td><td><?php echo htmlspecialchars((string)($row['designation'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></td></tr>
        <tr><td>মাস</td><td><?php echo htmlspecialchars((string)$row['month_year'], ENT_QUOTES, 'UTF-8'); ?></td></tr>
        <tr><td>গ্রস</td><td><?php echo number_format($gross, 2); ?></td></tr>
        <tr><td>কর্তন</td><td><?php echo number_format((float)$row['deduction_amount'], 2); ?></td></tr>
        <tr><td>অগ্রিম কর্তন</td><td><?php echo number_format((float)($row['advance_cut'] ?? 0), 2); ?></td></tr>
        <tr><td>নগদ প্রদান</td><td><b><?php echo number_format((float)$row['amount'], 2); ?></b></td></tr>
        <tr><td>মাধ্যম</td><td><?php echo htmlspecialchars((string)($row['payment_method'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></td></tr>
        <tr><td>রেফারেন্স</td><td><?php echo htmlspecialchars((string)($row['reference_no'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></td></tr>
        <tr><td>তারিখ</td><td><?php echo htmlspecialchars((string)$row['payment_date'], ENT_QUOTES, 'UTF-8'); ?></td></tr>
        <tr><td>অবস্থা</td><td><?php echo htmlspecialchars((string)($row['status'] ?? 'paid'), ENT_QUOTES, 'UTF-8'); ?></td></tr>
    </table>
    <?php echo function_exists('ame_operator_stamp_html') ? ame_operator_stamp_html($db, (int)($row['created_by'] ?? 0)) : ''; ?>
    <p style="margin-top:28px;">স্বাক্ষর ________________</p>
    <div class="btns">
        <button type="button" onclick="window.print()">প্রিন্ট</button>
        <a href="pay_salary.php?id=<?php echo (int)$row['employee_id']; ?>">ফিরে যান</a>
    </div>
</div>
</body>
</html>
