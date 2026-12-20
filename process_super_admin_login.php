<?php
require_once 'includes/config.php';
require_once 'includes/super_admin.php';
require_once 'includes/super_admin_login_otp.php';
require_once 'includes/login_lockout.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: /super_admin_login.php');
    exit();
}

$session_token = $_SESSION['csrf_token'] ?? '';
$posted_token = $_POST['csrf_token'] ?? '';
if ($session_token === '' || !hash_equals($session_token, $posted_token)) {
    $_SESSION['sa_login_notice'] = 'নিরাপত্তা যাচাই ব্যর্থ। আবার চেষ্টা করুন।';
    header('Location: /super_admin_login.php');
    exit();
}

$user = trim((string) ($_POST['username'] ?? ''));
$pass = (string) ($_POST['password'] ?? '');
$fail = 'ইউজার অথবা পাসওয়ার্ড সঠিক নয়।';

$blocked = function_exists('ame_login_guard') ? ame_login_guard($db, $user) : null;
if ($blocked !== null) {
    $_SESSION['sa_login_notice'] = $blocked;
    header('Location: /super_admin_login.php');
    exit();
}

try {
    ame_super_admin_ensure_column($db);
    $stmt = $db->prepare('SELECT * FROM users WHERE username = ? LIMIT 1');
    if (!$stmt) {
        throw new RuntimeException('db');
    }
    $stmt->bind_param('s', $user);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    $okUser = $row
        && (int) ($row['status'] ?? 1) === 1
        && empty($row['removed_at'])
        && empty($row['purged_at'])
        && (int) ($row['is_super_admin'] ?? 0) === 1
        && password_verify($pass, (string) ($row['password'] ?? ''));

    if (!$okUser) {
        if (function_exists('ame_login_record')) {
            ame_login_record($db, $user, false);
        }
        $_SESSION['sa_login_notice'] = $fail;
        header('Location: /super_admin_login.php');
        exit();
    }

    if (function_exists('ame_login_record')) {
        ame_login_record($db, $user, true);
    }

    $begin = ame_sa_otp_begin_after_password($db, $row);
    if (is_array($begin) && !empty($begin['need_email'])) {
        header('Location: /login.php?otp=1');
        exit();
    }
    if (is_array($begin) && empty($begin['ok'])) {
        $_SESSION['sa_login_notice'] = (string) ($begin['error'] ?? 'OTP পাঠানো যায়নি।');
        header('Location: /login.php?otp=1');
        exit();
    }
    if ($begin === false) {
        $_SESSION['login_notice'] = 'OTP পাঠানো যায়নি।';
        header('Location: /login.php');
        exit();
    }
    header('Location: /login.php?otp=1');
    exit();
} catch (Throwable $e) {
    error_log('SA login: ' . $e->getMessage());
    $_SESSION['sa_login_notice'] = 'সার্ভার ত্রুটি। পরে চেষ্টা করুন।';
    header('Location: /super_admin_login.php');
    exit();
}
