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
        'lead' => 'Every product, with current stock and stock alert. Update saves both. Stock alert can also be saved on its own.',
        'search' => 'Search by name, code, or ID',
        'product' => 'Product',
        'stock' => 'Current stock',
        'new' => 'New stock',
        'alert' => 'Stock alert',
        'update' => 'Update',
        'save_alert' => 'Save',
        'empty' => 'No products found.',
        'store' => 'Store',
        'count' => 'Products',
    ]
    : [
        'title' => 'প্রোডাক্ট স্টক লিস্ট',
        'lead' => 'সব পণ্য, বর্তমান স্টক ও স্টক অ্যালার্ট। আপডেট দুটোই সেভ করে। অ্যালার্ট আলাদা করেও সেভ করা যায়।',
        'search' => 'নাম, কোড বা আইডি দিয়ে খুঁজুন',
        'product' => 'পণ্য',
        'stock' => 'বর্তমান স্টক',
        'new' => 'নতুন স্টক',
        'alert' => 'স্টক অ্যালার্ট',
        'update' => 'আপডেট',
        'save_alert' => 'সেভ',
        'empty' => 'কোনো পণ্য পাওয়া যায়নি।',
        'store' => 'স্টোর',
        'count' => 'পণ্য',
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

$sql = "SELECT p.id, p.name, IFNULL(p.sku,'') AS sku, COALESCE(p.min_stock, 0) AS min_stock, {$select}, IFNULL(u.unit_name,'') AS unit_name
        FROM products p
        LEFT JOIN product_units u ON p.unit_id = u.id
        {$join}
        WHERE " . ame_product_option_sql('p.status');
$types = '';
$params = [];
if ($q !== '') {
    $like = '%' . $q . '%';
    $sql .= " AND (p.name LIKE ? OR IFNULL(p.sku,'') LIKE ? OR IFNULL(p.oem_code,'') LIKE ?
              OR IFNULL(p.supplier_code,'') LIKE ? OR CAST(p.id AS CHAR) = ?)";
    $types = 'sssss';
    $params = [$like, $like, $like, $like, $q];
}
$sql .= ' ORDER BY p.name ASC';

$rows = [];
$stmt = $db->prepare($sql);
if ($stmt) {
    if ($types !== '') {
        $stmt->bind_param($types, ...$params);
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
    while ($fallback && ($row = $fallback->fetch_assoc())) {
        if ($q !== '') {
            $hay = $row['name'] . ' ' . $row['sku'] . ' ' . $row['id'];
            if (mb_stripos($hay, $q, 0, 'UTF-8') === false) {
                continue;
            }
        }
        $rows[] = $row;
    }
}

$ver = htmlspecialchars(defined('AME_ASSET_VERSION') ? AME_ASSET_VERSION : '1', ENT_QUOTES, 'UTF-8');
$ame_body_class = 'psl-body';
include '../../partials/header.php';
?>
<link rel="stylesheet" href="/assets/css/product-stock-list.css?v=<?php echo $ver; ?>-5">
<?php
$ame_stock_tab = 'stock';
include __DIR__ . '/stock_list_tabs.php';
?>

<div class="psl-page">
    <header class="psl-head">
        <h1><?php echo $h($words['title']); ?></h1>
        <p><?php echo $h($words['lead']); ?></p>
        <p class="psl-meta">
            <?php echo $h($words['count']); ?>: <?php echo count($rows); ?>
            <?php if (function_exists('current_store_name') && current_store_name()): ?>
                · <?php echo $h($words['store']); ?>: <?php echo $h(current_store_name()); ?>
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

    <?php if (!$rows): ?>
        <p class="psl-empty"><?php echo $h($words['empty']); ?></p>
    <?php else: ?>
        <div class="psl-table-wrap">
            <table class="psl-table">
                <thead>
                    <tr>
                        <th><?php echo $h($words['product']); ?></th>
                        <th><?php echo $h($words['stock']); ?></th>
                        <th><?php echo $h($words['new']); ?></th>
                        <th><?php echo $h($words['alert']); ?></th>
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
                                <button type="submit" class="psl-save"><?php echo $h($words['update']); ?></button>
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
                                <button type="button" class="psl-save psl-alert-save" data-form="<?php echo $h($form_id); ?>"><?php echo $h($words['save_alert']); ?></button>
                            </div>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<script>
window.AME_PSL = <?php echo json_encode([
    'ok' => $is_english ? 'Stock and stock alert updated.' : 'স্টক ও স্টক অ্যালার্ট আপডেট হয়েছে।',
    'alertOk' => $is_english ? 'Stock alert updated.' : 'স্টক অ্যালার্ট আপডেট হয়েছে।',
    'fail' => $is_english ? 'Update failed.' : 'আপডেট হয়নি।',
], JSON_UNESCAPED_UNICODE); ?>;
</script>
<script src="/assets/js/product-stock-list.js?v=<?php echo $ver; ?>-2"></script>
<?php include '../../partials/footer.php'; ?>
