<?php
require_once '../../includes/config.php';
require_once '../../includes/hrm_functions.php';
require_once '../../includes/attendance_functions.php';
// এখন থেকে এই পেজ admin_only() দিয়ে নয়, config.php-এর ame_enforce_page_permission() → m-hrm গ্রানুলার পারমিশন দিয়ে সুরক্ষিত (মালিকের অনুরোধে — "কর্মী" পারমিশন থাকা অন্যান্য ইউজারও এই পুরো মডিউল ব্যবহার করতে পারবেন)।
ensure_hrm_schema($db);
ensure_attendance_schema($db);
include '../../partials/header.php';

$emp_id = (int)($_GET['emp'] ?? 0);
$month = (string)($_GET['month'] ?? date('Y-m'));
if (!preg_match('/^\d{4}-\d{2}$/', $month)) {
    $month = date('Y-m');
}

$employees = $db->query("SELECT id, name, employee_code FROM employees WHERE removed_at IS NULL ORDER BY name ASC");

$records = [];
$present_count = 0;
$absent_count = 0;
$leave_count = 0;
$late_count = 0;

if ($emp_id > 0) {
    $start = $month . '-01';
    $end = date('Y-m-t', strtotime($start));

    $stmt = $db->prepare(
        "SELECT att_date, check_in, check_out, status, activated_at
         FROM attendance
         WHERE employee_id = ? AND att_date BETWEEN ? AND ?
         ORDER BY att_date ASC"
    );
    $stmt->bind_param("iss", $emp_id, $start, $end);
    $stmt->execute();
    $res = $stmt->get_result();
    while ($row = $res->fetch_assoc()) {
        $records[$row['att_date']] = $row;
        if ($row['status'] === 'Present') { $present_count++; }
        elseif ($row['status'] === 'Absent') { $absent_count++; }
        elseif ($row['status'] === 'Leave') { $leave_count++; }
        elseif ($row['status'] === 'Late') { $late_count++; }
    }
    $stmt->close();
}
?>
<style>
    .ath-wrap { padding: 15px; }
    .ath-filter {
        background:#fff; border-radius:12px; padding:12px; margin-bottom:12px;
        box-shadow:0 2px 8px rgba(0,0,0,0.06); display:flex; gap:8px;
    }
    .ath-filter select, .ath-filter input {
        flex:1; padding:10px; border:1.5px solid #ddd; border-radius:8px;
    }
    .ath-filter button {
        padding:10px 16px; background:#EFE6D4; color:#3D2A12; border:1px solid #D4C4A8; border-radius:8px; font-weight:700;
    }
    .ath-summary { display:grid; grid-template-columns: repeat(4,1fr); gap:8px; margin-bottom:15px; }
    .ath-summary div { background:#fff; border-radius:10px; padding:10px; text-align:center; box-shadow:0 2px 6px rgba(0,0,0,0.05); }
    .ath-summary .num { font-size:18px; font-weight:800; }
    .ath-summary .lbl { font-size:10px; color:#777; }
    .ath-row {
        display:flex; justify-content:space-between; align-items:center;
        background:#fff; border-radius:10px; padding:10px 14px; margin-bottom:6px;
        box-shadow:0 2px 6px rgba(0,0,0,0.04); font-size:13px;
    }
    .ath-badge { padding:2px 9px; border-radius:12px; font-size:10px; font-weight:700; }
</style>

<div class="ath-wrap">
    <h3 style="color:var(--dark-blue); margin-bottom:10px;">📅 মাসিক উপস্থিতির ইতিহাস</h3>

    <form method="GET" class="ath-filter">
        <select name="emp">
            <option value="0">কর্মী নির্বাচন করুন</option>
            <?php if ($employees): while ($e = $employees->fetch_assoc()): ?>
                <option value="<?php echo (int)$e['id']; ?>" <?php echo ($emp_id === (int)$e['id']) ? 'selected' : ''; ?>>
                    <?php echo htmlspecialchars($e['name'], ENT_QUOTES, 'UTF-8'); ?> (<?php echo htmlspecialchars($e['employee_code'] ?? '-', ENT_QUOTES, 'UTF-8'); ?>)
                </option>
            <?php endwhile; endif; ?>
        </select>
        <input type="month" name="month" value="<?php echo htmlspecialchars($month, ENT_QUOTES, 'UTF-8'); ?>">
        <button type="submit">দেখুন</button>
    </form>

    <?php if ($emp_id > 0): ?>
    <div class="ath-summary">
        <div><div class="num" style="color:#1B5E20;"><?php echo $present_count; ?></div><div class="lbl">উপস্থিত</div></div>
        <div><div class="num" style="color:#F57F17;"><?php echo $late_count; ?></div><div class="lbl">দেরিতে</div></div>
        <div><div class="num" style="color:#B71C1C;"><?php echo $absent_count; ?></div><div class="lbl">অনুপস্থিত</div></div>
        <div><div class="num" style="color:#0D47A1;"><?php echo $leave_count; ?></div><div class="lbl">ছুটি</div></div>
    </div>

    <?php
    $days_in_month = (int)date('t', strtotime($month . '-01'));
    for ($d = 1; $d <= $days_in_month; $d++):
        $date_str = $month . '-' . str_pad((string)$d, 2, '0', STR_PAD_LEFT);
        $rec = $records[$date_str] ?? null;
        $status = $rec['status'] ?? null;

        $badge_bg = '#f1f1f1'; $badge_color = '#999'; $badge_text = 'রেকর্ড নেই';
        if ($status === 'Present') { $badge_bg = '#E8F5E9'; $badge_color = '#1B5E20'; $badge_text = 'উপস্থিত'; }
        elseif ($status === 'Late') { $badge_bg = '#FFF8E1'; $badge_color = '#F57F17'; $badge_text = 'দেরিতে'; }
        elseif ($status === 'Absent') { $badge_bg = '#FFEBEE'; $badge_color = '#B71C1C'; $badge_text = 'অনুপস্থিত'; }
        elseif ($status === 'Leave') { $badge_bg = '#E3F2FD'; $badge_color = '#0D47A1'; $badge_text = 'ছুটি'; }
    ?>
    <div class="ath-row">
        <span><?php echo date('d M (D)', strtotime($date_str)); ?></span>
        <span>
            <?php
            $act = (string)($rec['activated_at'] ?? '');
            if ($act !== ''): ?>
                <small style="color:#666;">Active <?php echo date('h:i A', strtotime($act)); ?></small>
            <?php elseif (!empty($rec['check_in'])): ?>
                <small style="color:#666;"><?php echo date('h:i A', strtotime($rec['check_in'])); ?><?php echo !empty($rec['check_out']) ? ' - ' . date('h:i A', strtotime($rec['check_out'])) : ''; ?></small>
            <?php endif; ?>
            <span class="ath-badge" style="background:<?php echo $badge_bg; ?>; color:<?php echo $badge_color; ?>;"><?php echo $badge_text; ?></span>
        </span>
    </div>
    <?php endfor; ?>
    <?php else: ?>
        <p style="color:#999; text-align:center; padding:20px;">উপরে কর্মী নির্বাচন করুন।</p>
    <?php endif; ?>
</div>
<?php include '../../partials/footer.php'; ?>