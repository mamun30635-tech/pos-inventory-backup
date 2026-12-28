<?php
declare(strict_types=1);
require_once '../../includes/config.php';
require_once '../../includes/account_functions.php';
require_once '../../includes/biz_loan_desk.php';
require_once '../../includes/biz_loan_ui.php';
require_once '../../includes/biz_loan_post.php';

ame_biz_loan_ensure($db);
$userId = (int)($_SESSION['user_id'] ?? 0);
$loanId = (int)($_GET['loan'] ?? 0);
$print = isset($_GET['print']);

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

$openLoan = $loanId > 0 ? ame_biz_loan_row($db, $loanId) : null;
if (!$openLoan) {
    header('Location: desk.php');
    exit;
}

$txns = ame_biz_loan_statement($db, $loanId);
$book = ame_biz_loan_book($txns, (float)($openLoan['savings_opening'] ?? 0));
$bookNewest = array_reverse($book['lines']);
$accounts = ame_active_accounts($db);
$leftNow = ame_biz_loan_remaining($openLoan);
$branchLbl = ame_biz_loan_branch_label($openLoan);
$pal = ame_biz_loan_icon_palette((string)$openLoan['source_type'], (string)$openLoan['lender_name'] . '|' . $branchLbl);
$init = ame_biz_loan_icon_initials((string)$openLoan['lender_name']);
$typeCls = ame_biz_loan_type_class((string)$openLoan['source_type']);

$h = static fn ($v): string => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
$bdDate = static function ($v): string {
    $raw = trim((string)$v);
    if (preg_match('/^(\d{4})-(\d{2})-(\d{2})/', $raw, $m)) {
        return $m[3] . '/' . $m[2] . '/' . $m[1];
    }

    return $raw !== '' ? $raw : '—';
};
$today = date('Y-m-d');
$self = 'room.php?loan=' . $loanId;

if ($print) {
    header('Content-Type: text/html; charset=UTF-8');
    echo '<!DOCTYPE html><html lang="bn"><head><meta charset="utf-8"><title>স্টেটমেন্ট</title>';
    echo '<style>body{font-family:system-ui,sans-serif;margin:24px;color:#111}table{width:100%;border-collapse:collapse}td,th{border-bottom:1px solid #ddd;padding:8px;text-align:left}.plus{color:#047857}.minus{color:#9f1239}</style></head><body>';
    echo '<h1>' . $h($openLoan['lender_name']) . ' — ' . $h($branchLbl) . '</h1>';
    echo '<table><tr><th>তারিখ</th><th>বিবরণ</th><th>+</th><th>−</th><th>বাকি</th></tr>';
    foreach ($bookNewest as $line) {
        $t = $line['txn'];
        $desc = ame_biz_loan_txn_label($t);
        if ((string)($t['kind'] ?? '') === 'topup') {
            $desc = 'টপ-আপ ঋণ · জমা: ' . ame_biz_loan_account_label($t);
            $note = trim((string)($t['note'] ?? ''));
            if ($note !== '') {
                $desc .= ' · ' . $note;
            }
            if ((int)($t['voided'] ?? 0) === 1) {
                $desc .= ' · বাতিল';
            }
        }
        echo '<tr><td>' . $h($bdDate((string)$t['txn_date'])) . '</td><td>' . $h($desc) . '</td>';
        echo '<td class="plus">' . ame_biz_loan_taka((float)$line['plus']) . '</td><td class="minus">' . ame_biz_loan_taka((float)$line['minus']) . '</td>';
        echo '<td>' . ame_biz_loan_taka((float)$line['principal_left']) . '</td></tr>';
    }
    echo '</table></body></html>';
    exit;
}

