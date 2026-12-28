<?php
/**
 * কাস্টমার + সাপ্লায়ার একই প্রোফাইল।
 * শুধু এই দুই রোলের টাকার হিসাব একসাথে এগোয়।
 * শুধু কাস্টমার বা শুধু সাপ্লায়ারের হিসাব এখানে বদলায় না।
 * পুরোনো লেজার সারি মুছে বা নতুন করে লেখা হয় না।
 */

if (!function_exists('ame_dual_role_supplier_due_after')) {
    /**
     * বিক্রয়/পেমেন্টের পর সাপ্লায়ার তালিকার বকেয়া।
     * null মানে লিখতে হবে না — ইতিমধ্যে মিলে আছে।
     */
    function ame_dual_role_supplier_due_after(float $oldDue, float $oldCustomer, float $newCustomer): ?float
    {
        $oldDue = round($oldDue, 2);
        $oldCustomer = round($oldCustomer, 2);
        $newCustomer = round($newCustomer, 2);
        $mirror = round(-$newCustomer, 2);
        if (abs($oldDue - $mirror) <= 0.02) {
            return null;
        }
        if (abs($oldDue + $oldCustomer) <= 0.02) {
            return $mirror;
        }
        $next = round($oldDue - ($newCustomer - $oldCustomer), 2);
        if (abs($next - $oldDue) <= 0.009) {
            return null;
        }
        return $next;
    }
}

if (!function_exists('ame_dual_role_column')) {
    function ame_dual_role_column(mysqli $db, string $table, string $column): bool
    {
        static $cache = [];
        if ($table !== 'customers' && $table !== 'suppliers') {
            return false;
        }
        if (!preg_match('/^[a-z_]+$/', $column)) {
            return false;
        }
        $key = $table . '.' . $column;
        if (array_key_exists($key, $cache)) {
            return $cache[$key];
        }
        $res = @$db->query("SHOW COLUMNS FROM `{$table}` LIKE '{$column}'");
        $cache[$key] = $res instanceof mysqli_result && $res->num_rows > 0;
        return $cache[$key];
    }
}

if (!function_exists('ame_dual_role_is_directory')) {
    function ame_dual_role_is_directory(array $row): bool
    {
        if (empty($row['is_supplier'])) {
            return false;
        }
        if (!array_key_exists('is_customer', $row)) {
            return true;
        }
        return (string)$row['is_customer'] !== '0';
    }
}

if (!function_exists('ame_dual_role_supplier_id')) {
    function ame_dual_role_supplier_id(mysqli $db, array $customer): int
    {
        $sid = (int)($customer['linked_supplier_id'] ?? 0);
        if ($sid > 0) {
            return $sid;
        }
        $phone = trim((string)($customer['phone'] ?? ''));
        if ($phone === '' || !ame_dual_role_column($db, 'suppliers', 'phone')) {
            return 0;
        }
        $sql = 'SELECT id FROM suppliers WHERE phone = ?';
        if (ame_dual_role_column($db, 'suppliers', 'status')) {
            $sql .= " AND status = 'active'";
        }
        $sql .= ' ORDER BY id ASC LIMIT 2';
        $st = @$db->prepare($sql);
        if (!$st) {
            return 0;
        }
        $st->bind_param('s', $phone);
        $st->execute();
        $res = $st->get_result();
        $ids = [];
        if ($res) {
            while ($row = $res->fetch_assoc()) {
                $ids[] = (int)($row['id'] ?? 0);
            }
        }
        $st->close();
        if (count($ids) !== 1 || $ids[0] <= 0) {
            return 0;
        }
        $cid = (int)($customer['id'] ?? 0);
        if ($cid > 0 && ame_dual_role_column($db, 'customers', 'linked_supplier_id')) {
            $link = @$db->prepare(
                'UPDATE customers SET linked_supplier_id = ? WHERE id = ? AND (linked_supplier_id IS NULL OR linked_supplier_id = 0)'
            );
            if ($link) {
                $link->bind_param('ii', $ids[0], $cid);
                $link->execute();
                $link->close();
            }
        }
        return $ids[0];
    }
}

if (!function_exists('ame_dual_role_customer_id')) {
    function ame_dual_role_customer_id(mysqli $db, int $supplierId): int
    {
        if ($supplierId <= 0 || !ame_dual_role_column($db, 'customers', 'linked_supplier_id')) {
            return 0;
        }
        $sql = 'SELECT id, is_supplier, is_customer FROM customers WHERE linked_supplier_id = ? ORDER BY id ASC LIMIT 8';
        if (!ame_dual_role_column($db, 'customers', 'is_customer')) {
            $sql = 'SELECT id, is_supplier FROM customers WHERE linked_supplier_id = ? ORDER BY id ASC LIMIT 8';
        }
        $st = @$db->prepare($sql);
        if (!$st) {
            return 0;
        }
        $st->bind_param('i', $supplierId);
        $st->execute();
        $res = $st->get_result();
        $found = 0;
        if ($res) {
            while ($row = $res->fetch_assoc()) {
                if (ame_dual_role_is_directory($row)) {
                    $found = (int)$row['id'];
                    break;
                }
            }
        }
        $st->close();
        return $found;
    }
}

