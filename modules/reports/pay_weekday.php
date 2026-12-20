<?php
require_once '../../includes/config.php';
require_once '../../includes/customer_pay_weekday.php';

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store');

if (!isset($_SESSION['user_id']) || (int)$_SESSION['user_id'] <= 0) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'message' => 'লগইন প্রয়োজন।'], JSON_UNESCAPED_UNICODE);
    exit;
}
if (!isset($db) || !($db instanceof mysqli) || !ame_pay_weekday_boot($db)) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'message' => 'নির্ধারিত বার সেভ হয়নি।'], JSON_UNESCAPED_UNICODE);
    exit;
}

$id = (int)($_REQUEST['customer_id'] ?? 0);
if ($id <= 0) {
    http_response_code(422);
    echo json_encode(['ok' => false, 'message' => 'কাস্টমার নেই।'], JSON_UNESCAPED_UNICODE);
    exit;
}

$chk = $db->prepare('SELECT id, name, is_customer, is_supplier, pay_weekday FROM customers WHERE id = ? LIMIT 1');
if (!$chk) {
    $chk = $db->prepare('SELECT id, name, pay_weekday FROM customers WHERE id = ? LIMIT 1');
}
if (!$chk) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'message' => 'কাস্টমার খোঁজা যায়নি।'], JSON_UNESCAPED_UNICODE);
    exit;
}
$chk->bind_param('i', $id);
$chk->execute();
$row = $chk->get_result()->fetch_assoc();
$chk->close();
if (!$row || (isset($row['is_customer']) && (string)$row['is_customer'] === '0')) {
    http_response_code(404);
    echo json_encode(['ok' => false, 'message' => 'কাস্টমার খুঁজে পাওয়া যায়নি।'], JSON_UNESCAPED_UNICODE);
    exit;
}

$names = ame_pay_weekday_names();
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $day = ame_pay_weekday_normalize($row['pay_weekday'] ?? null);
    echo json_encode([
        'ok' => true,
        'customer_id' => $id,
        'weekday' => $day,
        'label' => $day === null ? '' : $names[$day],
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'message' => 'শুধু পড়া বা সেভ।'], JSON_UNESCAPED_UNICODE);
    exit;
}
$site = (string)($_SERVER['HTTP_SEC_FETCH_SITE'] ?? '');
if ($site !== '' && $site !== 'same-origin' && $site !== 'none') {
    http_response_code(403);
    echo json_encode(['ok' => false, 'message' => 'অনুরোধ বাতিল।'], JSON_UNESCAPED_UNICODE);
    exit;
}
if (function_exists('csrf_verify')) {
    csrf_verify();
}
$day = array_key_exists('weekday', $_POST) ? ame_pay_weekday_normalize($_POST['weekday']) : null;
if (($_POST['weekday'] ?? '') !== '' && $day === null) {
    http_response_code(422);
    echo json_encode(['ok' => false, 'message' => 'বার সঠিক নয়।'], JSON_UNESCAPED_UNICODE);
    exit;
}
if ($day === null) {
    $saved = $db->query('UPDATE customers SET pay_weekday = NULL WHERE id = ' . $id);
} else {
    $upd = $db->prepare('UPDATE customers SET pay_weekday = ? WHERE id = ?');
    $saved = false;
    if ($upd) {
        $upd->bind_param('ii', $day, $id);
        $saved = $upd->execute();
        $upd->close();
    }
}
if (!$saved) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'message' => 'সেভ হয়নি।'], JSON_UNESCAPED_UNICODE);
    exit;
}
if (function_exists('log_activity')) {
    log_activity('Customer pay weekday', 'Customers', (string)($row['name'] ?? '') . ' #' . $id, [
        'action_type' => 'edit',
        'entity_type' => 'customer',
        'entity_id' => (string)$id,
        'old' => ['pay_weekday' => (string)($row['pay_weekday'] ?? '')],
        'new' => ['pay_weekday' => $day === null ? '' : (string)$day],
    ]);
}
echo json_encode([
    'ok' => true,
    'customer_id' => $id,
    'weekday' => $day,
    'label' => $day === null ? '' : $names[$day],
], JSON_UNESCAPED_UNICODE);
