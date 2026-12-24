<?php
declare(strict_types=1);

require_once __DIR__ . '/../../../../includes/config.php';
require_once __DIR__ . '/../../../../includes/account_functions.php';
require_once __DIR__ . '/../../../../includes/return_v2_functions.php';

function ame_unified_return_redirect(string $location): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_write_close();
    }
    while (ob_get_level() > 0) {
        if (!@ob_end_clean()) {
            break;
        }
    }
    if (!headers_sent()) {
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        header('Pragma: no-cache');
        header('Expires: 0');
        header('Location: ' . $location, true, 303);
    }
    exit;
}

function ame_unified_return_fail(string $message): void
{
    $_SESSION['error'] = $message;
    ame_unified_return_redirect('/modules/returns/v2/dashboard.php?focus=return-form&_t=' . time());
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    ame_unified_return_fail('শুধু POST রিকোয়েস্ট অনুমোদিত।');
}
csrf_verify();

function ame_unified_return_lines(string $json, bool $replacement): array
{
    $raw = json_decode($json, true);
    if (!is_array($raw)) {
        return [];
    }
    $lines = [];
    foreach ($raw as $row) {
        if (!is_array($row)) {
            continue;
        }
        $productId = (int)($row['product_id'] ?? 0);
        $qty = round((float)($row['qty'] ?? 0), 2);
        $price = round((float)($row['unit_price'] ?? 0), 2);
        if ($productId <= 0 || $qty <= 0 || $price < 0) {
            continue;
        }
        $lines[] = [
            'product_id' => $productId,
            'qty' => $qty,
            'unit_price' => $price,
            'line_total' => round($qty * $price, 2),
            'is_replacement' => $replacement ? 1 : 0,
            'return_to_stock' => !empty($row['return_to_stock']) ? 1 : 0,
        ];
    }
    return $lines;
}

$returnLines = ame_unified_return_lines((string)($_POST['return_items_json'] ?? '[]'), false);
$exchangeLines = ame_unified_return_lines((string)($_POST['exchange_items_json'] ?? '[]'), true);
if ($returnLines === [] && $exchangeLines === []) {
    ame_unified_return_fail('অন্তত একটি ফেরত বা বদলি পণ্য যোগ করুন।');
}

$customerId = (int)($_POST['customer_id'] ?? 0);
$customerId = $customerId > 0 ? $customerId : null;
$customerName = trim((string)($_POST['customer_name'] ?? ''));
$customerName = $customerId ? $customerName : 'রিটেইল কাস্টমার';
$salesType = in_array($_POST['sales_type'] ?? '', ['retail', 'wholesale', 'dealer'], true)
    ? (string)$_POST['sales_type']
    : 'retail';
$reason = trim((string)($_POST['reason'] ?? ''));
$clip = static function (string $value, int $length): string {
    return function_exists('mb_substr') ? mb_substr($value, 0, $length) : substr($value, 0, $length);
};
$reason = $reason !== '' ? $clip($reason, 255) : 'বিক্রয় ফেরত/পণ্য বদল';
$notes = $clip(trim((string)($_POST['notes'] ?? '')), 500);

$returnTotal = round(array_sum(array_column($returnLines, 'line_total')), 2);
$exchangeTotal = round(array_sum(array_column($exchangeLines, 'line_total')), 2);
$adjustment = round($exchangeTotal - $returnTotal, 2);

$paidAmount = round(max(0, (float)($_POST['paid_amount'] ?? 0)), 2);
$refundMethod = 'customer_balance';
$accountId = null;
$selectedAccount = null;
$rawAccount = trim((string)($_POST['account_id'] ?? ''));
if ($rawAccount !== '' && $rawAccount !== 'customer_balance') {
    $resolved = ame_posted_shop_account_id($db, $rawAccount);
    if (!$resolved && ctype_digit($rawAccount)) {
        $resolved = (int)$rawAccount;
    }
    if ($resolved > 0) {
        try {
            $selectedAccount = ame_require_active_account($db, $resolved);
            $accountId = $resolved;
            $method = ame_account_payment_method($selectedAccount);
            $refundMethod = $method === 'bank' ? 'bank_transfer' : ($method === 'mobile' ? 'mobile_banking' : 'cash_refund');
        } catch (Throwable $e) {
            ame_unified_return_fail($e->getMessage());
        }
    }
}
$maxCash = abs($adjustment);
if ($paidAmount > $maxCash + 0.001) {
    ame_unified_return_fail('নগদ পরিমাণ পণ্যের পার্থক্যের চেয়ে বেশি হতে পারে না।');
}
if ($paidAmount >= 0.005 && !$accountId) {
    ame_unified_return_fail('নগদ জমা/রিফান্ডের জন্য একটি পেমেন্ট অ্যাকাউন্ট নির্বাচন করুন।');
}

