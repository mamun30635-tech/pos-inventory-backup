<?php
/**
 * 10.98.1366 — Enable/Disable শুধু status। ব্যালেন্স/অ্যামাউন্ট বদলায় না।
 * নিষ্ক্রিয় থাকলে সব মডিউল সার্চ/পিকার থেকে লুকানো।
 */
require_once __DIR__ . '/../../../includes/config.php';
require_once __DIR__ . '/../customer_schema.php';
require_once __DIR__ . '/../customer_identity.php';
ensure_customer_tables($db);
if (function_exists('ame_customer_status_boot')) {
    ame_customer_status_boot($db);
}
if (is_file(__DIR__ . '/../../../includes/supplier_functions.php')) {
    require_once __DIR__ . '/../../../includes/supplier_functions.php';
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../index.php');
    exit;
}
csrf_verify();

$id = (int)($_POST['id'] ?? 0);
$back = '../index.php';

if ($id <= 0) {
    header('Location: ' . $back);
    exit;
}

$note = 'Enable/Disable সেভ হয়নি। আবার চেষ্টা করুন।';
try {
    $stmt = $db->prepare('SELECT status FROM customers WHERE id = ?');
    if (!$stmt) {
        throw new RuntimeException('status select failed');
    }
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$row) {
        header('Location: ' . $back);
        exit;
    }

    $current_on = ame_customer_status_enabled($row['status'] ?? 1);
    $ok = ame_party_set_active_status($db, 'customer', $id, !$current_on);
    if (!$ok) {
        throw new RuntimeException('status execute failed');
    }
    $note = $current_on
        ? 'এই কাস্টমার এখন নিষ্ক্রিয়। সক্রিয় না করা পর্যন্ত কোনো মডিউলে পাওয়া যাবে না। অ্যামাউন্ট অপরিবর্তিত।'
        : 'এই কাস্টমার এখন সক্রিয় (Enable)।';
} catch (Throwable $e) {
    error_log('toggle_customer_status failed: ' . $e->getMessage());
    $note = 'Enable/Disable সেভ হয়নি। আবার চেষ্টা করুন।';
}

if (session_status() === PHP_SESSION_ACTIVE) {
    $_SESSION['ame_cus_status_note'] = $note;
}
header('Location: ' . $back);
exit;
