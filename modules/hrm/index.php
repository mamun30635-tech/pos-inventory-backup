<?php
require_once '../../includes/config.php';
require_once '../../includes/hrm_functions.php';
// এখন থেকে এই পেজ admin_only() দিয়ে নয়, config.php-এর ame_enforce_page_permission() → m-hrm গ্রানুলার পারমিশন দিয়ে সুরক্ষিত (মালিকের অনুরোধে — "কর্মী" পারমিশন থাকা অন্যান্য ইউজারও এই পুরো মডিউল ব্যবহার করতে পারবেন)।
ensure_hrm_schema($db);
include '../../partials/header.php';

$has_attendance = $db->query("SHOW TABLES LIKE 'attendance'")->num_rows > 0;

// ১. মোট ও সক্রিয় কর্মী — তালিকা/চার্টের একই উৎস (removed/purged বাদ, status একটিভ)
if (function_exists('ame_unify_staff_identities')) {
    ame_unify_staff_identities($db);
}
$active_roster = ame_hrm_list_employees($db, '', 0, 'active', false);
$active_employees = count($active_roster);
$all_roster = ame_hrm_list_employees($db, '', 0, '', false);
$total_employees = count($all_roster);

// ২. আজকের উপস্থিতি / অনুপস্থিতি
$present_today = 0;
$absent_today = 0;
if ($has_attendance) {
    $today = date('Y-m-d');
    $stmt = $db->prepare("SELECT COUNT(*) c FROM attendance WHERE att_date = ? AND status IN ('Present','Late')");
    $stmt->bind_param("s", $today);
    $stmt->execute();
    $present_today = (int)$stmt->get_result()->fetch_assoc()['c'];
    $stmt->close();
    $absent_today = max(0, $active_employees - $present_today);
}
$attendance_rate = $active_employees > 0 ? round(($present_today / $active_employees) * 100) : 0;

// ৩. এই মাসের বেতন সারাংশ
$month_start = date('Y-m-01');
$stmt = $db->prepare("SELECT SUM(amount) t FROM salaries WHERE payment_date >= ?");
$stmt->bind_param("s", $month_start);
$stmt->execute();
$paid_this_month = (float)($stmt->get_result()->fetch_assoc()['t'] ?? 0);
$stmt->close();

$last_month_start = date('Y-m-01', strtotime('-1 month'));
$last_month_end = date('Y-m-t', strtotime('-1 month'));
$stmt = $db->prepare("SELECT SUM(amount) t FROM salaries WHERE payment_date BETWEEN ? AND ?");
$stmt->bind_param("ss", $last_month_start, $last_month_end);
$stmt->execute();
$paid_last_month = (float)($stmt->get_result()->fetch_assoc()['t'] ?? 0);
$stmt->close();
$salary_change_pct = $paid_last_month > 0 ? round((($paid_this_month - $paid_last_month) / $paid_last_month) * 100) : 0;

// ৪. বিভাগ অনুযায়ী — শুধু সক্রিয় রোস্টার (নিচের তালিকার সাথে মিল রেখে)
$dept_bucket = [];
foreach ($active_roster as $er) {
    $dn = trim((string)($er['dept_name'] ?? ''));
    if ($dn === '') {
        $dn = 'অনির্দিষ্ট';
    }
    $dept_bucket[$dn] = ($dept_bucket[$dn] ?? 0) + 1;
}
arsort($dept_bucket);
$dept_labels = array_keys($dept_bucket);
$dept_counts = array_values($dept_bucket);

// ৫. গত ৭ দিনের উপস্থিতি (sparkline)
$present_sparkline = [];
$absent_sparkline = [];
if ($has_attendance) {
    for ($i = 6; $i >= 0; $i--) {
        $d = date('Y-m-d', strtotime("-$i days"));
        $stmt = $db->prepare("SELECT COUNT(*) c FROM attendance WHERE att_date = ? AND status IN ('Present','Late')");
        $stmt->bind_param("s", $d);
        $stmt->execute();
        $p = (int)$stmt->get_result()->fetch_assoc()['c'];
        $stmt->close();
        $present_sparkline[] = $p;
        $absent_sparkline[] = max(0, $active_employees - $p);
    }
}

