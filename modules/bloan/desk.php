<?php
declare(strict_types=1);
require_once '../../includes/config.php';
require_once '../../includes/account_functions.php';
require_once '../../includes/biz_loan_desk.php';
require_once '../../includes/biz_loan_ui.php';
require_once '../../includes/biz_loan_post.php';

ame_biz_loan_ensure($db);
$userId = (int)($_SESSION['user_id'] ?? 0);

if ((int)($_GET['loan'] ?? 0) > 0) {
    header('Location: room.php?loan=' . (int)$_GET['loan']);
    exit;
}

[$flash, $flashOk, $redirect] = ame_biz_loan_handle_post($db, $userId);
if ($redirect !== null && $redirect !== '') {
    if ($flash !== '') {
        $_SESSION['ame_biz_loan_flash'] = ['msg' => $flash, 'ok' => $flashOk];
    }
    header('Location: ' . $redirect);
    exit;
}
if ($flash === '' && !empty($_SESSION['ame_biz_loan_flash'])) {
    $flash = (string)($_SESSION['ame_biz_loan_flash']['msg'] ?? '');
    $flashOk = !empty($_SESSION['ame_biz_loan_flash']['ok']);
    unset($_SESSION['ame_biz_loan_flash']);
}

$q = trim((string)($_GET['q'] ?? ''));
$type = (string)($_GET['type'] ?? '');
$rows = ame_biz_loan_list($db, $q, $type);
$dupGroups = ame_biz_loan_duplicate_groups($db);
$accounts = ame_active_accounts($db);
$h = static fn ($v): string => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
$today = date('Y-m-d');

$ame_body_class = 'ame-bloan-page ame-bloan-hub';
include '../../partials/header.php';
$blVer = htmlspecialchars(defined('AME_ASSET_VERSION') ? AME_ASSET_VERSION : '1', ENT_QUOTES, 'UTF-8');
?>
<link rel="stylesheet" href="/assets/css/bloan-shell.css?v=<?php echo $blVer; ?>">
<link rel="stylesheet" href="/assets/css/bloan-hub.css?v=<?php echo $blVer; ?>">
<?php
$kpiOpen = 0;
$kpiPaid = 0;
$kpiOut = 0.0;
foreach ($rows as $r) {
    if ((string)($r['status'] ?? '') === 'paid') {
        $kpiPaid++;
    } else {
        $kpiOpen++;
        $kpiOut += ame_biz_loan_remaining($r);
    }
}
?>
<main class="bl bl-hub-page">
    <header class="bl-top">
        <p class="bl-kicker">Finance · Business loans</p>
        <h1>ব্যবসার ঋণ</h1>
        <p class="bl-lead">প্রতিটি কার্ড একটি ঋণদাতা ও শাখা। ট্যাপ করলে কিস্তি ও লেনদেনের রুম খুলবে।</p>
    </header>
    <?php if ($flash !== ''): ?><p class="<?php echo $flashOk ? 'bl-ok' : 'bl-err'; ?>" role="status"><?php echo $h($flash); ?></p><?php endif; ?>

    <section class="bl-kpi" aria-label="সারাংশ">
        <article class="bl-kpi-card">
            <span>চলমান</span>
            <strong><?php echo (int)$kpiOpen; ?></strong>
        </article>
        <article class="bl-kpi-card">
            <span>বাকি আসল</span>
            <strong><?php echo $h(ame_biz_loan_taka($kpiOut)); ?></strong>
        </article>
        <article class="bl-kpi-card">
            <span>সম্পন্ন</span>
            <strong><?php echo (int)$kpiPaid; ?></strong>
        </article>
    </section>

    <?php ame_biz_loan_render_dup_banner($dupGroups, $rows, $h, $db); ?>

    <form class="bl-bar bl-bar-slim bl-search-card" method="get" role="search">
        <label class="bl-search-q">নাম বা শাখা
            <input type="search" name="q" value="<?php echo $h($q); ?>" placeholder="যেমন মিরপুর, ব্যাংক নাম" autocomplete="off">
        </label>
        <label class="bl-search-type">ধরন
            <select name="type">
                <option value="">সব</option>
                <?php foreach (['bank' => 'ব্যাংক', 'ngo' => 'এনজিও', 'person' => 'ব্যক্তি', 'other' => 'অন্যান্য'] as $k => $lab): ?>
                <option value="<?php echo $k; ?>"<?php echo $type === $k ? ' selected' : ''; ?>><?php echo $lab; ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <div class="bl-search-acts">
            <button class="bl-btn" type="submit">খুঁজুন</button>
            <button class="bl-btn go" type="button" id="blAdd">+ নতুন ঋণ</button>
        </div>
    </form>

    <?php ame_biz_loan_render_tiles($rows, $dupGroups, 'ame_biz_loan_remaining', 'ame_biz_loan_taka', $h, $db); ?>
</main>

