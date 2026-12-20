<?php
require_once '../../includes/config.php';
require_once '../../includes/hrm_functions.php';
require_once '../../includes/account_functions.php';
ensure_hrm_schema($db);
require_post();
csrf_verify();

if (!ame_hrm_can_advance($db)) {
    http_response_code(403);
    die('অনুমতি নেই।');
}

$emp_id = (int)($_POST['employee_id'] ?? 0);
$new_bal = round(max(0, (float)($_POST['new_balance'] ?? 0)), 2);
$advance_date = trim((string)($_POST['advance_date'] ?? ''));
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $advance_date)) {
    $advance_date = date('Y-m-d');
}
$note = trim((string)($_POST['note'] ?? 'সাবেক সরাসরি ঠিক'));
if ($note === '') {
    $note = 'সাবেক সরাসরি ঠিক';
}

$go = static function (array $q) {
    header('Location: advance.php?' . http_build_query($q));
    exit;
};

$user_id = (int)($_SESSION['user_id'] ?? 0);

try {
    $db->begin_transaction();
    $lock = $db->prepare('SELECT id, name, COALESCE(advance_balance, 0) AS advance_balance FROM employees WHERE id = ? FOR UPDATE');
    $lock->bind_param('i', $emp_id);
    $lock->execute();
    $emp = $lock->get_result()->fetch_assoc();
    $lock->close();
    if (!$emp) {
        throw new Exception('কর্মী খুঁজে পাওয়া যায়নি।');
    }

    $previous = round((float)$emp['advance_balance'], 2);
    if (abs($previous - $new_bal) < 0.009) {
        $db->rollback();
        $go(['d' => $advance_date, 'ok' => 'set', 'name' => (string)$emp['name'], 'prev' => number_format($previous, 2), 'now' => number_format($new_bal, 2)]);
    }

    $upd = $db->prepare('UPDATE employees SET advance_balance = ? WHERE id = ?');
    $upd->bind_param('di', $new_bal, $emp_id);
    $upd->execute();
    $upd->close();

    $delta = round(abs($new_bal - $previous), 2);
    $token = bin2hex(random_bytes(16));
    $ins = $db->prepare(
        "INSERT INTO employee_advances
            (employee_id, account_id, amount, kind, advance_date, note, previous_balance, current_balance, affects_cash, idempotency_token, created_by, status)
         VALUES (?, 0, ?, 'adjust', ?, ?, ?, ?, 0, ?, ?, 'posted')"
    );
    $ins->bind_param(
        'idssddsi',
        $emp_id,
        $delta,
        $advance_date,
        $note,
        $previous,
        $new_bal,
        $token,
        $user_id
    );
    $ins->execute();
    $ins->close();

    $db->commit();
    log_activity('Advance balance set', 'HRM', 'Employee ID ' . $emp_id . ' ৳' . number_format($previous, 2) . ' → ' . number_format($new_bal, 2));

    $go([
        'ok' => 'set',
        'name' => (string)$emp['name'],
        'prev' => number_format($previous, 2),
        'now' => number_format($new_bal, 2),
        'd' => $advance_date,
    ]);
} catch (Throwable $e) {
    if ($db->errno) {
        @$db->rollback();
    }
    $go(['err' => $e->getMessage(), 'd' => $advance_date]);
}