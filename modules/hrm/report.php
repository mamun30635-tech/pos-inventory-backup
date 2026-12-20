<?php
require_once '../../includes/config.php';
require_once '../../includes/hrm_functions.php';
require_once '../../includes/attendance_functions.php';
require_once '../../includes/leave_functions.php';
// এখন থেকে এই পেজ admin_only() দিয়ে নয়, config.php-এর ame_enforce_page_permission() → m-hrm গ্রানুলার পারমিশন দিয়ে সুরক্ষিত (মালিকের অনুরোধে — "কর্মী" পারমিশন থাকা অন্যান্য ইউজারও এই পুরো মডিউল ব্যবহার করতে পারবেন)।
ensure_hrm_schema($db);
ensure_attendance_schema($db);
ensure_leave_schema($db);
include '../../partials/header.php';

$month = (string)($_GET['month'] ?? date('Y-m'));
if (!preg_match('/^\d{4}-\d{2}$/', $month)) {
    $month = date('Y-m');
}
$start = $month . '-01';
$end = date('Y-m-t', strtotime($start));
$year = (int)date('Y', strtotime($start));

$employees = $db->query(
    "SELECT e.id, e.name, e.employee_code, e.designation, e.salary, e.salary_type, d.dept_name
     FROM employees e
     LEFT JOIN departments d ON e.department_id = d.id
     WHERE (e.status IS NULL OR e.status = '' OR e.status = 'active') AND e.removed_at IS NULL
     ORDER BY e.name ASC"
);

$rows = [];
$total_salary_paid_all = 0;

while ($e = $employees->fetch_assoc()) {
    $emp_id = (int)$e['id'];

    // উপস্থিতি সারাংশ (নির্বাচিত মাস)
    $att_stmt = $db->prepare(
        "SELECT status, COUNT(*) AS cnt
         FROM attendance
         WHERE employee_id = ? AND att_date BETWEEN ? AND ?
         GROUP BY status"
    );
    $att_stmt->bind_param("iss", $emp_id, $start, $end);
    $att_stmt->execute();
    $att_res = $att_stmt->get_result();
    $att_counts = ['Present' => 0, 'Absent' => 0, 'Late' => 0, 'Leave' => 0];
    while ($a = $att_res->fetch_assoc()) {
        $att_counts[$a['status']] = (int)$a['cnt'];
    }
    $att_stmt->close();

    // বেতন প্রদান (নির্বাচিত মাস)
    $sal_stmt = $db->prepare(
        "SELECT COALESCE(SUM(amount), 0) AS total
         FROM salaries
         WHERE employee_id = ? AND payment_date BETWEEN ? AND ?
           AND (status IS NULL OR status != 'reversed')
           AND reversed_at IS NULL"
    );
    $sal_stmt->bind_param("iss", $emp_id, $start, $end);
    $sal_stmt->execute();
    $paid = (float)$sal_stmt->get_result()->fetch_assoc()['total'];
    $sal_stmt->close();
    $total_salary_paid_all += $paid;

    // ছুটি (এই বছর অনুমোদিত)
    $leave_days = get_employee_leave_days_this_year($db, $emp_id);

    $rows[] = [
        'id' => $emp_id,
        'name' => $e['name'],
        'code' => $e['employee_code'],
        'designation' => $e['designation'],
        'dept' => $e['dept_name'],
        'salary' => (float)$e['salary'],
        'salary_type' => $e['salary_type'],
        'present' => $att_counts['Present'],
        'late' => $att_counts['Late'],
        'absent' => $att_counts['Absent'],
        'leave_month' => $att_counts['Leave'],
        'leave_year' => $leave_days,
        'paid' => $paid
    ];
}