$saleId = null;
$sale = null;
$invoiceReference = trim((string)($_POST['invoice_reference'] ?? ''));
if ($invoiceReference !== '') {
    $sale = ame_return_v2_resolve_sale_by_reference($db, $invoiceReference);
    if (!$sale) {
        ame_unified_return_fail('ইনভয়েস/মেমো খুঁজে পাওয়া যায়নি।');
    }
    $saleId = (int)$sale['id'];
    if (!$customerId && !empty($sale['customer_id'])) {
        $customerId = (int)$sale['customer_id'];
        $customerName = trim((string)($sale['customer_name'] ?? '')) ?: 'রিটেইল কাস্টমার';
        $invoiceType = strtolower((string)($sale['customer_type'] ?? $sale['sales_type'] ?? ''));
        if (in_array($invoiceType, ['wholesale', 'dealer'], true)) {
            $salesType = $invoiceType;
        } elseif ($salesType === 'retail') {
            $salesType = 'retail';
        }
    }
}
if ($sale && $customerId && !empty($sale['customer_id']) && (int)$sale['customer_id'] !== $customerId) {
    ame_unified_return_fail('নির্বাচিত কাস্টমার এই ইনভয়েসের কাস্টমার নন।');
}
if ($customerId) {
    $customerStmt = $db->prepare('SELECT id, name FROM customers WHERE id = ? AND is_customer = 1 LIMIT 1');
    $customerStmt->bind_param('i', $customerId);
    $customerStmt->execute();
    $customer = $customerStmt->get_result()->fetch_assoc();
    $customerStmt->close();
    if (!$customer) {
        ame_unified_return_fail('নির্বাচিত কাস্টমার খুঁজে পাওয়া যায়নি।');
    }
    $customerName = trim((string)$customer['name']) ?: 'রিটেইল কাস্টমার';
}
if (abs($adjustment) >= 0.005 && !$customerId && $paidAmount + 0.001 < abs($adjustment)) {
    $message = $adjustment > 0
        ? 'রিটেইল কাস্টমারের বাড়তি টাকা পুরোপুরি এই অ্যাকাউন্টে জমা দিন।'
        : 'রিটেইল কাস্টমারের রিফান্ড পুরোপুরি এই অ্যাকাউন্ট থেকে দিন।';
    ame_unified_return_fail($message);
}
if (abs($adjustment) >= 0.005 && !$customerId && !$accountId) {
    $message = $adjustment > 0
        ? 'কাস্টমারের কাছ থেকে বাড়তি টাকা যে অ্যাকাউন্টে জমা হবে সেটি নির্বাচন করুন।'
        : 'রিফান্ড যে অ্যাকাউন্ট থেকে যাবে সেটি নির্বাচন করুন।';
    ame_unified_return_fail($message);
}

