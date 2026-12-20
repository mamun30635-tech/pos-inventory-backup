<?php
require_once '../../includes/config.php';
require_once '../../includes/hrm_functions.php';
// এখন থেকে এই পেজ admin_only() দিয়ে নয়, config.php-এর ame_enforce_page_permission() → m-hrm গ্রানুলার পারমিশন দিয়ে সুরক্ষিত (মালিকের অনুরোধে — "কর্মী" পারমিশন থাকা অন্যান্য ইউজারও এই পুরো মডিউল ব্যবহার করতে পারবেন)।
ensure_hrm_schema($db);
include '../../partials/header.php';

$departments = $db->query("SELECT * FROM departments ORDER BY id DESC");
$positions = $db->query("SELECT * FROM positions ORDER BY id DESC");
?>
<style>
    .dp-wrap { padding: 15px; }
    .dp-card { background:#fff; border-radius:14px; margin-bottom:15px; overflow:hidden; box-shadow:0 4px 15px rgba(0,0,0,0.08); }
    .dp-topbar { display:flex; height:6px; }
    .dp-topbar span { flex:1; }
    .dp-c1{background:#EFE6D4;} .dp-c2{background:#EFE6D4;} .dp-c3{background:#fff; border-top:1px solid #eee;}
    .dp-header { padding:18px 20px 5px; }
    .dp-header h3 { margin:0; font-size:16px; color:#1B5E20; }
    .dp-body { padding:5px 20px 20px; }
    .dp-field label { display:block; font-weight:700; font-size:12px; color:#333; margin-bottom:6px; }
    .dp-field input {
        width:100%; box-sizing:border-box; padding:11px 13px; border:1.5px solid #ddd;
        border-radius:10px; font-size:14px; background:#fafafa; margin-bottom:10px;
    }
    .dp-field input:focus { outline:none; border-color:#2E7D32; background:#fff; }
    .dp-save-btn {
        width:100%; padding:12px; border:1px solid #D4C4A8; border-radius:10px; background:#EFE6D4; color:#3D2A12;
        font-weight:700; font-size:14px; cursor:pointer;
    }
    .dp-list-card { background:#fff; border-radius:14px; overflow:hidden; box-shadow:0 4px 15px rgba(0,0,0,0.08); margin-bottom:15px; }
    .dp-row {
        display:flex; align-items:center; justify-content:space-between;
        padding:13px 18px; border-bottom:1px solid #f2f2f2;
    }
    .dp-row:last-child { border-bottom:none; }
    .dp-row-name { font-weight:700; font-size:14px; color:#111; }
    .dp-row-count { font-size:11px; color:#888; }
    .dp-actions { display:flex; gap:6px; align-items:center; }
    .dp-badge {
        padding:4px 10px; border-radius:14px; font-size:11px; font-weight:700; text-decoration:none;
        border:none; cursor:pointer;
    }
    .dp-badge.active { background:#E8F5E9; color:#1B5E20; }
    .dp-badge.inactive { background:#FFEBEE; color:#B71C1C; }
    .dp-edit-btn {
        padding:4px 10px; border-radius:8px; font-size:11px; font-weight:700;
        color:#1565C0; border:1px solid #1565C0; text-decoration:none; background:#fff;
    }
</style>

<div class="dp-wrap">
    <!-- বিভাগ যোগ/এডিট -->
    <div class="dp-card">
        <div class="dp-topbar"><span class="dp-c1"></span><span class="dp-c2"></span><span class="dp-c3"></span></div>
        <div class="dp-header"><h3 id="dept-form-title">🏢 নতুন বিভাগ যোগ করুন</h3></div>
        <div class="dp-body">
            <form action="process_department.php" method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8'); ?>">
                <input type="hidden" name="action" id="dept-action" value="add">
                <input type="hidden" name="id" id="dept-id" value="">

                <div class="dp-field">
                    <label>বিভাগের নাম</label>
                    <input type="text" name="dept_name" id="dept-name-input" placeholder="যেমন: সেলস, একাউন্টস, ইঞ্জিনিয়ারিং" required>
                </div>

                <button type="submit" id="dept-submit-btn" class="dp-save-btn">✅ বিভাগ সেভ করুন</button>
            </form>
        </div>
    </div>

    <!-- বিভাগ তালিকা -->
    <div class="dp-list-card">
        <?php if ($departments && $departments->num_rows > 0): ?>
            <?php while ($d = $departments->fetch_assoc()):
                $is_active = ($d['status'] ?? 'active') === 'active';
            ?>
            <div class="dp-row">
                <div>
                    <div class="dp-row-name"><?php echo htmlspecialchars($d['dept_name'], ENT_QUOTES, 'UTF-8'); ?></div>
                    <div class="dp-row-count"><?php echo get_department_employee_count($db, (int)$d['id']); ?> জন সক্রিয় কর্মী</div>
                </div>
                <div class="dp-actions">
                    <a href="javascript:void(0)" class="dp-edit-btn" onclick="ameEditDept(<?php echo (int)$d['id']; ?>, <?php echo htmlspecialchars(esc_js($d['dept_name']), ENT_QUOTES, 'UTF-8'); ?>)">এডিট</a>
                    <form method="post" action="process_department.php" style="margin:0;"><?php echo csrf_field(); ?><input type="hidden" name="action" value="toggle_status"><input type="hidden" name="id" value="<?php echo (int)$d['id']; ?>"><button type="submit" class="dp-badge <?php echo $is_active ? 'active' : 'inactive'; ?>"><?php echo $is_active ? 'সক্রিয়' : 'নিষ্ক্রিয়'; ?></button></form>
                </div>
            </div>
            <?php endwhile; ?>
        <?php else: ?>
            <div class="dp-row" style="justify-content:center; color:#999;">এখনো কোনো বিভাগ যোগ করা হয়নি।</div>
        <?php endif; ?>
    </div>

    <!-- পদ যোগ/এডিট -->
    <div class="dp-card">
        <div class="dp-topbar"><span class="dp-c1"></span><span class="dp-c2"></span><span class="dp-c3"></span></div>
        <div class="dp-header"><h3 id="pos-form-title">🧑‍💼 নতুন পদ যোগ করুন</h3></div>
        <div class="dp-body">
            <form action="process_position.php" method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8'); ?>">
                <input type="hidden" name="action" id="pos-action" value="add">
                <input type="hidden" name="id" id="pos-id" value="">

                <div class="dp-field">
                    <label>পদের নাম</label>
                    <input type="text" name="position_name" id="pos-name-input" placeholder="যেমন: ম্যানেজার, সেলসম্যান, ইঞ্জিনিয়ার" required>
                </div>

                <button type="submit" id="pos-submit-btn" class="dp-save-btn">✅ পদ সেভ করুন</button>
            </form>
        </div>
    </div>

    <!-- পদ তালিকা -->
    <div class="dp-list-card">
        <?php if ($positions && $positions->num_rows > 0): ?>
            <?php while ($p = $positions->fetch_assoc()):
                $is_active = ($p['status'] ?? 'active') === 'active';
            ?>
            <div class="dp-row">
                <div>
                    <div class="dp-row-name"><?php echo htmlspecialchars($p['position_name'], ENT_QUOTES, 'UTF-8'); ?></div>
                    <div class="dp-row-count"><?php echo get_position_employee_count($db, $p['position_name']); ?> জন সক্রিয় কর্মী</div>
                </div>
                <div class="dp-actions">
                    <a href="javascript:void(0)" class="dp-edit-btn" onclick="ameEditPos(<?php echo (int)$p['id']; ?>, <?php echo htmlspecialchars(esc_js($p['position_name']), ENT_QUOTES, 'UTF-8'); ?>)">এডিট</a>
                    <form method="post" action="process_position.php" style="margin:0;"><?php echo csrf_field(); ?><input type="hidden" name="action" value="toggle_status"><input type="hidden" name="id" value="<?php echo (int)$p['id']; ?>"><button type="submit" class="dp-badge <?php echo $is_active ? 'active' : 'inactive'; ?>"><?php echo $is_active ? 'সক্রিয়' : 'নিষ্ক্রিয়'; ?></button></form>
                </div>
            </div>
            <?php endwhile; ?>
        <?php else: ?>
            <div class="dp-row" style="justify-content:center; color:#999;">এখনো কোনো পদ যোগ করা হয়নি।</div>
        <?php endif; ?>
    </div>
</div>

<script>
function ameEditDept(id, name) {
    document.getElementById('dept-form-title').textContent = '✏️ বিভাগ এডিট করুন';
    document.getElementById('dept-action').value = 'edit';
    document.getElementById('dept-id').value = id;
    document.getElementById('dept-name-input').value = name;
    document.getElementById('dept-submit-btn').textContent = '💾 পরিবর্তন সেভ করুন';
    document.getElementById('dept-form-title').scrollIntoView({ behavior: 'smooth', block: 'start' });
}

function ameEditPos(id, name) {
    document.getElementById('pos-form-title').textContent = '✏️ পদ এডিট করুন';
    document.getElementById('pos-action').value = 'edit';
    document.getElementById('pos-id').value = id;
    document.getElementById('pos-name-input').value = name;
    document.getElementById('pos-submit-btn').textContent = '💾 পরিবর্তন সেভ করুন';
    document.getElementById('pos-form-title').scrollIntoView({ behavior: 'smooth', block: 'start' });
}
</script>

<?php include '../../partials/footer.php'; ?>
