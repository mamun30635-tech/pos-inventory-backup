<?php
require_once '../../includes/config.php';
require_once '../../includes/hrm_functions.php';
require_once '../../includes/leave_functions.php';
// এখন থেকে এই পেজ admin_only() দিয়ে নয়, config.php-এর ame_enforce_page_permission() → m-hrm গ্রানুলার পারমিশন দিয়ে সুরক্ষিত (মালিকের অনুরোধে — "কর্মী" পারমিশন থাকা অন্যান্য ইউজারও এই পুরো মডিউল ব্যবহার করতে পারবেন)।
ensure_hrm_schema($db);
ensure_leave_schema($db);
include '../../partials/header.php';

$id = (int)($_GET['id'] ?? 0);

$stmt = $db->prepare(
    "SELECT e.*, d.dept_name
     FROM employees e
     LEFT JOIN departments d ON e.department_id = d.id
     WHERE e.id = ?"
);
$stmt->bind_param("i", $id);
$stmt->execute();
$e = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$e) {
    die('❌ কর্মী পাওয়া যায়নি। <a href="employee_list.php">ফিরে যান</a>');
}

$photo_url = !empty($e['photo'])
    ? '/uploads/employees/' . rawurlencode($e['photo'])
    : '/assets/img/user-placeholder.png';
$is_active = ($e['status'] ?? 'active') === 'active';

// এই কর্মীর মোট প্রদত্ত বেতনের হিসাব
$total_paid = 0;
$paid_res = $db->prepare("SELECT SUM(amount) AS total FROM salaries WHERE employee_id = ?");
$paid_res->bind_param("i", $id);
$paid_res->execute();
$total_paid = (float)($paid_res->get_result()->fetch_assoc()['total'] ?? 0);
$paid_res->close();