$returnType = $exchangeLines !== [] ? 'exchange' : ($saleId ? 'invoice_based' : 'manual');
$transactionStarted = false;
try {
    ensure_return_v2_schema($db);
    $db->begin_transaction();
    $transactionStarted = true;

    $allLines = array_merge($returnLines, $exchangeLines);
    $productMap = [];
    foreach ($allLines as $line) {
        $pid = (int)$line['product_id'];
        if (!isset($productMap[$pid])) {
            $product = $db->prepare('SELECT id, name, stock FROM products WHERE id = ? FOR UPDATE');
            $product->bind_param('i', $pid);
            $product->execute();
            $productMap[$pid] = $product->get_result()->fetch_assoc();
            $product->close();
            if (!$productMap[$pid]) {
                throw new RuntimeException('পণ্য #' . $pid . ' খুঁজে পাওয়া যায়নি।');
            }
        }
    }

    if ($saleId) {
        $batched = [];
        foreach ($returnLines as $line) {
            $pid = (int)$line['product_id'];
            $soldStmt = $db->prepare('SELECT qty FROM sale_items WHERE sale_id = ? AND product_id = ? FOR UPDATE');
            $soldStmt->bind_param('ii', $saleId, $pid);
            $soldStmt->execute();
            $soldQty = 0.0;
            $soldRows = $soldStmt->get_result();
            while ($soldRow = $soldRows->fetch_assoc()) {
                $soldQty += (float)($soldRow['qty'] ?? 0);
            }
            $soldStmt->close();
            if ($soldQty <= 0) {
                throw new RuntimeException('«' . $productMap[$pid]['name'] . '» এই ইনভয়েসে নেই।');
            }
            $already = get_already_returned_qty($db, $saleId, $pid, true);
            $batched[$pid] = (float)($batched[$pid] ?? 0) + $line['qty'];
            if ($batched[$pid] > ($soldQty - $already) + 0.001) {
                throw new RuntimeException('«' . $productMap[$pid]['name'] . '» সর্বোচ্চ ফেরতযোগ্য পরিমাণ ' . max(0, $soldQty - $already) . '।');
            }
        }
    }

    $returnNo = generate_return_no($db);
    $userId = (int)($_SESSION['user_id'] ?? 0);
    // Stock and goods due always go through complete_return_transaction.
    // Cash receive/refund is posted afterwards so partial amounts can remain on Due.
    $completeRefundMethod = 'customer_balance';
    $completeAccountId = null;
    $remainder = round(abs($adjustment) - $paidAmount, 2);
    $paymentStatus = ($paidAmount >= 0.005 && $remainder < 0.005)
        ? 'paid'
        : ($customerId ? 'adjusted' : 'paid');

    $stmt = $db->prepare(
        "INSERT INTO sale_returns_v2
            (return_no, sale_id, customer_id, customer_name, sales_type, return_type,
             return_amount, exchange_amount, customer_adjustment, refund_method, account_id,
             payment_status, reason, notes, return_date, status, created_by, approved_by, approved_at)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, CURDATE(), 'approved', ?, ?, NOW())"
    );
    $stmt->bind_param(
        'siisssdddsisssii',
        $returnNo,
        $saleId,
        $customerId,
        $customerName,
        $salesType,
        $returnType,
        $returnTotal,
        $exchangeTotal,
        $adjustment,
        $completeRefundMethod,
        $completeAccountId,
        $paymentStatus,
        $reason,
        $notes,
        $userId,
        $userId
    );
    $stmt->execute();
    $returnId = (int)$stmt->insert_id;
    $stmt->close();

    $itemStmt = $db->prepare(
        'INSERT INTO sale_return_items
            (return_id, product_id, returned_qty, unit_price, line_total, is_replacement, return_to_stock)
         VALUES (?, ?, ?, ?, ?, ?, ?)'
    );
    foreach ($allLines as $line) {
        $pid = (int)$line['product_id'];
        $qty = (float)$line['qty'];
        $price = (float)$line['unit_price'];
        $lineTotal = (float)$line['line_total'];
        $replacement = (int)$line['is_replacement'];
        $toStock = (int)$line['return_to_stock'];
        $itemStmt->bind_param('iidddii', $returnId, $pid, $qty, $price, $lineTotal, $replacement, $toStock);
        $itemStmt->execute();
    }
    $itemStmt->close();

    ame_return_v2_ensure_customer_ledger();
    complete_return_transaction($db, $returnId, $userId, false);

    if ($paidAmount >= 0.005 && $accountId) {
        $accName = trim((string)($selectedAccount['account_name'] ?? ''));
        if ($adjustment > 0.005) {
            account_credit($accountId, $paidAmount, 'sale_return_receive', $returnId, 'বিক্রয় ফেরত/বদল — জমা (' . $returnNo . ')');
            if ($customerId) {
                add_ledger_entry(
                    $db,
                    $customerId,
                    'PAYMENT',
                    $returnNo . '-PAY',
                    'বিক্রয় ফেরত/বদল — নগদ জমা' . ($accName !== '' ? ' · ' . $accName : ''),
                    0,
                    $paidAmount
                );
            }
        } else {
            account_debit($accountId, $paidAmount, 'sale_return_refund', $returnId, 'বিক্রয় ফেরত — নগদ রিফান্ড (' . $returnNo . ')', true);
            if ($customerId) {
                add_ledger_entry(
                    $db,
                    $customerId,
                    'উত্তোলন',
                    $returnNo . '-REF',
                    'বিক্রয় ফেরত — নগদ রিফান্ড' . ($accName !== '' ? ' · ' . $accName : ''),
                    $paidAmount,
                    0
                );
            }
        }
        $updCash = $db->prepare('UPDATE sale_returns_v2 SET account_id = ?, refund_method = ?, payment_status = ? WHERE id = ?');
        $updCash->bind_param('issi', $accountId, $refundMethod, $paymentStatus, $returnId);
        $updCash->execute();
        $updCash->close();
        if ($customerId) {
            $prevSnap = null;
            $snap = $db->prepare('SELECT previous_due FROM sale_returns_v2 WHERE id = ? LIMIT 1');
            if ($snap) {
                $snap->bind_param('i', $returnId);
                $snap->execute();
                $snapRow = $snap->get_result()->fetch_assoc();
                $snap->close();
                if ($snapRow && $snapRow['previous_due'] !== null) {
                    $prevSnap = (float)$snapRow['previous_due'];
                }
            }
            $afterDue = ame_return_customer_due($db, $customerId);
            ame_return_store_due_snapshot($db, $returnId, $prevSnap ?? $afterDue, $afterDue);
        }
    }

    log_activity('Unified Sales Return', 'Returns', $returnNo);
    $db->commit();
    $transactionStarted = false;
    $_SESSION['success'] = 'লেনদেন সম্পন্ন (' . $returnNo . ') — ফেরত ৳' . number_format($returnTotal, 2)
        . ', বদলি ৳' . number_format($exchangeTotal, 2) . '।';
    ame_unified_return_redirect('/modules/returns/v2/view.php?id=' . $returnId . '&_t=' . time());
} catch (Throwable $e) {
    if ($transactionStarted) {
        $db->rollback();
    }
    error_log('Unified return failed: ' . $e->getMessage());
    ame_unified_return_fail($e->getMessage() ?: 'লেনদেন সংরক্ষণ করা যায়নি।');
}
