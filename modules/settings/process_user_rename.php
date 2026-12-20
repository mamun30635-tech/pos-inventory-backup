<?php
require_once '../../includes/config.php';
require_once '../../includes/user_functions.php';
require_once '../../includes/hrm_functions.php';
require_once '../../includes/staff_duty.php';
require_once '../../includes/staff_rename.php';
admin_only();
ensure_user_schema($db);
require_post();
csrf_verify();

$userId = (int) ($_POST['id'] ?? $_POST['user_id'] ?? 0);
$empId = (int) ($_POST['emp_id'] ?? 0);
$name = trim((string) ($_POST['full_name'] ?? $_POST['name'] ?? ''));
$back = 'users.php';
$filter = strtolower(trim((string) ($_POST['back'] ?? '')));
if (in_array($filter, ['active', 'inactive', 'removed'], true)) {
    $back .= '?status=' . $filter;
}

$result = ame_staff_apply_display_name($db, $empId, $userId, $name);
$_SESSION['user_flash'] = !empty($result['ok'])
    ? ('নাম বদলেছে: ' . $result['name'] . ' — বিক্রয়, হিস্টরি ও কর্মীর কাজ এই নামেই দেখাবে।')
    : (string) ($result['error'] ?? 'নাম বদলায়নি।');
$_SESSION['user_flash_ok'] = !empty($result['ok']);

header('Location: ' . $back);
exit();
