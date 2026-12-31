<?php
$GLOBALS['ame_confirm_actions_sent'] = true;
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
@media screen {
    html body.ame-supplier-ledger #main-content#main-content { width:100% !important; max-width:none !important; margin-left:0 !important; margin-right:0 !important; padding-left:0 !important; padding-right:0 !important; box-sizing:border-box; }
    html body.ame-supplier-ledger #main-content#main-content > .cdesk-wrap { width:100% !important; max-width:none !important; margin:0 !important; padding:8px !important; box-sizing:border-box; }
    html body.ame-supplier-ledger #main-content#main-content .cdesk-wrap > :is(.cdesk-card,.cdesk-toolbar,#ame-slip),
    html body.ame-supplier-ledger #main-content#main-content #ame-slip .cdesk-table-wrap {
        width:100% !important; max-width:none !important; margin-left:0 !important; margin-right:0 !important; box-sizing:border-box;
    }
    html body.ame-supplier-ledger #main-content#main-content #ame-slip .cdesk-table-wrap {
        height:auto !important; max-height:none !important; overflow-x:auto !important; overflow-y:visible !important;
    }
}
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
.cdesk-wrap .supplier-actions { display:inline-flex; gap:4px; margin:3px; position:relative; z-index:2; pointer-events:auto; }
.cdesk-wrap .supplier-actions button { padding:2px 6px; font-size:11px; cursor:pointer; }
body.ame-supplier-ledger .cdesk-wrap :is(.cdesk-btn,button,a[role="button"],a[download],a[class*="btn"],a[class*="share"],a[class*="download"]) {
    background:#15803d !important; background-image:none !important; border-color:#0f5132 !important; color:#fff !important;
}
body.ame-supplier-ledger .cdesk-wrap :is(.cdesk-btn,button,a[role="button"],a[download],a[class*="btn"],a[class*="share"],a[class*="download"]) * { color:#fff !important; }
html body.ame-supplier-ledger #main-content#main-content .cdesk-wrap nav.cdesk-toolbar a.cdesk-btn {
    background:#15803d !important; background-image:none !important; border:1px solid #15803d !important; color:#fff !important; -webkit-text-fill-color:#fff !important;
}
html body.ame-supplier-ledger #main-content#main-content .cdesk-wrap nav.cdesk-toolbar a.cdesk-btn:hover,
html body.ame-supplier-ledger #main-content#main-content .cdesk-wrap nav.cdesk-toolbar a.cdesk-btn:focus-visible {
    background:#166534 !important; border-color:#166534 !important; color:#fff !important;
}
html body.ame-supplier-ledger #main-content#main-content .cdesk-wrap nav.cdesk-toolbar a.cdesk-btn:active,
html body.ame-supplier-ledger #main-content#main-content .cdesk-wrap nav.cdesk-toolbar a.cdesk-btn[aria-current="page"] {
    background:#14532d !important; border-color:#052e16 !important; color:#fff !important;
    box-shadow:0 0 0 2px #86efac !important;
}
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
            } elseif (str_contains($source, 'return')) {
                $source_label = 'ফেরত';
            } elseif (str_contains($source, 'purchase')) {
                $source_label = 'ক্রয়';
            } else {
                $source_label = 'লেনদেন';
            }
            $dup_key = substr((string)($e['txn_date'] ?? $e['created_at'] ?? ''), 0, 10) . '|' . number_format(max(abs($debit), abs($credit)), 2, '.', '');
            $running = (float)($e['running_balance'] ?? 0);
            $receipt = [
                'shop' => $shop, 'address' => $shop_addr, 'phone' => $shop_ph,
                'logo' => function_exists('shop_logo_url') ? shop_logo_url('/assets/img/header-logo.png') : '',
                'type' => $source_label === 'বিক্রয়' ? 'বিক্রয় ইনভয়েস' : ($source_label === 'ক্রয়' ? 'ক্রয় মেমো' : $source_label),
                'reference' => $ref !== '' ? $ref : $desc, 'date' => $when,
                'party' => $name, 'mobile' => $phone,
                'previous' => $ame_taka($running - $debit + $credit), 'debit' => $ame_taka($debit),
                'credit' => $ame_taka($credit), 'amount' => $ame_taka($debit - $credit),
                'balance' => $ame_taka($running),
                'user' => (string)($_SESSION['full_name'] ?? $_SESSION['username'] ?? 'APONSHOP'),
                'work' => array_map(static function (array $work): array {
                    return [
                        'name' => (string)($work['engineer_name'] ?? ''),
                        'description' => (string)($work['service_type'] ?? ''),
                        'amount' => number_format((float)($work['amount'] ?? 0), 2),
                    ];
                }, is_array($e['work_lines'] ?? null) ? $e['work_lines'] : []),
            ];
        ?>
        <tr<?php echo ($duplicate_counts[$dup_key] ?? 0) > 1 ? ' class="supplier-duplicate"' : ''; ?>>
          <td class="cdesk-col-when"><?php echo htmlspecialchars($when, ENT_QUOTES, 'UTF-8'); ?></td>
          <td>
            <?php if (!empty($href['view'])): ?>
              <a href="<?php echo htmlspecialchars((string)$href['view'], ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($ref !== '' ? $ref : 'মেমো', ENT_QUOTES, 'UTF-8'); ?></a>
            <?php else: ?>
              <?php echo htmlspecialchars($ref !== '' ? $ref : '—', ENT_QUOTES, 'UTF-8'); ?>
            <?php endif; ?>
            <span class="supplier-actions no-print" data-receipt="<?php echo htmlspecialchars((string)json_encode($receipt, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE), ENT_QUOTES, 'UTF-8'); ?>">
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
function supplierReceipt(data) {
    function esc(value) {
        return String(value == null || value === '' ? '—' : value).replace(/[&<>"']/g, function (c) {
            return {'&':'&amp;', '<':'&lt;', '>':'&gt;', '"':'&quot;', "'":'&#39;'}[c];
        });
    }
    var css = 'body{margin:0;background:#fff;color:#111827;font-family:"Noto Sans Bengali","Noto Sans",SolaimanLipi,Arial,sans-serif;font-size:17px;font-weight:700;line-height:1.55}' +
        '.receipt{box-sizing:border-box;width:540px;max-width:100%;margin:0 auto;padding:26px;background:#fff;color:#111827;font-family:"Noto Sans Bengali","Noto Sans",SolaimanLipi,Arial,sans-serif;font-size:17px;font-weight:700;line-height:1.55}' +
        '.head{position:relative;isolation:isolate;overflow:hidden;text-align:center;padding-bottom:18px}.head-watermark{position:absolute;z-index:0;pointer-events:none;left:50%;top:50%;width:180px;height:140px;transform:translate(-50%,-50%);object-fit:contain;opacity:.13}.head-content{position:relative;z-index:1}.head h1{margin:0 0 8px;color:#15803d;font-size:29px;line-height:1.4;font-weight:800}.discount{margin:0 0 12px;color:#166534;font-size:16px;line-height:1.55;font-weight:800}' +
        '.shop{margin:5px 0;color:#111827;font-size:18px;line-height:1.5;font-weight:800}.badge{display:inline-block;margin-top:10px;padding:5px 20px;border-radius:999px;background:#166534;color:#fff;font-size:16px;font-weight:800}.divider{margin:0;border-top:2px dashed #1e3a8a}' +
        '.info{box-sizing:border-box;margin-top:16px;padding:12px 16px;background:#f8fafc;border:1px solid #e2e8f0;border-radius:12px}.summary{margin-top:16px}.pair{display:flex;justify-content:space-between;align-items:flex-start;gap:16px;padding:10px 0;border-bottom:1px solid #e5e7eb;color:#111827;font-size:17px;font-weight:700;line-height:1.5}' +
        '.pair:last-child{border-bottom:0}.pair span:first-child{flex:1;font-weight:800}.pair span:last-child{text-align:right;font-weight:800;overflow-wrap:anywhere}.summary .pair{padding:12px 0;font-size:21px;font-weight:800}.summary .previous,.summary .previous span:last-child,.summary .balance,.summary .balance span:last-child{color:#b91c1c}.summary .amount,.summary .amount span:last-child{color:#15803d}' +
        '.items,.work-table{width:100%;margin-top:16px;border-collapse:collapse;font-weight:700}.items th,.items td,.work-table th,.work-table td{padding:9px 6px;border-bottom:1px solid #e5e7eb;text-align:left;color:#111827;font-weight:700}' +
        '.items thead,.work-table thead{background:#f9fafb;color:#111827;font-weight:800}.items th:nth-child(n+3),.items td:nth-child(n+3),.work-table th:last-child,.work-table td:last-child{text-align:right}.items td:last-child,.work-table td:last-child{color:#15803d;font-weight:800}' +
        '.footer{text-align:center;margin-top:20px;padding-top:14px;border-top:2px dashed #e2e8f0}.thanks{color:#15803d;font-size:20px;font-weight:800}.footer-user{margin-top:8px;color:#111827;font-size:17px;font-weight:800}';
    var itemLines = Array.isArray(data.items) ? data.items.filter(function (item) {
        var qty = item.quantity != null ? item.quantity : item.qty;
        var rate = item.rate != null ? item.rate : item.price;
        return qty != null && rate != null && String(qty).trim() !== '' && String(rate).trim() !== '' &&
            String(qty).trim() !== '-' && String(rate).trim() !== '-';
    }) : [];
    var itemsTable = '';
    if (itemLines.length) {
        itemsTable = '<table class="items"><thead><tr><th>নং<\/th><th>বিবরণ<\/th><th>পরিমাণ<\/th><th>দর<\/th><th>মোট<\/th><\/tr><\/thead><tbody>' +
            itemLines.map(function (item, index) {
                var qty = item.quantity != null ? item.quantity : item.qty;
                var rate = item.rate != null ? item.rate : item.price;
                return '<tr><td>' + (index + 1) + '<\/td><td>' + esc(item.name || item.description) + '<\/td><td>' + esc(qty) + '<\/td><td>' + esc(rate) + '<\/td><td>' + esc(item.total != null ? item.total : item.amount) + '<\/td><\/tr>';
            }).join('') + '<\/tbody><\/table>';
    }
    var workTable = '';
    if (data.work && data.work.length) {
        workTable = '<table class="work-table"><thead><tr><th>নং<\/th><th>ইঞ্জিনিয়ার<\/th><th>কাজের বিবরণ<\/th><th>টাকা<\/th><\/tr><\/thead><tbody>' +
            data.work.map(function (work, index) {
                return '<tr><td>' + (index + 1) + '<\/td><td>' + esc(work.name) + '<\/td><td>' + esc(work.description) + '<\/td><td>' + esc(work.amount) + '<\/td><\/tr>';
            }).join('') + '<\/tbody><\/table>';
    }
    var phone = '01760866090 / ০১৭৬০৮৬৬০৯০';
    var watermark = data.logo ? '<img class="head-watermark" src="' + esc(data.logo) + '" alt="">' : '';
    var html = '<div class="receipt"><div class="head">' + watermark + '<div class="head-content"><h1>&gt;সাইয়্যিদিল আ\'ইয়াদ শরীফ মোবারক হো<\/h1>' +
        '<p class="discount">প্রতি আরবি মাসের ১২ তারিখ মাগরিব থেকে ২৪ ঘণ্টা ১২% বিশেষ ডিসকাউন্ট সমস্ত পণ্য ও সেবার উপর<\/p>' +
        '<p class="shop">মা ইঞ্জিনিয়ারিং ওয়ার্কশপ এন্ড মামুন ট্রেডার্স<\/p><p class="shop">২ নং ব্রিজ রোড পাসপোর্ট অফিস সংলগ্ন<\/p><p class="shop">' + esc(phone) + '<\/p>' +
        '<span class="badge">সাপ্লায়ার পেমেন্ট<\/span><\/div><\/div><div class="divider"><\/div>' +
        '<div class="info"><div class="pair"><span>রসিদ নম্বর / ইনভয়েস<\/span><span>' + esc(data.reference) + '<\/span><\/div>' +
        '<div class="pair"><span>তারিখ ও সময়<\/span><span>' + esc(data.date) + '<\/span><\/div>' +
        '<div class="pair"><span>ক্রেতা/সাপ্লায়ার<\/span><span>' + esc(data.party) + '<\/span><\/div>' +
        '<div class="pair"><span>মোবাইল<\/span><span>' + esc(data.mobile) + '<\/span><\/div><\/div>' +
        itemsTable + workTable +
        '<div class="summary"><div class="pair previous"><span>সাবেক বাকি<\/span><span>' + esc(data.previous) + '<\/span><\/div>' +
        '<div class="pair amount"><span>জমা / মোট টাকা<\/span><span>' + esc(data.amount) + '<\/span><\/div>' +
        '<div class="pair balance"><span>দোকান পাবে / অবশিষ্ট বকেয়া<\/span><span>' + esc(data.balance) + '<\/span><\/div><\/div>' +
        '<div class="footer"><div class="thanks">ধন্যবাদ, আবার আসবেন!<\/div><div class="footer-user">ইউজার: ' + esc(data.user) + '<\/div><\/div><\/div>';
    return {css: css, html: html};
}
function supplierReceiptText(data) {
    var lines = [data.shop, data.address, data.phone, data.type,
        'ইনভয়েস/মেমো: ' + data.reference, 'তারিখ: ' + data.date,
        'পার্টি: ' + data.party, 'মোবাইল: ' + data.mobile];
    (data.work || []).forEach(function (work) {
        lines.push(work.name + ' · ' + work.description + ': ' + work.amount);
    });
    lines.push('সাবেক বাকি: ' + data.previous, 'মোট টাকা: ' + data.amount, 'অবশিষ্ট বকেয়া: ' + data.balance,
        'ধন্যবাদ, আবার আসবেন!', 'ইউজার: ' + data.user);
    return lines.filter(Boolean).join('\n');
}
function supplierReceiptPNG(frame) {
    var load = window.html2canvas ? Promise.resolve() : new Promise(function (resolve, reject) {
        var script = document.createElement('script');
        script.src = 'https://cdn.jsdelivr.net/npm/html2canvas@1.4.1/dist/html2canvas.min.js';
        script.onload = resolve;
        script.onerror = function () { script.remove(); reject(new Error('html2canvas লোড করা যায়নি')); };
        document.head.appendChild(script);
    });
    return load.then(function () {
        var doc = frame.contentDocument;
        var card = doc && doc.querySelector('.receipt');
        if (!card || !window.html2canvas) throw new Error('রসিদ তৈরি করা যায়নি');
        return (doc.fonts ? doc.fonts.ready : Promise.resolve()).then(function () {
            var root = doc.documentElement;
            var body = doc.body;
            var original = {
                cardWidth: card.style.width,
                cardMaxWidth: card.style.maxWidth,
                rootWidth: root.style.width,
                bodyWidth: body.style.width
            };
            card.style.width = '540px';
            card.style.maxWidth = 'none';
            root.style.width = '540px';
            body.style.width = '540px';
            function restoreCaptureWidth() {
                card.style.width = original.cardWidth;
                card.style.maxWidth = original.cardMaxWidth;
                root.style.width = original.rootWidth;
                body.style.width = original.bodyWidth;
            }
            var capture;
            try {
                capture = window.html2canvas(card, {
                    scale: Math.max(3, window.devicePixelRatio || 2),
                    backgroundColor: '#ffffff',
                    useCORS: true,
                    allowTaint: false,
                    logging: false,
                    windowWidth: 540
                });
            } catch (error) {
                restoreCaptureWidth();
                throw error;
            }
            return Promise.resolve(capture).then(function (canvas) {
                restoreCaptureWidth();
                return canvas;
            }, function (error) {
                restoreCaptureWidth();
                throw error;
            });
        });
    }).then(function (canvas) {
        return new Promise(function (resolve, reject) {
            canvas.toBlob(function (png) {
                if (!png) { reject(new Error('PNG তৈরি করা যায়নি')); return; }
                resolve(new File([png], 'receipt.png', {type: 'image/png'}));
            }, 'image/png');
        });
    });
}
function supplierReceiptModal(receipt, autoPrint) {
    var old = document.getElementById('ame-receipt-modal');
    if (old) {
        if (old.closeReceipt) old.closeReceipt();
        else old.remove();
    }
    var modal = document.createElement('div');
    modal.id = 'ame-receipt-modal';
    modal.className = 'no-print';
    modal.style.cssText = 'position:fixed;right:0;left:0;z-index:999997;background:rgba(17,24,39,.75);display:flex;flex-direction:column;align-items:center;padding:0 0 10px;box-sizing:border-box';
    function updateModalPosition() {
        var offset = 0;
        document.querySelectorAll('.master-header-fixed, #ameTickerBar, #ameRunDock').forEach(function (element) {
            if (element.getClientRects().length) offset = Math.max(offset, element.getBoundingClientRect().bottom);
        });
        modal.style.top = offset + 'px';
        modal.style.height = 'calc(100vh - ' + offset + 'px)';
        modal.style.height = 'calc(100dvh - ' + offset + 'px)';
    }
    function closeModal() {
        window.removeEventListener('resize', updateModalPosition);
        window.removeEventListener('scroll', updateModalPosition);
        modal.remove();
    }
    modal.closeReceipt = closeModal;
    var header = document.createElement('div');
    header.style.cssText = 'position:relative;z-index:1;flex:none;width:100%;box-sizing:border-box;background:#ffffff;border-bottom:1px solid #e5e7eb;box-shadow:0 2px 6px rgba(0,0,0,.08)';
    var bar = document.createElement('div');
    bar.style.cssText = 'display:flex;gap:6px;padding:10px;flex-wrap:wrap;justify-content:center';
    var frame = document.createElement('iframe');
    frame.title = 'রসিদ';
    frame.style.cssText = 'flex:1;width:100%;max-width:800px;min-height:0;border:0;background:#fff';
    var status = document.createElement('div');
    status.setAttribute('role', 'status');
    status.style.cssText = 'color:#111827;text-align:center;padding:0 10px 8px';
    var cachedPng = null;
    var preparing = false;
    var imageButtons = [];

    function preparePNG() {
        if (preparing) return;
        preparing = true;
        status.textContent = 'রসিদের ছবি তৈরি হচ্ছে...';
        imageButtons.forEach(function (button) { button.disabled = true; });
        supplierReceiptPNG(frame).then(function (file) {
            cachedPng = file;
            status.textContent = 'ছবি প্রস্তুত। শেয়ার বা হোয়াটসঅ্যাপ চাপুন।';
        }).catch(function (error) {
            console.error(error);
            status.textContent = 'রসিদের ছবি তৈরি করা যায়নি। আবার চেষ্টা করতে ছবি বা শেয়ার চাপুন।';
        }).then(function () {
            preparing = false;
            imageButtons.forEach(function (button) { button.disabled = false; });
        });
    }

    function printFrame() {
        try {
            frame.contentWindow.focus();
            frame.contentWindow.print();
        } catch (error) {
            console.error(error);
            alert('এই ব্রাউজারে প্রিন্ট করা যাচ্ছে না। Chrome-এ পেজটি খুলুন।');
        }
    }
    function downloadPNG() {
        if (!cachedPng) { preparePNG(); return; }
        try {
            var url = URL.createObjectURL(cachedPng);
            var link = document.createElement('a');
            link.href = url;
            link.download = 'receipt.png';
            document.body.appendChild(link);
            link.click();
            link.remove();
            window.setTimeout(function () { URL.revokeObjectURL(url); }, 1500);
            return true;
        } catch (error) {
            console.error(error);
            status.textContent = 'PNG ডাউনলোড করা যায়নি। আবার চেষ্টা করুন।';
            return false;
        }
    }
    function shareFromModal() {
        if (!cachedPng) { preparePNG(); return; }
        try {
            if (navigator.share && navigator.canShare && navigator.canShare({files: [cachedPng]})) {
                navigator.share({files: [cachedPng], title: 'রসিদ'}).catch(function (error) {
                    if (!error || error.name !== 'AbortError') {
                        console.error(error);
                        status.textContent = 'ছবি শেয়ার করা যায়নি। আবার চেষ্টা করুন।';
                    }
                });
                return;
            }
        } catch (error) {
            console.error(error);
            status.textContent = 'ছবি শেয়ার করা যায়নি। আবার চেষ্টা করুন।';
            return;
        }
        if (downloadPNG()) {
            status.textContent = 'এই ব্রাউজারে ছবি শেয়ার সমর্থিত নয়। PNG ডাউনলোড শুরু হয়েছে; WhatsApp-এ ছবিটি সংযুক্ত করুন।';
        }
    }

    [
        ['প্রিন্ট', printFrame],
        ['পিডিএফ', printFrame],
        ['ছবি', downloadPNG],
        ['শেয়ার', shareFromModal],
        ['হোয়াটসঅ্যাপ', shareFromModal, true],
        ['টেলিগ্রাম', function () { window.open('https://t.me/share/url?url=&text=' + encodeURIComponent(receipt.summaryText), '_blank', 'noopener,noreferrer'); }],
        ['ইমো', shareFromModal],
        ['বন্ধ করুন', closeModal]
    ].forEach(function (item) {
        var button = document.createElement('button');
        button.type = 'button';
        button.textContent = item[0];
        button.style.cssText = 'background:' + (item[2] ? '#16a34a' : '#164e63') + ';color:#fff;border:0;border-radius:999px;padding:7px 14px;font-weight:700;cursor:pointer';
        button.addEventListener('click', item[1]);
        if (item[1] === shareFromModal || item[1] === downloadPNG) {
            button.disabled = true;
            imageButtons.push(button);
        }
        bar.appendChild(button);
    });

    frame.onload = function () {
        if (autoPrint) window.setTimeout(printFrame, 200);
        preparePNG();
    };
    frame.srcdoc = '<!doctype html><html lang="bn"><head><meta charset="utf-8"><title>রসিদ</title><style>' + receipt.css + '<\/style><\/head><body>' + receipt.html + '<\/body><\/html>';
    header.appendChild(bar);
    header.appendChild(status);
    modal.appendChild(header);
    modal.appendChild(frame);
    document.body.appendChild(modal);
    updateModalPosition();
    window.addEventListener('resize', updateModalPosition);
    window.addEventListener('scroll', updateModalPosition, {passive: true});
}
if (!window.ameSupplierReceiptBound) {
    window.ameSupplierReceiptBound = true;
    document.addEventListener('click', function (event) {
        var target = event.target;
        var button = target && target.closest ? target.closest('.supplier-actions button[data-action]') : null;
        if (!button) return;
        event.preventDefault();
        event.stopPropagation();

        try {
            var wrapper = button.closest('.supplier-actions');
            if (!wrapper) throw new Error('Receipt action wrapper not found');
            var data = JSON.parse(wrapper.getAttribute('data-receipt') || '{}');
            var receipt = supplierReceipt(data);
            var summaryText = supplierReceiptText(data);
            receipt.summaryText = summaryText;

            if (button.getAttribute('data-action') === 'print') {
                supplierReceiptModal(receipt, true);
                return;
            }

            if (button.getAttribute('data-action') !== 'share') return;

            supplierReceiptModal(receipt, false);
        } catch (err) {
            console.error(err);
        }
    }, true);
}

</script>
<?php include '../../partials/footer.php'; ?>
