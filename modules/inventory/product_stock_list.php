<?php
require_once '../../includes/config.php';
require_once '../../includes/stock_alert_functions.php';

if (!ame_stock_alert_can_view($db)) {
    http_response_code(403);
    die('❌ এই অংশ ব্যবহারের অনুমতি নেই।');
}

$is_english = current_lang() === 'en';
$can_update = (isset($_SESSION['role']) && strtolower((string)$_SESSION['role']) === 'admin')
    || has_permission($db, 'm-inv');

$words = $is_english
    ? [
        'title' => 'Product Stock List',
        'lead' => 'Products still at or below the stock alert. Update saves both. If stock goes above the alert, that line leaves the list.',
        'search' => 'Search by name, code, or ID',
        'product' => 'Product',
        'stock' => 'Current stock',
        'new' => 'New stock',
        'alert' => 'Stock alert',
        'update' => 'Update',
        'empty' => 'No products found.',
        'store' => 'Store',
        'count' => 'Products',
        'prev' => 'Previous',
        'next' => 'Next',
        'page' => 'Page',
    ]
    : [
        'title' => 'প্রোডাক্ট স্টক লিস্ট',
        'lead' => 'যে পণ্যগুলোর স্টক অ্যালার্টের সমান বা কম। আপডেট দুটোই সেভ করে। স্টক অ্যালার্টের উপরে গেলে লাইনটি তালিকা থেকে সরে যায়।',
        'search' => 'নাম, কোড বা আইডি দিয়ে খুঁজুন',
        'product' => 'পণ্য',
        'stock' => 'বর্তমান স্টক',
        'new' => 'নতুন স্টক',
        'alert' => 'স্টক অ্যালার্ট',
        'update' => 'আপডেট',
        'empty' => 'কোনো পণ্য পাওয়া যায়নি।',
        'store' => 'স্টোর',
        'count' => 'পণ্য',
        'prev' => 'আগে',
        'next' => 'পরে',
        'page' => 'পাতা',
    ];

$h = static function ($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
};
$qtyf = static function ($n) {
    $s = rtrim(rtrim(number_format((float)$n, 3, '.', ''), '0'), '.');
    return $s === '' ? '0' : $s;
};

$store_id = function_exists('current_store_id') ? (int)current_store_id() : 0;
if ($store_id <= 0 && function_exists('ame_default_store_id')) {
    $store_id = (int)ame_default_store_id($db);
}
[$select, $join] = ame_stock_alert_store_parts($store_id);

$q = trim((string)($_GET['q'] ?? ''));
$q = mb_substr($q, 0, 80, 'UTF-8');

$page_size = 50;
$page = max(1, (int)($_GET['page'] ?? 1));

$stock_expr = $store_id > 0 ? 'COALESCE(ss.qty, p.stock)' : 'p.stock';
$where = ' WHERE ' . ame_product_option_sql('p.status')
    . ' AND ' . $stock_expr . ' <= COALESCE(p.min_stock, 0)';
$types = '';
$params = [];
if ($q !== '') {
    $like = '%' . $q . '%';
    $where .= " AND (p.name LIKE ? OR IFNULL(p.sku,'') LIKE ? OR IFNULL(p.oem_code,'') LIKE ?
              OR IFNULL(p.supplier_code,'') LIKE ? OR CAST(p.id AS CHAR) = ?)";
    $types = 'sssss';
    $params = [$like, $like, $like, $like, $q];
}

$total = 0;
$count_sql = 'SELECT COUNT(*) AS c FROM products p ' . $join . $where;
$count_stmt = $db->prepare($count_sql);
if ($count_stmt) {
    if ($types !== '') {
        $count_stmt->bind_param($types, ...$params);
    }
    $count_stmt->execute();
    $count_res = $count_stmt->get_result();
    $count_row = $count_res ? $count_res->fetch_assoc() : null;
    $total = (int)($count_row['c'] ?? 0);
    $count_stmt->close();
}

$pages = max(1, (int)ceil($total / $page_size));
if ($page > $pages) {
    $page = $pages;
}
$offset = ($page - 1) * $page_size;

$sql = "SELECT p.id, p.name, IFNULL(p.sku,'') AS sku, COALESCE(p.min_stock, 0) AS min_stock, {$select}, IFNULL(u.unit_name,'') AS unit_name
        FROM products p
        LEFT JOIN product_units u ON p.unit_id = u.id
        {$join}
        {$where}
        ORDER BY p.name ASC
        LIMIT ? OFFSET ?";

