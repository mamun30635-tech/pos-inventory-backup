<?php
require_once '../../includes/config.php';
require_once '../../includes/hrm_functions.php';
require_once '../../includes/attendance_functions.php';
require_once '../../includes/staff_duty.php';
ensure_hrm_schema($db);
ensure_attendance_schema($db);
ame_staff_duty_tick($db);

$month = trim((string)($_GET['month'] ?? date('Y-m')));
if (!preg_match('/^\d{4}-\d{2}$/', $month)) {
    $month = date('Y-m');
}
$id = (int)($_GET['id'] ?? 0);
[$ym, $from, $to] = ame_month_bounds($month);

$workers = [];
$wq = $db->query("SELECT id, name, employee_code FROM employees WHERE removed_at IS NULL ORDER BY name ASC");
if ($wq) {
    while ($w = $wq->fetch_assoc()) {
        $workers[] = $w;
    }
}

$sql = "SELECT a.att_date, a.status, a.check_in, a.activated_at, a.source,
               e.id AS employee_id, e.name, e.employee_code
        FROM attendance a
        INNER JOIN employees e ON e.id = a.employee_id
        WHERE a.att_date >= ? AND a.att_date < ?
          AND e.removed_at IS NULL";
$types = 'ss';
$params = [$from, $to];
if ($id > 0) {
    $sql .= ' AND e.id = ?';
    $types .= 'i';
    $params[] = $id;
}
$sql .= ' ORDER BY a.att_date DESC, e.name ASC';
$stmt = $db->prepare($sql);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$res = $stmt->get_result();
$rows = [];
$present_n = 0;
$absent_n = 0;
while ($row = $res->fetch_assoc()) {
    $rows[] = $row;
    if (ame_staff_is_on_duty((string)$row['status'])) {
        $present_n++;
    } elseif (($row['status'] ?? '') === 'Absent') {
        $absent_n++;
    }
}
$stmt->close();

