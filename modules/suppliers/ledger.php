<?php
if (!empty($_SERVER['DOCUMENT_ROOT']) && is_file($_SERVER['DOCUMENT_ROOT'] . '/ame_if_boot.php')) {
    require_once $_SERVER['DOCUMENT_ROOT'] . '/ame_if_boot.php';
}
require_once '../../includes/config.php';
require_once '../../includes/purchase_functions.php';
require_once '../customers/customer_ledger_functions.php';
ensure_purchase_schema($db);
if (is_file(__DIR__ . '/../../includes/hire_functions.php')) {
    require_once __DIR__ . '/../../includes/hire_functions.php';
}

if (!function_exists('ame_pair')) {
    function ame_pair(string $bn, string $en): string
    {
        return '<span class="ame-pair"><strong>' . htmlspecialchars($bn, ENT_QUOTES, 'UTF-8') . '</strong><em>' . htmlspecialchars($en, ENT_QUOTES, 'UTF-8') . '</em></span>';
    }
}

$sup_id = (int)($_GET['id'] ?? 0);
$ame_body_class = 'ame-customer-ledger ame-supplier-ledger';
$supplier_theme = <<<'CSS'
<style>
.cdesk-wrap { color:#111827; }
.cdesk-wrap :is(.cdesk-card,.cdesk-mast,.cdesk-stats article,.cdesk-table-wrap,.cdesk-formula,.cdesk-search,.cdesk-field input) { background:#f0fdf4 !important; border-color:#15803d !important; color:#111827 !important; }
.cdesk-wrap :is(h1,h2,h3,p,label,small,th,td,em,strong,b,.cdesk-kicker,.cdesk-held,.dep) { color:#111827 !important; border-color:#15803d; }
.cdesk-wrap :is(a,.cdesk-linked-badge) { color:#0f5132; }
.cdesk-wrap :is(.cdesk-btn,button) { background:#15803d !important; border:1px solid #0f5132 !important; color:#fff !important; }
.cdesk-wrap :is(.cdesk-btn,button) :is(strong,em) { color:#fff !important; }
.cdesk-wrap :is(.cdesk-due,.bill,.is-due b,.is-out b,.supplier-warning) { color:#b91c1c !important; }
.cdesk-wrap .supplier-warning { border:1px solid #b91c1c; background:#f0fdf4; padding:8px; margin:0 0 12px; }
.cdesk-wrap .supplier-source { display:inline-block; padding:1px 5px; margin-right:4px; border:1px solid #15803d; border-radius:4px; color:#0f5132; font-size:11px; }
.cdesk-wrap tr.supplier-duplicate > td { box-shadow:inset 0 2px #b91c1c; }
.cdesk-wrap .supplier-actions { display:inline-flex; gap:4px; margin:3px; }
.cdesk-wrap .supplier-actions button { padding:2px 6px; font-size:11px; cursor:pointer; }
body.ame-supplier-ledger .cdesk-wrap :is(.cdesk-btn,button,a[role="button"],a[download],a[class*="btn"],a[class*="share"],a[class*="download"]) {
    background:#15803d !important; background-image:none !important; border-color:#0f5132 !important; color:#fff !important;
}
body.ame-supplier-ledger .cdesk-wrap :is(.cdesk-btn,button,a[role="button"],a[download],a[class*="btn"],a[class*="share"],a[class*="download"]) * { color:#fff !important; }
body.ame-supplier-ledger .cdesk-wrap :is(h1,h2,h3,h4,h5,h6,label,.cdesk-kicker) { color:#111827 !important; }
body.ame-supplier-ledger .cdesk-wrap :is(h1,h2,h3,h4,h5,h6,label,.cdesk-kicker) :is(strong,em) { color:#111827 !important; }
body.ame-supplier-ledger .cdesk-wrap thead th { background:#15803d !important; background-image:none !important; border-color:#0f5132 !important; color:#fff !important; }
body.ame-supplier-ledger .cdesk-wrap thead th :is(strong,em) { color:#fff !important; }
body.ame-supplier-ledger .cdesk-wrap :is(.cdesk-due,.bill,.is-due b,.is-out b,.supplier-warning),
body.ame-supplier-ledger .cdesk-wrap .cdesk-due :is(strong,em) { color:#b91c1c !important; }
@media print { .supplier-actions { display:none !important; } }
</style>
CSS;

if ($sup_id <= 0) {
    if (!function_exists('ame_supplier_live_sql')) {
        require_once '../../includes/supplier_functions.php';
    }
    ame_supplier_schema_boot($db);
    $live = ame_supplier_live_sql($db);
    $pick_stmt = $db->query("SELECT id, name, phone, total_due FROM suppliers WHERE {$live} ORDER BY name ASC LIMIT 500");
    $pick_list = $pick_stmt ? $pick_stmt->fetch_all(MYSQLI_ASSOC) : [];
    include '../../partials/header.php';
    ?>
<link rel="stylesheet" href="/assets/css/cust-desk.css?v=<?php echo htmlspecialchars(defined('AME_ASSET_VERSION') ? AME_ASSET_VERSION : '10.98.64', ENT_QUOTES, 'UTF-8'); ?>">
<?php echo $supplier_theme; ?>
<div class="cdesk-wrap">
  <header class="cdesk-mast">
    <p class="cdesk-kicker"><?php echo ame_pair('সাপ্লায়ার লেজার', 'Supplier ledger'); ?></p>
    <h1><?php echo ame_pair('সাপ্লায়ার বাছুন', 'Choose a supplier'); ?></h1>
    <p><?php echo ame_pair('লেজারে তারিখ, রেফারেন্স, বিবরণ, ডেবিট, ক্রেডিট ও রানিং ব্যালেন্স থাকে।', 'The ledger shows date, reference, description, debit, credit and running balance.'); ?></p>
  </header>
  <section class="cdesk-card">
    <input class="cdesk-search" type="search" id="stSearch" placeholder="নাম বা ফোন · name or phone" autocomplete="off">
    <div id="stList">
      <?php foreach ($pick_list as $c):
          $name = function_exists('ame_clean_display_text') ? ame_clean_display_text((string)$c['name']) : (string)$c['name'];
          $due = (float)($c['total_due'] ?? 0);
      ?>
      <a class="cdesk-row" href="ledger.php?id=<?php echo (int)$c['id']; ?>" data-q="<?php echo htmlspecialchars(strtolower($name . ' ' . ($c['phone'] ?? '')), ENT_QUOTES, 'UTF-8'); ?>">
        <span>
          <b><?php echo htmlspecialchars($name, ENT_QUOTES, 'UTF-8'); ?></b><br>
          <small><?php echo htmlspecialchars((string)($c['phone'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></small>
        </span>
        <?php if ($due > 0.009): ?>
          <span class="cdesk-due"><?php echo ame_pair('দেনা', 'Payable'); ?> ৳<?php echo number_format($due, 2); ?></span>
        <?php elseif ($due < -0.009): ?>
          <span class="cdesk-held"><?php echo ame_pair('অগ্রিম', 'Advance'); ?> ৳<?php echo number_format(abs($due), 2); ?></span>
        <?php else: ?>
          <span>৳0.00</span>
        <?php endif; ?>
      </a>
      <?php endforeach; ?>
    </div>
    <p class="cdesk-empty" id="stEmpty" hidden><?php echo ame_pair('কোনো সাপ্লায়ার মিলছে না।', 'No supplier matches.'); ?></p>
  </section>
</div>
<script>
(function () {
  var box = document.getElementById('stSearch');
  var list = document.getElementById('stList');
  var empty = document.getElementById('stEmpty');
  if (!box || !list) return;
  box.addEventListener('input', function () {
    var q = box.value.trim().toLowerCase();
    var n = 0;
    list.querySelectorAll('.cdesk-row').forEach(function (row) {
      var ok = !q || (row.getAttribute('data-q') || '').indexOf(q) !== -1;
      row.hidden = !ok;
      if (ok) n++;
    });
    if (empty) empty.hidden = n > 0;
  });
})();
</script>
    <?php
    include '../../partials/footer.php';
    return;
}

include '../../partials/header.php';

$sup_stmt = $db->prepare('SELECT * FROM suppliers WHERE id = ?');
$sup_stmt->bind_param('i', $sup_id);
$sup_stmt->execute();
$sup_info = $sup_stmt->get_result()->fetch_assoc();
$sup_stmt->close();
if (!$sup_info) {
    echo '<div class="cdesk-wrap"><p class="cdesk-empty">সাপ্লায়ার পাওয়া যায়নি। / Supplier not found.</p></div>';
    include '../../partials/footer.php';
    return;
}

$today = date('Y-m-d');
$from = trim((string)($_GET['from'] ?? ''));
$to = trim((string)($_GET['to'] ?? ''));
if ($from !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $from)) {
    $from = '';
}
if ($to !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $to)) {
    $to = '';
}
if ($from !== '' && $to !== '' && $from > $to) {
    [$from, $to] = [$to, $from];
}

$linked_customer_id = function_exists('ame_party_linked_customer_id')
    ? ame_party_linked_customer_id($db, $sup_id)
    : 0;
if ($linked_customer_id > 0 && function_exists('ame_party_unified_statement')) {
    $statement = ame_party_unified_statement($db, $linked_customer_id, $sup_id, $from, $to, 'customer');
} else {
    $statement = ame_supplier_only_statement($db, $sup_id, $from, $to);
}
$profile_balance = (float)($sup_info['total_due'] ?? $statement['live_balance'] ?? $statement['current_balance'] ?? 0);
$balance_offset = $profile_balance - (float)($statement['live_balance'] ?? $statement['current_balance'] ?? 0);
foreach ($statement['rows'] as &$row) {
    if (isset($row['running_balance'])) {
        $row['running_balance'] = (float)$row['running_balance'] + $balance_offset;
    }
}
unset($row);
$statement['opening'] = (float)($statement['opening'] ?? 0) + $balance_offset;
$statement['period_closing'] = (float)($statement['period_closing'] ?? $statement['current_balance'] ?? 0) + $balance_offset;
$statement['current_balance'] = $profile_balance;
$statement['live_balance'] = $profile_balance;
$entries = $statement['rows'];
$type = trim((string)($_GET['type'] ?? 'all'));
$hire_types = array_keys(function_exists('ame_party_ledger_filter_labels') ? ame_party_ledger_filter_labels() : ['all' => []]);
if ($hire_types === []) {
    $hire_types = ['all', 'sales', 'purchase', 'payment', 'rental', 'deposit', 'deposit_use', 'refund', 'damage', 'late', 'adjustment'];
}
if (!in_array($type, $hire_types, true)) {
    $type = 'all';
}
if ($type !== 'all') {
    $entries = array_values(array_filter($entries, static function ($e) use ($type) {
        $kind = function_exists('ame_party_ledger_kind') ? ame_party_ledger_kind($e) : 'other';
        if ($type === 'refund') {
            return $kind === 'deposit' && str_contains(mb_strtolower((string)($e['description'] ?? ''), 'UTF-8'), 'ফেরত');
        }
        return $kind === $type;
    }));
}
$period_label = 'শুরু থেকে আজ';
if ($from !== '' && $to !== '') {
    $period_label = $from . ' — ' . $to;
} elseif ($from !== '') {
    $period_label = $from . ' থেকে';
} elseif ($to !== '') {
    $period_label = $to . ' পর্যন্ত';
}

$total_bill = (float)$statement['total_charges'];
$total_dep = (float)$statement['total_payments'];
$opening = (float)($statement['opening'] ?? 0);
$period_close = (float)($statement['period_closing'] ?? $statement['current_balance']);
$live_bal = $profile_balance;
$held = $live_bal < -0.009 ? abs($live_bal) : 0.0;
$due = $live_bal > 0.009 ? $live_bal : 0.0;
$period_due = max(0, $period_close);
$period_adv = max(0, -$period_close);
$formula = 'সাবেক ' . number_format($opening, 2) . ' + ডেবিট ' . number_format($total_bill, 2)
    . ' − ক্রেডিট ' . number_format($total_dep, 2) . ' = অবশিষ্ট বকেয়া ' . number_format($period_close, 2);
$duplicate_counts = [];
foreach ($entries as $entry) {
    $day = substr((string)($entry['txn_date'] ?? $entry['created_at'] ?? ''), 0, 10);
    $amount = max(abs((float)($entry['debit'] ?? 0)), abs((float)($entry['credit'] ?? 0)));
    if ($day !== '' && $amount > 0.009) {
        $key = $day . '|' . number_format($amount, 2, '.', '');
        $duplicate_counts[$key] = ($duplicate_counts[$key] ?? 0) + 1;
    }
}
$name = function_exists('ame_clean_display_text') ? ame_clean_display_text((string)($sup_info['name'] ?? '')) : (string)($sup_info['name'] ?? '');
$shop = function_exists('shop_name') ? shop_name() : 'APONSHOP';
$phone = trim((string)($sup_info['phone'] ?? ''));
$shop_addr = function_exists('shop_address') ? shop_address() : '';
$shop_ph = function_exists('shop_phone') ? shop_phone() : '';
$ame_taka = static function (float $n): string {
    $sign = $n < -0.009 ? '−' : '';
    return $sign . '৳' . number_format(abs($n), 2);
};
$remain_label = $held > 0 ? 'বর্তমান অগ্রিম / Live advance' : ($due > 0 ? 'বর্তমান দেনা / Live payable' : 'বর্তমান ব্যালেন্স / Live balance');
$remain_amt = $held > 0 ? $held : $due;
$ledger_heading = function_exists('ame_party_ledger_heading')
    ? ame_party_ledger_heading($linked_customer_id > 0, 'supplier')
    : ($linked_customer_id > 0
        ? ['কাস্টমার + সাপ্লায়ার লেজার', 'Customer + supplier ledger']
        : ['সাপ্লায়ার লেজার', 'Supplier ledger']);
$stmt_qs = 'id=' . (int)$sup_id
    . ($from !== '' ? '&from=' . rawurlencode($from) : '')
    . ($to !== '' ? '&to=' . rawurlencode($to) : '');
$ame_slip = [
    'target' => '#ame-slip',
    'file' => 'supplier-ledger-' . $sup_id . '-' . $from . '-to-' . $to,
    'title' => $shop . ' · ' . $name,
    'text' => implode("\n", array_filter([
        $shop,
        $ledger_heading[0] . ' / ' . $ledger_heading[1],
        $name,
        $phone !== '' ? $phone : null,
        $period_label,
        'সাবেক: ' . $ame_taka($opening),
        $remain_label . ': ৳' . number_format($remain_amt, 2),
    ])),
    'shop' => $shop,
    'links' => [
        [
            'href' => 'ledger.php',
            'html' => ame_pair('অন্য সাপ্লায়ার', 'Another supplier'),
            'ghost' => true,
        ],
        [
            'href' => 'pay.php?id=' . $sup_id,
            'html' => ame_pair('পেমেন্ট প্রদান', 'Pay supplier'),
            'ghost' => false,
        ],
        [
            'href' => 'statement.php?id=' . $sup_id,
            'html' => ame_pair('স্টেটমেন্ট', 'Statement'),
            'ghost' => true,
        ],
    ],
];
?>
<link rel="stylesheet" href="/assets/css/cust-desk.css?v=<?php echo htmlspecialchars(defined('AME_ASSET_VERSION') ? AME_ASSET_VERSION : '10.98.64', ENT_QUOTES, 'UTF-8'); ?>">
<?php echo $supplier_theme; ?>
<div class="cdesk-wrap">
  <?php if ($linked_customer_id > 0): ?>
  <div class="supplier-warning">লিংকড কাস্টমার + সাপ্লায়ার প্রোফাইল — উভয় মডিউলের লেনদেন এখানে একত্রে দেখায়, তাই একই এন্ট্রি দুইবার করবেন না।</div>
  <?php endif; ?>
  <form class="cdesk-card no-print" method="get" style="display:flex;flex-wrap:wrap;gap:12px;align-items:flex-end;">
    <input type="hidden" name="id" value="<?php echo (int)$sup_id; ?>">
    <input type="hidden" name="type" value="<?php echo htmlspecialchars($type, ENT_QUOTES, 'UTF-8'); ?>">
    <label class="cdesk-field">
      <span><?php echo ame_pair('শুরু', 'From'); ?></span>
      <input type="date" name="from" value="<?php echo htmlspecialchars($from, ENT_QUOTES, 'UTF-8'); ?>">
    </label>
    <label class="cdesk-field">
      <span><?php echo ame_pair('শেষ', 'To'); ?></span>
      <input type="date" name="to" value="<?php echo htmlspecialchars($to, ENT_QUOTES, 'UTF-8'); ?>">
    </label>
    <button type="submit" class="cdesk-btn"><?php echo ame_pair('ফিল্টার', 'Filter'); ?></button>
  </form>
  <?php
    $hire_filter_labels = [];
    foreach (function_exists('ame_party_ledger_filter_labels') ? ame_party_ledger_filter_labels() : [] as $key => $pair) {
        $hire_filter_labels[$key] = ame_pair($pair[0], $pair[1]);
    }
  ?>
  <nav class="cdesk-toolbar no-print" style="margin-bottom:12px;display:flex;flex-wrap:wrap;gap:6px;">
    <?php foreach ($hire_filter_labels as $key => $lab):
        $href = 'ledger.php?id=' . (int)$sup_id . '&from=' . rawurlencode($from) . '&to=' . rawurlencode($to) . '&type=' . rawurlencode($key);
    ?>
      <a class="cdesk-btn" href="<?php echo htmlspecialchars($href, ENT_QUOTES, 'UTF-8'); ?>"<?php echo $type === $key ? ' aria-current="page"' : ''; ?>><?php echo $lab; ?></a>
    <?php endforeach; ?>
    <a class="cdesk-btn" href="statement.php?<?php echo htmlspecialchars($stmt_qs, ENT_QUOTES, 'UTF-8'); ?>"><?php echo ame_pair('স্টেটমেন্ট', 'Statement'); ?></a>
  </nav>

  <?php include __DIR__ . '/../../partials/customer_slip_share.php'; ?>
  <div class="ame-slip-statement" id="ame-slip">
  <div class="wdr-shop-head" style="text-align:center;">
    <p style="margin:0;font-size:18px;font-weight:800;color:#111827;"><?php echo htmlspecialchars($shop, ENT_QUOTES, 'UTF-8'); ?></p>
    <?php if ($shop_addr !== ''): ?><p style="margin:2px 0 0;font-size:12px;color:#111827;"><?php echo htmlspecialchars($shop_addr, ENT_QUOTES, 'UTF-8'); ?></p><?php endif; ?>
    <?php if ($shop_ph !== ''): ?><p style="margin:2px 0 0;font-size:12px;color:#111827;"><?php echo ame_pair('ফোন', 'Phone'); ?>: <?php echo htmlspecialchars($shop_ph, ENT_QUOTES, 'UTF-8'); ?></p><?php endif; ?>
  </div>
  <header class="cdesk-mast">
    <p class="cdesk-kicker"><?php echo ame_pair($ledger_heading[0], $ledger_heading[1]); ?></p>
    <h1><?php echo htmlspecialchars($name, ENT_QUOTES, 'UTF-8'); ?></h1>
    <p><?php echo htmlspecialchars($period_label, ENT_QUOTES, 'UTF-8'); ?></p>
    <p><?php echo $phone !== '' ? htmlspecialchars($phone, ENT_QUOTES, 'UTF-8') : ''; ?></p>
    <p><?php echo ame_pair('সাবেক + চার্জ − পরিশোধ = এই সময়কালের মোট। সর্বশেষ লেনদেন উপরে। ডানদিকে সেই সারির রানিং।', 'Opening + charges − payments = period total. Newest transaction on top. Running on the right is that row.'); ?></p>
    <?php if ($linked_customer_id > 0): ?>
    <p class="cdesk-linked">
      <span class="cdesk-linked-badge"><?php echo ame_pair('কাস্টমার + সাপ্লায়ার (লিংকড পার্টি)', 'Customer + supplier (linked party)'); ?></span>
      <a href="/modules/customers/ledger.php?id=<?php echo (int)$linked_customer_id; ?>"><?php echo ame_pair('কাস্টমার লেজার', 'Customer ledger'); ?></a>
    </p>
    <?php endif; ?>
  </header>

  <div class="cdesk-stats">
    <article>
      <span><?php echo ame_pair('সাবেক ব্যালেন্স', 'Opening'); ?></span>
      <b><?php echo $ame_taka($opening); ?></b>
    </article>
    <article class="is-out">
      <span><?php echo ame_pair('মোট চার্জ / ডেবিট', 'Total charges / debit'); ?></span>
      <b>৳<?php echo number_format($total_bill, 2); ?></b>
    </article>
    <article class="is-in">
      <span><?php echo ame_pair('মোট পেমেন্ট / ক্রেডিট', 'Total payments / credit'); ?></span>
      <b>৳<?php echo number_format($total_dep, 2); ?></b>
    </article>
    <article class="<?php echo $period_adv > 0.009 ? 'is-left' : ($period_due > 0.009 ? 'is-due' : ''); ?>">
      <span><?php echo $period_adv > 0.009
        ? ame_pair('অগ্রিম', 'Advance')
        : ($period_due > 0.009 ? ame_pair('অবশিষ্ট বকেয়া', 'Remaining due') : ame_pair('হিসাব সমান', 'Settled')); ?></span>
      <b><?php echo $ame_taka($period_close); ?></b>
    </article>
    <?php if (abs($live_bal - $period_close) > 0.009): ?>
    <article class="<?php echo $held > 0.009 ? 'is-left' : ''; ?>">
      <span><?php echo ame_pair('বর্তমান লেজার', 'Live ledger'); ?></span>
      <b><?php echo $ame_taka($live_bal); ?></b>
    </article>
    <?php endif; ?>
  </div>
  <?php if ($formula !== ''): ?>
    <p class="cdesk-formula"><?php echo htmlspecialchars($formula, ENT_QUOTES, 'UTF-8'); ?></p>
  <?php endif; ?>

  <div class="cdesk-table-wrap">
    <table class="cdesk-table">
      <thead>
        <tr>
          <th class="cdesk-col-when"><?php echo ame_pair('তারিখ ও সময়', 'Date and time'); ?></th>
          <th><?php echo ame_pair('রেফারেন্স', 'Reference'); ?></th>
          <th><?php echo ame_pair('বিবরণ', 'Description'); ?></th>
          <th class="num cdesk-col-money"><?php echo ame_pair('ডেবিট', 'Debit'); ?></th>
          <th class="num cdesk-col-money"><?php echo ame_pair('ক্রেডিট', 'Credit'); ?></th>
          <th class="num cdesk-col-money"><?php echo ame_pair('রানিং ব্যালেন্স', 'Running Balance'); ?></th>
        </tr>
      </thead>
      <tbody>
        <?php if (!$entries): ?>
          <tr><td colspan="6" class="cdesk-empty"><?php echo ame_pair('কোনো লেনদেন নেই।', 'No transactions yet.'); ?></td></tr>
        <?php else: foreach ($entries as $e):
            $desc = function_exists('ame_party_ledger_caption') ? ame_party_ledger_caption($e) : (string)($e['description'] ?? '');
            $ref = trim((string)($e['ref_no'] ?? ''));
            $debit = (float)($e['debit'] ?? 0);
            $credit = (float)($e['credit'] ?? 0);
            $when = (string)($e['txn_date'] ?? '');
            if (!empty($e['created_at'])) {
                $clock = strtotime((string)$e['created_at']);
                if ($clock) {
                    $when .= ' ' . date('H:i', $clock);
                }
            }
            $href = is_array($e['memo_href'] ?? null) ? $e['memo_href'] : [];
            if ($href === [] && function_exists('ame_party_row_memo_href')) {
                $href = ame_party_row_memo_href($e);
            }
            $kind = function_exists('ame_party_ledger_kind') ? (string)ame_party_ledger_kind($e) : (string)($e['kind'] ?? $e['module_type'] ?? '');
            $source = strtolower($kind . ' ' . (string)($e['module_type'] ?? '') . ' ' . $ref);
            if (str_contains($source, 'spay') || str_starts_with(strtoupper($ref), 'SP-') || str_contains($source, 'supplier_payment')) {
                $source_label = 'সাপ্লায়ার পেমেন্ট';
            } elseif (str_contains($source, 'customer_payment')) {
                $source_label = 'কাস্টমার পেমেন্ট';
            } elseif (str_contains($source, 'payment')) {
                $source_label = $linked_customer_id > 0 && $debit > 0 ? 'সাপ্লায়ার পেমেন্ট' : ($linked_customer_id > 0 ? 'কাস্টমার পেমেন্ট' : 'সাপ্লায়ার পেমেন্ট');
            } elseif (str_contains($source, 'sale')) {
                $source_label = 'বিক্রয়';
            } elseif (str_contains($source, 'purchase') || str_contains($source, 'return')) {
                $source_label = 'ক্রয়';
            } else {
                $source_label = 'লেনদেন';
            }
            $dup_key = substr((string)($e['txn_date'] ?? $e['created_at'] ?? ''), 0, 10) . '|' . number_format(max(abs($debit), abs($credit)), 2, '.', '');
            $row_text = implode("\n", [$shop, $name, $when, $source_label . ': ' . ($ref !== '' ? $ref : $desc), 'ডেবিট: ' . $ame_taka($debit), 'ক্রেডিট: ' . $ame_taka($credit), 'ব্যালেন্স: ' . $ame_taka((float)($e['running_balance'] ?? 0))]);
        ?>
        <tr<?php echo ($duplicate_counts[$dup_key] ?? 0) > 1 ? ' class="supplier-duplicate"' : ''; ?>>
          <td class="cdesk-col-when"><?php echo htmlspecialchars($when, ENT_QUOTES, 'UTF-8'); ?></td>
          <td>
            <?php if (!empty($href['view'])): ?>
              <a href="<?php echo htmlspecialchars((string)$href['view'], ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($ref !== '' ? $ref : 'মেমো', ENT_QUOTES, 'UTF-8'); ?></a>
            <?php else: ?>
              <?php echo htmlspecialchars($ref !== '' ? $ref : '—', ENT_QUOTES, 'UTF-8'); ?>
            <?php endif; ?>
            <span class="supplier-actions no-print" data-text="<?php echo htmlspecialchars($row_text, ENT_QUOTES, 'UTF-8'); ?>">
              <button type="button" data-action="share">শেয়ার</button><button type="button" data-action="print">প্রিন্ট</button>
            </span>
          </td>
          <td<?php echo !empty($e['work_lines']) && is_array($e['work_lines']) ? ' class="cdesk-has-work"' : ''; ?>>
            <span class="supplier-source"><?php echo htmlspecialchars($source_label, ENT_QUOTES, 'UTF-8'); ?></span>
            <?php echo htmlspecialchars($desc !== '' ? $desc : '—', ENT_QUOTES, 'UTF-8'); ?>
            <?php if (!empty($e['work_lines']) && is_array($e['work_lines'])): ?>
              <div class="cdesk-work">
                <b><?php echo ame_pair('ইঞ্জিনিয়ার ও কাজের বিল', 'Engineer work'); ?></b>
                <table class="cdesk-work-table">
                  <thead>
                    <tr>
                      <th><?php echo ame_pair('কর্মী', 'Worker'); ?></th>
                      <th><?php echo ame_pair('কাজের বিবরণ', 'Work'); ?></th>
                      <th class="num"><?php echo ame_pair('টাকা', 'Amount'); ?></th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php foreach ($e['work_lines'] as $work):
                        $wname = trim((string)($work['engineer_name'] ?? ''));
                        $wtype = trim((string)($work['service_type'] ?? ''));
                    ?>
                    <tr>
                      <td><?php echo htmlspecialchars($wname !== '' ? $wname : '—', ENT_QUOTES, 'UTF-8'); ?></td>
                      <td><?php echo htmlspecialchars($wtype !== '' ? $wtype : 'কাজের বিল', ENT_QUOTES, 'UTF-8'); ?></td>
                      <td class="num"><?php echo number_format((float)($work['amount'] ?? 0), 2); ?></td>
                    </tr>
                    <?php endforeach; ?>
                  </tbody>
                </table>
              </div>
            <?php endif; ?>
          </td>
          <td class="num bill cdesk-col-money"><?php echo function_exists('ame_statement_signed_amount') ? ame_statement_signed_amount($debit, '+') : number_format($debit, 2); ?></td>
          <td class="num dep cdesk-col-money"><?php echo function_exists('ame_statement_signed_amount') ? ame_statement_signed_amount($credit, '-') : number_format($credit, 2); ?></td>
          <td class="num cdesk-col-money"><?php echo number_format((float)$e['running_balance'], 2); ?></td>
        </tr>
        <?php endforeach; endif; ?>
      </tbody>
      <?php if ($entries): ?>
      <tfoot>
        <tr>
          <td colspan="3"><?php echo ame_pair('সর্বমোট', 'Totals'); ?></td>
          <td class="num bill cdesk-col-money"><?php echo function_exists('ame_statement_signed_amount') ? ame_statement_signed_amount((float)$statement['period_debit'], '+') : number_format((float)$statement['period_debit'], 2); ?></td>
          <td class="num dep cdesk-col-money"><?php echo function_exists('ame_statement_signed_amount') ? ame_statement_signed_amount((float)$statement['period_credit'], '-') : number_format((float)$statement['period_credit'], 2); ?></td>
          <td class="num cdesk-col-money"><?php echo $ame_taka($period_close); ?></td>
        </tr>
      </tfoot>
      <?php endif; ?>
    </table>
  </div>
  </div>
</div>
<script>
document.querySelectorAll('.supplier-actions').forEach(function (actions) {
  actions.addEventListener('click', async function (event) {
    var action = event.target.getAttribute('data-action');
    var text = actions.getAttribute('data-text');
    if (action === 'share') {
      try {
        if (navigator.share) await navigator.share({text: text});
        else if (navigator.clipboard && window.isSecureContext) { await navigator.clipboard.writeText(text); alert('লেনদেনের তথ্য কপি হয়েছে।'); }
        else window.prompt('লেনদেনের তথ্য কপি করুন:', text);
      } catch (error) {
        if (error.name !== 'AbortError') window.prompt('লেনদেনের তথ্য কপি করুন:', text);
      }
    } else if (action === 'print') {
      var printWindow = window.open('', '_blank');
      if (!printWindow) { alert('প্রিন্ট উইন্ডো খুলতে পপ-আপ অনুমতি দিন।'); return; }
      var content = printWindow.document.createElement('pre');
      content.style.whiteSpace = 'pre-wrap';
      content.textContent = text;
      printWindow.document.body.appendChild(content);
      printWindow.focus();
      printWindow.print();
    }
  });
});
</script>
<?php include '../../partials/footer.php'; ?>
