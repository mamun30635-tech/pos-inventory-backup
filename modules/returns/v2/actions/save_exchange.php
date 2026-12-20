<?php
require_once __DIR__ . '/../../../../includes/config.php';
require_once __DIR__ . '/../../../../includes/return_v2_functions.php';
ensure_return_v2_schema($db);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../create_exchange.php');
    exit;
}
csrf_verify();

$customer_id = !empty($_POST['customer_id']) ? (int) $_POST['customer_id'] : null;
$customer_name = trim($_POST['customer_name'] ?? '') ?: 'Retail Customer';
$sales_type = in_array($_POST['sales_type'] ?? '', ['retail', 'wholesale'], true) ? $_POST['sales_type'] : 'retail';
$reason = trim($_POST['reason'] ?? '');

$return_raw = json_decode((string) ($_POST['return_items_json'] ?? '[]'), true);
$replace_raw = json_decode((string) ($_POST['replacement_items_json'] ?? '[]'), true);

if (!is_array($return_raw)) {
    $return_raw = [];
}
if (!is_array($replace_raw)) {
    $replace_raw = [];
}

// একক-লাইন পুরনো ফর্ম — পিছনের সামঞ্জস্য
if ($return_raw === [] && !empty($_POST['old_product_id'])) {
    $return_raw[] = [
        'product_id' => (int) $_POST['old_product_id'],
        'qty' => (float) ($_POST['old_qty'] ?? 0),
        'unit_price' => (float) ($_POST['old_price'] ?? 0),
    ];
}
if ($replace_raw === [] && !empty($_POST['new_product_id'])) {
    $replace_raw[] = [
        'product_id' => (int) $_POST['new_product_id'],
        'qty' => (float) ($_POST['new_qty'] ?? 0),
        'unit_price' => (float) ($_POST['new_price'] ?? 0),
    ];
}

function exchange_clean_lines(array $raw, string $label): array
{
    $out = [];
    foreach ($raw as $row) {
        if (!is_array($row)) {
            continue;
        }
        $product_id = (int) ($row['product_id'] ?? 0);
        $qty = round((float) ($row['qty'] ?? 0), 2);
        $unit_price = round((float) ($row['unit_price'] ?? 0), 2);
        if ($product_id <= 0 || $qty <= 0 || $unit_price < 0) {
            continue;
        }
        $line_total = round($qty * $unit_price, 2);
        $out[] = [
            'product_id' => $product_id,
            'qty' => $qty,
            'unit_price' => $unit_price,
            'line_total' => $line_total,
        ];
    }
    if ($out === []) {
        throw new InvalidArgumentException($label . ' পণ্যের সঠিক লাইন দিন।');
    }
    return $out;
}

if ($reason === '') {
    $_SESSION['error'] = 'এক্সচেঞ্জের কারণ লিখুন।';
    header('Location: ../create_exchange.php');
    exit;
}

try {
    $return_lines = exchange_clean_lines($return_raw, 'ফেরত');
    $replace_lines = exchange_clean_lines($replace_raw, 'বদলি');
} catch (InvalidArgumentException $e) {
    $_SESSION['error'] = $e->getMessage();
    header('Location: ../create_exchange.php');
    exit;
}

$all_ids = [];
foreach (array_merge($return_lines, $replace_lines) as $ln) {
    $all_ids[$ln['product_id']] = true;
}
$id_list = implode(',', array_map('intval', array_keys($all_ids)));
$stock_map = [];
if ($id_list !== '') {
    $res = $db->query('SELECT id, stock FROM products WHERE id IN (' . $id_list . ')');
    if ($res) {
        while ($row = $res->fetch_assoc()) {
            $stock_map[(int) $row['id']] = (float) $row['stock'];
        }
    }
}
foreach ($return_lines as $ln) {
    if (!array_key_exists($ln['product_id'], $stock_map)) {
        $_SESSION['error'] = 'ফেরত পণ্য #' . $ln['product_id'] . ' খুঁজে পাওয়া যায়নি।';
        header('Location: ../create_exchange.php');
        exit;
    }
}
foreach ($replace_lines as $ln) {
    if (!array_key_exists($ln['product_id'], $stock_map)) {
        $_SESSION['error'] = 'বদলি পণ্য #' . $ln['product_id'] . ' খুঁজে পাওয়া যায়নি।';
        header('Location: ../create_exchange.php');
        exit;
    }
    if ($stock_map[$ln['product_id']] + 0.001 < $ln['qty']) {
        $_SESSION['error'] = 'বদলি পণ্য #' . $ln['product_id'] . '-এ স্টক যথেষ্ট নেই।';
        header('Location: ../create_exchange.php');
        exit;
    }
}

