<?php
require_once 'includes/config.php';
require_once 'includes/super_admin.php';
require_once 'includes/super_admin_login_otp.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: /login_super_email.php');
    exit();
}

$session_token = $_SESSION['csrf_token'] ?? '';
$posted_token = $_POST['csrf_token'] ?? '';
if ($session_token === '' || !hash_equals($session_token, $posted_token)) {
    $_SESSION['sa_login_notice'] = 'নিরাপত্তা যাচাই ব্যর্থ। আবার চেষ্টা করুন।';
    header('Location: /super_admin_login.php');
    exit();
}

$pending = ame_sa_otp_need_email_valid();
if ($pending === null) {
    $_SESSION['sa_login_notice'] = 'প্রথমে সুপার অ্যাডমিন ইউজার ও পাসওয়ার্ড দিন।';
    header('Location: /super_admin_login.php');
    exit();
}

$mail = trim((string) ($_POST['otp_email'] ?? ''));
$err = ame_sa_otp_save_email($db, $mail);
if ($err !== '') {
    $_SESSION['sa_login_notice'] = $err;
    header('Location: /login_super_email.php');
    exit();
}

$uid = (int) $pending['uid'];
$stmt = $db->prepare('SELECT * FROM users WHERE id = ? AND is_super_admin = 1 LIMIT 1');
if (!$stmt) {
    $_SESSION['sa_login_notice'] = 'সার্ভার ত্রুটি।';
    header('Location: /super_admin_login.php');
    exit();
}
$stmt->bind_param('i', $uid);
$stmt->execute();
$row = $stmt->get_result()->fetch_assoc();
$stmt->close();
if (!$row) {
    unset($_SESSION['sa_otp_need_email']);
    $_SESSION['sa_login_notice'] = 'অ্যাকাউন্ট পাওয়া যায়নি।';
    header('Location: /super_admin_login.php');
    exit();
}

$begin = ame_sa_otp_begin_after_password($db, $row);
if (!empty($begin['need_email'])) {
    $_SESSION['sa_login_notice'] = (string) ($begin['error'] ?? 'জিমেইল সেট হয়নি।');
    header('Location: /login_super_email.php');
    exit();
}
if (empty($begin['ok'])) {
    $_SESSION['sa_login_notice'] = (string) ($begin['error'] ?? 'OTP পাঠানো যায়নি।');
    header('Location: /login_super_email.php');
    exit();
}

header('Location: /login.php?otp=1');
exit();
