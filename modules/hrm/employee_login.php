<?php
require_once '../../includes/config.php';
require_once '../../includes/hrm_functions.php';
admin_only();
ensure_hrm_schema($db);
include '../../partials/header.php';

$id = (int)($_GET['id'] ?? 0);

$stmt = $db->prepare("SELECT id, name, employee_code FROM employees WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$emp = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$emp) {
    die('❌ কর্মচারী পাওয়া যায়নি। <a href="employee_list.php">ফিরে যান</a>');
}

$login = get_employee_login($db, $id);

// নতুন একাউন্টের জন্য একটা সম্ভাব্য username সাজেস্ট করা (নাম থেকে)
$suggested_username = '';
if (!$login) {
    $suggested_username = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', $emp['name']));
    if ($suggested_username === '') {
        $suggested_username = 'staff' . $id;
    }
}
?>
<style>
    .elg-wrap { padding: 15px; }
    .elg-card { background:#fff; border-radius:14px; max-width:600px; margin:0 auto; overflow:hidden; box-shadow:0 4px 15px rgba(0,0,0,0.08); }
    .elg-topbar { display:flex; height:6px; }
    .elg-topbar span { flex:1; }
    .elg-c1{background:#EFE6D4;} .elg-c2{background:#EFE6D4;} .elg-c3{background:#fff; border-top:1px solid #eee;}
    .elg-header { text-align:center; padding:22px 15px 15px; }
    .elg-header h3 { margin:0; font-size:18px; color:#1B5E20; }
    .elg-body { padding:5px 22px 25px; }
    .elg-field { margin-bottom:16px; }
    .elg-field label { display:block; font-weight:700; font-size:13px; color:#111; margin-bottom:6px; }
    .elg-field input { width:100%; box-sizing:border-box; padding:12px 14px; border:1.5px solid #ddd; border-radius:10px; font-size:14px; background:#fafafa; }
    .elg-save-btn { width:100%; padding:14px; margin-top:8px; border:1px solid #D4C4A8; border-radius:10px; background:#EFE6D4; color:#3D2A12; font-weight:700; font-size:15px; cursor:pointer; }
    .elg-danger-btn { width:100%; padding:12px; margin-top:10px; border:1.5px solid #B71C1C; border-radius:10px; background:#fff; color:#B71C1C; font-weight:700; text-align:center; text-decoration:none; display:block; }
</style>

<div class="elg-wrap">
    <div class="elg-card">
        <div class="elg-topbar"><span class="elg-c1"></span><span class="elg-c2"></span><span class="elg-c3"></span></div>
        <div class="elg-header">
            <h3>🔐 লগইন একাউন্ট — <?php echo htmlspecialchars($emp['name'], ENT_QUOTES, 'UTF-8'); ?></h3>
        </div>

        <div class="elg-body">
            <?php if ($login): ?>
                <p style="font-size:13px; color:#666;">এই কর্মীর একাউন্ট: <b><?php echo htmlspecialchars($login['username'], ENT_QUOTES, 'UTF-8'); ?></b></p>

                <form action="process_employee_login.php" method="POST">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8'); ?>">
                    <input type="hidden" name="action" value="reset_password">
                    <input type="hidden" name="employee_id" value="<?php echo (int)$id; ?>">

                    <div class="elg-field">
                        <label>নতুন পাসওয়ার্ড</label>
                        <input type="text" name="password" placeholder="<?php echo htmlspecialchars(ame_password_policy_hint(), ENT_QUOTES, 'UTF-8'); ?>" required minlength="8">
                    </div>
                    <button type="submit" class="elg-save-btn">🔑 পাসওয়ার্ড পরিবর্তন করুন</button>
                </form>

                <form action="process_employee_login.php" method="POST" onsubmit="return confirm('একাউন্টের স্ট্যাটাস পরিবর্তন করতে চান?');">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8'); ?>">
                    <input type="hidden" name="action" value="toggle_status">
                    <input type="hidden" name="employee_id" value="<?php echo (int)$id; ?>">
                    <button type="submit" class="elg-danger-btn" style="border:none; cursor:pointer;">
                        <?php echo $login['status'] ? '⛔ একাউন্ট বন্ধ করুন' : '✅ একাউন্ট চালু করুন'; ?>
                    </button>
                </form>
            <?php else: ?>
                <form action="process_employee_login.php" method="POST">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8'); ?>">
                    <input type="hidden" name="action" value="create">
                    <input type="hidden" name="employee_id" value="<?php echo (int)$id; ?>">

                    <div class="elg-field">
                        <label>ইউজারনেম</label>
                        <input type="text" name="username" value="<?php echo htmlspecialchars($suggested_username, ENT_QUOTES, 'UTF-8'); ?>" required>
                    </div>

                    <div class="elg-field">
                        <label>পাসওয়ার্ড</label>
                        <input type="text" name="password" placeholder="<?php echo htmlspecialchars(ame_password_policy_hint(), ENT_QUOTES, 'UTF-8'); ?>" required minlength="8">
                    </div>

                    <button type="submit" class="elg-save-btn">✅ একাউন্ট তৈরি করুন</button>
                </form>
            <?php endif; ?>
        </div>
    </div>
</div>
<?php include '../../partials/footer.php'; ?>