$leave_days_this_year = get_employee_leave_days_this_year($db, $id);
?>
<style>
    .eprof-wrap { padding: 15px; }
    .eprof-card { background:#fff; border-radius:14px; max-width:600px; margin:0 auto; overflow:hidden; box-shadow:0 4px 15px rgba(0,0,0,0.08); }
    .eprof-topbar { display:flex; height:6px; }
    .eprof-topbar span { flex:1; }
    .eprof-c1{background:#EFE6D4;} .eprof-c2{background:#EFE6D4;} .eprof-c3{background:#fff; border-top:1px solid #eee;}
    .eprof-header { text-align:center; padding:25px 15px 15px; }
    .eprof-photo { width:90px; height:90px; border-radius:50%; object-fit:cover; border:3px solid #2E7D32; margin-bottom:10px; }
    .eprof-header h3 { margin:0; font-size:19px; color:#111; }
    .eprof-header small { color:#666; font-size:12px; }
    .eprof-badge {
        display:inline-block; margin-top:8px; padding:4px 12px; border-radius:20px;
        font-size:11px; font-weight:700;
    }
    .eprof-row { display:flex; justify-content:space-between; padding:12px 22px; border-bottom:1px solid #f2f2f2; font-size:14px; }
    .eprof-row span:first-child { color:#666; }
    .eprof-row span:last-child { font-weight:700; color:#111; }
    .eprof-actions { display:flex; gap:10px; padding:18px 22px; }
    .eprof-actions a {
        flex:1; text-align:center; padding:12px; border-radius:10px; text-decoration:none;
        font-weight:700; font-size:13px;
    }
</style>

<div class="eprof-wrap">
    <div class="eprof-card">
        <div class="eprof-topbar"><span class="eprof-c1"></span><span class="eprof-c2"></span><span class="eprof-c3"></span></div>
        <div class="eprof-header">
            <img src="<?php echo htmlspecialchars($photo_url, ENT_QUOTES, 'UTF-8'); ?>" class="eprof-photo" onerror="this.style.display='none'">
            <h3><?php echo htmlspecialchars($e['name'], ENT_QUOTES, 'UTF-8'); ?></h3>
            <small><?php echo htmlspecialchars($e['designation'], ENT_QUOTES, 'UTF-8'); ?></small><br>
            <span class="eprof-badge" style="background:<?php echo $is_active ? '#E8F5E9' : '#FFEBEE'; ?>; color:<?php echo $is_active ? '#1B5E20' : '#B71C1C'; ?>;">
                <?php echo $is_active ? '● সক্রিয়' : '● নিষ্ক্রিয়'; ?>
            </span>
        </div>

        <div class="eprof-row"><span>কর্মী ID</span><span><?php echo htmlspecialchars($e['employee_code'] ?? '-', ENT_QUOTES, 'UTF-8'); ?></span></div>
        <div class="eprof-row"><span>মোবাইল</span><span><?php echo htmlspecialchars($e['phone'], ENT_QUOTES, 'UTF-8'); ?></span></div>
        <div class="eprof-row"><span>ঠিকানা</span><span><?php echo htmlspecialchars($e['address'] ?: '-', ENT_QUOTES, 'UTF-8'); ?></span></div>
        <div class="eprof-row"><span>বিভাগ</span><span><?php echo htmlspecialchars($e['dept_name'] ?: '-', ENT_QUOTES, 'UTF-8'); ?></span></div>
        <div class="eprof-row"><span>যোগদানের তারিখ</span><span><?php echo !empty($e['joining_date']) ? date('d M Y', strtotime($e['joining_date'])) : '-'; ?></span></div>
        <div class="eprof-row">
            <span>বেতন</span>
            <span><?php
                $prof_mode = function_exists('ame_staff_pay_mode') ? ame_staff_pay_mode($e) : ((($e['salary_type'] ?? '') === 'daily') ? 'daily' : 'percentage');
                echo $prof_mode === 'daily'
                    ? (number_format((float)$e['salary'], 2) . ' ৳ / দিন')
                    : (rtrim(rtrim(number_format((float)($e['service_share_percent'] ?? 50), 2), '0'), '.') . '% পার্সেন্ট');
            ?></span>
        </div>
        <div class="eprof-row"><span>সার্ভিস ভাগ</span><span><?php echo rtrim(rtrim(number_format((float)($e['service_share_percent'] ?? 50), 2), '0'), '.'); ?>%</span></div>
        <div class="eprof-row"><span>বাকি সার্ভিস ভাগ</span><span><?php echo number_format(get_pending_commission($db, $id), 2); ?> ৳</span></div>
        <div class="eprof-row"><span>সাবেক অগ্রিম (ওল্ড)</span><span style="color:#c2410c;">৳ <?php echo number_format(ame_employee_advance_balance($db, $id), 2); ?></span></div>
        <div class="eprof-row"><span>মোট প্রদত্ত বেতন (সর্বমোট)</span><span><?php echo number_format($total_paid, 2); ?> ৳</span></div>
        <div class="eprof-row"><span>এই বছরের অনুমোদিত ছুটি</span><span><?php echo $leave_days_this_year; ?> দিন</span></div>

        <?php
        $login_account = get_employee_login($db, $id);
        ?>
        <div class="eprof-row" style="display:block;">
            <span style="display:block; margin-bottom:8px;">🔐 লগইন একাউন্ট</span>
            <?php if ($login_account): ?>
                <div style="display:flex; justify-content:space-between; align-items:center; background:#F5F5F5; padding:10px; border-radius:8px;">
                    <div>
                        <b><?php echo htmlspecialchars($login_account['username'], ENT_QUOTES, 'UTF-8'); ?></b><br>
                        <small style="color:<?php echo $login_account['status'] ? '#1B5E20' : '#B71C1C'; ?>;">
                            <?php echo $login_account['status'] ? '● সক্রিয়' : '● বন্ধ'; ?>
                        </small>
                    </div>
                    <a href="employee_login.php?id=<?php echo (int)$id; ?>" style="font-size:12px; font-weight:700; color:#1565C0; text-decoration:none; border:1px solid; padding:5px 10px; border-radius:6px;">পরিবর্তন</a>
                </div>
            <?php else: ?>
                <a href="employee_login.php?id=<?php echo (int)$id; ?>" style="display:block; text-align:center; background:#EFE6D4; color:#3D2A12; padding:10px; border-radius:8px; text-decoration:none; font-weight:700; font-size:13px; border:1px solid #D4C4A8;">
                    ➕ লগইন একাউন্ট তৈরি করুন
                </a>
            <?php endif; ?>
        </div>

        <div class="eprof-actions">
            <a href="employee_edit.php?id=<?php echo (int)$e['id']; ?>" style="background:#FFF3E0; color:#EF6C00;">✏️ এডিট করুন</a>
            <a href="pay_salary.php?id=<?php echo (int)$e['id']; ?>" style="background:#15803d; color:#fff;">💰 বেতন সাবমিট</a>
            <a href="advance_ledger.php?id=<?php echo (int)$e['id']; ?>" style="background:#FFF7ED; color:#C2410C;">🌅 অগ্রিম খাতা</a>
        </div>
        <div class="eprof-actions" style="padding-top:0;">
            <a href="work_ledger.php?id=<?php echo (int)$e['id']; ?>" style="background:#E3F2FD; color:#1565C0;">🏠 কাজের হিসাব</a>
            <a href="worker_statement.php?id=<?php echo (int)$e['id']; ?>" style="background:#F3E5F5; color:#6A1B9A;">📄 সার্ভিস স্টেটমেন্ট</a>
        </div>
    </div>
</div>
<?php include '../../partials/footer.php'; ?>