$old_value = 0.0;
foreach ($return_lines as $ln) {
    $old_value += $ln['line_total'];
}
$new_value = 0.0;
foreach ($replace_lines as $ln) {
    $new_value += $ln['line_total'];
}
$old_value = round($old_value, 2);
$new_value = round($new_value, 2);
$adjustment = round($new_value - $old_value, 2);

$transaction_started = false;

try {
    $db->begin_transaction();
    $transaction_started = true;

    $return_no = generate_return_no($db);
    $user_id = (int) ($_SESSION['user_id'] ?? 0);

    $stmt = $db->prepare(
        "INSERT INTO sale_returns_v2 (return_no, customer_id, customer_name, sales_type, return_type, return_amount, exchange_amount, customer_adjustment, reason, return_date, status, created_by)
         VALUES (?, ?, ?, ?, 'exchange', ?, ?, ?, ?, CURDATE(), 'pending_approval', ?)"
    );
    $stmt->bind_param(
        'sissdddsi',
        $return_no,
        $customer_id,
        $customer_name,
        $sales_type,
        $old_value,
        $new_value,
        $adjustment,
        $reason,
        $user_id
    );
    $stmt->execute();
    $return_id = (int) $stmt->insert_id;
    $stmt->close();

    $item_stmt = $db->prepare(
        "INSERT INTO sale_return_items (return_id, product_id, returned_qty, unit_price, line_total, is_replacement)
         VALUES (?, ?, ?, ?, ?, ?)"
    );

    $is_replacement = 0;
    foreach ($return_lines as $ln) {
        $pid = $ln['product_id'];
        $qty = $ln['qty'];
        $price = $ln['unit_price'];
        $lt = $ln['line_total'];
        $item_stmt->bind_param('iidddi', $return_id, $pid, $qty, $price, $lt, $is_replacement);
        $item_stmt->execute();
    }

    $is_replacement = 1;
    foreach ($replace_lines as $ln) {
        $pid = $ln['product_id'];
        $qty = $ln['qty'];
        $price = $ln['unit_price'];
        $lt = $ln['line_total'];
        $item_stmt->bind_param('iidddi', $return_id, $pid, $qty, $price, $lt, $is_replacement);
        $item_stmt->execute();
    }
    $item_stmt->close();

    $approve = $db->prepare("UPDATE sale_returns_v2 SET status = 'approved', approved_by = ?, approved_at = NOW(), refund_method = 'customer_balance' WHERE id = ?");
    $approve->bind_param('ii', $user_id, $return_id);
    $approve->execute();
    $approve->close();

    ame_return_v2_ensure_customer_ledger();
    complete_return_transaction($db, $return_id, $user_id, false);

    $pay_status = $customer_id ? 'adjusted' : 'paid';
    $upd_pay = $db->prepare('UPDATE sale_returns_v2 SET payment_status = ? WHERE id = ?');
    if ($upd_pay) {
        $upd_pay->bind_param('si', $pay_status, $return_id);
        $upd_pay->execute();
        $upd_pay->close();
    }

    log_activity('Exchange Created', 'Returns', $return_no . ' — ফেরত ৳' . $old_value . ' / বদলি ৳' . $new_value);

    $db->commit();
    $transaction_started = false;

    $msg = 'এক্সচেঞ্জ সম্পন্ন (' . $return_no . ')। ফেরত ' . count($return_lines) . ' লাইন, বদলি ' . count($replace_lines) . ' লাইন।';
    if ($customer_id) {
        $snap = $db->prepare('SELECT previous_due, balance_after FROM sale_returns_v2 WHERE id = ? LIMIT 1');
        if ($snap) {
            $snap->bind_param('i', $return_id);
            $snap->execute();
            $snapRow = $snap->get_result()->fetch_assoc();
            $snap->close();
            if ($snapRow && $snapRow['previous_due'] !== null && $snapRow['balance_after'] !== null) {
                $msg .= ' সাবেক ৳' . number_format((float) $snapRow['previous_due'], 2)
                    . ' → সর্বমোট ৳' . number_format((float) $snapRow['balance_after'], 2);
            }
        }
    }
    $_SESSION['success'] = $msg;
    header('Location: ../view.php?id=' . $return_id);
    exit;
} catch (Throwable $e) {
    if ($transaction_started) {
        $db->rollback();
    }
    error_log('Exchange save failed: ' . $e->getMessage());
    $_SESSION['error'] = 'সংরক্ষণে সমস্যা হয়েছে। আবার চেষ্টা করুন।';
    header('Location: ../create_exchange.php');
    exit;
}