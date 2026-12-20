<?php
/* 10.98.1398 — শুধু কাস্টমারের বকেয়া বয়স। সাপ্লায়ার নয়। ভুল তারিখ দিয়ে দিন গোনা হয় না। */
require_once '../../includes/report_engine.php';
require_once '../../includes/receivable_ageing_lib.php';

function ame_rar_has_col($db, string $table, string $col): bool
{
    static $cache = [];
    $key = $table . '.' . $col;
    if (array_key_exists($key, $cache)) {
        return $cache[$key];
    }
    if (!preg_match('/^[a-z_]+$/', $table . $col)) {
        $cache[$key] = false;
        return false;
    }
    $res = @$db->query("SHOW COLUMNS FROM `{$table}` LIKE '{$col}'");
    $cache[$key] = $res instanceof mysqli_result && $res->num_rows > 0;
    return $cache[$key];
}

function ame_rar_customer_sql(mysqli $db, string $alias = 'c'): string
{
    $parts = [];
    if (function_exists('ame_customer_picker_sql')) {
        $parts[] = ame_customer_picker_sql($db, $alias);
    }
    if (ame_rar_has_col($db, 'customers', 'is_customer')) {
        $parts[] = "({$alias}.is_customer IS NULL OR {$alias}.is_customer = 1)";
    }
    if (ame_rar_has_col($db, 'customers', 'is_supplier')) {
        $parts[] = "({$alias}.is_supplier IS NULL OR {$alias}.is_supplier = 0)";
    }
    return $parts ? implode(' AND ', $parts) : '1=1';
}

function ame_rar_rows(mysqli $db, string $as_of, bool $live): array
{
    if (!$live && !ame_rar_has_col($db, 'customer_ledger', 'txn_date')) {
        $live = true;
    }
    $where = ame_rar_customer_sql($db, 'c');
    $paySql = 'NULL';
    $dueSql = 'NULL';
    $joins = '';
    if (ame_rar_has_col($db, 'customer_payments', 'payment_date')) {
        $joins .= ' LEFT JOIN (
            SELECT customer_id, MAX(payment_date) AS last_payment
            FROM customer_payments
            WHERE payment_date >= \'2015-01-01\' AND payment_date <= ?
            GROUP BY customer_id
        ) p ON p.customer_id = c.id';
        $paySql = 'p.last_payment';
    }
    $dateExpr = ame_rar_has_col($db, 'customer_ledger', 'txn_date') ? 'txn_date' : null;
    if ($dateExpr !== null) {
        $joins .= ' LEFT JOIN (
            SELECT customer_id, MIN(txn_date) AS first_due
            FROM customer_ledger
            WHERE COALESCE(debit, 0) > 0.009
              AND txn_date >= \'2015-01-01\' AND txn_date <= ?
            GROUP BY customer_id
        ) l ON l.customer_id = c.id';
        $dueSql = 'l.first_due';
    }
    if ($live) {
        $sql = "SELECT c.id, c.name, c.phone, c.receivable_balance AS bal, {$paySql} AS last_payment, {$dueSql} AS first_due
                FROM customers c {$joins}
                WHERE c.receivable_balance > 0.009 AND {$where}
                ORDER BY c.receivable_balance DESC";
    } else {
        $sql = "SELECT c.id, c.name, c.phone, g.bal, {$paySql} AS last_payment, {$dueSql} AS first_due
                FROM customers c
                JOIN (
                    SELECT customer_id, ROUND(SUM(COALESCE(debit, 0) - COALESCE(credit, 0)), 2) AS bal
                    FROM customer_ledger
                    WHERE txn_date <= ?
                    GROUP BY customer_id
                    HAVING bal > 0.009
                ) g ON g.customer_id = c.id
                {$joins}
                WHERE {$where}
                ORDER BY g.bal DESC";
    }
    $stmt = $db->prepare($sql);
    if (!$stmt) {
        return [];
    }
    $binds = [];
    if (!$live) {
        $binds[] = $as_of;
    }
    if ($paySql !== 'NULL') {
        $binds[] = $as_of;
    }
    if ($dueSql !== 'NULL') {
        $binds[] = $as_of;
    }
    if (count($binds) === 1) {
        $stmt->bind_param('s', $binds[0]);
    } elseif (count($binds) === 2) {
        $stmt->bind_param('ss', $binds[0], $binds[1]);
    } elseif (count($binds) === 3) {
        $stmt->bind_param('sss', $binds[0], $binds[1], $binds[2]);
    }
    $stmt->execute();
    $res = $stmt->get_result();
    $rows = [];
    if ($res) {
        while ($row = $res->fetch_assoc()) {
            $bal = round((float)($row['bal'] ?? 0), 2);
            if ($bal <= 0.009) {
                continue;
            }
            $pay = ame_rar_plausible_date($row['last_payment'] ?? '', $as_of) ? substr((string)$row['last_payment'], 0, 10) : '';
            $due = ame_rar_plausible_date($row['first_due'] ?? '', $as_of) ? substr((string)$row['first_due'], 0, 10) : '';
            $ref = $pay !== '' ? $pay : $due;
            $rows[] = [
                'id' => (int)$row['id'],
                'name' => trim((string)($row['name'] ?? '')) !== '' ? trim((string)$row['name']) : 'নাম নেই',
                'phone' => trim((string)($row['phone'] ?? '')),
                'receivable_balance' => $bal,
                'ref_date' => $ref,
                'ref_kind' => $pay !== '' ? 'payment' : ($due !== '' ? 'due' : ''),
                'days' => ame_rar_days($as_of, $ref !== '' ? $ref : null),
            ];
        }
    }
    $stmt->close();
    return $rows;
}

