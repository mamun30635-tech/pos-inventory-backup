<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../../../includes/config.php';
require_once __DIR__ . '/../customer_schema.php';
require_once __DIR__ . '/../customer_identity.php';
ensure_customer_tables($db);

$code       = trim($_GET['code'] ?? '');
$phone      = trim($_GET['phone'] ?? '');
$nid        = trim($_GET['nid'] ?? '');
$exclude_id = (int)($_GET['exclude_id'] ?? 0);
$except_sup = (int)($_GET['except_supplier_id'] ?? 0);
if ($except_sup <= 0 && $exclude_id > 0 && function_exists('ame_customer_linked_supplier_id')) {
    $except_sup = ame_customer_linked_supplier_id($db, $exclude_id);
}

$flags = ame_customer_identity_flags($db, $code, $phone, $nid, $exclude_id, $except_sup);
if (!empty($flags['error'])) {
    echo json_encode([
        'ok' => false,
        'code_exists' => false,
        'phone_exists' => false,
        'nid_exists' => false,
        'error' => true,
        'message' => 'কাস্টমার/সাপ্লায়ার মিলিয়ে দেখা যায়নি। আবার চেষ্টা করুন।',
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

$msg = '';
if (!empty($flags['code'])) {
    $msg = 'এই আইডি নম্বরে আগে থেকে একজন কাস্টমার আছে। অন্য আইডি দিন।';
} elseif (!empty($flags['phone'])) {
    $who = (($flags['phone_party'] ?? '') === 'supplier') ? 'সাপ্লায়ার' : 'কাস্টমার';
    $msg = "এই মোবাইল নম্বরে আগে থেকে একজন {$who} আছে। এক নম্বরে কাস্টমার বা সাপ্লায়ার মাত্র একজনই থাকবে।";
} elseif (!empty($flags['nid'])) {
    $msg = 'এই এনআইডি নম্বরে আগে থেকে একজন কাস্টমার আছে। এক এনআইডিতে একাধিক কাস্টমার সেভ হবে না।';
}

echo json_encode([
    'ok' => $msg === '',
    'code_exists' => !empty($flags['code']),
    'phone_exists' => !empty($flags['phone']),
    'nid_exists' => !empty($flags['nid']),
    'phone_party' => (string)($flags['phone_party'] ?? ''),
    'message' => $msg,
], JSON_UNESCAPED_UNICODE);
