<?php
require_once '../../includes/config.php';
require_once '../../includes/hrm_functions.php';
require_once '../../includes/account_functions.php';
ensure_hrm_schema($db);
require_post();
csrf_verify();
if (!ame_hrm_can_advance($db)) {
    http_response_code(403);
    die('❌ বেতন অগ্রিম শুধু অ্যাডমিন, অথবা যাদের আলাদা অগ্রিম অনুমতি আছে। <a href="pay_salary.php">বেতন পাতা</a>');
}

$kind = (string)($_POST['kind'] ?? 'give');
if ($kind !== 'collect') {
    $kind = 'give';
}
$emp_id = (int)($_POST['employee_id'] ?? 0);
$account_id = (int)($_POST['account_id'] ?? 0);
$amount = round((float)($_POST['amount'] ?? 0), 2);
$advance_date = trim((string)($_POST['advance_date'] ?? ''));
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $advance_date)) {
    $advance_date = date('Y-m-d');
}

$_SESSION['ame_advance_account_id'] = $account_id;

$go = static function (array $q) {
    header('Location: advance.php?' . http_build_query($q));
    exit;
};

if ($account_id <= 0) {
    $go(['err' => 'টাকা কোন অ্যাকাউন্ট থেকে যাবে — উপরে অ্যাকাউন্ট বাছাই করুন।', 'd' => $advance_date]);
}

try {
    ame_require_selectable_account($db, $account_id);
} catch (Throwable $e) {
    $go(['err' => $e->getMessage(), 'd' => $advance_date]);
}

try {
    $res = ame_post_employee_advance($db, [
        'employee_id' => $emp_id,
        'account_id' => $account_id,
        'amount' => $amount,
        'kind' => $kind,
        'advance_date' => $advance_date,
        'note' => $kind === 'give' ? 'সকালের অগ্রিম' : 'অগ্রিম ফেরত',
        'idempotency_token' => (string)($_POST['idempotency_token'] ?? ''),
    ]);
    if (function_exists('log_activity')) {
        log_activity(
            $kind === 'give' ? 'Worker advance given' : 'Worker advance collected',
            'HRM',
            'Employee ID ' . $emp_id . ' ৳' . number_format($amount, 2) . ' account ' . $account_id
        );
    }
    $go([
        'ok' => $kind,
        'name' => $res['name'] ?? '',
        'amt' => number_format($amount, 2),
        'prev' => number_format((float)$res['previous'], 2),
        'now' => number_format((float)$res['current'], 2),
        'd' => $advance_date,
    ]);
} catch (Throwable $e) {
    $go(['err' => $e->getMessage(), 'd' => $advance_date]);
}