if (!function_exists('ame_dual_role_allow')) {
    function ame_dual_role_allow(mysqli $db): void
    {
        if (function_exists('ame_party_balance_allow_write')) {
            ame_party_balance_allow_write($db);
            return;
        }
        @$db->query('SET @ame_party_balance_write = 1');
    }
}

if (!function_exists('ame_sync_supplier_due_from_customer')) {
    function ame_sync_supplier_due_from_customer($db, $customer_id, $new_balance): void
    {
        if (!($db instanceof mysqli)) {
            return;
        }
        $customer_id = (int)$customer_id;
        if ($customer_id <= 0) {
            return;
        }
        try {
            $st = @$db->prepare('SELECT id, phone, is_supplier, is_customer, linked_supplier_id FROM customers WHERE id = ? LIMIT 1');
            if (!$st) {
                $st = @$db->prepare('SELECT id, phone, is_supplier FROM customers WHERE id = ? LIMIT 1');
            }
            if (!$st) {
                return;
            }
            $st->bind_param('i', $customer_id);
            $st->execute();
            $customer = $st->get_result()->fetch_assoc();
            $st->close();
            if (!$customer || !ame_dual_role_is_directory($customer)) {
                return;
            }
            $sid = ame_dual_role_supplier_id($db, $customer);
            if ($sid <= 0) {
                return;
            }
            $dueSt = @$db->prepare('SELECT total_due FROM suppliers WHERE id = ? LIMIT 1');
            if (!$dueSt) {
                return;
            }
            $dueSt->bind_param('i', $sid);
            $dueSt->execute();
            $dueRow = $dueSt->get_result()->fetch_assoc();
            $dueSt->close();
            if (!$dueRow) {
                return;
            }
            $new_balance = round((float)$new_balance, 2);
            $oldCustomer = $new_balance;
            $led = @$db->prepare(
                'SELECT debit, credit, running_balance FROM customer_ledger WHERE customer_id = ? ORDER BY id DESC LIMIT 1'
            );
            if ($led) {
                $led->bind_param('i', $customer_id);
                $led->execute();
                $line = $led->get_result()->fetch_assoc();
                $led->close();
                if ($line && abs((float)$line['running_balance'] - $new_balance) <= 0.02) {
                    $oldCustomer = round((float)$line['running_balance'] - (float)$line['debit'] + (float)$line['credit'], 2);
                }
            }
            $next = ame_dual_role_supplier_due_after((float)$dueRow['total_due'], $oldCustomer, $new_balance);
            if ($next === null) {
                return;
            }
            ame_dual_role_allow($db);
            $upd = @$db->prepare('UPDATE suppliers SET total_due = ? WHERE id = ?');
            if (!$upd) {
                return;
            }
            $upd->bind_param('di', $next, $sid);
            $upd->execute();
            $upd->close();
        } catch (Throwable $e) {
            error_log('dual-role supplier sync: ' . $e->getMessage());
        }
    }
}

