<?php
require_once '../../includes/config.php';
require_once '../../includes/supplier_settlement.php';
ame_spay_ensure($db);

$filters = [
    'from' => trim((string)($_GET['from'] ?? '')),
    'to' => trim((string)($_GET['to'] ?? '')),
    'supplier_id' => (int)($_GET['supplier_id'] ?? 0),
    'method' => trim((string)($_GET['method'] ?? '')),
    'status' => trim((string)($_GET['status'] ?? '')),
    'user_id' => (int)($_GET['user_id'] ?? 0),
    'amount_min' => trim((string)($_GET['amount_min'] ?? '')),
    'amount_max' => trim((string)($_GET['amount_max'] ?? '')),
    'invoice' => trim((string)($_GET['invoice'] ?? '')),
];
$history = ame_spay_history($db, $filters);
if (!function_exists('ame_supplier_live_sql')) {
    require_once '../../includes/supplier_functions.php';
}
ame_supplier_schema_boot($db);
$live = ame_supplier_live_sql($db);
$suppliers = $db->query("SELECT id, name FROM suppliers WHERE {$live} ORDER BY name ASC LIMIT 800");
$supplier_rows = $suppliers ? $suppliers->fetch_all(MYSQLI_ASSOC) : [];
$users = $db->query('SELECT DISTINCT u.id, u.username FROM supplier_settlements s INNER JOIN users u ON u.id = s.created_by ORDER BY u.username ASC');
$user_rows = $users ? $users->fetch_all(MYSQLI_ASSOC) : [];
$methods = ame_spay_methods();
$statuses = ame_spay_statuses();
$actLabel = htmlspecialchars(function_exists('ame_ui') ? ame_ui('কাজ', 'Actions') : 'কাজ', ENT_QUOTES, 'UTF-8');
$cancelLabel = htmlspecialchars(function_exists('ame_ui') ? ame_ui('বাতিল', 'Cancel') : 'বাতিল', ENT_QUOTES, 'UTF-8');

if (!function_exists('ame_spay_hist_invoices_html')) {
    function ame_spay_hist_invoices_html(string $raw): string
    {
        $raw = trim($raw);
        if ($raw === '' || $raw === '—') {
            return '—';
        }
        $parts = preg_split('/\s*,\s*/u', $raw, -1, PREG_SPLIT_NO_EMPTY);
        if (!is_array($parts) || $parts === []) {
            return htmlspecialchars($raw, ENT_QUOTES, 'UTF-8');
        }
        $parts = array_values(array_unique($parts));
        $count = count($parts);
        $chip = static function (string $inv): string {
            return '<span class="spay-inv-chip">' . htmlspecialchars($inv, ENT_QUOTES, 'UTF-8') . '</span>';
        };
        if ($count <= 2) {
            return implode('', array_map($chip, $parts));
        }
        $shown = array_slice($parts, 0, 2);
        $rest = array_slice($parts, 2);
        $more = $count - 2;
        $full = htmlspecialchars(implode(', ', $parts), ENT_QUOTES, 'UTF-8');
        $html = implode('', array_map($chip, $shown));
        $html .= '<details class="spay-inv-more">';
        $html .= '<summary class="spay-inv-badge" title="' . $full . '">' . te('spay_inv_more', ['n' => (string)$more]) . '</summary>';
        $html .= '<div class="spay-inv-rest">';
        foreach ($rest as $inv) {
            $html .= $chip($inv);
        }
        $html .= '</div></details>';

        return $html;
    }
}

if (!function_exists('ame_spay_hist_status_class')) {
    function ame_spay_hist_status_class(string $status): string
    {
        return match ($status) {
            'paid' => 'is-paid',
            'reversed', 'cancelled' => 'is-void',
            default => 'is-wait',
        };
    }
}