$ame_body_class = 'ame-bloan-page ame-bloan-room';
include '../../partials/header.php';
$blVer = htmlspecialchars(defined('AME_ASSET_VERSION') ? AME_ASSET_VERSION : '1', ENT_QUOTES, 'UTF-8');
?>
<link rel="stylesheet" href="/assets/css/bloan-shell.css?v=<?php echo $blVer; ?>">
<link rel="stylesheet" href="/assets/css/bloan-hub.css?v=<?php echo $blVer; ?>">
<main class="bl bl-room" style="--bl-card:<?php echo $h($pal['card']); ?>;--bl-border:<?php echo $h($pal['border']); ?>;--bl-mark:<?php echo $h($pal['mark']); ?>">
    <a class="bl-back" href="desk.php">← সব শাখা</a>

    <header class="bl-room-head">
        <span class="bl-room-mark <?php echo $h($typeCls); ?>"><?php echo $h($init); ?></span>
        <div>
            <h1><?php echo $h($openLoan['lender_name']); ?></h1>
            <p class="bl-room-branch"><?php echo $h($branchLbl); ?> · <?php echo $h(ame_biz_loan_source_label((string)$openLoan['source_type'])); ?></p>
            <p class="bl-room-due">মোট আসল <b><?php echo ame_biz_loan_taka((float)$openLoan['principal']); ?></b> · পরিশোধিত <b><?php echo ame_biz_loan_taka((float)$openLoan['principal_paid']); ?></b> · বাকি আসল <b><?php echo ame_biz_loan_taka($leftNow); ?></b> · জমা সঞ্চয় <b class="bl-sav"><?php echo ame_biz_loan_taka((float)$book['savings']); ?></b></p>
            <?php if ((string)$openLoan['status'] !== 'paid'): ?>
            <p class="bl-room-acts"><button type="button" class="bl-btn bl-topup-btn" id="blTopupOpen">+ নতুন টাকা নিন</button></p>
            <?php endif; ?>
        </div>
    </header>

    <?php if ($flash !== ''): ?><p class="<?php echo $flashOk ? 'bl-ok' : 'bl-err'; ?>"><?php echo $h($flash); ?></p><?php endif; ?>

    <section class="bl-room-card" id="blPayBox">
        <h2>পেমেন্ট</h2>
        <form class="bl-form" method="post" action="<?php echo $h($self); ?>#blBook">
            <?php echo csrf_field(); ?>
            <input type="hidden" name="act" value="pay">
            <input type="hidden" name="loan_id" value="<?php echo $loanId; ?>">
            <div class="bl-row bl-row3">
                <label>তারিখ<input type="date" name="txn_date" lang="en-GB" value="<?php echo $h($today); ?>" required></label>
                <label>ধরন<select name="kind" id="blBoxKind">
                    <?php if ((string)$openLoan['status'] !== 'paid'): ?>
                    <option value="installment">কিস্তি (আসল + লাভ + সঞ্চয়)</option>
                    <option value="principal">শুধু আসল</option>
                    <option value="interest">শুধু লাভ/সুদ</option>
                    <?php endif; ?>
                    <option value="savings">সঞ্চয় জমা</option>
                    <option value="savings_out">সঞ্চয় ফেরত</option>
                </select></label>
                <label>মোট টাকা<input type="number" name="amount" id="blBoxAmount" min="0.01" step="0.01" required value="<?php echo (float)$openLoan['installment_amount'] > 0 ? $h((string)(float)$openLoan['installment_amount']) : ''; ?>"></label>
            </div>
            <div class="bl-row bl-row3" id="blBoxSplit">
                <label>আসল<input type="number" name="principal_part" min="0" step="0.01"></label>
                <label>লাভ<input type="number" name="interest_part" min="0" step="0.01"></label>
                <label>সঞ্চয়<input type="number" name="savings_part" min="0" step="0.01" value="<?php echo (float)($openLoan['savings_amount'] ?? 0) > 0 ? $h((string)(float)$openLoan['savings_amount']) : ''; ?>"></label>
            </div>
            <div class="bl-row">
                <label>অ্যাকাউন্ট<select name="account_id" required><option value="">বাছুন</option><?php foreach ($accounts as $a): ?><option value="<?php echo (int)$a['id']; ?>"><?php echo $h(ame_account_option_label($a)); ?></option><?php endforeach; ?></select></label>
                <label>নোট<input name="note"></label>
            </div>
            <button class="bl-btn go" type="submit">পেমেন্ট দিন</button>
        </form>
    </section>

    <?php
    $stmtCount = count($bookNewest);
    $stmtPrint = $self . '&print=1';
    ?>
    <section class="bl-room-card bl-stmt-card" id="blBook" data-stmt-count="<?php echo $stmtCount; ?>">
        <header class="bl-stmt-bar">
            <button type="button" class="bl-stmt-title" id="blStmtTitle" aria-expanded="false" aria-controls="blStmtBody">
                <span class="bl-stmt-title-main">স্টেটমেন্ট</span>
                <span class="bl-stmt-title-sub" id="blStmtSubtitle">লেনদেনের তালিকা — দেখতে <b>দেখুন</b> বা শিরোনামে ট্যাপ করুন</span>
            </button>
            <div class="bl-stmt-actions" role="toolbar" aria-label="স্টেটমেন্ট কাজ">
                <button type="button" class="bl-stmt-act" id="blStmtShare" title="লিংক শেয়ার">শেয়ার</button>
                <a class="bl-stmt-act" href="<?php echo $h($stmtPrint); ?>" target="_blank" rel="noopener" id="blStmtDl" title="প্রিন্ট / সংরক্ষণ">ডাউনলোড</a>
                <button type="button" class="bl-stmt-act bl-stmt-act-go" id="blStmtView" title="লেনদেনের তালিকা">দেখুন</button>
            </div>
        </header>
        <div class="bl-stmt-body bl-stmt-body-collapsed" id="blStmtBody" hidden>
        <div class="bl-stmt-scroll">
        <table class="bl-table bl-stmt-table">
            <thead><tr><th class="bl-col-date">তারিখ</th><th>বিবরণ</th><th class="bl-col-money">+</th><th class="bl-col-money">−</th><th class="bl-col-money">বাকি</th><th></th></tr></thead>
            <tbody>
            <?php if (!$bookNewest): ?>
                <tr><td colspan="6">এখনো এন্ট্রি নেই।</td></tr>
            <?php endif; ?>
            <?php foreach ($bookNewest as $line):
                $t = $line['txn'];
                $isTopup = (string)($t['kind'] ?? '') === 'topup';
                $desc = ame_biz_loan_txn_label($t);
                if ($isTopup) {
                    $desc = 'টপ-আপ ঋণ · জমা: ' . ame_biz_loan_account_label($t);
                    $note = trim((string)($t['note'] ?? ''));
                    if ($note !== '') {
                        $desc .= ' · ' . $note;
                    }
                    if ((int)($t['voided'] ?? 0) === 1) {
                        $desc .= ' · বাতিল';
                    }
                }
            ?>
            <tr>
                <td class="bl-col-date"><?php echo $h($bdDate((string)$t['txn_date'])); ?></td>
                <td class="bl-stmt-desc"><?php echo $h($desc); ?></td>
                <td class="bl-plus bl-col-money"><?php echo ($isTopup && (float)$line['plus'] > 0 ? '+' : '') . ame_biz_loan_taka((float)$line['plus']); ?></td>
                <td class="bl-minus bl-col-money"><?php echo ame_biz_loan_taka((float)$line['minus']); ?></td>
                <td class="bl-col-money"><?php echo ame_biz_loan_taka((float)$line['principal_left']); ?></td>
                <td class="bl-stmt-act">
                    <?php if ((int)$t['voided'] !== 1 && $isTopup): ?>
                    <button type="button" class="bl-btn bl-btn-sm" data-bl-topup-edit="1"
                        data-txn-id="<?php echo (int)$t['id']; ?>"
                        data-date="<?php echo $h(substr((string)$t['txn_date'], 0, 10)); ?>"
                        data-amount="<?php echo $h((string)(float)$t['total']); ?>"
                        data-account="<?php echo (int)$t['account_id']; ?>"
                        data-note="<?php echo $h((string)($t['note'] ?? '')); ?>">এডিট</button>
                    <?php endif; ?>
                    <?php if ((int)$t['voided'] !== 1): ?>
                    <form method="post" action="<?php echo $h($self); ?>#blBook"><?php echo csrf_field(); ?><input type="hidden" name="act" value="void"><input type="hidden" name="loan_id" value="<?php echo $loanId; ?>"><input type="hidden" name="txn_id" value="<?php echo (int)$t['id']; ?>"><button type="submit" class="bl-btn bl-btn-sm">বাতিল</button></form>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        </div>
        </div>
    </section>