// ৬. মাসিক উপস্থিতি ট্রেন্ড (চলতি মাসের প্রতিদিন, লাইন চার্টের জন্য)
$trend_labels = [];
$trend_data = [];
if ($has_attendance) {
    $days_in_month = (int)date('t');
    $current_month = date('Y-m');
    for ($d = 1; $d <= $days_in_month; $d++) {
        $date_str = $current_month . '-' . str_pad((string)$d, 2, '0', STR_PAD_LEFT);
        if (strtotime($date_str) > time()) {
            break;
        }
        $stmt = $db->prepare("SELECT COUNT(*) c FROM attendance WHERE att_date = ? AND status IN ('Present','Late')");
        $stmt->bind_param("s", $date_str);
        $stmt->execute();
        $p = (int)$stmt->get_result()->fetch_assoc()['c'];
        $stmt->close();
        $rate = $active_employees > 0 ? round(($p / $active_employees) * 100) : 0;
        $trend_labels[] = $d;
        $trend_data[] = $rate;
    }
}

// ৭. মাসিক বেতন ট্রেন্ড (গত ৬ মাস, sparkline)
$salary_sparkline = [];
for ($i = 5; $i >= 0; $i--) {
    $m_start = date('Y-m-01', strtotime("-$i months"));
    $m_end = date('Y-m-t', strtotime("-$i months"));
    $stmt = $db->prepare("SELECT SUM(amount) t FROM salaries WHERE payment_date BETWEEN ? AND ?");
    $stmt->bind_param("ss", $m_start, $m_end);
    $stmt->execute();
    $salary_sparkline[] = (float)($stmt->get_result()->fetch_assoc()['t'] ?? 0);
    $stmt->close();
}

// ৮. মোট কর্মীর বৃদ্ধির ট্রেন্ড (গত ৬ মাস, sparkline)
$emp_sparkline = [];
for ($i = 5; $i >= 0; $i--) {
    $m_end = date('Y-m-t', strtotime("-$i months"));
    $stmt = $db->prepare("SELECT COUNT(*) c FROM employees WHERE joining_date <= ? OR joining_date IS NULL");
    $stmt->bind_param("s", $m_end);
    $stmt->execute();
    $emp_sparkline[] = (int)$stmt->get_result()->fetch_assoc()['c'];
    $stmt->close();
}

