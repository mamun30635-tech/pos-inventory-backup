<?php
require_once '../../includes/config.php';
require_once '../../includes/easy_update_functions.php';
require_once '../../includes/update_backup_functions.php';

admin_only();
if (function_exists('ame_require_owner_platform_tools')) {
    ame_require_owner_platform_tools();
}
ame_easy_update_boot_limits();

function eus_fail(string $msg): void
{
    header('Location: easy_update.php?single_error=' . rawurlencode($msg));
    exit();
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Location: easy_update.php');
    exit();
}

csrf_verify();

$rel = trim((string)($_POST['target_path'] ?? ''));
if ($rel === '') {
    eus_fail('সাইটে ফাইলের পাথ লিখুন — যেমন assets/css/library-desk.css');
}

$err = (int)($_FILES['single_file']['error'] ?? UPLOAD_ERR_NO_FILE);
if ($err === UPLOAD_ERR_NO_FILE || empty($_FILES['single_file']['tmp_name'])) {
    eus_fail('আপডেট করার সম্পূর্ণ ফাইল বাছুন।');
}
if ($err === UPLOAD_ERR_INI_SIZE || $err === UPLOAD_ERR_FORM_SIZE) {
    eus_fail('ফাইল খুব বড়। ৮ MB-এর কম রাখুন।');
}
if ($err !== UPLOAD_ERR_OK || !is_uploaded_file($_FILES['single_file']['tmp_name'])) {
    eus_fail('ফাইল আপলোড হয়নি। আবার চেষ্টা করুন।');
}

$root = dirname(__DIR__, 2);
if (session_status() === PHP_SESSION_ACTIVE) {
    session_write_close();
}

$result = ame_easy_update_apply_single_file($root, $rel, (string)$_FILES['single_file']['tmp_name'], $db instanceof mysqli ? $db : null);
if (!$result['ok']) {
    eus_fail($result['message']);
}

$msg = $result['message'] . ' [' . ($result['rel'] ?? $rel) . ']';
try {
    log_activity('Easy Update Single File', 'Settings', $msg);
} catch (Throwable $e) {
}

$_SESSION['easy_update_single_message'] = $msg;
header('Location: easy_update.php?single_done=1');
exit();