<?php
/**
 * বিক্রয় ডেস্কের ক্রেতা/সাপ্লায়ার সার্চ। পুরো তালিকা পেজে বসায় না।
 */
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/supplier_functions.php';
require_once __DIR__ . '/../../includes/sales/sale_common.php';
if (is_file(__DIR__ . '/../../includes/customer_wholesale_col.php')) {
    require_once __DIR__ . '/../../includes/customer_wholesale_col.php';
}
if (is_file(__DIR__ . '/../../includes/party_purge.php')) {
    require_once __DIR__ . '/../../includes/party_purge.php';
}

header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store');

if (!isset($db) || !($db instanceof mysqli)) {
    echo '[]';
    exit;
}

$wholesale_col = function_exists('ame_customer_wholesale_col_ready') && ame_customer_wholesale_col_ready($db);
$wholesale_sel = $wholesale_col ? ', c.always_wholesale' : '';

$q = trim((string)($_GET['q'] ?? ''));
if (function_exists('mb_substr')) {
    $q = mb_substr($q, 0, 80);
} else {
    $q = substr($q, 0, 80);
}
$filter = (string)($_GET['filter'] ?? '');
if (!in_array($filter, ['customer', 'supplier', ''], true)) {
    $filter = '';
}
$showAll = (string)($_GET['all'] ?? '') === '1';
if ($q === '' && !$showAll) {
    echo '[]';
    exit;
}

$live = '1=1';
if (function_exists('ame_supplier_live_sql')) {
    $live = ame_supplier_live_sql($db, 's');
}

$where = [
    '(c.is_customer = 1 OR c.is_customer IS NULL OR c.is_supplier = 1)',
    '(c.is_customer = 1 OR c.is_customer IS NULL OR c.linked_supplier_id IS NULL OR c.linked_supplier_id = 0 OR ' . $live . ')',
];
if (function_exists('ame_customer_live_sql')) {
    $where[] = ame_customer_live_sql($db, 'c');
}
if (function_exists('ame_customer_active_sql')) {
    $where[] = ame_customer_active_sql('c');
}
/* সাপ্লায়ার টেবিল স্ট্যাটাস দিয়ে কাস্টমার লুকাবেন না — customers.statusই যথেষ্ট */
if ($filter === 'supplier') {
    $where[] = 'c.is_supplier = 1';
} elseif ($filter === 'customer') {
    $where[] = '(c.is_customer = 1 OR c.is_customer IS NULL OR c.is_supplier = 1)';
}

$types = '';
$params = [];
if ($q !== '') {
    $like = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $q) . '%';
    $digits = preg_replace('/\D+/', '', $q);
    $tail = is_string($digits) && strlen($digits) >= 6 ? ('%' . substr($digits, -10) . '%') : $like;
    $where[] = '(c.name LIKE ? OR c.phone LIKE ? OR IFNULL(c.alt_phone, \'\') LIKE ? OR IFNULL(c.customer_code, \'\') LIKE ? OR CAST(c.id AS CHAR) LIKE ? OR IFNULL(c.address, \'\') LIKE ? OR IFNULL(c.nid, \'\') LIKE ? OR REPLACE(REPLACE(REPLACE(IFNULL(c.phone, \'\'), \' \', \'\'), \'-\', \'\'), \'+\', \'\') LIKE ?)';
    $types = 'ssssssss';
    $params = [$like, $like, $like, $like, $like, $like, $like, $tail];
}

$base_select = 'SELECT c.id, c.name, c.phone, c.alt_phone, c.customer_code, c.receivable_balance, c.payable_balance, c.is_supplier, c.is_customer, c.credit_limit'
    . $wholesale_sel
    . ' FROM customers c
        LEFT JOIN suppliers s ON s.id = c.linked_supplier_id
        WHERE ' . implode(' AND ', $where) . '
        ORDER BY c.name ASC
        LIMIT 400';

$sql = $base_select;