$rows = [];
$stmt = $db->prepare($sql);
if ($stmt) {
    if ($types !== '') {
        $limit_types = $types . 'ii';
        $stmt->bind_param($limit_types, ...array_merge($params, [$page_size, $offset]));
    } else {
        $stmt->bind_param('ii', $page_size, $offset);
    }
    $stmt->execute();
    $res = $stmt->get_result();
    while ($res && ($row = $res->fetch_assoc())) {
        $rows[] = $row;
    }
    $stmt->close();
} else {
    $fallback = $db->query(
        "SELECT id, name, IFNULL(sku,'') AS sku, stock AS store_qty, COALESCE(min_stock, 0) AS min_stock, '' AS unit_name
         FROM products
         WHERE " . ame_product_option_sql('status') . '
         ORDER BY name ASC'
    );
    if (!$fallback) {
        $fallback = $db->query(
            "SELECT id, name, IFNULL(sku,'') AS sku, stock AS store_qty, 0 AS min_stock, '' AS unit_name
             FROM products
             WHERE " . ame_product_option_sql('status') . '
             ORDER BY name ASC'
        );
    }
    $matched = [];
    while ($fallback && ($row = $fallback->fetch_assoc())) {
        if ((float)($row['store_qty'] ?? 0) > (float)($row['min_stock'] ?? 0)) {
            continue;
        }
        if ($q !== '') {
            $hay = $row['name'] . ' ' . $row['sku'] . ' ' . $row['id'];
            if (mb_stripos($hay, $q, 0, 'UTF-8') === false) {
                continue;
            }
        }
        $matched[] = $row;
    }
    $total = count($matched);
    $pages = max(1, (int)ceil($total / $page_size));
    if ($page > $pages) {
        $page = $pages;
    }
    $offset = ($page - 1) * $page_size;
    $rows = array_slice($matched, $offset, $page_size);
}

$pager_q = $q !== '' ? ('q=' . rawurlencode($q) . '&') : '';
$page_href = static function (int $n) use ($pager_q) {
    return 'product_stock_list.php?' . $pager_q . 'page=' . $n;
};

$ver = htmlspecialchars(defined('AME_ASSET_VERSION') ? AME_ASSET_VERSION : '1', ENT_QUOTES, 'UTF-8');
$ame_body_class = 'psl-body';
include '../../partials/header.php';
?>
<link rel="stylesheet" href="/assets/css/product-stock-list.css?v=<?php echo $ver; ?>-6">
<style>
.psl-row.is-leaving {
    opacity: 0;
    transform: translateX(18px);
    pointer-events: none;
    transition: opacity .28s ease, transform .28s ease;
}
</style>
<?php
$ame_stock_tab = 'stock';
include __DIR__ . '/stock_list_tabs.php';
?>

