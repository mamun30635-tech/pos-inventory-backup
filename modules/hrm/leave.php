<?php
require_once '../../includes/config.php';
require_once '../../includes/hrm_functions.php';
require_once '../../includes/leave_functions.php';
// এখন থেকে এই পেজ admin_only() দিয়ে নয়, config.php-এর ame_enforce_page_permission() → m-hrm গ্রানুলার পারমিশন দিয়ে সুরক্ষিত (মালিকের অনুরোধে — "কর্মী" পারমিশন থাকা অন্যান্য ইউজারও এই পুরো মডিউল ব্যবহার করতে পারবেন)।
ensure_hrm_schema($db);
ensure_leave_schema($db);
include '../../partials/header.php';

$status_filter = (string)($_GET['status'] ?? '');

$sql = "SELECT lr.*, e.name, e.employee_code, e.photo
        FROM leave_requests lr
        JOIN employees e ON e.id = lr.employee_id
        WHERE 1=1";
$types = '';
$params = [];
if (in_array($status_filter, ['Pending', 'Approved', 'Rejected', 'Cancelled'], true)) {
    $sql .= " AND lr.status = ?";
    $types .= 's';
    $params[] = $status_filter;
}
$sql .= " ORDER BY lr.applied_at DESC LIMIT 100";