$removed_count = function_exists('ame_hrm_removed_count') ? ame_hrm_removed_count($db) : 0;
?>
<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.1/chart.umd.min.js"></script>
<style>
    .hd-wrap { padding: 15px; }
    .hd-top-header { display:flex; justify-content:space-between; align-items:center; margin-bottom:14px; }
    .hd-top-header h3 { margin:0; color:#111; font-size:19px; }
    .hd-top-links { display:flex; gap:8px; flex-wrap:wrap; justify-content:flex-end; }
    .hd-top-header a {
        background:#EFE6D4; color:#3D2A12; padding:9px 14px; border-radius:10px; border:1px solid #D4C4A8;
        text-decoration:none; font-size:12px; font-weight:700; white-space:nowrap;
    }
    .hd-grid { display:grid; grid-template-columns: 1fr 1fr; gap:10px; margin-bottom:15px; }
    .hd-card {
        background:#fff; border-radius:14px; padding:14px; box-shadow:0 3px 10px rgba(0,0,0,0.06);
        position:relative; overflow:hidden;
    }
    .hd-card-top { display:flex; align-items:center; gap:8px; margin-bottom:8px; }
    .hd-icon {
        width:34px; height:34px; border-radius:10px; display:flex; align-items:center; justify-content:center;
        font-size:16px; flex-shrink:0;
    }
    .hd-icon.green { background:#E8F5E9; }
    .hd-icon.blue { background:#E3F2FD; }
    .hd-icon.orange { background:#FFF3E0; }
    .hd-icon.dark { background:#ECEFF1; }
    .hd-card .num { font-size:22px; font-weight:800; color:#111; line-height:1.1; }
    .hd-card .lbl { font-size:11px; color:#888; }
    .hd-card .delta { font-size:10px; font-weight:700; margin-top:2px; }
    .hd-card .delta.pos { color:#1B5E20; }
    .hd-card .delta.neg { color:#B71C1C; }
    .hd-spark { position:relative; height:34px; margin-top:6px; }

    .hd-section-title { font-size:15px; font-weight:700; color:#1B5E20; margin:20px 0 10px; }
    .hd-setup-note {
        background:#FFF8E1; border:1px dashed #FBC02D; border-radius:10px;
        padding:12px; font-size:12px; color:#795548; margin-bottom:15px;
    }

    .hd-panel { background:#fff; border-radius:14px; padding:16px; box-shadow:0 3px 10px rgba(0,0,0,0.06); margin-bottom:15px; }
    .hd-panel h4 { margin:0 0 10px; font-size:14px; color:#111; }
    .hd-donut-wrap { display:flex; align-items:center; gap:14px; }
    .hd-chart-box { position:relative; height:220px; width:100%; }
    .hd-donut-canvas-box { position:relative; width:110px; height:110px; flex-shrink:0; }
    .hd-legend { flex:1; }
    .hd-legend-item { display:flex; align-items:center; justify-content:space-between; font-size:12px; padding:4px 0; }
    .hd-legend-dot { width:9px; height:9px; border-radius:50%; display:inline-block; margin-right:6px; }

    .hd-emp-table-wrap { overflow-x:auto; background:#fff; border-radius:14px; box-shadow:0 3px 10px rgba(0,0,0,0.06); }
    table.hd-emp-table { width:100%; border-collapse:collapse; font-size:12px; }
    table.hd-emp-table th { background:#EFE6D4; color:#3D2A12; padding:9px 8px; text-align:left; white-space:nowrap; }
    table.hd-emp-table td { padding:9px 8px; border-bottom:1px solid #f0f0f0; white-space:nowrap; }
    .hd-emp-name-cell { display:flex; align-items:center; gap:8px; }
    .hd-emp-photo { width:30px; height:30px; border-radius:50%; object-fit:cover; background:#eee; }
    .hd-status-badge { padding:3px 9px; border-radius:12px; font-size:10px; font-weight:700; }
    .hd-status-badge.active { background:#E8F5E9; color:#1B5E20; }
    .hd-status-badge.inactive { background:#FFEBEE; color:#B71C1C; }
    .hd-action-icons a {
        display:inline-block; width:26px; height:26px; text-align:center; line-height:26px;
        border-radius:6px; text-decoration:none; font-size:13px; margin-right:2px; background:#f5f5f5;
    }
    .hd-see-all { display:block; text-align:center; padding:12px; color:#1B5E20; font-weight:700; text-decoration:none; font-size:13px; }
    .hd-active-search {
        width:100%; box-sizing:border-box; padding:11px 12px; margin-bottom:10px;
        border:1.5px solid #dbe4f0; border-radius:10px; font-size:14px;
    }
    .hd-active-meta { font-size:12px; color:#64748b; margin:-4px 0 10px; }
    .hd-archive-link { display:block; text-align:center; padding:10px; color:#64748b; font-size:13px; text-decoration:none; }

    /* তিন রঙ: #15803d, #0f172a, #b91c1c — hrm-cream.css-এর !important ছাপিয়ে যেতে ID-সহ সিলেক্টর */
    .hd-top-header { flex-wrap:wrap; gap:10px; }
    .hd-top-header h3, .hd-panel h4, .hd-card .num, .hd-card .lbl { color:#0f172a; }
    .hd-section-title { color:#15803d; }
    .hd-active-meta, .hd-archive-link { color:#0f172a; }
    .hd-see-all { color:#15803d; }
    .hd-card, .hd-panel, .hd-emp-table-wrap { border:1px solid #0f172a14; }
    .hd-card .num { font-size:24px; }
    .hd-card .lbl { font-size:12px; font-weight:600; }
    .hd-card .delta { font-size:11px; }
    .hd-card .delta.pos { color:#15803d; }
    .hd-card .delta.neg { color:#b91c1c; }
    .hd-icon.green, .hd-icon.blue { background:#15803d14; }
    .hd-icon.orange { background:#b91c1c14; }
    .hd-icon.dark { background:#0f172a0f; }
    .hd-card { display:flex; flex-direction:column; }
    .hd-spark { margin-top:auto; }
    .hd-legend { min-width:0; }
    .hd-legend-item { justify-content:flex-start; gap:12px; max-width:360px; font-size:13px; color:#0f172a; }
    .hd-legend-item span:last-child { margin-left:auto; font-weight:700; white-space:nowrap; }
    html body.ame-hrm-page #main-content .hd-wrap .hd-top-header a {
        background:#fff !important; color:#15803d !important; -webkit-text-fill-color:#15803d !important;
        border:1px solid #15803d !important;
    }
    html body.ame-hrm-page #main-content .hd-wrap table.hd-emp-table th {
        background:#15803d !important; color:#fff !important; -webkit-text-fill-color:#fff !important;
        padding:11px 12px;
    }
    table.hd-emp-table td { padding:10px 12px; color:#0f172a; vertical-align:middle; }
    table.hd-emp-table .hd-col-center { text-align:center; }
    html body #main-content table.hd-emp-table .hd-emp-name-cell { display:flex !important; flex-wrap:nowrap !important; align-items:center; white-space:nowrap !important; }
    table.hd-emp-table .hd-emp-photo { flex-shrink:0; }
    html body #main-content table.hd-emp-table .hd-status-badge.active {
        display:inline-block; white-space:nowrap; font-size:11px; line-height:1.6; padding:2px 10px;
        background:#15803d14 !important; border:1px solid #15803d;
        color:#15803d !important; -webkit-text-fill-color:#15803d !important;
    }
    .hd-action-icons { white-space:nowrap; }
    .hd-action-icons a { width:30px; height:30px; line-height:30px; margin:0 2px; background:#0f172a0a; }
</style>

<div class="hd-wrap">
    <div class="hd-top-header">
        <h3>🏠 কর্মী ড্যাশবোর্ড</h3>
        <div class="hd-top-links">
            <a href="advance.php">🌅 সকালের অগ্রিম</a>
            <a href="pay_salary.php">💵 বেতন প্রদান</a>
            <a href="work_ledger.php">🏠 কাজের হিসাব</a>
            <a href="duty_report.php">🟢 দৈনিক ডিউটি</a>
            <a href="worker_share.php">🛠️ সার্ভিস ভাগ</a>
            <a href="employee_add.php">➕ নতুন কর্মী যোগ করুন</a>
        </div>
    </div>

    <?php if (!$has_attendance): ?>
    <div class="hd-setup-note">
        ⏰ উপস্থিতি মডিউল থেকে এখনো ডাটা আসেনি — উপস্থিতি নেওয়া শুরু হলে সংশ্লিষ্ট কার্ড ও চার্ট স্বয়ংক্রিয়ভাবে পূরণ হয়ে যাবে।
    </div>
    <?php endif; ?>

    <div class="hd-grid">
        <div class="hd-card">
            <div class="hd-card-top">
                <div class="hd-icon green">👥</div>
                <div>
                    <div class="num"><?php echo $total_employees; ?></div>
                    <div class="lbl">মোট কর্মী (লাইভ)</div>
                    <div class="delta pos" style="margin-top:4px;">সক্রিয় <?php echo $active_employees; ?> জন</div>
                </div>
            </div>
            <div class="hd-spark"><canvas id="sparkTotal"></canvas></div>
        </div>

        <div class="hd-card">
            <div class="hd-card-top">
                <div class="hd-icon blue">✅</div>
                <div>
                    <div class="num"><?php echo $present_today; ?></div>
                    <div class="lbl">উপস্থিত কর্মী</div>
                </div>
            </div>
            <div class="delta pos"><?php echo $attendance_rate; ?>% উপস্থিতি</div>
            <div class="hd-spark"><canvas id="sparkPresent"></canvas></div>
        </div>

        <div class="hd-card">
            <div class="hd-card-top">
                <div class="hd-icon orange">⚠️</div>
                <div>
                    <div class="num"><?php echo $absent_today; ?></div>
                    <div class="lbl">আজ অনুপস্থিত</div>
                </div>
            </div>
            <div class="hd-spark"><canvas id="sparkAbsent"></canvas></div>
        </div>

        <div class="hd-card">
            <div class="hd-card-top">
                <div class="hd-icon dark">💰</div>
                <div>
                    <div class="num"><?php echo number_format($paid_this_month, 0); ?></div>
                    <div class="lbl">এই মাসের বেতন খরচ</div>
                </div>
            </div>
            <div class="delta <?php echo $salary_change_pct >= 0 ? 'pos' : 'neg'; ?>">
                <?php echo $salary_change_pct >= 0 ? '+' : ''; ?><?php echo $salary_change_pct; ?>% গত মাসের তুলনায়
            </div>
            <div class="hd-spark"><canvas id="sparkSalary"></canvas></div>
        </div>
    </div>

    <?php if (!empty($dept_labels)): ?>
    <div class="hd-panel">
        <h4>🏢 বিভাগ অনুযায়ী কর্মী</h4>
        <div class="hd-donut-wrap">
            <div class="hd-donut-canvas-box"><canvas id="deptDonut"></canvas></div>
            <div class="hd-legend" id="deptLegend"></div>
        </div>
    </div>
    <?php endif; ?>

    <?php if (!empty($trend_data)): ?>
    <div class="hd-panel">
        <h4>📈 এই মাসের উপস্থিতি ট্রেন্ড (%)</h4>
        <div class="hd-chart-box">
            <canvas id="attendanceTrend"></canvas>
        </div>
    </div>
    <?php endif; ?>

    <div class="hd-section-title">📋 সক্রিয় কর্মী তালিকা (<?php echo $active_employees; ?>)</div>
    <p class="hd-active-meta">উপরের বিভাগ চার্ট ও এই তালিকা একই সক্রিয় কর্মীদের দেখায় — শুধু সর্বশেষ ৫ জন নয়।</p>
    <input type="search" class="hd-active-search" id="hdActiveSearch" placeholder="কোড, নাম, বিভাগ বা পদবী খুঁজুন" autocomplete="off">
    <div class="hd-emp-table-wrap">
        <table class="hd-emp-table" id="hdActiveTable" data-ame-live-roster data-ame-no-page="1">
            <thead>
                <tr>
                    <th>কর্মী আইডি</th>
                    <th>নাম</th>
                    <th>বিভাগ</th>
                    <th>পদবী</th>
                    <th>যোগদান</th>
                    <th class="hd-col-center">অবস্থা</th>
                    <th class="hd-col-center">অ্যাকশন</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($active_employees > 0): ?>
                    <?php foreach ($active_roster as $r):
                        $photo_url = !empty($r['photo']) ? '/uploads/employees/' . rawurlencode((string)$r['photo']) : '/assets/img/user-placeholder.png';
                    ?>
                    <tr>
                        <td><?php echo htmlspecialchars(($r['employee_code'] ?? '') ?: '—', ENT_QUOTES, 'UTF-8'); ?></td>
                        <td>
                            <div class="hd-emp-name-cell">
                                <img class="hd-emp-photo" src="<?php echo htmlspecialchars($photo_url, ENT_QUOTES, 'UTF-8'); ?>" alt="" onerror="this.style.display='none'">
                                <b><?php echo htmlspecialchars((string)$r['name'], ENT_QUOTES, 'UTF-8'); ?></b>
                            </div>
                        </td>
                        <td><?php echo htmlspecialchars(trim((string)($r['dept_name'] ?? '')) ?: 'অনির্দিষ্ট', ENT_QUOTES, 'UTF-8'); ?></td>
                        <td><?php echo htmlspecialchars(trim((string)($r['designation'] ?? '')) ?: '—', ENT_QUOTES, 'UTF-8'); ?></td>
                        <td><?php echo !empty($r['joining_date']) ? date('d M Y', strtotime((string)$r['joining_date'])) : '—'; ?></td>
                        <td class="hd-col-center"><span class="hd-status-badge active">সক্রিয়</span></td>
                        <td class="hd-action-icons hd-col-center">
                            <a href="employee_profile.php?id=<?php echo (int)$r['id']; ?>" title="প্রোফাইল">👁️</a>
                            <a href="employee_edit.php?id=<?php echo (int)$r['id']; ?>" title="এডিট">✏️</a>
                            <a href="pay_salary.php?id=<?php echo (int)$r['id']; ?>" title="বেতন">💰</a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="7" style="text-align:center; padding:20px; color:#999;">সক্রিয় কর্মী নেই। <a href="employee_add.php">নতুন কর্মী যোগ করুন</a></td></tr>
                <?php endif; ?>
            </tbody>
        </table>
        <a class="hd-see-all" href="employee_list.php">সম্পূর্ণ কর্মী তালিকা →</a>
        <a class="hd-archive-link" href="employee_list.php?status=inactive">নিষ্ক্রিয় তালিকা →</a>
        <?php if ($removed_count > 0): ?>
        <a class="hd-archive-link" href="employee_list.php?archive=1">নিষ্ক্রিয় ও আর্কাইভ তালিকা (<?php echo $removed_count; ?>) →</a>
        <?php endif; ?>
    </div>
</div>

<script>
(function () {
    var box = document.getElementById('hdActiveSearch');
    var table = document.getElementById('hdActiveTable');
    if (box && table) {
        box.addEventListener('input', function () {
            var q = (box.value || '').toLowerCase().trim();
            Array.prototype.forEach.call(table.querySelectorAll('tbody tr'), function (tr) {
                var text = (tr.textContent || '').toLowerCase();
                tr.style.display = (!q || text.indexOf(q) >= 0) ? '' : 'none';
            });
        });
    }
})();
(function () {
    if (typeof Chart === 'undefined') { return; }

    function sparkline(id, data, color) {
        const el = document.getElementById(id);
        if (!el || !data || data.length === 0) { return; }
        new Chart(el, {
            type: 'line',
            data: {
                labels: data.map((_, i) => i),
                datasets: [{
                    data: data,
                    borderColor: color,
                    backgroundColor: color + '22',
                    fill: true,
                    tension: 0.4,
                    pointRadius: 0,
                    borderWidth: 2
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false }, tooltip: { enabled: false } },
                scales: { x: { display: false }, y: { display: false } }
            }
        });
    }

    sparkline('sparkTotal', <?php echo json_encode($emp_sparkline); ?>, '#15803d');
    sparkline('sparkPresent', <?php echo json_encode($present_sparkline); ?>, '#15803d');
    sparkline('sparkAbsent', <?php echo json_encode($absent_sparkline); ?>, '#b91c1c');
    sparkline('sparkSalary', <?php echo json_encode($salary_sparkline); ?>, '#0f172a');

    <?php if (!empty($dept_labels)): ?>
    const deptLabels = <?php echo json_encode($dept_labels); ?>;
    const deptCounts = <?php echo json_encode($dept_counts); ?>;
    const deptColors = ['#15803d', '#0f172a', '#b91c1c', '#15803d80', '#0f172a80', '#b91c1c80'];

    const donutEl = document.getElementById('deptDonut');
    if (donutEl) {
        new Chart(donutEl, {
            type: 'doughnut',
            data: {
                labels: deptLabels,
                datasets: [{
                    data: deptCounts,
                    backgroundColor: deptColors,
                    borderWidth: 0
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '68%',
                plugins: { legend: { display: false } }
            }
        });
    }

    const legendBox = document.getElementById('deptLegend');
    if (legendBox) {
        const total = deptCounts.reduce((a, b) => a + b, 0);
        legendBox.innerHTML = deptLabels.map((label, i) => {
            const pct = total > 0 ? Math.round((deptCounts[i] / total) * 100) : 0;
            return '<div class="hd-legend-item"><span><span class="hd-legend-dot" style="background:' + deptColors[i % deptColors.length] + '"></span>' + label + '</span><span>' + deptCounts[i] + ' (' + pct + '%)</span></div>';
        }).join('');
    }
    <?php endif; ?>

    <?php if (!empty($trend_data)): ?>
    const trendEl = document.getElementById('attendanceTrend');
    if (trendEl) {
        new Chart(trendEl, {
            type: 'line',
            data: {
                labels: <?php echo json_encode($trend_labels); ?>,
                datasets: [{
                    label: 'উপস্থিতি %',
                    data: <?php echo json_encode($trend_data); ?>,
                    borderColor: '#15803d',
                    backgroundColor: '#15803d22',
                    fill: true,
                    tension: 0.3,
                    pointRadius: 4,
                    pointBackgroundColor: '#15803d',
                    clip: false
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: {
                    x: { offset: true, ticks: { color: '#0f172a' } },
                    y: { min: 0, max: 100, ticks: { color: '#0f172a', callback: (v) => v + '%' } }
                }
            }
        });
    }
    <?php endif; ?>
})();
</script>

<?php include '../../partials/footer.php'; ?>
