<?php
require_once '../../includes/config.php';
require_once '../../includes/hrm_functions.php';
ensure_hrm_schema($db);

$departments = $db->query("SELECT id, dept_name FROM departments WHERE status='active' ORDER BY dept_name ASC");
$positions = @$db->query("SELECT position_name FROM positions WHERE status='active' ORDER BY position_name ASC");
if (!$positions) {
    $positions = $db->query("SELECT position_name FROM positions ORDER BY position_name ASC");
}

include '../../partials/header.php';
?>
<link rel="stylesheet" href="/assets/css/emp-desk.css?v=<?php echo htmlspecialchars(AME_ASSET_VERSION, ENT_QUOTES, 'UTF-8'); ?>">
<style>
.emp-form { max-width:720px; margin:0 auto; padding:12px 10px 40px; }
.emp-form h1 { margin:0 0 6px; font-size:22px; color:#0b1e4d; }
.emp-form p { margin:0 0 14px; color:#64748b; font-size:13px; }
.emp-form .card { background:#fff; border:1px solid #e2e8f0; border-radius:16px; padding:16px; display:grid; gap:12px; }
.emp-form label { display:block; font-size:12px; font-weight:700; color:#475569; margin-bottom:4px; }
.emp-form input, .emp-form select, .emp-form textarea { width:100%; box-sizing:border-box; padding:10px; border:1.5px solid #cbd5e1; border-radius:10px; }
.emp-grid { display:grid; grid-template-columns:1fr 1fr; gap:12px; }
.emp-nav { display:flex; gap:8px; flex-wrap:wrap; margin-bottom:12px; }
.emp-nav a { background:#EFE6D4; color:#3D2A12; text-decoration:none; padding:8px 12px; border-radius:8px; font-weight:700; font-size:13px; border:1px solid #D4C4A8; }
.emp-save { background:#EFE6D4; color:#3D2A12; border:1px solid #D4C4A8; padding:12px 16px; border-radius:10px; font-weight:800; cursor:pointer; }
@media (max-width:700px) { .emp-grid { grid-template-columns:1fr; } }
</style>
<div class="emp-form emp-desk-wrap">
    <div class="emp-nav">
        <a href="index.php">ড্যাশবোর্ড</a>
        <a href="employee_list.php">কর্মী তালিকা</a>
    </div>
    <h1>নতুন কর্মী</h1>
    <p>নাম, বেতনের ধরন ও স্ট্যাটাস এখানে সেভ হবে। গ্রাহক/সাপ্লায়ার খাতা ছুঁবে না।</p>
    <form class="card emp-desk" action="process_employee.php" method="post" enctype="multipart/form-data">
        <?php echo csrf_field(); ?>
        <div class="emp-grid">
            <div><label>নাম</label><input name="name" required maxlength="120"></div>
            <div><label>মোবাইল</label><input name="phone" required maxlength="30"></div>
        </div>
        <div><label>ঠিকানা</label><textarea name="address" rows="2"></textarea></div>
        <div class="emp-grid">
            <div>
                <label>পদবি</label>
                <input name="designation" list="emp-positions" required>
                <datalist id="emp-positions">
                    <?php if ($positions): while ($p = $positions->fetch_assoc()): ?>
                    <option value="<?php echo htmlspecialchars((string)$p['position_name'], ENT_QUOTES, 'UTF-8'); ?>">
                    <?php endwhile; endif; ?>
                </datalist>
            </div>
            <div>
                <label>বিভাগ</label>
                <select name="department_id">
                    <option value="">—</option>
                    <?php if ($departments): while ($d = $departments->fetch_assoc()): ?>
                    <option value="<?php echo (int)$d['id']; ?>"><?php echo htmlspecialchars((string)$d['dept_name'], ENT_QUOTES, 'UTF-8'); ?></option>
                    <?php endwhile; endif; ?>
                </select>
            </div>
        </div>
        <div class="emp-grid">
            <div>
                <label>বেতনের ধরন</label>
                <select name="payment_type" id="payType" onchange="empPayToggle()">
                    <option value="percentage">পার্সেন্ট — কাজের বিলের ভাগ</option>
                    <option value="daily">নির্ধারিত বেতন — দৈনিক হার</option>
                </select>
            </div>
            <div id="shareWrap">
                <label>সার্ভিস ভাগ (%)</label>
                <input name="service_share_percent" id="shareIn" type="number" step="0.01" min="0" max="100" value="50">
            </div>
            <div id="salaryWrap" style="display:none;">
                <label>দৈনিক নির্ধারিত বেতন (৳)</label>
                <input name="salary" id="salaryIn" type="number" step="0.01" min="0" value="0">
            </div>
        </div>
        <div class="emp-grid">
            <div><label>যোগদানের তারিখ</label><input type="date" name="joining_date" value="<?php echo date('Y-m-d'); ?>"></div>
            <div>
                <label>স্ট্যাটাস</label>
                <select name="status">
                    <option value="active">সক্রিয়</option>
                    <option value="inactive">নিষ্ক্রিয়</option>
                </select>
            </div>
        </div>
        <div class="emp-grid">
            <div><label>কর্মী ID (খালি রাখলে অটো)</label><input name="employee_code" maxlength="40"></div>
            <div><label>ছবি</label><input type="file" name="photo" accept="image/jpeg,image/png,image/webp"></div>
        </div>
        <button class="emp-save" type="submit">কর্মী সেভ করুন</button>
    </form>
</div>
<script>
function empPayToggle() {
    var daily = document.getElementById('payType').value === 'daily';
    document.getElementById('shareWrap').style.display = daily ? 'none' : '';
    document.getElementById('salaryWrap').style.display = daily ? '' : 'none';
}
empPayToggle();
</script>
<?php include '../../partials/footer.php'; ?>