</main>
<?php
$editAccountIds = [];
foreach ($accounts as $a) {
    $editAccountIds[(int)$a['id']] = true;
}
$editExtraAccounts = [];
foreach ($txns as $t) {
    $aid = (int)($t['account_id'] ?? 0);
    if ((string)($t['kind'] ?? '') !== 'topup' || $aid < 1 || isset($editAccountIds[$aid])) {
        continue;
    }
    $editAccountIds[$aid] = true;
    $editExtraAccounts[] = $t;
}
?>
<div class="bl-modal" id="blTopupEdit">
    <form class="bl-sheet bl-form" method="post" action="<?php echo $h($self); ?>#blBook">
        <?php echo csrf_field(); ?>
        <input type="hidden" name="act" value="topup_edit">
        <input type="hidden" name="loan_id" value="<?php echo $loanId; ?>">
        <input type="hidden" name="txn_id" id="blTopupEditId" value="">
        <h2>টপ-আপ এডিট</h2>
        <p class="bl-lead">তারিখ, টাকা, জমা অ্যাকাউন্ট ও নোট বদলে সেভ করুন।</p>
        <label>তারিখ<input type="date" name="txn_date" id="blTopupEditDate" lang="en-GB" required></label>
        <label>টাকার পরিমাণ<input type="number" name="amount" id="blTopupEditAmount" min="0.01" step="0.01" required></label>
        <label>জমা অ্যাকাউন্ট<select name="account_id" id="blTopupEditAccount" required><option value="">বাছুন</option><?php foreach ($accounts as $a): ?><option value="<?php echo (int)$a['id']; ?>"><?php echo $h(ame_account_option_label($a)); ?></option><?php endforeach; ?><?php foreach ($editExtraAccounts as $extra): ?><option value="<?php echo (int)$extra['account_id']; ?>"><?php echo $h(ame_biz_loan_account_label($extra)); ?></option><?php endforeach; ?></select></label>
        <label>নোট / বিবরণ<input name="note" id="blTopupEditNote"></label>
        <div class="bl-actions">
            <button class="bl-btn go" type="submit">সেভ</button>
            <button class="bl-btn" type="button" data-close>বন্ধ</button>
        </div>
    </form>