<div class="psl-page">
    <header class="psl-head">
        <h1><?php echo $h($words['title']); ?></h1>
        <p><?php echo $h($words['lead']); ?></p>
        <p class="psl-meta" id="pslMeta">
            <?php echo $h($words['count']); ?>: <span id="pslCount"><?php echo $total; ?></span>
            <?php if (function_exists('current_store_name') && current_store_name()): ?>
                · <?php echo $h($words['store']); ?>: <?php echo $h(current_store_name()); ?>
            <?php endif; ?>
            <?php if ($total > $page_size): ?>
                · <?php echo $h($words['page']); ?> <?php echo $page; ?> / <?php echo $pages; ?>
            <?php endif; ?>
        </p>
    </header>

    <form class="psl-search" method="get" action="product_stock_list.php">
        <input type="search" name="q" value="<?php echo $h($q); ?>" placeholder="<?php echo $h($words['search']); ?>" autocomplete="off">
        <button type="submit"><?php echo $is_english ? 'Search' : 'খুঁজুন'; ?></button>
    </form>

    <?php if (trim((string)($_GET['ok'] ?? '')) === '1'): ?>
        <p class="psl-flash"><?php echo $is_english ? 'Saved.' : 'সেভ হয়েছে।'; ?></p>
    <?php elseif (trim((string)($_GET['err'] ?? '')) !== ''): ?>
        <p class="psl-flash is-error"><?php echo $h($_GET['err']); ?></p>
    <?php endif; ?>
    <p class="psl-flash" id="pslFlash" hidden></p>

    <p class="psl-empty" id="pslEmpty"<?php echo $rows ? ' hidden' : ''; ?>><?php echo $h($words['empty']); ?></p>
    <?php if ($rows): ?>
        <div class="psl-table-wrap">
            <table class="psl-table">
                <thead>
                    <tr>
                        <th><?php echo $h($words['product']); ?></th>
                        <th><?php echo $h($words['stock']); ?></th>
                        <th><?php echo $h($words['new']); ?></th>
                        <th><?php echo $h($words['alert']); ?></th>
                        <?php if ($can_update): ?>
                        <th class="psl-col-act"><?php echo $h($words['update']); ?></th>
                        <?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($rows as $row):
                    $pid = (int)$row['id'];
                    $stock = (float)($row['store_qty'] ?? 0);
                    $stock_txt = $qtyf($stock);
                    $alert = (float)($row['min_stock'] ?? 0);
                    $alert_txt = $qtyf($alert);
                    $code = trim((string)$row['sku']) !== '' ? (string)$row['sku'] : ('ID ' . $pid);
                    $unit = trim((string)($row['unit_name'] ?? ''));
                    $form_id = 'psl-form-' . $pid;
                    ?>
                    <tr class="psl-row" data-pid="<?php echo $pid; ?>" data-stock="<?php echo $h($stock_txt); ?>" data-alert="<?php echo $h($alert_txt); ?>">
                        <td data-label="<?php echo $h($words['product']); ?>">
                            <b class="psl-name"><?php echo $h($row['name']); ?></b>
                            <span class="psl-code"><?php echo $h($code); ?><?php echo $unit !== '' ? ' · ' . $h($unit) : ''; ?></span>
                        </td>
                        <td data-label="<?php echo $h($words['stock']); ?>">
                            <span class="psl-now"><?php echo $h($stock_txt); ?></span>
                        </td>
                        <td data-label="<?php echo $h($words['new']); ?>">
                            <?php if ($can_update): ?>
                            <form class="psl-edit" id="<?php echo $h($form_id); ?>" method="post" action="/modules/inventory/actions/product_stock_update.php">
                                <?php echo csrf_field(); ?>
                                <input type="hidden" name="product_id" value="<?php echo $pid; ?>">
                                <input type="hidden" name="ajax" value="1">
                                <input type="hidden" name="save" value="both">
                                <div class="psl-step">
                                    <button type="button" class="psl-minus" data-step="qty" aria-label="-">−</button>
                                    <input class="psl-qty" type="number" name="qty" step="0.001" min="0" value="<?php echo $h($stock_txt); ?>" inputmode="decimal">
                                    <button type="button" class="psl-plus" data-step="qty" aria-label="+">+</button>
                                </div>
                            </form>
                            <?php else: ?>
                                <span class="psl-readonly"><?php echo $h($stock_txt); ?></span>
                            <?php endif; ?>
                        </td>
                        <td data-label="<?php echo $h($words['alert']); ?>">
                            <span class="psl-alert-now"><?php echo $h($alert_txt); ?></span>
                            <?php if ($can_update): ?>
                            <div class="psl-edit psl-alert-edit">
                                <div class="psl-step">
                                    <button type="button" class="psl-minus" data-step="alert" aria-label="-">−</button>
                                    <input class="psl-alert" form="<?php echo $h($form_id); ?>" type="number" name="min_stock" step="0.001" min="0" value="<?php echo $h($alert_txt); ?>" inputmode="decimal">
                                    <button type="button" class="psl-plus" data-step="alert" aria-label="+">+</button>
                                </div>
                            </div>
                            <?php endif; ?>
                        </td>
                        <?php if ($can_update): ?>
                        <td class="psl-col-act" data-label="<?php echo $h($words['update']); ?>">
                            <button type="submit" class="psl-save" form="<?php echo $h($form_id); ?>"><?php echo $h($words['update']); ?></button>
                        </td>
                        <?php endif; ?>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php if ($pages > 1): ?>
        <nav class="psl-pager" aria-label="<?php echo $h($words['page']); ?>">
            <?php if ($page > 1): ?>
                <a href="<?php echo $h($page_href($page - 1)); ?>"><?php echo $h($words['prev']); ?></a>
            <?php else: ?>
                <span class="is-off"><?php echo $h($words['prev']); ?></span>
            <?php endif; ?>
            <b><?php echo $page; ?> / <?php echo $pages; ?></b>
            <?php if ($page < $pages): ?>
                <a href="<?php echo $h($page_href($page + 1)); ?>"><?php echo $h($words['next']); ?></a>
            <?php else: ?>
                <span class="is-off"><?php echo $h($words['next']); ?></span>
            <?php endif; ?>
        </nav>
        <?php endif; ?>
    <?php endif; ?>
</div>

<script>
window.AME_PSL = <?php echo json_encode([
    'ok' => $is_english ? 'Stock and stock alert updated.' : 'স্টক ও স্টক অ্যালার্ট আপডেট হয়েছে।',
    'left' => $is_english ? 'Updated. This product left the list.' : 'আপডেট হয়েছে। পণ্যটি তালিকা থেকে সরে গেছে।',
    'fail' => $is_english ? 'Update failed.' : 'আপডেট হয়নি।',
], JSON_UNESCAPED_UNICODE); ?>;
</script>
<script src="/assets/js/product-stock-list.js?v=<?php echo $ver; ?>-4"></script>
<?php include '../../partials/footer.php'; ?>
