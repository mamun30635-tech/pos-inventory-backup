<?php
declare(strict_types=1);

require_once __DIR__ . '/../../../includes/config.php';
require_once __DIR__ . '/../../../includes/stock_alert_functions.php';

$wants_json = ((string)($_POST['ajax'] ?? '') === '1')
    || (isset($_SERVER['HTTP_ACCEPT']) && str_contains((string)$_SERVER['HTTP_ACCEPT'], 'application/json'))
    || (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower((string)$_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest');

$reply = static function (bool $ok, string $message, array $extra = []) use ($wants_json): void {
    if ($wants_json) {
        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode(array_merge(['ok' => $ok, 'message' => $message], $extra), JSON_UNESCAPED_UNICODE);
        exit;
    }
    $target = '/modules/inventory/product_stock_list.php';
    $target .= $ok ? '?ok=1' : ('?err=' . rawurlencode($message));
    header('Location: ' . $target, true, 303);
    exit;
};

if (!ame_stock_alert_can_view($db)) {
    http_response_code(403);
    $reply(false, 'এই অংশ ব্যবহারের অনুমতি নেই।');
}

$is_admin = isset($_SESSION['role']) && strtolower((string)$_SESSION['role']) === 'admin';
if (!$is_admin && !has_permission($db, 'm-inv')) {
    http_response_code(403);
    $reply(false, 'স্টক আপডেটের অনুমতি নেই।');
}

require_post();
csrf_verify();

$product_id = (int)($_POST['product_id'] ?? 0);
$raw_qty = trim((string)($_POST['qty'] ?? ''));
if ($product_id <= 0 || $raw_qty === '' || !is_numeric($raw_qty)) {
    $reply(false, 'পণ্য বা স্টকের সংখ্যা ঠিক নেই।');
}

$qty = round((float)$raw_qty, 3);
if ($qty < 0) {
    $reply(false, 'স্টক শূন্যের নিচে নামানো যায় না।');
}

$check = $db->prepare('SELECT id FROM products WHERE id = ? LIMIT 1');
if (!$check) {
    $reply(false, 'পণ্য যাচাই হয়নি।');
}
$check->bind_param('i', $product_id);
$check->execute();
$found = $check->get_result()->fetch_assoc();
$check->close();
if (!$found) {
    $reply(false, 'পণ্য পাওয়া যায়নি।');
}

$store_id = function_exists('current_store_id') ? (int)current_store_id() : 0;
if ($store_id <= 0 && function_exists('ame_default_store_id')) {
    $store_id = (int)ame_default_store_id($db);
}

$saved = false;
if ($store_id > 0 && function_exists('ame_store_stock_set')) {
    $saved = (bool)ame_store_stock_set($db, $store_id, $product_id, $qty);
} else {
    $upd = $db->prepare('UPDATE products SET stock = ? WHERE id = ?');
    if ($upd) {
        $upd->bind_param('di', $qty, $product_id);
        $saved = $upd->execute();
        $upd->close();
    }
}

if (!$saved) {
    $reply(false, 'স্টক আপডেট হয়নি।');
}

if (session_status() === PHP_SESSION_ACTIVE) {
    unset($_SESSION['ame_stock_badge']);
}

$shown = rtrim(rtrim(number_format($qty, 3, '.', ''), '0'), '.');
if ($shown === '') {
    $shown = '0';
}
$reply(true, 'স্টক আপডেট হয়েছে।', [
    'product_id' => $product_id,
    'stock' => $shown,
]);
