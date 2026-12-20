<?php
require_once 'includes/config.php';
require_once 'includes/super_admin_login_otp.php';
require_once 'includes/login_session.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: /login.php?otp=1');
    exit();
}

$session_token = $_SESSION['csrf_token'] ?? '';
$posted_token = $_POST['csrf_token'] ?? '';
if (empty($session_token) || !hash_equals($session_token, $posted_token)) {
    $_SESSION['login_notice'] = 'Security Error: মেয়াদের সময় শেষ।';
    header('Location: /login.php?otp=1');
    exit();
}

$action = strtolower(trim((string) ($_POST['action'] ?? 'verify')));

if ($action === 'resend') {
    $res = ame_sa_otp_resend($db);
    $_SESSION['login_notice'] = !empty($res['ok']) ? 'নতুন OTP পাঠানো হয়েছে।' : (string) ($res['error'] ?? 'পাঠানো যায়নি।');
    header('Location: /login.php?otp=1');
    exit();
}

$otp = trim((string) ($_POST['otp'] ?? ''));
$result = ame_sa_otp_verify_submitted($db, $otp);
if (!$result['ok']) {
    $_SESSION['login_notice'] = (string) ($result['error'] ?? 'ভুল কোড।');
    header('Location: /login.php?otp=1');
    exit();
}

$row = $result['row'];
ame_login_finish_session($db, $row, '', true, true);

if (function_exists('log_activity')) {
    log_activity('SuperAdmin OTP login', 'Security', (string) ($row['username'] ?? ''), [
        'action_type' => 'sa_otp_ok',
        'entity_type' => 'user',
        'entity_id' => (string) (int) ($row['id'] ?? 0),
    ]);
}

if (!empty($_SESSION['must_change_password'])) {
    header('Location: /modules/settings/change_password.php?required=1');
    exit();
}

header('Location: /modules/settings/super_admin.php');
exit();