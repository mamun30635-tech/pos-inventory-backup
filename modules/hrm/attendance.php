<?php
require_once '../../includes/config.php';
require_once '../../includes/hrm_functions.php';
require_once '../../includes/attendance_functions.php';
// এখন থেকে এই পেজ admin_only() দিয়ে নয়, config.php-এর ame_enforce_page_permission() → m-hrm গ্রানুলার পারমিশন দিয়ে সুরক্ষিত (মালিকের অনুরোধে — "কর্মী" পারমিশন থাকা অন্যান্য ইউজারও এই পুরো মডিউল ব্যবহার করতে পারবেন)।
ensure_hrm_schema($db);
ensure_attendance_schema($db);
include '../../partials/header.php';

$today_dhaka = function_exists('ame_staff_duty_today') ? ame_staff_duty_today() : date('Y-m-d');
$selected_date = (string)($_GET['date'] ?? $today_dhaka);
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $selected_date)) {
    $selected_date = $today_dhaka;
}
$is_today = ($selected_date === $today_dhaka);

$stmt = $db->prepare(
    "SELECT e.id, e.name, e.employee_code, e.designation, e.photo,
            a.check_in, a.check_out, a.status, a.activated_at
     FROM employees e
     LEFT JOIN attendance a ON a.employee_id = e.id AND a.att_date = ?
     WHERE e.removed_at IS NULL
     ORDER BY e.name ASC"
);
$stmt->bind_param("s", $selected_date);
$stmt->execute();
$rows = $stmt->get_result();
?>
<style>
    .att-wrap { padding: 15px; }
    .att-date-bar {
        display:flex; gap:8px; align-items:center; background:#fff; border-radius:12px;
        padding:12px; margin-bottom:12px; box-shadow:0 2px 8px rgba(0,0,0,0.06);
    }
    .att-date-bar input[type=date] { flex:1; padding:10px; border:1.5px solid #ddd; border-radius:8px; }
    .att-date-bar a {
        padding:10px 14px; background:#EFE6D4; color:#3D2A12; border:1px solid #D4C4A8; border-radius:8px;
        text-decoration:none; font-size:13px; font-weight:700; white-space:nowrap;
    }
    .att-card {
        background:#fff; border-radius:12px; padding:12px; margin-bottom:8px;
        box-shadow:0 2px 6px rgba(0,0,0,0.05); display:flex; align-items:center; gap:10px;
    }
    .att-card img { width:40px; height:40px; border-radius:50%; object-fit:cover; background:#eee; }
    .att-info { flex:1; }
    .att-info b { font-size:14px; }
    .att-info small { color:#888; display:block; }
    .att-times { font-size:11px; color:#555; margin-top:3px; }
    .att-badge {
        padding:3px 9px; border-radius:14px; font-size:10px; font-weight:700; margin-right:6px;
    }
    .att-actions { display:flex; flex-direction:column; gap:5px; }
    .att-actions form { margin:0; }
    .att-actions form .att-btn { width:100%; }
    .att-btn {
        padding:6px 10px; border-radius:7px; font-size:11px; font-weight:700;
        text-decoration:none; text-align:center; border:none; cursor:pointer;
    }
    .att-btn-in { background:#E8F5E9; color:#1B5E20; }
    .att-btn-out { background:#FFF3E0; color:#EF6C00; }
    .att-btn-more { background:#f1f1f1; color:#444; }
    .att-history-link {
        display:block; text-align:center; padding:12px; background:#EFE6D4; color:#3D2A12; border:1px solid #D4C4A8;
        border-radius:10px; text-decoration:none; font-weight:700; margin-top:10px;
    }
</style>

<div class="att-wrap">
    <h3 style="color:var(--dark-blue); margin-bottom:10px;">⏰ দৈনিক উপস্থিতি</h3>

    <div class="att-date-bar">
        <form method="GET" style="display:flex; gap:8px; flex:1;">
            <input type="date" name="date" value="<?php echo htmlspecialchars($selected_date, ENT_QUOTES, 'UTF-8'); ?>" onchange="this.form.submit()">
        </form>
        <?php if (!$is_today): ?>
            <a href="attendance.php">আজকে ফিরুন</a>
        <?php endif; ?>
        <a href="advance.php">সকালের অগ্রিম</a>
    </div>

    <?php if ($rows->num_rows === 0): ?>
        <p style="color:#999; text-align:center; padding:20px;">কোনো সক্রিয় কর্মী পাওয়া যায়নি।</p>
    <?php endif; ?>

    <?php while ($r = $rows->fetch_assoc()):
        $photo_url = !empty($r['photo']) ? '/uploads/employees/' . rawurlencode($r['photo']) : '/assets/img/user-placeholder.png';
        $status = $r['status'] ?? null;
        $checked_in = !empty($r['check_in']);
        $checked_out = !empty($r['check_out']);

        $badge_bg = '#eee'; $badge_color = '#666'; $badge_text = $is_today ? '⚪ Inactive / Absent' : 'রেকর্ড নেই';
        if ($status === 'Present') { $badge_bg = '#E8F5E9'; $badge_color = '#1B5E20'; $badge_text = '🟢 Active / Present'; }
        elseif ($status === 'Late') { $badge_bg = '#FFF8E1'; $badge_color = '#F57F17'; $badge_text = '🟢 Active / Late'; }
        elseif ($status === 'Absent') { $badge_bg = '#FFEBEE'; $badge_color = '#B71C1C'; $badge_text = '⚪ Inactive / Absent'; }
        elseif ($status === 'Leave') { $badge_bg = '#E3F2FD'; $badge_color = '#0D47A1'; $badge_text = 'ছুটি'; }
    ?>
    <div class="att-card">
        <img src="<?php echo htmlspecialchars($photo_url, ENT_QUOTES, 'UTF-8'); ?>" onerror="this.style.display='none'">
        <div class="att-info">
            <b><?php echo htmlspecialchars($r['name'], ENT_QUOTES, 'UTF-8'); ?></b>
            <small><?php echo htmlspecialchars($r['designation'], ENT_QUOTES, 'UTF-8'); ?> · <?php echo htmlspecialchars($r['employee_code'] ?? '-', ENT_QUOTES, 'UTF-8'); ?></small>
            <span class="att-badge" style="background:<?php echo $badge_bg; ?>; color:<?php echo $badge_color; ?>;"><?php echo $badge_text; ?></span>
            <?php if ($checked_in || $checked_out || !empty($r['activated_at'])): ?>
            <div class="att-times">
                <?php
                $act = (string)($r['activated_at'] ?? '');
                if ($act !== '') {
                    echo 'Active: ' . date('h:i A', strtotime($act));
                }
                echo $checked_in ? ' · In: ' . date('h:i A', strtotime($r['check_in'])) : '';
                echo $checked_out ? ' · Out: ' . date('h:i A', strtotime($r['check_out'])) : '';
                ?>
            </div>
            <?php endif; ?>
        </div>
        <div class="att-actions">
            <?php if ($is_today): ?>
                <?php if (!$checked_in): ?>
                    <form method="post" action="process_attendance.php"><?php echo csrf_field(); ?><input type="hidden" name="action" value="check_in"><input type="hidden" name="emp" value="<?php echo (int)$r['id']; ?>"><input type="hidden" name="date" value="<?php echo htmlspecialchars($selected_date, ENT_QUOTES, 'UTF-8'); ?>"><button class="att-btn att-btn-in" type="submit">চেক ইন</button></form>
                <?php elseif (!$checked_out): ?>
                    <form method="post" action="process_attendance.php"><?php echo csrf_field(); ?><input type="hidden" name="action" value="check_out"><input type="hidden" name="emp" value="<?php echo (int)$r['id']; ?>"><input type="hidden" name="date" value="<?php echo htmlspecialchars($selected_date, ENT_QUOTES, 'UTF-8'); ?>"><button class="att-btn att-btn-out" type="submit">চেক আউট</button></form>
                <?php endif; ?>
            <?php endif; ?>
            <form method="post" action="process_attendance.php"><?php echo csrf_field(); ?><input type="hidden" name="action" value="mark"><input type="hidden" name="status" value="Absent"><input type="hidden" name="emp" value="<?php echo (int)$r['id']; ?>"><input type="hidden" name="date" value="<?php echo htmlspecialchars($selected_date, ENT_QUOTES, 'UTF-8'); ?>"><button class="att-btn att-btn-more" type="submit">অনুপস্থিত</button></form>
            <form method="post" action="process_attendance.php"><?php echo csrf_field(); ?><input type="hidden" name="action" value="mark"><input type="hidden" name="status" value="Leave"><input type="hidden" name="emp" value="<?php echo (int)$r['id']; ?>"><input type="hidden" name="date" value="<?php echo htmlspecialchars($selected_date, ENT_QUOTES, 'UTF-8'); ?>"><button class="att-btn att-btn-more" type="submit">ছুটি</button></form>
        </div>
    </div>
    <?php endwhile; ?>

    <a class="att-history-link" href="duty_report.php">📋 কে কোন দিন Active ছিল</a>
    <a class="att-history-link" href="attendance_history.php" style="margin-top:8px;background:#334155;">📅 মাসিক উপস্থিতির ইতিহাস দেখুন</a>
</div>
<?php include '../../partials/footer.php'; ?>