$bucket_order = ['0-30', '31-60', '61-90', '90+'];
$today = date('Y-m-d');
$as_of = trim((string)($_GET['asof'] ?? ''));
if (!ame_rar_valid_date($as_of) || $as_of > $today) {
    $as_of = $today;
}
$is_live = ($as_of === $today);
$q = trim((string)($_GET['q'] ?? ''));
if (function_exists('mb_substr')) {
    $q = mb_substr($q, 0, 80, 'UTF-8');
}
$bsel = (string)($_GET['b'] ?? '');
if (!in_array($bsel, $bucket_order, true)) {
    $bsel = '';
}
$sort = (string)($_GET['sort'] ?? 'amt');
if (!in_array($sort, ['amt', 'days', 'name'], true)) {
    $sort = 'amt';
}

$all_rows = ($db instanceof mysqli) ? ame_rar_rows($db, $as_of, $is_live) : [];
$raw_buckets = array_fill_keys($bucket_order, 0.0);
$bucket_count = array_fill_keys($bucket_order, 0);
$total_receivable = 0.0;
foreach ($all_rows as &$r) {
    $r['bucket'] = ame_rar_bucket($r['days']);
    $raw_buckets[$r['bucket']] += (float)$r['receivable_balance'];
    $bucket_count[$r['bucket']]++;
    $total_receivable += (float)$r['receivable_balance'];
}
unset($r);
$total_receivable = round($total_receivable, 2);
$buckets = ame_rar_cents($raw_buckets, $total_receivable);
$percents = ame_rar_percents($buckets, $total_receivable);

$rows = array_values(array_filter($all_rows, static function ($r) use ($bsel, $q) {
    if ($bsel !== '' && $r['bucket'] !== $bsel) {
        return false;
    }
    if ($q !== '') {
        $hay = $r['name'] . ' ' . $r['phone'];
        $found = function_exists('mb_stripos') ? mb_stripos($hay, $q, 0, 'UTF-8') : stripos($hay, $q);
        if ($found === false) {
            return false;
        }
    }
    return true;
}));
if ($sort === 'days') {
    usort($rows, static function ($a, $b) {
        $ad = $a['days'] === null ? -1 : (int)$a['days'];
        $bd = $b['days'] === null ? -1 : (int)$b['days'];
        return $bd <=> $ad ?: ($b['receivable_balance'] <=> $a['receivable_balance']);
    });
} elseif ($sort === 'name') {
    usort($rows, static function ($a, $b) {
        return strcasecmp((string)$a['name'], (string)$b['name']);
    });
}
$shown_total = 0.0;
foreach ($rows as $r) {
    $shown_total += (float)$r['receivable_balance'];
}
$shown_total = round($shown_total, 2);

