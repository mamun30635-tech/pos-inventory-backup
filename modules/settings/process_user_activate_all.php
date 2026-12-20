<?php
require_once '../../includes/config.php';
require_once '../../includes/user_functions.php';
if (is_file('../../includes/hrm_functions.php')) {
    require_once '../../includes/hrm_functions.php';
}
if (is_file('../../includes/staff_duty.php')) {
    require_once '../../includes/staff_duty.php';
}
admin_only();
require_post();
csrf_verify();

$crew = ['employees' => 0, 'engineers' => 0, 'users' => 0, 'duty' => 0];
if (isset($db) && $db instanceof mysqli && function_exists('ame_staff_activate_everyone')) {
    $crew = ame_staff_activate_everyone($db, true);
}
$_SESSION['ame_staff_crew_1156'] = 1;
$_SESSION['user_flash_ok'] = 1;
$_SESSION['user_flash'] = 'সবাই সক্রিয়: কর্মী ' . (int) ($crew['employees'] ?? 0)
    . ' · ইঞ্জিনিয়ার ' . (int) ($crew['engineers'] ?? 0)
    . ' · লগইন ' . (int) ($crew['users'] ?? 0)
    . ' · আজকের ডিউটি ' . (int) ($crew['duty'] ?? 0)
    . '। কাস্টমার/সাপ্লায়ারের টাকা বদলায়নি।';
header('Location: users.php');
exit;
