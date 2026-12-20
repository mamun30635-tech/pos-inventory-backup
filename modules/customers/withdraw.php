<?php
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/account_functions.php';
require_once __DIR__ . '/customer_schema.php';
ensure_customer_tables($db);

if (!function_exists('ame_pair')) {
    function ame_pair(string $bn, string $en): string
    {
        return '<span class="ame-pair"><strong>' . htmlspecialchars($bn, ENT_QUOTES, 'UTF-8') . '</strong><em>' . htmlspecialchars($en, ENT_QUOTES, 'UTF-8') . '</em></span>';
    }
}

if (!function_exists('ame_withdraw_method_code')) {
    function ame_withdraw_method_code(array $account): string
    {
        $text = strtolower(trim((string) ($account['account_type'] ?? '') . ' ' . (string) ($account['account_name'] ?? '')));
        if (str_contains($text, 'cheque') || str_contains($text, 'চেক')) {
            return 'CHEQUE';
        }
        $mobile = str_contains($text, 'mobile') || str_contains($text, 'মোবাইল') || str_contains($text, 'wallet') || str_contains($text, 'অ্যাপ');
        if (str_contains($text, 'nagad') || ($mobile && str_contains($text, 'নগদ'))) {
            return 'NAGAD';
        }
        if (str_contains($text, 'bkash') || str_contains($text, 'বিকাশ') || str_contains($text, 'rocket') || str_contains($text, 'রকেট')) {
            return 'BKASH';
        }
        if (str_contains($text, 'bank') || str_contains($text, 'ব্যাংক')) {
            return 'BANK';
        }
        return 'CASH';
    }
}

$id = (int) ($_GET['id'] ?? 0);
$flash = (string) ($_SESSION['user_flash'] ?? '');
$flash_ok = !empty($_SESSION['user_flash_ok']);
unset($_SESSION['user_flash'], $_SESSION['user_flash_ok']);

$accounts = function_exists('ame_shop_pay_accounts') ? ame_shop_pay_accounts($db) : ame_active_accounts($db);
$default_account_id = 0;
foreach ($accounts as $a) {
    $lab = function_exists('ame_account_option_label') ? ame_account_option_label($a) : (string) ($a['account_name'] ?? '');
    $low = function_exists('mb_strtolower') ? mb_strtolower($lab) : strtolower($lab);
    if (str_contains($low, 'ক্যাশ') || str_contains($low, 'নগদ') || str_contains($low, 'cash')) {
        $default_account_id = (int) $a['id'];
        break;
    }
}
if ($default_account_id <= 0 && $accounts) {
    $default_account_id = (int) $accounts[0]['id'];
}

$picked = null;
if ($id > 0) {
    $st = $db->prepare('SELECT id, customer_code, name, phone, address, receivable_balance FROM customers WHERE id = ? LIMIT 1');
    if ($st) {
        $st->bind_param('i', $id);
        $st->execute();
        $picked = $st->get_result()->fetch_assoc();
        $st->close();
    }
}

$list = [];
$res = @$db->query('SELECT id, customer_code, name, phone, receivable_balance FROM customers WHERE is_customer = 1 ORDER BY (receivable_balance < 0) DESC, name ASC LIMIT 500');
if ($res) {
    $list = $res->fetch_all(MYSQLI_ASSOC);
}

$held_n = 0;
$held_sum = 0.0;
foreach ($list as $c) {
    $h = ame_customer_shop_held((float) $c['receivable_balance']);
    if ($h > 0) {
        $held_n++;
        $held_sum += $h;
    }
}

$held = $picked ? ame_customer_shop_held((float) $picked['receivable_balance']) : 0.0;
$due_now = $picked ? ame_customer_shop_due((float) $picked['receivable_balance']) : 0.0;

$wdw_msg = $_SESSION['wdw_msg'] ?? null;
unset($_SESSION['wdw_msg']);
if (!is_array($wdw_msg) && $flash !== '') {
    $bn = $flash;
    $en = '';
    if (str_contains($flash, ' / ')) {
        [$bn, $en] = explode(' / ', $flash, 2);
    }
    $wdw_msg = [
        'kind' => $flash_ok ? 'ok' : 'fail',
        'title_bn' => $flash_ok ? 'জমা টাকা তোলা হয়েছে' : 'উত্তোলন হয়নি',
        'title_en' => $flash_ok ? 'Deposit paid out' : 'Payout not recorded',
        'bn' => $bn,
        'en' => $en,
    ];
}