$qs = static function (array $extra = []) use ($as_of, $today, $q, $bsel, $sort): string {
    $base = [];
    if ($as_of !== $today) {
        $base['asof'] = $as_of;
    }
    if ($q !== '') {
        $base['q'] = $q;
    }
    if ($bsel !== '') {
        $base['b'] = $bsel;
    }
    if ($sort !== 'amt') {
        $base['sort'] = $sort;
    }
    $merged = array_merge($base, $extra);
    foreach ($merged as $k => $v) {
        if ($v === null || $v === '') {
            unset($merged[$k]);
        }
    }
    return http_build_query($merged);
};

if (($_GET['export'] ?? '') === 'csv') {
    $csv_safe = static function ($v): string {
        $v = (string)$v;
        return ($v !== '' && strpos("=+-@\t\r", $v[0]) !== false) ? "'" . $v : $v;
    };
    $csv_rows = [];
    foreach ($rows as $r) {
        $csv_rows[] = [
            $csv_safe($r['name']),
            $csv_safe($r['phone']),
            number_format((float)$r['receivable_balance'], 2, '.', ''),
            $r['ref_date'],
            $r['ref_kind'] === 'payment' ? 'last_payment' : ($r['ref_kind'] === 'due' ? 'first_due' : ''),
            $r['days'] === null ? '' : (string)$r['days'],
            $r['bucket'],
        ];
    }
    $csv_rows[] = ['', ame_l('মোট', 'Total'), number_format($shown_total, 2, '.', ''), '', '', '', ''];
    report_export_csv(
        'receivable_ageing_asof_' . $as_of,
        [
            ame_l('কাস্টমার', 'Customer'),
            ame_l('ফোন', 'Phone'),
            ame_l('বকেয়া', 'Receivable'),
            ame_l('ভিত্তি তারিখ', 'Basis date'),
            ame_l('ভিত্তি', 'Basis'),
            ame_l('দিন', 'Days'),
            ame_l('বাকেট', 'Bucket'),
        ],
        $csv_rows
    );
}

include '../../partials/header.php';

$h = static function ($v): string {
    return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
};
$money = static function (float $v): string {
    return '৳' . number_format($v, 2);
};
$shop = function_exists('shop_name') ? shop_name() : 'Shop Management';
$title = ame_l('বকেয়া বয়স-বিশ্লেষণ', 'Receivable ageing');
$asof_text = $is_live
    ? ame_l('আজ পর্যন্ত (' . $as_of . ')', 'As of today (' . $as_of . ')')
    : ame_l($as_of . ' তারিখ পর্যন্ত', 'As of ' . $as_of);
