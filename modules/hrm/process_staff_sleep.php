<?php
/* 10.98.1369 — duty OFF. Permission denials return 200 JSON (not HTTP 403). */
require_once '../../includes/config.php';
require_once '../../includes/attendance_functions.php';
require_once '../../includes/staff_duty.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'err' => 'POST লাগবে'], JSON_UNESCAPED_UNICODE);
    exit;
}

$session_token = (string) ($_SESSION['csrf_token'] ?? '');
$posted = (string) ($_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
if ($session_token === '' || $posted === '' || !hash_equals($session_token, $posted)) {
    http_response_code(403);
    echo json_encode([
        'ok' => false,
        'err' => 'নিরাপত্তা যাচাই ব্যর্থ। পেজ রিফ্রেশ করে আবার চাপুন।',
        'code' => 'csrf',
        'csrf_token' => function_exists('csrf_token') ? csrf_token() : $session_token,
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

if (empty($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'err' => 'লগইন করুন', 'code' => 'auth'], JSON_UNESCAPED_UNICODE);
    exit;
}

require_once '../../includes/hrm_functions.php';

$employee_id = (int) ($_POST['employee_id'] ?? 0);
$engineer_id = (int) ($_POST['engineer_id'] ?? 0);
$user_id = (int) ($_POST['user_id'] ?? 0);
if ($user_id <= 0) {
    $user_id = (int) ($_SESSION['user_id'] ?? 0);
}
if ((int) ($_SESSION['employee_id'] ?? 0) <= 0 && $user_id > 0 && function_exists('ensure_employee_for_user')) {
    $linked = (int) ensure_employee_for_user($db, $user_id);
    if ($linked > 0) {
        $_SESSION['employee_id'] = $linked;
    }
}
if (function_exists('ame_staff_duty_resolve_employee')) {
    $employee_id = ame_staff_duty_resolve_employee($db, $employee_id, $user_id, $engineer_id);
} elseif ($employee_id <= 0 && $user_id > 0 && function_exists('ensure_employee_for_user')) {
    $employee_id = (int) ensure_employee_for_user($db, $user_id);
}
if ($employee_id <= 0 && function_exists('ame_staff_duty_actor_employee_id')) {
    $employee_id = (int) ame_staff_duty_actor_employee_id($db);
}

if (!ame_staff_duty_can_sleep($db, $employee_id, $user_id)) {
    echo json_encode([
        'ok' => false,
        'err' => 'এই ডিউটি অফ করার অনুমতি নেই।',
        'code' => 'forbidden',
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

$slept = ame_staff_sleep($db, $employee_id, 'manual_off');
if (!$slept) {
    echo json_encode(['ok' => false, 'err' => 'কর্মী পাওয়া যায়নি', 'code' => 'not_found'], JSON_UNESCAPED_UNICODE);
    exit;
}

echo json_encode([
    'ok' => true,
    'present' => false,
    'employee_id' => (int) $slept['employee_id'],
    'user_id' => $user_id,
    'name' => (string) $slept['name'],
    'already' => !empty($slept['already']),
], JSON_UNESCAPED_UNICODE);