$stmt = @$db->prepare($sql);
if (!$stmt && $wholesale_col) {
    $wholesale_col = false;
    $wholesale_sel = '';
    $sql = 'SELECT c.id, c.name, c.phone, c.alt_phone, c.customer_code, c.receivable_balance, c.payable_balance, c.is_supplier, c.is_customer, c.credit_limit
        FROM customers c
        LEFT JOIN suppliers s ON s.id = c.linked_supplier_id
        WHERE ' . implode(' AND ', $where) . '
        ORDER BY c.name ASC
        LIMIT 400';
    $stmt = @$db->prepare($sql);
}
if (!$stmt && $q !== '') {
    $where[count($where) - 1] = '(c.name LIKE ? OR c.phone LIKE ? OR c.customer_code LIKE ? OR CAST(c.id AS CHAR) LIKE ?)';
    $types = 'ssss';
    $params = array_slice($params, 0, 4);
    $sql = 'SELECT c.id, c.name, c.phone, c.customer_code, c.receivable_balance, c.payable_balance, c.is_supplier, c.is_customer, c.credit_limit'
        . $wholesale_sel
        . ' FROM customers c
            LEFT JOIN suppliers s ON s.id = c.linked_supplier_id
            WHERE ' . implode(' AND ', $where) . '
            ORDER BY c.name ASC
            LIMIT 400';
    $stmt = @$db->prepare($sql);
}
if (!$stmt) {
    $why = 'POS party search prepare failed: ' . (string)$db->error;
    error_log($why);
    if (function_exists('ame_error_write_event')) {
        ame_error_write_event('POS', $why, __FILE__, __LINE__);
    }
    echo '[]';
    exit;
}
if ($types !== '') {
    $stmt->bind_param($types, ...$params);
}
if (!$stmt->execute()) {
    $why = 'POS party search execute failed: ' . (string)$stmt->error;
    error_log($why);
    if (function_exists('ame_error_write_event')) {
        ame_error_write_event('POS', $why, __FILE__, __LINE__);
    }
    $stmt->close();
    echo '[]';
    exit;
}
$res = $stmt->get_result();
$rawRows = [];
if ($res) {
    while ($row = $res->fetch_assoc()) {
        $rawRows[] = $row;
    }
}
$stmt->close();

$identityFile = __DIR__ . '/../customers/customer_identity.php';
if (is_file($identityFile)) {
    require_once $identityFile;
}

/* এক মোবাইলে সেরা রো রাখো: কাস্টমার অগ্রাধিকার, তারপর |ব্যালেন্স| */
$bestByPhone = [];
$noPhone = [];
foreach ($rawRows as $row) {
    $isSupplier = !empty($row['is_supplier']);
    $isCustomer = !isset($row['is_customer']) || (string)$row['is_customer'] === '' || (int)$row['is_customer'] === 1;
    $balance = function_exists('ame_resolve_party_sale_balance')
        ? ame_resolve_party_sale_balance($row, null)
        : round((float)($row['receivable_balance'] ?? 0) - max(0.0, (float)($row['payable_balance'] ?? 0)), 2);
    $phone = (string)($row['phone'] ?? '');
    $phoneKey = function_exists('ame_customer_phone_key')
        ? ame_customer_phone_key($phone)
        : (string)preg_replace('/\D+/', '', $phone);
    $item = [
        'id' => (int)$row['id'],
        'name' => $isSupplier ? (((string)($row['name'] ?? '')) . ' [সাপ্লায়ার]') : (string)($row['name'] ?? ''),
        'rawName' => (string)($row['name'] ?? ''),
        'phone' => $phone,
        'alt' => (string)($row['alt_phone'] ?? ''),
        'code' => (string)($row['customer_code'] ?? $row['id']),
        'partyCode' => '',
        'isSupplier' => $isSupplier,
        'isCustomer' => $isCustomer,
        'due' => number_format($balance, 2, '.', ''),
        'credit' => number_format((float)($row['credit_limit'] ?? 0), 2, '.', ''),
        'alwaysWholesale' => $wholesale_col && !empty($row['always_wholesale']),
        '_bal' => abs($balance),
        '_cust' => $isCustomer ? 1 : 0,
    ];
    if ($phoneKey === '') {
        $noPhone[] = $item;
        continue;
    }
    if (!isset($bestByPhone[$phoneKey])) {
        $bestByPhone[$phoneKey] = $item;
        continue;
    }
    $prev = $bestByPhone[$phoneKey];
    if ($item['_cust'] > $prev['_cust']
        || ($item['_cust'] === $prev['_cust'] && $item['_bal'] > $prev['_bal'])) {
        $bestByPhone[$phoneKey] = $item;
    }
}

$out = array_values(array_merge(array_values($bestByPhone), $noPhone));
foreach ($out as &$row) {
    unset($row['_bal'], $row['_cust']);
}
unset($row);

echo json_encode($out, JSON_UNESCAPED_UNICODE);