include '../../partials/header.php';
?>
<style>
.dr { padding:12px 12px 28px; }
.dr-head { display:flex; justify-content:space-between; gap:12px; flex-wrap:wrap; align-items:flex-end; margin-bottom:12px; }
.dr-head h1 { margin:0; font-size:22px; color:#0b1e4d; }
.dr-head p { margin:4px 0 0; color:#64748b; font-size:13px; }
.dr-nav a { background:#EFE6D4; color:#3D2A12; text-decoration:none; padding:8px 12px; border-radius:8px; font-weight:700; font-size:13px; margin-left:6px; border:1px solid #D4C4A8; }
.dr-bar { display:grid; grid-template-columns:1fr .8fr auto; gap:8px; background:#fff; border:1px solid #e2e8f0; border-radius:14px; padding:12px; margin-bottom:12px; }
.dr-bar label { display:block; font-size:11px; font-weight:700; color:#475569; margin-bottom:4px; }
.dr-bar input, .dr-bar select { width:100%; box-sizing:border-box; border:1px solid #dbe4f0; border-radius:10px; padding:10px; }
.dr-go { border:1px solid #D4C4A8; border-radius:10px; padding:12px 16px; font-weight:800; background:#EFE6D4; color:#3D2A12; cursor:pointer; align-self:end; }
.dr-kpi { display:grid; grid-template-columns:repeat(3,minmax(0,1fr)); gap:8px; margin-bottom:12px; }
.dr-card { background:#fff; border:1px solid #e2e8f0; border-radius:16px; padding:14px; }
.dr-card small { color:#64748b; font-size:11px; }
.dr-card b { display:block; font-size:20px; color:#0b1e4d; }
.dr-table { width:100%; border-collapse:collapse; font-size:13px; }
.dr-table th, .dr-table td { text-align:left; padding:10px 8px; border-bottom:1px solid #e2e8f0; }
.dr-on { color:#166534; font-weight:800; }
.dr-off { color:#991b1b; font-weight:800; }
@media (max-width:800px) { .dr-bar, .dr-kpi { grid-template-columns:1fr 1fr; } }
</style>
<div class="dr">
    <div class="dr-head">
        <div>
            <h1>দৈনিক উপস্থিতির রিপোর্ট</h1>
            <p>কোন কর্মী কোন দিন Active ছিল, কখন Active করা হয়েছে — এখানে সংরক্ষিত। রাত ১২টার পর নতুন দিনে সবাই অনুপস্থিত।</p>
        </div>
        <div class="dr-nav">
            <a href="attendance.php">আজকের হাজিরা</a>
            <a href="attendance_history.php">মাসিক ইতিহাস</a>
        </div>
    </div>
    <form class="dr-bar" method="get">
        <div>
            <label>কর্মী</label>
            <select name="id">
                <option value="0">সব কর্মী</option>
                <?php foreach ($workers as $w): ?>
                    <option value="<?php echo (int)$w['id']; ?>" <?php echo $id === (int)$w['id'] ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($w['name'] . ' · ' . ($w['employee_code'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label>মাস</label>
            <input type="month" name="month" value="<?php echo htmlspecialchars($month, ENT_QUOTES, 'UTF-8'); ?>">
        </div>
        <button class="dr-go" type="submit">দেখুন</button>
    </form>
    <div class="dr-kpi">
        <div class="dr-card"><small>Active রেকর্ড</small><b><?php echo (int)$present_n; ?></b></div>
        <div class="dr-card"><small>Absent রেকর্ড</small><b><?php echo (int)$absent_n; ?></b></div>
        <div class="dr-card"><small>মাস</small><b><?php echo htmlspecialchars($month, ENT_QUOTES, 'UTF-8'); ?></b></div>
    </div>
    <div class="dr-card" style="overflow:auto;">
        <?php if (!$rows): ?>
            <p style="color:#64748b;text-align:center;">এই মাসে এখনো হাজিরার রেকর্ড নেই। বিক্রয়/সার্ভিসে 🟢 চাপলে এখানে জমা হবে।</p>
        <?php else: ?>
        <table class="dr-table">
            <thead>
                <tr>
                    <th>তারিখ</th>
                    <th>কর্মী</th>
                    <th>স্ট্যাটাস</th>
                    <th>Active করা হয়েছে</th>
                    <th>সূত্র</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($rows as $r):
                $on = ame_staff_is_on_duty((string)$r['status']);
                $when = (string)($r['activated_at'] ?? $r['check_in'] ?? '');
                $when_l = $when !== '' && $when !== '0000-00-00 00:00:00' ? date('d/m/Y h:i A', strtotime($when)) : '—';
                $src = (string)($r['source'] ?? '');
                $src_l = $src === 'pos_icon' ? 'বিক্রয় আইকন' : ($src === 'workshop' ? 'মেরামত' : ($src === 'night_reset' ? 'রাত ১২টা রিসেট' : ($src === 'attendance_page' ? 'হাজিরা পাতা' : ($src !== '' ? $src : '—'))));
                ?>
                <tr>
                    <td><?php echo htmlspecialchars(date('d/m/Y', strtotime((string)$r['att_date'])), ENT_QUOTES, 'UTF-8'); ?></td>
                    <td><b><?php echo htmlspecialchars((string)$r['name'], ENT_QUOTES, 'UTF-8'); ?></b>
                        <br><small><?php echo htmlspecialchars((string)($r['employee_code'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></small></td>
                    <td class="<?php echo $on ? 'dr-on' : 'dr-off'; ?>"><?php echo $on ? '🟢 Active / Present' : htmlspecialchars((string)($r['status'] ?: 'Absent'), ENT_QUOTES, 'UTF-8'); ?></td>
                    <td><?php echo htmlspecialchars($when_l, ENT_QUOTES, 'UTF-8'); ?></td>
                    <td><?php echo htmlspecialchars($src_l, ENT_QUOTES, 'UTF-8'); ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>
</div>
<?php include '../../partials/footer.php'; ?>