$shop = function_exists('shop_name') ? shop_name() : 'Shop Management';
$shop_addr = function_exists('shop_address') ? shop_address() : '';
$shop_ph = function_exists('shop_phone') ? shop_phone() : '';
$ame_slip = [
    'target' => '#ame-slip',
    'file' => 'hrm-report-' . $start . '-to-' . $end,
    'title' => $shop . ' · ' . ame_l('কর্মী রিপোর্ট', 'Staff report'),
    'text' => implode("\n", array_filter([
        $shop,
        ame_l('কর্মী রিপোর্ট', 'Staff report'),
        $start . ' — ' . $end,
    ])),
    'shop' => $shop,
];
?>
<style>
    .rpt-wrap { padding: 15px; }
    .rpt-filter {
        background:#fff; border-radius:12px; padding:12px; margin-bottom:12px;
        box-shadow:0 2px 8px rgba(0,0,0,0.06); display:flex; gap:8px;
    }
    .rpt-filter input { flex:1; padding:10px; border:1.5px solid #ddd; border-radius:8px; }
    .rpt-filter button { padding:10px 16px; background:#EFE6D4; color:#3D2A12; border:1px solid #D4C4A8; border-radius:8px; font-weight:700; }
    .rpt-summary { background:#fff; border-radius:12px; padding:14px; margin-bottom:12px; box-shadow:0 2px 8px rgba(0,0,0,0.06); }
    .rpt-summary b { color:#1B5E20; font-size:16px; }
    table.rpt-table { width:100%; border-collapse:collapse; font-size:11px; background:#fff; border-radius:12px; overflow:hidden; }
    table.rpt-table th { background:var(--dark-blue,#0D47A1); color:#fff; padding:8px 6px; text-align:left; }
    table.rpt-table td { padding:8px 6px; border-bottom:1px solid #eee; }
    .rpt-scroll { overflow-x:auto; box-shadow:0 2px 8px rgba(0,0,0,0.06); border-radius:12px; }
    .rpt-link { color:#1565C0; text-decoration:none; font-weight:700; }
</style>

<div class="rpt-wrap">
    <h3 style="color:var(--dark-blue); margin-bottom:10px;">📊 কর্মী রিপোর্ট</h3>

    <form method="GET" class="rpt-filter">
        <input type="month" name="month" value="<?php echo htmlspecialchars($month, ENT_QUOTES, 'UTF-8'); ?>">
        <button type="submit">দেখুন</button>
    </form>

    <?php include __DIR__ . '/../../partials/customer_slip_share.php'; ?>
    <div id="ame-slip">
    <div class="wdr-shop-head" style="text-align:center;">
      <p style="margin:0;font-size:18px;font-weight:800;color:#0B1E4D;"><?php echo htmlspecialchars($shop, ENT_QUOTES, 'UTF-8'); ?></p>
      <?php if ($shop_addr !== ''): ?><p style="margin:2px 0 0;font-size:12px;color:#555;"><?php echo htmlspecialchars($shop_addr, ENT_QUOTES, 'UTF-8'); ?></p><?php endif; ?>
      <?php if ($shop_ph !== ''): ?><p style="margin:2px 0 0;font-size:12px;color:#555;"><?php echo ame_l('ফোন', 'Phone'); ?>: <?php echo htmlspecialchars($shop_ph, ENT_QUOTES, 'UTF-8'); ?></p><?php endif; ?>
    </div>
    <div class="rpt-summary">
        মোট সক্রিয় কর্মী: <b><?php echo count($rows); ?></b> জন &nbsp; | &nbsp;
        এই মাসে প্রদত্ত মোট বেতন: <b><?php echo number_format($total_salary_paid_all, 2); ?> ৳</b>
    </div>

    <div class="rpt-scroll">
        <table class="rpt-table">
            <thead>
                <tr>
                    <th>কর্মী</th>
                    <th>উপস্থিত</th>
                    <th>দেরিতে</th>
                    <th>অনুপস্থিত</th>
                    <th>ছুটি (মাস)</th>
                    <th>ছুটি (বছর)</th>
                    <th>বেতন প্রদান (মাস)</th>
                    <th>একশন</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($rows)): ?>
                    <tr><td colspan="8" style="text-align:center; padding:15px; color:#999;">কোনো সক্রিয় কর্মী পাওয়া যায়নি।</td></tr>
                <?php endif; ?>
                <?php foreach ($rows as $r): ?>
                <tr>
                    <td><b><?php echo htmlspecialchars($r['name'], ENT_QUOTES, 'UTF-8'); ?></b><br><small style="color:#888;"><?php echo htmlspecialchars($r['code'] ?? '-', ENT_QUOTES, 'UTF-8'); ?> · <?php echo htmlspecialchars($r['dept'] ?: '-', ENT_QUOTES, 'UTF-8'); ?></small></td>
                    <td style="color:#1B5E20; font-weight:700;"><?php echo $r['present']; ?></td>
                    <td style="color:#F57F17; font-weight:700;"><?php echo $r['late']; ?></td>
                    <td style="color:#B71C1C; font-weight:700;"><?php echo $r['absent']; ?></td>
                    <td><?php echo $r['leave_month']; ?></td>
                    <td><?php echo $r['leave_year']; ?></td>
                    <td><?php echo number_format((float)($r['paid'] ?? 0), 2); ?></td>
                    <td>
                        <a class="rpt-link" href="employee_profile.php?id=<?php echo (int)$r['id']; ?>">প্রোফাইল</a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    </div>

    <div class="no-print" style="margin-top:15px; text-align:center;">
        <a href="/modules/settings/activity_logs.php" style="display:inline-block; padding:12px 20px; background:#EFE6D4; color:#3D2A12; border:1px solid #D4C4A8; border-radius:10px; text-decoration:none; font-weight:700; font-size:13px;">
            🕵️ কর্মীর কাজের ইতিহাস (Activity Log) দেখুন
        </a>
    </div>
</div>
<?php include '../../partials/footer.php'; ?>