$ame_body_class = 'ame-withdraw-page';
$wdw_ver = htmlspecialchars(defined('AME_ASSET_VERSION') ? AME_ASSET_VERSION : '10.98.577', ENT_QUOTES, 'UTF-8');
include __DIR__ . '/../../partials/header.php';
?>
<link rel="stylesheet" href="/assets/css/cust-desk.css?v=<?php echo $wdw_ver; ?>">
<link rel="stylesheet" href="/assets/css/withdraw-desk.css?v=<?php echo $wdw_ver; ?>">

<div class="cdesk-wrap">
  <header class="cdesk-mast">
    <p class="cdesk-kicker"><?php echo ame_pair('দোকানের জমা', 'Shop deposit'); ?></p>
    <h1><?php echo ame_pair('জমা টাকা তোলা', 'Payout deposit'); ?></h1>
    <p><?php echo ame_pair('যাদের টাকা দোকানে জমা আছে — তারা কিছু বা সব তুলতে চাইলে এখান থেকে দেন। ক্যাশ/ব্যাংক থেকে কাটে, লেজারে উত্তোলন বসে।', 'Pay out cash the shop is holding for a customer. Money leaves cash/bank and a withdrawal hits the statement.'); ?></p>
  </header>

  <div class="cdesk-stats">
    <article class="is-left">
      <span><?php echo ame_pair('জমা আছে', 'Have deposit'); ?></span>
      <b><?php echo (int) $held_n; ?></b>
    </article>
    <article class="is-in">
      <span><?php echo ame_pair('মোট জমা', 'Held total'); ?></span>
      <b>৳<?php echo number_format($held_sum, 2); ?></b>
    </article>
    <article class="is-pick">
      <span><?php echo ame_pair('নির্বাচিত জমা', 'Selected hold'); ?></span>
      <b>৳<?php echo number_format($held, 2); ?></b>
    </article>
  </div>

  <?php if (is_array($wdw_msg)):
      $wdw_kind = preg_replace('/[^a-z]/', '', strtolower((string) ($wdw_msg['kind'] ?? 'fail'))) ?: 'fail';
      $wdw_icon = $wdw_kind === 'ok' ? '৳' : ($wdw_kind === 'cash' ? '!' : ($wdw_kind === 'already' ? '✓' : ($wdw_kind === 'need' ? '?' : '×')));
  ?>
    <aside class="wdw-slip wdw-slip-<?php echo htmlspecialchars($wdw_kind, ENT_QUOTES, 'UTF-8'); ?>" id="wdwMsg" role="alert">
      <div class="wdw-slip-punches" aria-hidden="true"></div>
      <div class="wdw-slip-inner">
        <span class="wdw-slip-seal" aria-hidden="true"><?php echo $wdw_icon; ?></span>
        <p class="wdw-slip-kicker"><?php echo htmlspecialchars(function_exists('shop_name') ? shop_name() : 'Shop Management', ENT_QUOTES, 'UTF-8'); ?> · জমা উত্তোলন</p>
        <h2><?php echo htmlspecialchars((string) ($wdw_msg['title_bn'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></h2>
        <p class="wdw-slip-en"><?php echo htmlspecialchars((string) ($wdw_msg['title_en'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></p>
        <?php if (trim((string) ($wdw_msg['bn'] ?? '')) !== ''): ?>
          <p class="wdw-slip-body"><?php echo htmlspecialchars((string) $wdw_msg['bn'], ENT_QUOTES, 'UTF-8'); ?></p>
        <?php endif; ?>
        <?php if (trim((string) ($wdw_msg['en'] ?? '')) !== ''): ?>
          <p class="wdw-slip-en"><?php echo htmlspecialchars((string) $wdw_msg['en'], ENT_QUOTES, 'UTF-8'); ?></p>
        <?php endif; ?>
      </div>
    </aside>
  <?php endif; ?>

  <div class="cdesk-toolbar no-print">
    <a class="cdesk-btn ghost" href="index.php"><?php echo ame_pair('কাস্টমার তালিকা', 'Customer list'); ?></a>
    <a class="cdesk-btn ghost" href="ledger.php<?php echo $id > 0 ? ('?id=' . $id) : ''; ?>"><?php echo ame_pair('সম্পূর্ণ স্টেটমেন্ট', 'Full statement'); ?></a>
    <a class="cdesk-btn ghost" href="withdrawals_report.php<?php echo $id > 0 ? ('?id=' . $id) : ''; ?>"><?php echo ame_pair('উত্তোলন রিপোর্ট', 'Withdrawal report'); ?></a>
  </div>

  <?php if (!$picked): ?>
  <section class="cdesk-card">
    <input class="cdesk-search" type="search" id="wdSearch" placeholder="নাম, কোড বা ফোন · name, code or phone" autocomplete="off">
    <div id="wdList">
      <?php foreach ($list as $c):
          $h = ame_customer_shop_held((float) $c['receivable_balance']);
          $d = ame_customer_shop_due((float) $c['receivable_balance']);
          $name = function_exists('ame_clean_display_text') ? ame_clean_display_text((string) $c['name']) : (string) $c['name'];
      ?>
      <a class="cdesk-row" href="withdraw.php?id=<?php echo (int) $c['id']; ?>" data-q="<?php echo htmlspecialchars(strtolower($name . ' ' . $c['customer_code'] . ' ' . ($c['phone'] ?? '')), ENT_QUOTES, 'UTF-8'); ?>">
        <span>
          <b><?php echo htmlspecialchars($name, ENT_QUOTES, 'UTF-8'); ?></b><br>
          <small><?php echo htmlspecialchars((string) $c['customer_code'], ENT_QUOTES, 'UTF-8'); ?><?php echo !empty($c['phone']) ? ' · ' . htmlspecialchars((string) $c['phone'], ENT_QUOTES, 'UTF-8') : ''; ?></small>
        </span>
        <?php if ($h > 0): ?>
          <span class="cdesk-held">৳<?php echo number_format($h, 2); ?></span>
        <?php elseif ($d > 0): ?>
          <span class="cdesk-due">বকেয়া ৳<?php echo number_format($d, 2); ?></span>
        <?php else: ?>
          <span class="cdesk-meta">৳0.00</span>
        <?php endif; ?>
      </a>
      <?php endforeach; ?>
    </div>
    <p class="cdesk-empty" id="wdEmpty" hidden><?php echo ame_pair('কোনো কাস্টমার মিলছে না।', 'No customer matches.'); ?></p>
  </section>
  <?php else:
      $name = function_exists('ame_clean_display_text') ? ame_clean_display_text((string) $picked['name']) : (string) $picked['name'];
  ?>
  <section class="cdesk-card">
    <div class="cdesk-who"><?php echo htmlspecialchars($name, ENT_QUOTES, 'UTF-8'); ?></div>
    <div class="cdesk-meta">
      <?php echo htmlspecialchars((string) $picked['customer_code'], ENT_QUOTES, 'UTF-8'); ?>
      <?php echo !empty($picked['phone']) ? ' · ' . htmlspecialchars((string) $picked['phone'], ENT_QUOTES, 'UTF-8') : ''; ?>
    </div>
    <p><?php echo $held > 0
      ? ame_pair('দোকানে জমা আছে ৳' . number_format($held, 2) . ' — এর বেশি তুললে বাড়তি অংশ কাস্টমারের বকেয়া (ডিউ) হবে।', 'Shop is holding ৳' . number_format($held, 2) . ' — anything paid out beyond this becomes due.')
      : ame_pair('এখন জমা ৳0। তবুও টাকা তোলা যাবে — পুরোটাই কাস্টমারের বকেয়া (ডিউ) হিসেবে বসবে। এখন বকেয়া ৳' . number_format($due_now, 2) . '।', 'Deposit is ৳0. You can still pay out — the full amount becomes the customer\'s due. Due now ৳' . number_format($due_now, 2) . '.'); ?></p>
    <a class="cdesk-btn ghost" href="withdraw.php"><?php echo ame_pair('অন্য কাস্টমার', 'Another customer'); ?></a>
  </section>

  <?php if (count($accounts) > 0): ?>
  <form id="wdwPayForm" class="cdesk-card cdesk-form" method="post" action="/modules/customers/actions/process_withdraw.php" data-ame-once="1">
    <?php echo csrf_field(); ?>
    <input type="hidden" name="customer_id" value="<?php echo (int) $picked['id']; ?>">
    <input type="hidden" name="idempotency_token" value="<?php echo htmlspecialchars(bin2hex(random_bytes(16)), ENT_QUOTES, 'UTF-8'); ?>">
    <label class="cdesk-field">
      <span><?php echo ame_pair('তোলার পরিমাণ', 'Payout amount'); ?></span>
      <input type="number" name="amount" id="wdwAmount" step="0.01" min="0.01" required>
      <?php if ($held > 0): ?>
      <small>জমা আছে ৳<?php echo number_format($held, 2); ?> — এর বেশি লিখলে বাড়তি অংশ বকেয়া (ডিউ) হবে।</small>
      <?php else: ?>
      <small>জমা ৳0 — যা তুলবেন পুরোটাই বকেয়া (ডিউ) হবে। তোলা যাবে।</small>
      <?php endif; ?>
      <small id="wdwDuePreview" data-held="<?php echo htmlspecialchars((string) $held, ENT_QUOTES, 'UTF-8'); ?>" data-due="<?php echo htmlspecialchars((string) $due_now, ENT_QUOTES, 'UTF-8'); ?>">তোলার পর বকেয়া ৳<?php echo number_format($due_now, 2); ?></small>
    </label>
    <label class="cdesk-field">
      <span><?php echo ame_pair('তারিখ', 'Date'); ?></span>
      <input type="date" name="withdraw_date" value="<?php echo htmlspecialchars(date('Y-m-d'), ENT_QUOTES, 'UTF-8'); ?>" required>
    </label>
    <?php
      $wdw_default_method = 'CASH';
      $wdw_default_name = '';
      $wdw_default_bal = '0.00';
      foreach ($accounts as $a) {
          if ((int) $a['id'] !== $default_account_id) {
              continue;
          }
          $wdw_default_method = ame_withdraw_method_code($a);
          $wdw_default_name = trim((string) ($a['account_name'] ?? ''));
          $wdw_default_bal = number_format(ame_account_spendable_amount($a), 2);
          break;
      }
    ?>
    <div class="cdesk-field full wdw-account-field">
      <span><?php echo ame_pair('যে ক্যাশ/ব্যাংক থেকে টাকা যাবে', 'Cash/bank the money leaves'); ?></span>
      <input type="hidden" name="account_id" id="wdwAccountId" value="<?php echo (int) $default_account_id; ?>">
      <input type="hidden" name="method" id="wdwMethod" value="<?php echo htmlspecialchars($wdw_default_method, ENT_QUOTES, 'UTF-8'); ?>">
      <div class="wdw-acc-grid" id="wdwAccGrid" role="listbox" aria-label="যে অ্যাকাউন্ট থেকে টাকা যাবে">
        <?php foreach ($accounts as $a):
            $aid = (int) $a['id'];
            $aname = trim((string) ($a['account_name'] ?? ''));
            $atype = trim((string) ($a['account_type'] ?? ''));
            $abal = number_format(ame_account_spendable_amount($a), 2);
            $amethod = ame_withdraw_method_code($a);
            $apicked = $aid === $default_account_id;
        ?>
        <button type="button" class="wdw-acc<?php echo $apicked ? ' is-picked' : ''; ?>" data-ame-c="1" role="option" aria-selected="<?php echo $apicked ? 'true' : 'false'; ?>" data-id="<?php echo $aid; ?>" data-method="<?php echo htmlspecialchars($amethod, ENT_QUOTES, 'UTF-8'); ?>" data-name="<?php echo htmlspecialchars($aname, ENT_QUOTES, 'UTF-8'); ?>" data-balance="<?php echo htmlspecialchars($abal, ENT_QUOTES, 'UTF-8'); ?>">
          <span class="wdw-acc-name"><?php echo htmlspecialchars($aname !== '' ? $aname : 'অ্যাকাউন্ট', ENT_QUOTES, 'UTF-8'); ?></span>
          <?php if ($atype !== ''): ?><span class="wdw-acc-type"><?php echo htmlspecialchars($atype, ENT_QUOTES, 'UTF-8'); ?></span><?php endif; ?>
          <span class="wdw-acc-bal">ব্যালেন্স ৳<?php echo htmlspecialchars($abal, ENT_QUOTES, 'UTF-8'); ?></span>
        </button>
        <?php endforeach; ?>
      </div>
      <p class="wdw-acc-now" id="wdwAccNow" role="status"><?php echo $wdw_default_name !== ''
          ? 'নির্বাচিত: ' . htmlspecialchars($wdw_default_name, ENT_QUOTES, 'UTF-8') . ' · ব্যালেন্স ৳' . htmlspecialchars($wdw_default_bal, ENT_QUOTES, 'UTF-8')
          : 'একটি অ্যাকাউন্ট বাছুন'; ?></p>
    </div>
    <label class="cdesk-field full">
      <span><?php echo ame_pair('নোট', 'Note'); ?></span>
      <textarea name="note" rows="2" placeholder="ঐচ্ছিক · optional"></textarea>
    </label>
    <div class="full">
      <button type="submit" class="cdesk-btn ame-calc-btn wdw-pay"><?php echo ame_pair('টাকা তুলুন', 'Pay out'); ?></button>
    </div>
  </form>
  <?php else: ?>
    <section class="cdesk-card wdw-no-cash">
      <h2><?php echo ame_pair('ক্যাশ/ব্যাংক বই খালি', 'No cash book yet'); ?></h2>
      <p><?php echo ame_pair('এই সাইটে সক্রিয় ক্যাশ, ব্যাংক বা মোবাইল অ্যাকাউন্ট নেই বলে উত্তোলনের ফর্ম খোলেনি। টেস্টিং সাইটে প্রায়ই অ্যাকাউন্টস টেবিল খালি থাকে — আগে একটি ক্যাশ খুলুন, তারপর এই পাতায় ফিরুন।', 'This site has no active cash, bank, or mobile account, so the payout form stayed closed. Staging databases are often empty here — add a cash account, then come back.'); ?></p>
      <p><a class="cdesk-btn ame-calc-btn" href="/modules/accounts/add.php"><?php echo ame_pair('ক্যাশ অ্যাকাউন্ট যোগ করুন', 'Add a cash account'); ?></a>
      <a class="cdesk-btn ghost" href="/modules/accounts/list.php"><?php echo ame_pair('অ্যাকাউন্ট তালিকা', 'Account list'); ?></a></p>
    </section>
  <?php endif; endif; ?>
</div>
<script>
(function () {
  var box = document.getElementById('wdSearch');
  var list = document.getElementById('wdList');
  var empty = document.getElementById('wdEmpty');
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
(function () {
  var slip = document.getElementById('wdwMsg');
  if (slip && slip.scrollIntoView) {
    slip.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
  }
})();
(function () {
  var amt = document.getElementById('wdwAmount');
  var box = document.getElementById('wdwDuePreview');
  if (!amt || !box) return;
  function paint() {
    var held = parseFloat(box.getAttribute('data-held') || '0') || 0;
    var due = parseFloat(box.getAttribute('data-due') || '0') || 0;
    var pay = parseFloat(amt.value || '0') || 0;
    var rec = due - held;
    var nextDue = rec + pay;
    if (nextDue < 0) nextDue = 0;
    box.textContent = 'তোলার পর বকেয়া (ডিউ) ৳' + nextDue.toFixed(2);
  }
  amt.addEventListener('input', paint);
  paint();
})();
(function () {
  var grid = document.getElementById('wdwAccGrid');
  var idBox = document.getElementById('wdwAccountId');
  var methodBox = document.getElementById('wdwMethod');
  var now = document.getElementById('wdwAccNow');
  var form = document.getElementById('wdwPayForm');
  if (!grid || !idBox) return;
  function pick(btn) {
    var buttons = grid.querySelectorAll('.wdw-acc');
    Array.prototype.forEach.call(buttons, function (node) {
      var on = node === btn;
      node.classList.toggle('is-picked', on);
      node.setAttribute('aria-selected', on ? 'true' : 'false');
    });
    idBox.value = btn.getAttribute('data-id') || '';
    if (methodBox) methodBox.value = btn.getAttribute('data-method') || 'CASH';
    if (now) {
      now.textContent = 'নির্বাচিত: ' + (btn.getAttribute('data-name') || '') + ' · ব্যালেন্স ৳' + (btn.getAttribute('data-balance') || '0.00');
    }
  }
  grid.addEventListener('click', function (event) {
    var btn = event.target.closest ? event.target.closest('.wdw-acc') : null;
    if (!btn || !grid.contains(btn)) return;
    pick(btn);
  });
  if (form) {
    form.addEventListener('submit', function (event) {
      if (!idBox.value) {
        event.preventDefault();
        if (now) now.textContent = 'যে অ্যাকাউন্ট থেকে টাকা যাবে সেটি বাছুন।';
      }
    });
  }
})();
</script>
<?php include __DIR__ . '/../../partials/footer.php'; ?>