$generated_by = $_SESSION['user_name'] ?? $_SESSION['username'] ?? '';
$chips = [
    ['today', ame_l('আজ', 'Today'), $today],
    ['yday', ame_l('গতকাল', 'Yesterday'), date('Y-m-d', strtotime('-1 day', strtotime($today)))],
    ['d7', ame_l('৭ দিন আগে', '7 days ago'), date('Y-m-d', strtotime('-7 days', strtotime($today)))],
    ['d30', ame_l('৩০ দিন আগে', '30 days ago'), date('Y-m-d', strtotime('-30 days', strtotime($today)))],
    ['lm', ame_l('গত মাসের শেষ', 'Last month end'), date('Y-m-d', strtotime('last day of previous month', strtotime($today)))],
];
$bucket_names = ['0-30' => '0–30', '31-60' => '31–60', '61-90' => '61–90', '90+' => '90+'];
?>
<style>
.rar { padding: 16px; max-width: 1100px; margin: 0 auto; color: #111; font-size: 16px; }
.rar-top, .rar-form, .rar-buckets, .rar-card { margin-bottom: 14px; }
.rar-title { font-size: 26px; font-weight: 800; color: #111; }
.rar-sub { margin-top: 4px; font-weight: 700; color: #111; }
.rar-btn, .rar-go, .rar-chips a { min-height: 44px; border-radius: 10px; font-weight: 800; }
html body #main-content .rar a.rar-btn { display: inline-flex; align-items: center; padding: 8px 14px; border: 2px solid #111; background: #fff !important; color: #111 !important; -webkit-text-fill-color: #111 !important; text-decoration: none; }
.rar-card { background: #fff; border: 1px solid #111; border-radius: 14px; padding: 14px; }
.rar-chips { display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 12px; }
html body #main-content .rar .rar-chips a { display: inline-flex; align-items: center; padding: 6px 14px; border-radius: 999px; border: 2px solid #111; background: #fff !important; color: #111 !important; -webkit-text-fill-color: #111 !important; text-decoration: none; }
html body #main-content .rar .rar-chips a.on { background: #111 !important; color: #fff !important; -webkit-text-fill-color: #fff !important; }
.rar-form { display: grid; grid-template-columns: minmax(0,1fr) minmax(0,1.3fr) minmax(0,.8fr) auto; gap: 10px; align-items: end; }
.rar-form label { display: flex; flex-direction: column; gap: 4px; font-weight: 800; color: #111; }
.rar-form input, .rar-form select { min-height: 46px; width: 100%; box-sizing: border-box; border: 2px solid #111; border-radius: 10px; padding: 8px 10px; font: 700 16px/1.3 "Hind Siliguri", sans-serif; color: #111; background: #fff; }
html body #main-content .rar .rar-go { border: 0; background: #9f1239 !important; color: #fff !important; -webkit-text-fill-color: #fff !important; padding: 0 18px; cursor: pointer; }
.rar-hero { background: #111; color: #fff; border-radius: 14px; padding: 16px; text-align: center; margin-bottom: 14px; }
html body #main-content .rar .rar-hero, html body #main-content .rar .rar-hero div { color: #fff !important; -webkit-text-fill-color: #fff !important; }
.rar-hero .v { font-size: 32px; font-weight: 800; }
.rar-buckets { display: grid; grid-template-columns: repeat(4, minmax(0,1fr)); gap: 10px; }
html body #main-content .rar a.rar-bk { display: block; background: #fff !important; border: 2px solid #111; border-top: 6px solid #9f1239; border-radius: 12px; padding: 12px; text-align: center; text-decoration: none; color: #111 !important; -webkit-text-fill-color: #111 !important; }
html body #main-content .rar a.rar-bk.on { background: #111 !important; color: #fff !important; -webkit-text-fill-color: #fff !important; }
.rar-bk .a { font-size: 20px; font-weight: 800; color: #9f1239; }
html body #main-content .rar a.rar-bk .a { color: #9f1239 !important; -webkit-text-fill-color: #9f1239 !important; }
html body #main-content .rar a.rar-bk.on .a, html body #main-content .rar a.rar-bk.on .t, html body #main-content .rar a.rar-bk.on .n { color: #fff !important; -webkit-text-fill-color: #fff !important; }
.rar-bk .t, .rar-bk .n { font-weight: 800; }
.rar table { width: 100%; border-collapse: collapse; }
.rar th { background: #111; color: #fff; text-align: left; padding: 10px; }
html body #main-content .rar th { color: #fff !important; -webkit-text-fill-color: #fff !important; background: #111 !important; }
.rar td { padding: 10px; border-bottom: 1px solid #d4d4d4; vertical-align: top; color: #111; }
.rar td.num, .rar th.num, .rar td.ctr, .rar th.ctr { text-align: right; white-space: nowrap; }
html body #main-content .rar td.due { color: #9f1239 !important; -webkit-text-fill-color: #9f1239 !important; font-weight: 800; }
.rar .ph, .rar .bd { display: block; font-size: 13px; font-weight: 700; color: #111; }
.rar tfoot td { font-weight: 800; background: #f4f4f5; }
.rar-foot, .rar-note { font-weight: 700; color: #111; line-height: 1.55; }
.rar-empty { padding: 28px 12px; text-align: center; font-weight: 800; }
@media (max-width: 800px) {
  .rar-form, .rar-buckets { grid-template-columns: 1fr 1fr; }
  .rar { padding: 10px; }
}
@media (max-width: 560px) {
  .rar-form, .rar-buckets { grid-template-columns: 1fr; }
  .rar-hero .v { font-size: 26px; }
}
</style>
<div class="rar">
    <div class="rar-top no-print">
        <div>
            <div class="rar-title"><?php echo $h($title); ?></div>
            <div class="rar-sub"><?php echo $h($asof_text); ?> · <?php echo $h(ame_l('শুধু কাস্টমার', 'Customers only')); ?><?php echo $generated_by !== '' ? ' · ' . $h($generated_by) : ''; ?></div>
        </div>
        <a class="rar-btn" href="?<?php echo $h($qs(['export' => 'csv'])); ?>"><?php echo $h(ame_l('CSV এক্সপোর্ট', 'Export CSV')); ?></a>
    </div>
    <form class="rar-card no-print" method="get" id="rarForm">
        <div class="rar-chips">
            <?php foreach ($chips as $c): ?>
            <a class="<?php echo $c[2] === $as_of ? 'on' : ''; ?>" href="?<?php echo $h($qs(['asof' => $c[2] === $today ? null : $c[2]])); ?>"><?php echo $h($c[1]); ?></a>
            <?php endforeach; ?>
        </div>
        <div class="rar-form">
            <label><?php echo $h(ame_l('যে তারিখ পর্যন্ত', 'As of')); ?>
                <input type="date" name="asof" value="<?php echo $h($as_of); ?>" max="<?php echo $h($today); ?>">
            </label>
            <label><?php echo $h(ame_l('কাস্টমার / ফোন', 'Customer / phone')); ?>
                <input type="search" name="q" value="<?php echo $h($q); ?>" placeholder="<?php echo $h(ame_l('নাম বা মোবাইল', 'Name or mobile')); ?>">
            </label>
            <label><?php echo $h(ame_l('সাজানো', 'Sort')); ?>
                <select name="sort">
                    <option value="amt"<?php echo $sort === 'amt' ? ' selected' : ''; ?>><?php echo $h(ame_l('বকেয়া বেশি আগে', 'Highest due')); ?></option>
                    <option value="days"<?php echo $sort === 'days' ? ' selected' : ''; ?>><?php echo $h(ame_l('পুরোনো আগে', 'Oldest')); ?></option>
                    <option value="name"<?php echo $sort === 'name' ? ' selected' : ''; ?>><?php echo $h(ame_l('নাম', 'Name')); ?></option>
                </select>
            </label>
            <button class="rar-go" type="submit"><?php echo $h(ame_l('দেখুন', 'Show')); ?></button>
        </div>
        <?php if ($bsel !== ''): ?><input type="hidden" name="b" value="<?php echo $h($bsel); ?>"><?php endif; ?>
    </form>
    <div class="rar-hero">
        <div><?php echo $h(ame_l('সর্বমোট বকেয়া', 'Total due')); ?></div>
        <div class="v"><?php echo $h($money($total_receivable)); ?></div>
        <div><?php echo $h(count($all_rows)); ?> <?php echo $h(ame_l('জন কাস্টমার', 'customers')); ?></div>
    </div>
    <div class="rar-buckets">
        <?php foreach ($bucket_order as $label): ?>
        <a class="rar-bk<?php echo $bsel === $label ? ' on' : ''; ?>" href="?<?php echo $h($qs(['b' => $bsel === $label ? null : $label])); ?>">
            <div class="t"><?php echo $h($bucket_names[$label]); ?> <?php echo $h(ame_l('দিন', 'days')); ?></div>
            <div class="a"><?php echo $h($money((float)$buckets[$label])); ?></div>
            <div class="n"><?php echo $h($bucket_count[$label]); ?> <?php echo $h(ame_l('জন', 'people')); ?> · <?php echo $h(number_format((float)$percents[$label], 1)); ?>%</div>
        </a>
        <?php endforeach; ?>
    </div>
    <div class="rar-card" style="padding:0;">
        <?php if (!$rows): ?>
        <div class="rar-empty"><?php echo $h($all_rows ? ame_l('এই ফিল্টারে কেউ মেলেনি।', 'No one matches this filter.') : ame_l('এই তারিখে কোনো কাস্টমার বকেয়া নেই।', 'No customer due on this date.')); ?></div>
        <?php else: ?>
        <div style="overflow-x:auto;">
            <table>
                <thead>
                    <tr>
                        <th><?php echo $h(ame_l('কাস্টমার', 'Customer')); ?></th>
                        <th class="num"><?php echo $h(ame_l('বকেয়া', 'Due')); ?></th>
                        <th class="ctr"><?php echo $h(ame_l('দিন', 'Days')); ?></th>
                        <th class="ctr"><?php echo $h(ame_l('বাকেট', 'Bucket')); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rows as $r): ?>
                    <tr>
                        <td>
                            <strong><?php echo $h($r['name']); ?></strong>
                            <?php if ($r['phone'] !== ''): ?><span class="ph"><?php echo $h($r['phone']); ?></span><?php endif; ?>
                        </td>
                        <td class="num due"><?php echo $h($money((float)$r['receivable_balance'])); ?></td>
                        <td class="ctr">
                            <?php if ($r['days'] === null): ?>
                                <?php echo $h(ame_l('তারিখ নেই', 'No valid date')); ?>
                            <?php else: ?>
                                <?php echo $h($r['days']); ?> <?php echo $h(ame_l('দিন', 'days')); ?>
                                <span class="bd"><?php echo $h($r['ref_kind'] === 'payment' ? ame_l('শেষ পেমেন্ট', 'Last payment') : ame_l('প্রথম বাকি', 'First due')); ?>: <?php echo $h($r['ref_date']); ?></span>
                            <?php endif; ?>
                        </td>
                        <td class="ctr"><?php echo $h($bucket_names[$r['bucket']]); ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr>
                        <td><?php echo $h(ame_l('মোট', 'Total')); ?> (<?php echo $h(count($rows)); ?>)</td>
                        <td class="num"><?php echo $h($money($shown_total)); ?></td>
                        <td colspan="2"></td>
                    </tr>
                </tfoot>
            </table>
        </div>
        <?php endif; ?>
    </div>
    <p class="rar-foot">
        <?php echo $h(ame_l('দিন গোনা হয় শেষ পেমেন্টের তারিখ থেকে। পেমেন্ট না থাকলে প্রথম বাকির তারিখ থেকে, নির্বাচিত তারিখ পর্যন্ত। ২০১৫-এর আগের বা খালি তারিখ ধরা হয় না, তাই ভুল দিন (যেমন ১৩৫০০) আসে না। সাপ্লায়ার এই তালিকায় নেই। এটি শুধু দেখার রিপোর্ট।', 'Days run from the last payment, or the first due if there is no payment, up to the selected date. Dates before 2015 are ignored. Suppliers are excluded. This report changes no balances.')); ?>
    </p>
    <?php if (function_exists('report_footer_meta')) { report_footer_meta('RPT-RECEIVABLE-AGEING'); } ?>
</div>
<script>
(function () {
    var f = document.getElementById('rarForm');
    if (!f || !f.elements.asof) return;
    f.elements.asof.addEventListener('change', function () { if (this.value) f.submit(); });
})();
</script>
<?php include '../../partials/footer.php'; ?>
