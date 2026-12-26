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

$fmt = static function (float $n): string {
    $shown = rtrim(rtrim(number_format($n, 3, '.', ''), '0'), '.');
    return $shown === '' ? '0' : $shown;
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
$save = trim((string)($_POST['save'] ?? 'both'));
if (!in_array($save, ['both', 'stock', 'alert'], true)) {
    $save = 'both';
}

$want_stock = $save === 'both' || $save === 'stock';
$want_alert = $save === 'both' || $save === 'alert';

$raw_qty = trim((string)($_POST['qty'] ?? ''));
$raw_alert = trim((string)($_POST['min_stock'] ?? ''));

if ($product_id <= 0) {
    $reply(false, 'পণ্য ঠিক নেই।');
}
if ($want_stock && ($raw_qty === '' || !is_numeric($raw_qty))) {
    $reply(false, 'স্টকের সংখ্যা ঠিক নেই।');
}
if ($want_alert && ($raw_alert === '' || !is_numeric($raw_alert))) {
    $reply(false, 'স্টক অ্যালার্টের সংখ্যা ঠিক নেই।');
}

$qty = $want_stock ? round((float)$raw_qty, 3) : null;
$alert = $want_alert ? round((float)$raw_alert, 3) : null;
if ($qty !== null && $qty < 0) {
    $reply(false, 'স্টক শূন্যের নিচে নামানো যায় না।');
}
if ($alert !== null && $alert < 0) {
    $reply(false, 'স্টক অ্যালার্ট শূন্যের নিচে নামানো যায় না।');
}

$check = $db->prepare('SELECT id, COALESCE(min_stock, 0) AS min_stock FROM products WHERE id = ? LIMIT 1');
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

if ($want_stock && $qty !== null) {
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
}

if ($want_alert && $alert !== null) {
    $upd = $db->prepare('UPDATE products SET min_stock = ? WHERE id = ?');
    if (!$upd) {
        $reply(false, 'স্টক অ্যালার্ট আপডেট হয়নি।');
    }
    $upd->bind_param('di', $alert, $product_id);
    $alert_saved = $upd->execute();
    $upd->close();
    if (!$alert_saved) {
        $reply(false, 'স্টক অ্যালার্ট আপডেট হয়নি।');
    }
}

$final_alert = $alert !== null ? $alert : (float)($found['min_stock'] ?? 0);
$final_stock = $qty;
if ($final_stock === null) {
    $stock_row = null;
    if ($store_id > 0) {
        $cur = $db->prepare('SELECT COALESCE(ss.qty, p.stock) AS store_qty FROM products p LEFT JOIN store_stock ss ON ss.product_id = p.id AND ss.store_id = ? WHERE p.id = ? LIMIT 1');
        if ($cur) {
            $cur->bind_param('ii', $store_id, $product_id);
            $cur->execute();
            $stock_row = $cur->get_result()->fetch_assoc();
            $cur->close();
        }
    }
    if (!$stock_row) {
        $cur = $db->prepare('SELECT stock AS store_qty FROM products WHERE id = ? LIMIT 1');
        if ($cur) {
            $cur->bind_param('i', $product_id);
            $cur->execute();
            $stock_row = $cur->get_result()->fetch_assoc();
            $cur->close();
        }
    }
    $final_stock = (float)($stock_row['store_qty'] ?? 0);
}

if ($final_stock > $final_alert) {
    $sid = max(0, $store_id);
    $drop = $db->prepare('DELETE FROM ame_stock_shortlist WHERE product_id = ? AND store_id = ?');
    if ($drop) {
        $drop->bind_param('ii', $product_id, $sid);
        $drop->execute();
        $drop->close();
    }
}

if (session_status() === PHP_SESSION_ACTIVE) {
    unset($_SESSION['ame_stock_badge']);
}

$extra = ['product_id' => $product_id];
if ($qty !== null) {
    $extra['stock'] = $fmt($qty);
}
$extra['min_stock'] = $fmt($final_alert);
$extra['on_short'] = $final_stock <= $final_alert;
$extra['leave'] = true;

$message = 'স্টক ও স্টক অ্যালার্ট আপডেট হয়েছে।';
if ($save === 'stock') {
    $message = 'স্টক আপডেট হয়েছে।';
} elseif ($save === 'alert') {
    $message = 'স্টক অ্যালার্ট আপডেট হয়েছে।';
}
$reply(true, $message, $extra);