<div class="bl-modal" id="blCreate">
    <form class="bl-sheet bl-form" method="post" action="desk.php">
        <?php echo csrf_field(); ?>
        <input type="hidden" name="act" value="create">
        <h2>নতুন ঋণ / শাখা</h2>
        <label>ঋণের উৎস<select name="source_type"><option value="bank">ব্যাংক</option><option value="ngo">এনজিও</option><option value="person">ব্যক্তি</option><option value="other">অন্যান্য</option></select></label>
        <label>ঋণদাতার নাম<input name="lender_name" required></label>
        <label>শাখার নাম<input name="branch_name" required placeholder="যেমন মিরপুর শাখা"></label>
        <label>ঠিকানা<input name="address"></label>
        <div class="bl-row">
            <label>মোবাইল<input name="mobile"></label>
            <label>ঋণের তারিখ<input type="date" name="loan_date" lang="en-GB" value="<?php echo $h($today); ?>" required><span class="bl-date-bd"></span></label>
        </div>
        <div class="bl-row">
            <label>মোট আসল<input type="number" name="principal" min="0.01" step="0.01" required></label>
            <label>যে অ্যাকাউন্টে জমা<select name="account_id" required><option value="">বাছুন</option><?php foreach ($accounts as $a): ?><option value="<?php echo (int)$a['id']; ?>"><?php echo $h(ame_account_option_label($a)); ?></option><?php endforeach; ?></select></label>
        </div>
        <div class="bl-row">
            <label>কিস্তির টাকা<input type="number" name="installment_amount" min="0" step="0.01" value="0"></label>
            <label>কিস্তির তারিখ<input type="date" name="due_date" lang="en-GB"><span class="bl-date-bd"></span></label>
        </div>
        <div class="bl-actions">
            <button class="bl-btn go" type="submit">সেভ ও ঢুকুন</button>
            <button class="bl-btn" type="button" data-close>বন্ধ</button>
        </div>
    </form>
</div>

<div class="bl-modal" id="blTopup">
    <form class="bl-sheet bl-form" method="post" action="desk.php">
        <?php echo csrf_field(); ?>
        <input type="hidden" name="act" value="topup">
        <input type="hidden" name="loan_id" id="blTopupLoanId" value="">
        <h2>টপ-আপ ঋণ</h2>
        <p class="bl-lead" id="blTopupWho">চলমান ঋণে নতুন টাকা নিন।</p>
        <label>তারিখ<input type="date" name="txn_date" lang="en-GB" value="<?php echo $h($today); ?>" required><span class="bl-date-bd"></span></label>
        <label>টাকার পরিমাণ<input type="number" name="amount" min="0.01" step="0.01" required></label>
        <label>জমা অ্যাকাউন্ট<select name="account_id" required><option value="">বাছুন</option><?php foreach ($accounts as $a): ?><option value="<?php echo (int)$a['id']; ?>"><?php echo $h(ame_account_option_label($a)); ?></option><?php endforeach; ?></select></label>
        <label>নোট / বিবরণ<input name="note" value="অতিরিক্ত ঋণ গ্রহণ / টপ-আপ"></label>
        <div class="bl-actions">
            <button class="bl-btn go" type="submit">টাকা নিন</button>
            <button class="bl-btn" type="button" data-close>বন্ধ</button>
        </div>
    </form>
</div>

<script src="/assets/js/bloan-hub.js?v=<?php echo htmlspecialchars(defined('AME_ASSET_VERSION') ? AME_ASSET_VERSION : '1', ENT_QUOTES, 'UTF-8'); ?>" defer></script>
<script>
(function () {
    function bd(iso) {
        var m = /^(\d{4})-(\d{2})-(\d{2})/.exec(String(iso || ''));
        if (!m) return '';
        return m[3] + '/' + m[2] + '/' + m[1];
    }
    function paintDate(input) {
        var hint = input.parentElement && input.parentElement.querySelector('.bl-date-bd');
        if (hint) hint.textContent = input.value ? ('দিন/মাস/বছর: ' + bd(input.value)) : '';
    }
    function open(id) {
        var el = document.getElementById(id);
        if (!el) return;
        if (el.parentElement !== document.body) document.body.appendChild(el);
        el.classList.add('open');
        document.documentElement.classList.add('bl-modal-open');
        el.querySelectorAll('input[type="date"]').forEach(paintDate);
    }
    function shut(el) {
        if (!el) return;
        el.classList.remove('open');
        if (!document.querySelector('.bl-modal.open')) document.documentElement.classList.remove('bl-modal-open');
    }
    var add = document.getElementById('blAdd');
    if (add) add.addEventListener('click', function () { open('blCreate'); });
    document.querySelectorAll('[data-bl-topup]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var idEl = document.getElementById('blTopupLoanId');
            var who = document.getElementById('blTopupWho');
            if (idEl) idEl.value = btn.getAttribute('data-loan-id') || '';
            if (who) who.textContent = (btn.getAttribute('data-loan-name') || 'চলমান ঋণ') + ' — নতুন টাকা নিন।';
            open('blTopup');
        });
    });
    document.querySelectorAll('[data-close]').forEach(function (b) {
        b.addEventListener('click', function () { shut(b.closest('.bl-modal')); });
    });
    document.querySelectorAll('.bl-modal').forEach(function (modal) {
        modal.addEventListener('click', function (ev) { if (ev.target === modal) shut(modal); });
    });
    document.querySelectorAll('.bl-modal input[type="date"]').forEach(function (input) {
        input.addEventListener('change', function () { paintDate(input); });
        paintDate(input);
    });
})();
</script>
<?php include '../../partials/footer.php'; ?>