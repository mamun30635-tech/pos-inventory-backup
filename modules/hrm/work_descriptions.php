<?php
require_once '../../includes/config.php';
require_once '../../includes/hrm_functions.php';
ensure_hrm_schema($db);

$english = function_exists('current_lang') && current_lang() === 'en';
$notice = '';
$notice_ok = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $session_token = $_SESSION['csrf_token'] ?? '';
    $posted_token = $_POST['csrf_token'] ?? '';
    if ($session_token === '' || !hash_equals($session_token, $posted_token)) {
        $notice = $english ? 'Security check failed.' : 'নিরাপত্তা যাচাই ব্যর্থ হয়েছে।';
    } else {
        $action = (string)($_POST['action'] ?? 'add');
        if ($action === 'delete') {
            $id = (int)($_POST['id'] ?? 0);
            if ($id > 0) {
                $stmt = $db->prepare('DELETE FROM employee_work_descriptions WHERE id = ?');
                if ($stmt) {
                    $stmt->bind_param('i', $id);
                    $stmt->execute();
                    $stmt->close();
                    $notice_ok = true;
                    $notice = $english ? 'Description removed.' : 'বিবরণ মুছে ফেলা হয়েছে।';
                }
            }
        } else {
            $engineer_id = (int)($_POST['engineer_id'] ?? 0);
            $description = trim((string)($_POST['description'] ?? ''));
            if (function_exists('mb_substr')) {
                $description = mb_substr($description, 0, 255);
            } else {
                $description = substr($description, 0, 255);
            }
            $employee_id = 0;
            if ($engineer_id > 0) {
                $chk = $db->prepare('SELECT id, employee_id FROM engineers WHERE id = ? AND status = \'active\' LIMIT 1');
                if ($chk) {
                    $chk->bind_param('i', $engineer_id);
                    $chk->execute();
                    $found = $chk->get_result();
                    $row = $found ? $found->fetch_assoc() : null;
                    $chk->close();
                    if ($row) {
                        $employee_id = (int)($row['employee_id'] ?? 0);
                    } else {
                        $engineer_id = 0;
                    }
                }
            }
            if ($engineer_id <= 0 || $description === '') {
                $notice = $english ? 'Choose a worker and write a description.' : 'কর্মী বাছুন এবং বিবরণ লিখুন।';
            } else {
                $dup = $db->prepare('SELECT id FROM employee_work_descriptions WHERE engineer_id = ? AND description = ? LIMIT 1');
                $exists = false;
                if ($dup) {
                    $dup->bind_param('is', $engineer_id, $description);
                    $dup->execute();
                    $dup_res = $dup->get_result();
                    $exists = $dup_res && $dup_res->num_rows > 0;
                    $dup->close();
                }
                if ($exists) {
                    $notice = $english ? 'This worker already has that description.' : 'এই কর্মীর এই বিবরণ আগেই আছে।';
                } else {
                    $ins = $db->prepare('INSERT INTO employee_work_descriptions (engineer_id, employee_id, description) VALUES (?, ?, ?)');
                    if ($ins) {
                        $stored_employee = $employee_id > 0 ? $employee_id : 0;
                        $ins->bind_param('iis', $engineer_id, $stored_employee, $description);
                        if ($ins->execute()) {
                            $notice_ok = true;
                            $notice = $english ? 'Description added.' : 'বিবরণ যোগ হয়েছে।';
                        }
                        $ins->close();
                    }
                }
            }
        }
    }
}

$workers = [];
$code_sql = "'' AS emp_code";
$emp_cols = @$db->query("SHOW COLUMNS FROM employees LIKE 'employee_code'");
if ($emp_cols && $emp_cols->num_rows > 0) {
    $code_sql = "COALESCE(emp.employee_code, '') AS emp_code";
}
$worker_res = @$db->query(
    "SELECT e.id, e.name, e.employee_id, {$code_sql}
     FROM engineers e
     LEFT JOIN employees emp ON emp.id = e.employee_id
     WHERE e.status = 'active'
     ORDER BY emp_code ASC, e.name ASC"
);
if ($worker_res) {
    while ($worker = $worker_res->fetch_assoc()) {
        $workers[] = $worker;
    }
}

$rows = [];
$list_res = @$db->query(
    "SELECT d.id, d.engineer_id, d.description, e.name, {$code_sql}
     FROM employee_work_descriptions d
     LEFT JOIN engineers e ON e.id = d.engineer_id
     LEFT JOIN employees emp ON emp.id = e.employee_id
     ORDER BY emp_code ASC, e.name ASC, d.id ASC"
);
if ($list_res) {
    while ($line = $list_res->fetch_assoc()) {
        $rows[] = $line;
    }
}