</div>
<div class="bl-modal" id="blTopup">
    <form class="bl-sheet bl-form" method="post" action="<?php echo $h($self); ?>">
        <?php echo csrf_field(); ?>
        <input type="hidden" name="act" value="topup">
        <input type="hidden" name="loan_id" value="<?php echo $loanId; ?>">
        <h2>টপ-আপ ঋণ</h2>
        <p class="bl-lead"><?php echo $h($openLoan['lender_name'] . ' · ' . $branchLbl); ?> — নতুন টাকা নিন।</p>
        <label>তারিখ<input type="date" name="txn_date" lang="en-GB" value="<?php echo $h($today); ?>" required></label>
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
    var kind = document.getElementById('blBoxKind');
    var split = document.getElementById('blBoxSplit');
    if (kind && split) {
        function paint() { split.style.display = kind.value === 'installment' ? 'grid' : 'none'; }
        kind.addEventListener('change', paint);
        paint();
    }
    function openTopup() {
        var el = document.getElementById('blTopup');
        if (!el) return;
        if (el.parentElement !== document.body) document.body.appendChild(el);
        el.classList.add('open');
        document.documentElement.classList.add('bl-modal-open');
    }
    function shut(el) {
        if (!el) return;
        el.classList.remove('open');
        if (!document.querySelector('.bl-modal.open')) document.documentElement.classList.remove('bl-modal-open');
    }
    var topBtn = document.getElementById('blTopupOpen');
    if (topBtn) topBtn.addEventListener('click', openTopup);
    document.querySelectorAll('[data-bl-topup-edit]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var modal = document.getElementById('blTopupEdit');
            if (!modal) return;
            var idEl = document.getElementById('blTopupEditId');
            var dateEl = document.getElementById('blTopupEditDate');
            var amtEl = document.getElementById('blTopupEditAmount');
            var accEl = document.getElementById('blTopupEditAccount');
            var noteEl = document.getElementById('blTopupEditNote');
            if (idEl) idEl.value = btn.getAttribute('data-txn-id') || '';
            if (dateEl) dateEl.value = btn.getAttribute('data-date') || '';
            if (amtEl) amtEl.value = btn.getAttribute('data-amount') || '';
            if (accEl) accEl.value = btn.getAttribute('data-account') || '';
            if (noteEl) noteEl.value = btn.getAttribute('data-note') || '';
            if (modal.parentElement !== document.body) document.body.appendChild(modal);
            modal.classList.add('open');
            document.documentElement.classList.add('bl-modal-open');
        });
    });
    document.querySelectorAll('#blTopup [data-close], #blTopupEdit [data-close]').forEach(function (b) {
        b.addEventListener('click', function () { shut(b.closest('.bl-modal')); });
    });
    var topModal = document.getElementById('blTopup');
    if (topModal) topModal.addEventListener('click', function (ev) { if (ev.target === topModal) shut(topModal); });
    var editModal = document.getElementById('blTopupEdit');
    if (editModal) editModal.addEventListener('click', function (ev) { if (ev.target === editModal) shut(editModal); });
})();
</script>
<?php include '../../partials/footer.php'; ?>