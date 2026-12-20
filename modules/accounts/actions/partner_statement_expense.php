<?php
require_once dirname(__DIR__, 3) . '/includes/config.php';
require_once dirname(__DIR__, 3) . '/includes/partnership_functions.php';
require_once dirname(__DIR__, 3) . '/includes/partner_accounting.php';

header('Content-Type: application/json; charset=UTF-8');

function pse_json_fail(int $code, string $key, string $msg = ''): void
{
    http_response_code($code);
    echo json_encode(['ok' => false, 'error' => $key, 'message' => $msg], JSON_UNESCAPED_UNICODE);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    pse_json_fail(405, 'method');
}

pa_guard();
ensure_partner_accounting_schema($db);

$submitted = (string)($_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
if (empty($_SESSION['csrf_token']) || $submitted === '' || !hash_equals((string)$_SESSION['csrf_token'], $submitted)) {
    pse_json_fail(403, 'csrf');
}

$action = preg_replace('/[^a-z_]/', '', (string)($_POST['action'] ?? ''));
if ($action !== 'update_expense') {
    pse_json_fail(400, 'action');
}

$id = (int)($_POST['id'] ?? 0);
if ($id < 1) {
    pse_json_fail(400, 'id');
}

$row = pa_expense_by_id($db, $id);
if (!$row || ($row['status'] ?? 'active') === 'void') {
    pse_json_fail(404, 'not_found');
}

$period = (string)($row['period_ym'] ?? '');
if ($period === '' || pa_month_locked($db, $period)) {
    pse_json_fail(403, 'closed');
}

$cut = static function ($v, $n) {
    $v = trim((string)$v);
    return function_exists('mb_substr') ? mb_substr($v, 0, $n, 'UTF-8') : substr($v, 0, $n);
};

$desc = $cut($_POST['description'] ?? '', 255);
if ($desc === '') {
    $cats = pa_expense_categories($db);
    $cat = (string)($row['category'] ?? '');
    $desc = $cats[$cat] ?? $cat;
    if ($desc === '') {
        pse_json_fail(400, 'description');
    }
}

$rawAmt = $_POST['amount'] ?? '';
if (!is_numeric($rawAmt)) {
    pse_json_fail(400, 'amount');
}
$amount = pa_money($rawAmt);
if ($amount <= 0 || $amount >= 1000000000) {
    pse_json_fail(400, 'amount');
}

$stmt = $db->prepare(
    "UPDATE partner_acct_expenses SET description = ?, amount = ? WHERE id = ? AND COALESCE(status,'active') <> 'void' LIMIT 1"
);
if (!$stmt) {
    pse_json_fail(500, 'save');
}
$stmt->bind_param('sdi', $desc, $amount, $id);
$stmt->execute();
$ok = $stmt->affected_rows >= 0;
$stmt->close();
if (!$ok) {
    pse_json_fail(500, 'save');
}

$uid = (int)($_SESSION['user_id'] ?? 0);
pa_audit(
    $db,
    'update',
    'expense',
    $id,
    $period,
    pa_expense_voucher_label($row) . ' · ' . $desc . ' · ' . $amount
);
if (function_exists('log_activity')) {
    log_activity('Partner expense (statement)', 'PartnerStatement', pa_expense_voucher_label($row) . ' ' . $amount);
}

$patch = pa_statement_expense_edit_payload($db, $period, $id);

echo json_encode([
    'ok' => true,
    'id' => $id,
    'description' => $desc,
    'amount' => $amount,
    'period' => $period,
    'patch' => $patch,
], JSON_UNESCAPED_UNICODE);