if (!function_exists('ame_purchase_post_commit_supplier_ledger')) {
    /**
     * সাপ্লায়ার হিসেবে ক্রয় হলে যুক্ত কাস্টমার তালিকায়ও একই মেমো বসে।
     * একই রেফারেন্স থাকলে দ্বিতীয়বার লেখে না।
     */
    function ame_purchase_post_commit_supplier_ledger($db, int $supplier_id, string $memo_no, float $grand_total, float $paid_total): void
    {
        if (!($db instanceof mysqli) || $supplier_id <= 0) {
            return;
        }
        $memo_no = trim($memo_no);
        $grand_total = round($grand_total, 2);
        $paid_total = round(max(0, $paid_total), 2);
        if ($memo_no === '' || ($grand_total <= 0.009 && $paid_total <= 0.009)) {
            return;
        }
        $customerId = ame_dual_role_customer_id($db, $supplier_id);
        if ($customerId <= 0) {
            return;
        }
        $ref = str_starts_with($memo_no, 'PUR-') ? $memo_no : ('PUR-' . $memo_no);
        $lockKey = 'cust_bal_' . $customerId;
        $locked = function_exists('ame_lock') ? ame_lock($db, $lockKey, 8) : false;
        $ownTx = false;
        try {
            if (!$db->begin_transaction()) {
                return;
            }
            $ownTx = true;
            $seen = @$db->prepare('SELECT id FROM customer_ledger WHERE customer_id = ? AND ref_no = ? LIMIT 1');
            if ($seen) {
                $seen->bind_param('is', $customerId, $ref);
                $seen->execute();
                $exists = $seen->get_result()->fetch_assoc();
                $seen->close();
                if ($exists) {
                    if ($ownTx) {
                        $db->commit();
                    }
                    return;
                }
            }
            $bal = @$db->prepare('SELECT receivable_balance FROM customers WHERE id = ? LIMIT 1');
            if (!$bal) {
                if ($ownTx) {
                    $db->rollback();
                }
                return;
            }
            $bal->bind_param('i', $customerId);
            $bal->execute();
            $row = $bal->get_result()->fetch_assoc();
            $bal->close();
            if (!$row) {
                if ($ownTx) {
                    $db->rollback();
                }
                return;
            }
            $running = round((float)$row['receivable_balance'], 2);
            $date = date('Y-m-d');
            ame_dual_role_allow($db);
            if ($grand_total > 0.009) {
                $running = round($running - $grand_total, 2);
                $ins = @$db->prepare(
                    "INSERT INTO customer_ledger
                        (customer_id, txn_date, module_type, ref_no, description, debit, credit, running_balance, balance_field)
                     VALUES (?, ?, 'পণ্য ক্রয়', ?, ?, 0, ?, ?, 'receivable_balance')"
                );
                if (!$ins) {
                    if ($ownTx) {
                        $db->rollback();
                    }
                    return;
                }
                $desc = 'পণ্য ক্রয় (মেমো: ' . $memo_no . ')';
                $ins->bind_param('isssdd', $customerId, $date, $ref, $desc, $grand_total, $running);
                if (!$ins->execute()) {
                    $ins->close();
                    if ($ownTx) {
                        $db->rollback();
                    }
                    return;
                }
                $ins->close();
            }
            if ($paid_total > 0.009) {
                $running = round($running + $paid_total, 2);
                $ins = @$db->prepare(
                    "INSERT INTO customer_ledger
                        (customer_id, txn_date, module_type, ref_no, description, debit, credit, running_balance, balance_field)
                     VALUES (?, ?, 'ক্রয় পরিশোধ', ?, ?, ?, 0, ?, 'receivable_balance')"
                );
                if (!$ins) {
                    if ($ownTx) {
                        $db->rollback();
                    }
                    return;
                }
                $desc = 'ক্রয় বাবদ পরিশোধ (মেমো: ' . $memo_no . ')';
                $ins->bind_param('isssdd', $customerId, $date, $ref, $desc, $paid_total, $running);
                if (!$ins->execute()) {
                    $ins->close();
                    if ($ownTx) {
                        $db->rollback();
                    }
                    return;
                }
                $ins->close();
            }
            $upd = @$db->prepare('UPDATE customers SET receivable_balance = ? WHERE id = ?');
            if (!$upd) {
                if ($ownTx) {
                    $db->rollback();
                }
                return;
            }
            $upd->bind_param('di', $running, $customerId);
            if (!$upd->execute()) {
                $upd->close();
                if ($ownTx) {
                    $db->rollback();
                }
                return;
            }
            $upd->close();
            if ($ownTx) {
                $db->commit();
            }
        } catch (Throwable $e) {
            if ($ownTx) {
                @$db->rollback();
            }
            error_log('dual-role purchase sync: ' . $e->getMessage());
        } finally {
            if ($locked && function_exists('ame_unlock')) {
                ame_unlock($db, $lockKey);
            }
        }
    }
}

if (!function_exists('ame_dual_role_mirror_supplier_cash')) {
    /**
     * লিংকড পার্টিকে সাপ্লায়ার পেমেন্ট/বাতিল কাস্টমার লেজারে একবারই বসে।
     * একই রেফারেন্স থাকলে দ্বিতীয় সারি হয় না। পুরনো সারি মোছা হয় না।
     */
    function ame_dual_role_mirror_supplier_cash($db, int $supplier_id, string $ref_no, float $amount, bool $shop_paid, string $description, string $txn_date = ''): void
    {
        if (!($db instanceof mysqli) || $supplier_id <= 0) {
            return;
        }
        $amount = round($amount, 2);
        $ref_no = substr(trim($ref_no), 0, 80);
        if ($amount <= 0.009 || $ref_no === '') {
            return;
        }
        $ledgerFile = dirname(__DIR__) . '/modules/customers/customer_ledger_functions.php';
        if ((!function_exists('add_ledger_entry') || !function_exists('ame_party_linked_customer_id')) && is_file($ledgerFile)) {
            require_once $ledgerFile;
        }
        $customerId = function_exists('ame_party_linked_customer_id')
            ? (int)ame_party_linked_customer_id($db, $supplier_id)
            : ame_dual_role_customer_id($db, $supplier_id);
        if ($customerId <= 0) {
            return;
        }
        if (!function_exists('add_ledger_entry')) {
            return;
        }
        if (function_exists('ame_ledger_ref_exists') && ame_ledger_ref_exists($db, $customerId, $ref_no)) {
            return;
        }
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $txn_date)) {
            $txn_date = date('Y-m-d');
        }
        $debit = $shop_paid ? $amount : 0.0;
        $credit = $shop_paid ? 0.0 : $amount;
        $module = $shop_paid ? 'সাপ্লায়ার পেমেন্ট' : 'পেমেন্ট বাতিল';
        add_ledger_entry($db, $customerId, $module, $ref_no, $description, $debit, $credit, $txn_date);
    }
}
