<?php
require_once __DIR__ . '/_redirect_helper.php';
ame_ret_v2_no_cache_headers();
require_once __DIR__ . '/../../../../includes/config.php';
require_once __DIR__ . '/../../../../includes/account_functions.php';
require_once __DIR__ . '/../../../../includes/return_v2_functions.php';
ensure_return_v2_schema($db);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    ame_ret_v2_respond_error('শুধু POST রিকোয়েস্ট অনুমোদিত।', '../create_exchange.php', 405);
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
    ame_ret_v2_respond_error('এক্সচেঞ্জের কারণ লিখুন।', '../create_exchange.php', 400);
}

try {
    $return_lines = exchange_clean_lines($return_raw, 'ফেরত');
    $replace_lines = exchange_clean_lines($replace_raw, 'বদলি');
} catch (InvalidArgumentException $e) {
    ame_ret_v2_respond_error($e->getMessage(), '../create_exchange.php', 400);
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
        ame_ret_v2_respond_error('ফেরত পণ্য #' . $ln['product_id'] . ' খুঁজে পাওয়া যায়নি।', '../create_exchange.php', 400);
    }
}
foreach ($replace_lines as $ln) {
    if (!array_key_exists($ln['product_id'], $stock_map)) {
        ame_ret_v2_respond_error('বদলি পণ্য #' . $ln['product_id'] . ' খুঁজে পাওয়া যায়নি।', '../create_exchange.php', 400);
    }
    if ($stock_map[$ln['product_id']] + 0.001 < $ln['qty']) {
        ame_ret_v2_respond_error('বদলি পণ্য #' . $ln['product_id'] . '-এ স্টক যথেষ্ট নেই।', '../create_exchange.php', 400);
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

$allowed_refund_methods = ['customer_balance', 'cash_refund', 'bank_transfer', 'mobile_banking'];
$refund_method = in_array($_POST['refund_method'] ?? '', $allowed_refund_methods, true) ? (string)$_POST['refund_method'] : 'customer_balance';
$raw_account = trim((string)($_POST['account_id'] ?? ''));
if ($raw_account === '' || $raw_account === 'customer_balance') {
    if ($raw_account === 'customer_balance') {
        $refund_method = 'customer_balance';
    }
    $posted_raw = trim((string)($_POST['posted_account_id'] ?? ''));
    if ($raw_account === '' && $posted_raw !== '' && $posted_raw !== 'customer_balance') {
        $raw_account = $posted_raw;
    }
}

$account_id = null;
$selected_account = null;
if (abs($adjustment) >= 0.005) {
    if ($raw_account !== '' && $raw_account !== 'customer_balance') {
        $resolved_acc = ame_posted_shop_account_id($db, $raw_account);
        if (!$resolved_acc && ctype_digit($raw_account)) {
            $resolved_acc = (int)$raw_account;
        }
        if ($resolved_acc && $resolved_acc > 0) {
            try {
                $selected_account = ame_require_active_account($db, (int)$resolved_acc);
                $account_id = (int)$resolved_acc;
                $pm = ame_account_payment_method($selected_account);
                $refund_method = $pm === 'bank' ? 'bank_transfer' : ($pm === 'mobile' ? 'mobile_banking' : 'cash_refund');
            } catch (Throwable $e) {
                ame_ret_v2_respond_error($e->getMessage(), '../create_exchange.php', 400);
            }
        }
    }
    if ($selected_account === null) {
        if ($refund_method === 'customer_balance' && $customer_id) {
            $account_id = null;
        } else {
            $msg = $adjustment > 0.005
                ? '⚠️ কোন অ্যাকাউন্টে বাড়তি টাকা জমা হবে তা নির্বাচন করুন।'
                : '⚠️ কোন অ্যাকাউন্ট থেকে ফেরতের টাকা যাবে তা নির্বাচন করুন।';
            ame_ret_v2_respond_error($msg, '../create_exchange.php', 400);
        }
    }
} else {
    $refund_method = 'customer_balance';
    $account_id = null;
}

$settle_via_account = ($selected_account !== null && $account_id !== null && abs($adjustment) >= 0.005);
$orig_customer_id = $customer_id;

$transaction_started = false;

try {
    $db->begin_transaction();
    $transaction_started = true;

    $return_no = generate_return_no($db);
    $user_id = (int) ($_SESSION['user_id'] ?? 0);
    // When settling the exchange difference directly through a cash/bank/mobile
    // account, pass NULL customer_id into complete_return_transaction() so it
    // updates stock without double-posting the difference to customer_ledger,
    // then restore customer_id on the saved return row inside the same txn.
    $insert_customer_id = $settle_via_account ? null : $customer_id;

    $stmt = $db->prepare(
        "INSERT INTO sale_returns_v2 (return_no, customer_id, customer_name, sales_type, return_type, return_amount, exchange_amount, customer_adjustment, refund_method, account_id, reason, return_date, status, created_by)
         VALUES (?, ?, ?, ?, 'exchange', ?, ?, ?, ?, ?, ?, CURDATE(), 'pending_approval', ?)"
    );
    if (!$stmt) {
        throw new RuntimeException('এক্সচেঞ্জ সংরক্ষণের কোয়েরি তৈরি করা যায়নি।');
    }
    $stmt->bind_param(
        'sissdddsisi',
        $return_no,
        $insert_customer_id,
        $customer_name,
        $sales_type,
        $old_value,
        $new_value,
        $adjustment,
        $refund_method,
        $account_id,
        $reason,
        $user_id
    );
    $stmt->execute();
    $return_id = (int) $stmt->insert_id;
    $stmt->close();
    if ($return_id <= 0) {
        throw new RuntimeException('এক্সচেঞ্জ আইডি তৈরি হয়নি।');
    }

    $item_stmt = $db->prepare(
        "INSERT INTO sale_return_items (return_id, product_id, returned_qty, unit_price, line_total, is_replacement)
         VALUES (?, ?, ?, ?, ?, ?)"
    );
    if (!$item_stmt) {
        throw new RuntimeException('এক্সচেঞ্জ পণ্যের কোয়েরি তৈরি করা যায়নি।');
    }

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

    $approve = $db->prepare("UPDATE sale_returns_v2 SET status = 'approved', approved_by = ?, approved_at = NOW(), refund_method = ?, account_id = ? WHERE id = ?");
    $approve->bind_param('isii', $user_id, $refund_method, $account_id, $return_id);
    $approve->execute();
    $approve->close();

    ame_return_v2_ensure_customer_ledger();
    complete_return_transaction($db, $return_id, $user_id, false);

    if ($settle_via_account) {
        if ($adjustment > 0.005) {
            account_credit(
                (int)$account_id,
                $adjustment,
                'sale_exchange_v2',
                $return_id,
                'পণ্য এক্সচেঞ্জ — বাড়তি টাকা জমা (' . $return_no . ')'
            );
        } else {
            account_debit(
                (int)$account_id,
                abs($adjustment),
                'sale_exchange_v2',
                $return_id,
                'পণ্য এক্সচেঞ্জ — ফেরত পরিশোধ (' . $return_no . ')',
                true
            );
        }
        if ($orig_customer_id) {
            $restore = $db->prepare('UPDATE sale_returns_v2 SET customer_id = ?, payment_status = ? WHERE id = ?');
            if ($restore) {
                $paidStatus = 'paid';
                $restore->bind_param('isi', $orig_customer_id, $paidStatus, $return_id);
                $restore->execute();
                $restore->close();
            }
        } else {
            $upd_pay = $db->prepare('UPDATE sale_returns_v2 SET payment_status = ? WHERE id = ?');
            if ($upd_pay) {
                $paidStatus = 'paid';
                $upd_pay->bind_param('si', $paidStatus, $return_id);
                $upd_pay->execute();
                $upd_pay->close();
            }
        }
    } else {
        $pay_status = $orig_customer_id ? 'adjusted' : 'paid';
        $upd_pay = $db->prepare('UPDATE sale_returns_v2 SET payment_status = ? WHERE id = ?');
        if ($upd_pay) {
            $upd_pay->bind_param('si', $pay_status, $return_id);
            $upd_pay->execute();
            $upd_pay->close();
        }
    }

    log_activity('Exchange Created', 'Returns', $return_no . ' — ফেরত ৳' . $old_value . ' / বদলি ৳' . $new_value);

    $db->commit();
    $transaction_started = false;

    $msg = 'এক্সচেঞ্জ সম্পন্ন (' . $return_no . ')। ফেরত ' . count($return_lines) . ' লাইন, বদলি ' . count($replace_lines) . ' লাইন।';
    if ($settle_via_account) {
        $acc_name = trim((string)($selected_account['account_name'] ?? ''));
        if ($adjustment > 0.005) {
            $msg .= ' «' . $acc_name . '» অ্যাকাউন্টে +৳' . number_format($adjustment, 2) . ' জমা হয়েছে।';
        } else {
            $msg .= ' «' . $acc_name . '» অ্যাকাউন্ট থেকে −৳' . number_format(abs($adjustment), 2) . ' মাইনাস হয়েছে।';
        }
    } elseif ($orig_customer_id) {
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
    ame_ret_v2_respond_success((int)$return_id, $msg, (string)$return_no);
} catch (Throwable $e) {
    if ($transaction_started) {
        $db->rollback();
    }
    error_log('Exchange save failed: ' . $e->getMessage());
    ame_ret_v2_respond_error($e->getMessage() ?: 'সংরক্ষণে সমস্যা হয়েছে। আবার চেষ্টা করুন।', '../create_exchange.php', 400);
}