include '../../partials/header.php';
$token = function_exists('csrf_token') ? csrf_token() : '';
?>
<style>
.wd { max-width: 920px; margin: 0 auto; padding: 12px 12px 80px; }
.wd h1 { margin: 0 0 6px; color: #0b1e4d; font-size: 22px; }
.wd p { margin: 0 0 14px; color: #334155; }
.wd-card { background: #fff; border: 1px solid #d7dee8; border-radius: 12px; padding: 14px; margin-bottom: 14px; }
.wd-form { display: grid; grid-template-columns: minmax(0, 1fr) minmax(0, 1.4fr) auto; gap: 8px; align-items: end; }
.wd label { display: flex; flex-direction: column; gap: 4px; font-size: 13px; font-weight: 800; color: #0b1e4d; }
.wd input, .wd select { height: 40px; border: 1px solid #c5ced8; border-radius: 8px; padding: 0 10px; font-size: 16px; }
.wd button { height: 40px; border: 1px solid #D4C4A8; border-radius: 8px; background: #EFE6D4; color: #3D2A12; font-weight: 800; padding: 0 14px; cursor: pointer; }
.wd-note { margin: 10px 0 0; padding: 8px 10px; border-radius: 8px; background: #EFE6D4; color: #3D2A12; border: 1px solid #D4C4A8; font-weight: 700; }
.wd-note.is-bad { background: #fff1f2; color: #9f1239; }
.wd table { width: 100%; border-collapse: collapse; }
.wd th, .wd td { border-bottom: 1px solid #e5e7eb; padding: 8px 6px; text-align: left; font-size: 15px; }
.wd th { color: #0b1e4d; font-size: 13px; }
.wd .wd-code { font-weight: 800; color: #0b3a82; }
.wd .wd-del { background: #fff; color: #9f1239; border: 1px solid #fecdd3; height: 32px; }
.wd-empty { color: #64748b; font-weight: 700; }
@media (max-width: 700px) {
    .wd-form { grid-template-columns: 1fr; }
}
</style>
<div class="wd">
    <h1><?php echo $english ? 'Service descriptions' : 'সার্ভিস বিবরণ'; ?></h1>
    <p><?php echo $english
        ? 'One worker can have many fixed descriptions. They appear in the sales service box.'
        : 'একজন কর্মী অনেকগুলো নির্ধারিত বিবরণে থাকতে পারে। বিক্রয়ের সার্ভিস বক্সে সেগুলো বেছে নেওয়া যায়।'; ?></p>
    <section class="wd-card">
        <form method="post" class="wd-form">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($token, ENT_QUOTES, 'UTF-8'); ?>">
            <input type="hidden" name="action" value="add">
            <label><?php echo $english ? 'Worker' : 'কর্মী'; ?>
                <select name="engineer_id" required>
                    <option value=""><?php echo $english ? 'Select' : 'বাছুন'; ?></option>
                    <?php foreach ($workers as $worker): ?>
                        <?php
                        $code = trim((string)($worker['emp_code'] ?? ''));
                        $label = $code !== '' ? $code . ' — ' . $worker['name'] : $worker['name'];
                        ?>
                        <option value="<?php echo (int)$worker['id']; ?>"><?php echo htmlspecialchars($label, ENT_QUOTES, 'UTF-8'); ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label><?php echo $english ? 'Description' : 'বিবরণ'; ?>
                <input type="text" name="description" maxlength="255" required placeholder="<?php echo $english ? 'Work description' : 'সার্ভিস বা কাজের বিবরণ'; ?>">
            </label>
            <button type="submit"><?php echo $english ? 'Add' : 'যোগ করুন'; ?></button>
        </form>
        <?php if ($notice !== ''): ?>
            <p class="wd-note<?php echo $notice_ok ? '' : ' is-bad'; ?>"><?php echo htmlspecialchars($notice, ENT_QUOTES, 'UTF-8'); ?></p>
        <?php endif; ?>
    </section>
    <section class="wd-card">
        <?php if (!$rows): ?>
            <p class="wd-empty"><?php echo $english ? 'No descriptions yet.' : 'এখনো কোনো বিবরণ নেই।'; ?></p>
        <?php else: ?>
            <table>
                <thead>
                    <tr>
                        <th><?php echo $english ? 'Code' : 'কোড'; ?></th>
                        <th><?php echo $english ? 'Worker' : 'কর্মী'; ?></th>
                        <th><?php echo $english ? 'Description' : 'বিবরণ'; ?></th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rows as $line): ?>
                        <tr>
                            <td class="wd-code"><?php echo htmlspecialchars((string)($line['emp_code'] ?: '—'), ENT_QUOTES, 'UTF-8'); ?></td>
                            <td><?php echo htmlspecialchars((string)($line['name'] ?: ''), ENT_QUOTES, 'UTF-8'); ?></td>
                            <td><?php echo htmlspecialchars((string)$line['description'], ENT_QUOTES, 'UTF-8'); ?></td>
                            <td>
                                <form method="post">
                                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($token, ENT_QUOTES, 'UTF-8'); ?>">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?php echo (int)$line['id']; ?>">
                                    <button class="wd-del" type="submit"><?php echo $english ? 'Remove' : 'মুছুন'; ?></button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </section>
</div>
<?php include '../../partials/footer.php'; ?>