$ame_body_class = 'ame-spay-page';
include '../../partials/header.php';
?>
<link rel="stylesheet" href="/assets/css/supplier-settlement.css?v=<?php echo htmlspecialchars((string)AME_ASSET_VERSION, ENT_QUOTES, 'UTF-8'); ?>">
<link rel="stylesheet" href="/assets/css/supplier-pay-list.css?v=<?php echo htmlspecialchars((string)AME_ASSET_VERSION, ENT_QUOTES, 'UTF-8'); ?>">
<div class="spay spay-list">
    <?php /* confirm_actions.php প্রথম সারির প্রিন্ট বাটনে শেয়ার বক্স ঢোকায় — decoy দিয়ে বন্ধ */ ?>
    <div id="ameConfirmActs" hidden aria-hidden="true"></div>
    <h1><?php echo te('spay_hist'); ?></h1>
    <form class="spay-card" method="get">
        <div class="spay-grid">
            <div><label for="fFrom"><?php echo te('spay_from'); ?></label><input id="fFrom" type="date" name="from" value="<?php echo htmlspecialchars($filters['from'], ENT_QUOTES, 'UTF-8'); ?>"></div>
            <div><label for="fTo"><?php echo te('spay_to'); ?></label><input id="fTo" type="date" name="to" value="<?php echo htmlspecialchars($filters['to'], ENT_QUOTES, 'UTF-8'); ?>"></div>
            <div>
                <label for="fSup"><?php echo te('spay_company'); ?></label>
                <select id="fSup" name="supplier_id">
                    <option value="0">—</option>
                    <?php foreach ($supplier_rows as $s): ?>
                    <option value="<?php echo (int)$s['id']; ?>" <?php echo $filters['supplier_id'] === (int)$s['id'] ? 'selected' : ''; ?>><?php echo htmlspecialchars($s['name'], ENT_QUOTES, 'UTF-8'); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label for="fMethod"><?php echo te('spay_method'); ?></label>
                <select id="fMethod" name="method">
                    <option value="">—</option>
                    <?php foreach ($methods as $k => $label): ?>
                    <option value="<?php echo htmlspecialchars($k, ENT_QUOTES, 'UTF-8'); ?>" <?php echo $filters['method'] === $k ? 'selected' : ''; ?>><?php echo htmlspecialchars($label, ENT_QUOTES, 'UTF-8'); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label for="fStatus"><?php echo te('spay_status'); ?></label>
                <select id="fStatus" name="status">
                    <option value="">—</option>
                    <?php foreach ($statuses as $k => $label): ?>
                    <option value="<?php echo htmlspecialchars($k, ENT_QUOTES, 'UTF-8'); ?>" <?php echo $filters['status'] === $k ? 'selected' : ''; ?>><?php echo htmlspecialchars($label, ENT_QUOTES, 'UTF-8'); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label for="fUser"><?php echo te('spay_user'); ?></label>
                <select id="fUser" name="user_id">
                    <option value="0">—</option>
                    <?php foreach ($user_rows as $u): ?>
                    <option value="<?php echo (int)$u['id']; ?>" <?php echo $filters['user_id'] === (int)$u['id'] ? 'selected' : ''; ?>><?php echo htmlspecialchars($u['username'], ENT_QUOTES, 'UTF-8'); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div><label for="fMin"><?php echo te('spay_amount_min'); ?></label><input id="fMin" type="number" step="0.01" name="amount_min" value="<?php echo htmlspecialchars($filters['amount_min'], ENT_QUOTES, 'UTF-8'); ?>"></div>
            <div><label for="fMax"><?php echo te('spay_amount_max'); ?></label><input id="fMax" type="number" step="0.01" name="amount_max" value="<?php echo htmlspecialchars($filters['amount_max'], ENT_QUOTES, 'UTF-8'); ?>"></div>
            <div><label for="fInv"><?php echo te('spay_invoice'); ?></label><input id="fInv" type="text" name="invoice" value="<?php echo htmlspecialchars($filters['invoice'], ENT_QUOTES, 'UTF-8'); ?>"></div>
        </div>
        <button class="spay-btn primary" type="submit" style="margin-top:10px;"><?php echo te('spay_filter'); ?></button>
    </form>

    <div class="spay-card spay-table-wrap">
        <table class="spay-desk-table spay-hist-table">
            <thead>
                <tr>
                    <th><?php echo te('spay_id'); ?></th>
                    <th><?php echo te('spay_date'); ?></th>
                    <th><?php echo te('spay_company'); ?></th>
                    <th><?php echo te('spay_amount'); ?></th>
                    <th><?php echo te('spay_method'); ?></th>
                    <th><?php echo te('spay_ref'); ?></th>
                    <th><?php echo te('spay_invoice'); ?></th>
                    <th><?php echo te('spay_by'); ?></th>
                    <th><?php echo te('spay_status'); ?></th>
                    <th><?php echo $actLabel; ?></th>
                </tr>
            </thead>
            <tbody>
            <?php if (!$history['rows'] && !$history['legacy']): ?>
                <tr class="spay-empty"><td colspan="10"><?php echo te('spay_empty'); ?></td></tr>
            <?php endif; ?>
            <?php foreach ($history['rows'] as $p): ?>
                <?php
                $payId = (int)$p['id'];
                $payStatus = (string)($p['status'] ?? '');
                ?>
                <tr>
                    <td class="spay-nowrap spay-num"><?php echo htmlspecialchars((string)$p['payment_no'], ENT_QUOTES, 'UTF-8'); ?></td>
                    <td class="spay-nowrap spay-num">
                        <?php echo htmlspecialchars((string)$p['payment_date'], ENT_QUOTES, 'UTF-8'); ?>
                        <span class="spay-muted"><?php echo htmlspecialchars(date('H:i', strtotime((string)$p['created_at'])), ENT_QUOTES, 'UTF-8'); ?></span>
                    </td>
                    <td><?php echo htmlspecialchars((string)$p['supplier_name'], ENT_QUOTES, 'UTF-8'); ?></td>
                    <td class="spay-amt spay-nowrap spay-num"><?php echo number_format((float)$p['amount_bdt'], 2); ?></td>
                    <td class="spay-nowrap"><?php echo htmlspecialchars($methods[$p['method']] ?? $p['method'], ENT_QUOTES, 'UTF-8'); ?></td>
                    <td class="spay-nowrap"><?php echo htmlspecialchars((string)($p['reference_no'] ?: '—'), ENT_QUOTES, 'UTF-8'); ?></td>
                    <td class="spay-inv"><?php echo ame_spay_hist_invoices_html((string)($p['invoices'] ?: '')); ?></td>
                    <td class="spay-nowrap"><?php echo htmlspecialchars((string)($p['created_name'] ?: '—'), ENT_QUOTES, 'UTF-8'); ?></td>
                    <td class="spay-nowrap"><span class="spay-st <?php echo htmlspecialchars(ame_spay_hist_status_class($payStatus), ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($statuses[$payStatus] ?? $payStatus, ENT_QUOTES, 'UTF-8'); ?></span></td>
                    <td class="spay-hist-acts">
                        <a class="spay-act spay-act-view" href="receipt.php?id=<?php echo $payId; ?>"><?php echo te('spay_view'); ?></a>
                        <a class="spay-act spay-act-print" href="receipt.php?id=<?php echo $payId; ?>&amp;print=1"><?php echo te('spay_print'); ?></a>
                        <a class="spay-act spay-act-share" href="receipt.php?id=<?php echo $payId; ?>&amp;share=1"><?php echo te('spay_share'); ?></a>
                        <?php if ($payStatus === 'paid' || in_array($payStatus, ['draft', 'pending'], true)): ?>
                            <a class="spay-act spay-act-void" href="receipt.php?id=<?php echo $payId; ?>#spReverse"><?php echo $cancelLabel; ?></a>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php foreach ($history['legacy'] as $p): ?>
                <tr>
                    <td class="spay-nowrap spay-num">#<?php echo (int)$p['id']; ?></td>
                    <td class="spay-nowrap spay-num"><?php echo htmlspecialchars(date('Y-m-d H:i', strtotime((string)$p['created_at'])), ENT_QUOTES, 'UTF-8'); ?></td>
                    <td><?php echo htmlspecialchars((string)$p['supplier_name'], ENT_QUOTES, 'UTF-8'); ?></td>
                    <td class="spay-amt spay-nowrap spay-num"><?php echo number_format((float)$p['amount'], 2); ?></td>
                    <td class="spay-nowrap"><?php echo htmlspecialchars((string)($p['account_name'] ?: '—'), ENT_QUOTES, 'UTF-8'); ?></td>
                    <td class="spay-nowrap">—</td>
                    <td class="spay-inv">—</td>
                    <td class="spay-nowrap">—</td>
                    <td class="spay-nowrap"><span class="spay-st is-paid"><?php echo te('spay_st_paid'); ?></span></td>
                    <td class="spay-hist-acts"><a class="spay-act spay-act-view" href="ledger.php?id=<?php echo (int)$p['supplier_id']; ?>"><?php echo te('nav_sup_ledger'); ?></a></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <p class="spay-no-print"><a class="spay-btn" href="pay.php"><?php echo te('spay_title'); ?></a></p>
</div>
<script>
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('.spay-list details.spay-inv-more').forEach(function (el) {
        el.addEventListener('mouseenter', function () { el.open = true; });
        el.addEventListener('mouseleave', function () { el.open = false; });
    });
});
</script>
<?php include '../../partials/footer.php'; ?>