$stmt = $db->prepare($sql);
if ($types !== '') {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$requests = $stmt->get_result();

$employees = $db->query("SELECT id, name, employee_code FROM employees WHERE status = 'active' ORDER BY name ASC");
?>
<style>
    .lv-wrap { padding: 15px; }
    .lv-card { background:#fff; border-radius:14px; padding:16px; margin-bottom:15px; box-shadow:0 4px 15px rgba(0,0,0,0.08); }
    .lv-card h3 { margin:0 0 12px; color:#1B5E20; font-size:16px; }
    .lv-field { margin-bottom:12px; }
    .lv-field label { display:block; font-weight:700; font-size:12px; margin-bottom:5px; color:#333; }
    .lv-field input, .lv-field select, .lv-field textarea {
        width:100%; box-sizing:border-box; padding:10px 12px; border:1.5px solid #ddd; border-radius:8px; font-size:13px;
    }
    .lv-row { display:flex; gap:8px; }
    .lv-row .lv-field { flex:1; }
    .lv-btn { width:100%; padding:12px; background:#EFE6D4; color:#3D2A12; border:1px solid #D4C4A8; border-radius:8px; font-weight:700; cursor:pointer; }
    .lv-filter-tabs { display:flex; gap:6px; margin-bottom:12px; overflow-x:auto; }
    .lv-filter-tabs a {
        padding:6px 12px; border-radius:16px; font-size:12px; font-weight:700; text-decoration:none;
        white-space:nowrap; background:#f1f1f1; color:#555;
    }
    .lv-filter-tabs a.active { background:#EFE6D4; color:#3D2A12; border:1px solid #D4C4A8; }
    .lv-item { background:#fff; border-radius:12px; padding:12px; margin-bottom:8px; box-shadow:0 2px 8px rgba(0,0,0,0.05); }
    .lv-item-top { display:flex; justify-content:space-between; align-items:flex-start; }
    .lv-item small { color:#888; }
    .lv-badge { padding:3px 10px; border-radius:14px; font-size:10px; font-weight:700; }
    .lv-actions { display:flex; gap:6px; margin-top:8px; }
    .lv-actions form { flex:1; margin:0; }
    .lv-actions button { width:100%; text-align:center; padding:7px; border:0; border-radius:7px; font-size:11px; font-weight:700; cursor:pointer; }
</style>

<div class="lv-wrap">
    <div class="lv-card">
        <h3>🏖️ নতুন ছুটির আবেদন</h3>
        <form action="process_leave.php" method="POST">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8'); ?>">
            <input type="hidden" name="action" value="apply">

            <div class="lv-field">
                <label>কর্মী নির্বাচন করুন</label>
                <select name="employee_id" required>
                    <option value="">-- নির্বাচন করুন --</option>
                    <?php if ($employees): while ($e = $employees->fetch_assoc()): ?>
                        <option value="<?php echo (int)$e['id']; ?>"><?php echo htmlspecialchars($e['name'], ENT_QUOTES, 'UTF-8'); ?> (<?php echo htmlspecialchars($e['employee_code'] ?? '-', ENT_QUOTES, 'UTF-8'); ?>)</option>
                    <?php endwhile; endif; ?>
                </select>
            </div>

            <div class="lv-field">
                <label>ছুটির ধরন</label>
                <select name="leave_type">
                    <option value="সাধারণ ছুটি">সাধারণ ছুটি</option>
                    <option value="অসুস্থতা জনিত ছুটি">অসুস্থতা জনিত ছুটি</option>
                    <option value="জরুরি ছুটি">জরুরি ছুটি</option>
                    <option value="অন্যান্য">অন্যান্য</option>
                </select>
            </div>

            <div class="lv-row">
                <div class="lv-field">
                    <label>শুরুর তারিখ</label>
                    <input type="date" name="start_date" value="<?php echo date('Y-m-d'); ?>" required>
                </div>
                <div class="lv-field">
                    <label>শেষের তারিখ</label>
                    <input type="date" name="end_date" value="<?php echo date('Y-m-d'); ?>" required>
                </div>
            </div>

            <div class="lv-field">
                <label>কারণ</label>
                <textarea name="reason" rows="2" placeholder="ছুটির কারণ লিখুন (ঐচ্ছিক)"></textarea>
            </div>

            <button type="submit" class="lv-btn">✅ আবেদন জমা দিন</button>
        </form>
    </div>

    <h3 style="color:var(--dark-blue); margin-bottom:10px;">📋 ছুটির আবেদনসমূহ</h3>

    <div class="lv-filter-tabs">
        <a href="leave.php" class="<?php echo $status_filter === '' ? 'active' : ''; ?>">সব</a>
        <a href="leave.php?status=Pending" class="<?php echo $status_filter === 'Pending' ? 'active' : ''; ?>">অপেক্ষমাণ</a>
        <a href="leave.php?status=Approved" class="<?php echo $status_filter === 'Approved' ? 'active' : ''; ?>">অনুমোদিত</a>
        <a href="leave.php?status=Rejected" class="<?php echo $status_filter === 'Rejected' ? 'active' : ''; ?>">বাতিল</a>
    </div>

    <?php if ($requests->num_rows === 0): ?>
        <p style="color:#999; text-align:center; padding:20px;">কোনো আবেদন পাওয়া যায়নি।</p>
    <?php endif; ?>

    <?php while ($r = $requests->fetch_assoc()):
        $badge_bg = '#FFF8E1'; $badge_color = '#F57F17'; $badge_text = 'অপেক্ষমাণ';
        if ($r['status'] === 'Approved') { $badge_bg = '#E8F5E9'; $badge_color = '#1B5E20'; $badge_text = 'অনুমোদিত'; }
        elseif ($r['status'] === 'Rejected') { $badge_bg = '#FFEBEE'; $badge_color = '#B71C1C'; $badge_text = 'বাতিল'; }
        elseif ($r['status'] === 'Cancelled') { $badge_bg = '#f1f1f1'; $badge_color = '#777'; $badge_text = 'প্রত্যাহার'; }
        $year_total = get_employee_leave_days_this_year($db, (int)$r['employee_id']);
    ?>
    <div class="lv-item">
        <div class="lv-item-top">
            <div>
                <b><?php echo htmlspecialchars($r['name'], ENT_QUOTES, 'UTF-8'); ?></b><br>
                <small><?php echo htmlspecialchars($r['leave_type'], ENT_QUOTES, 'UTF-8'); ?> · <?php echo date('d M', strtotime($r['start_date'])); ?> - <?php echo date('d M Y', strtotime($r['end_date'])); ?> (<?php echo (int)$r['total_days']; ?> দিন)</small><br>
                <small style="color:#999;">এই বছরে মোট অনুমোদিত ছুটি: <?php echo $year_total; ?> দিন</small>
            </div>
            <span class="lv-badge" style="background:<?php echo $badge_bg; ?>; color:<?php echo $badge_color; ?>;"><?php echo $badge_text; ?></span>
        </div>
        <?php if (!empty($r['reason'])): ?>
            <small style="color:#666; display:block; margin-top:6px;">📝 <?php echo htmlspecialchars($r['reason'], ENT_QUOTES, 'UTF-8'); ?></small>
        <?php endif; ?>

        <?php if ($r['status'] === 'Pending'): ?>
        <div class="lv-actions">
            <form method="post" action="process_leave.php"><?php echo csrf_field(); ?><input type="hidden" name="action" value="decide"><input type="hidden" name="id" value="<?php echo (int)$r['id']; ?>"><input type="hidden" name="decision" value="Approved"><button type="submit" style="background:#E8F5E9; color:#1B5E20;">✅ অনুমোদন</button></form>
            <form method="post" action="process_leave.php"><?php echo csrf_field(); ?><input type="hidden" name="action" value="decide"><input type="hidden" name="id" value="<?php echo (int)$r['id']; ?>"><input type="hidden" name="decision" value="Rejected"><button type="submit" style="background:#FFEBEE; color:#B71C1C;">❌ বাতিল</button></form>
        </div>
        <?php elseif ($r['status'] === 'Approved'): ?>
        <div class="lv-actions">
            <form method="post" action="process_leave.php" onsubmit="return confirm('অনুমোদিত ছুটি প্রত্যাহার করতে চান?');"><?php echo csrf_field(); ?><input type="hidden" name="action" value="decide"><input type="hidden" name="id" value="<?php echo (int)$r['id']; ?>"><input type="hidden" name="decision" value="Cancelled"><button type="submit" style="background:#f1f1f1; color:#555;">↩️ প্রত্যাহার করুন</button></form>
        </div>
        <?php endif; ?>
    </div>
    <?php endwhile; ?>
</div>
<?php include '../../partials/footer.php'; ?>