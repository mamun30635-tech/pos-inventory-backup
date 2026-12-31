<?php
/**
 * জমা উত্তোলন রসিদ — কাস্টমার পেমেন্ট রিসিভ মেমোর (receipt.php) একই লেআউট ও রঙ।
 */
if (!empty($_SERVER['DOCUMENT_ROOT']) && is_file($_SERVER['DOCUMENT_ROOT'] . '/ame_if_boot.php')) {
    require_once $_SERVER['DOCUMENT_ROOT'] . '/ame_if_boot.php';
}
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/customer_schema.php';
require_once __DIR__ . '/../../includes/memo_functions.php';
require_once __DIR__ . '/../../includes/memo_paper.php';
require_once __DIR__ . '/../../includes/memo_standalone_nav.php';
require_once __DIR__ . '/../../includes/invoice_functions.php';
ensure_customer_tables($db);

$wid = (int) ($_GET['id'] ?? 0);
$st = $db->prepare(
    'SELECT w.*, c.name, c.customer_code, c.phone, c.receivable_balance, a.account_name
     FROM customer_withdrawals w
     LEFT JOIN customers c ON c.id = w.customer_id
     LEFT JOIN accounts a ON a.id = w.account_id
     WHERE w.id = ? LIMIT 1'
);
$row = null;
if ($st) {
    $st->bind_param('i', $wid);
    $st->execute();
    $row = $st->get_result()->fetch_assoc();
    $st->close();
}

$inv = get_invoice_settings($db);
$paper_width = $inv['paper_width'] ?? '80mm';
$body_paper_class = ($paper_width === 'A4') ? ' ame-cpay-memo--a4' : '';
$footer_note = trim((string) preg_replace('/\s+/u', ' ', (string) ($inv['footer_note'] ?? '')));
if ($footer_note === '') {
    $footer_note = ame_l('ধন্যবাদ, আবার আসবেন!', 'Thank you, visit again!');
}

$shop_name = function_exists('shop_name') ? shop_name() : 'Shop Management';
$shop_address = function_exists('shop_address') ? trim(shop_address()) : '';
$shop_phone = function_exists('shop_phone') ? trim(shop_phone()) : '';
$ame_ver = defined('AME_ASSET_VERSION') ? AME_ASSET_VERSION : '10.98.941';

if ($row) {
    $amount = round((float) $row['amount'], 2);
    $post_balance = round((float) ($row['receivable_balance'] ?? 0), 2);
    $prev_balance = round($post_balance - $amount, 2);

    $name = function_exists('ame_clean_display_text') ? ame_clean_display_text((string) $row['name']) : (string) $row['name'];
    $ref = (string) ($row['reference_no'] ?: ('WD-' . str_pad((string) $wid, 6, '0', STR_PAD_LEFT)));
    $phone = trim((string) ($row['phone'] ?? ''));
    $code = trim((string) ($row['customer_code'] ?? ''));
    $method = strtoupper(trim((string) ($row['method'] ?? 'CASH')));
    $method_map = [
        'CASH' => ['নগদ', 'Cash'],
        'BKASH' => ['বিকাশ', 'bKash'],
        'NAGAD' => ['নগদ (মোবাইল)', 'Nagad'],
        'BANK' => ['ব্যাংক', 'Bank'],
        'CHEQUE' => ['চেক', 'Cheque'],
    ];
    $method_pair = $method_map[$method] ?? [$method, $method];
    $method_label = is_en() ? $method_pair[1] : $method_pair[0];
    $account = trim((string) ($row['account_name'] ?? ''));
    $note = trim((string) ($row['note'] ?? ''));

    $dateTs = strtotime((string) ($row['withdraw_date'] ?? ''));
    $timeTs = strtotime((string) ($row['created_at'] ?? ''));
    $clock = static function (int $ts): string {
        return date('h:i', $ts) . "\u{00A0}" . date('A', $ts);
    };
    if ($dateTs && $timeTs) {
        $formatted_when = date('d-m-Y', $dateTs) . ' ' . $clock($timeTs);
    } elseif ($timeTs) {
        $formatted_when = date('d-m-Y', $timeTs) . ' ' . $clock($timeTs);
    } elseif ($dateTs) {
        $formatted_when = date('d-m-Y', $dateTs);
    } else {
        $formatted_when = (string) ($row['withdraw_date'] ?? '');
    }

    $balance_line = static function (float $balance): array {
        if ($balance < -0.009) {
            return [ame_l('জমা', 'Held'), round(abs($balance), 2), '#166534'];
        }
        if ($balance > 0.009) {
            return [ame_l('বকেয়া', 'Due'), round($balance, 2), '#991B1B'];
        }
        return [ame_l('সমান', 'Settled'), 0.0, '#111827'];
    };
    [$prev_label, $prev_amt, $prev_color] = $balance_line($prev_balance);
    [$now_label, $now_amt, $now_color] = $balance_line($post_balance);

    $wa_phone = preg_replace('/\D+/', '', $phone);
    if (str_starts_with($wa_phone, '0') && strlen($wa_phone) >= 11) {
        $wa_phone = '880' . substr($wa_phone, 1);
    } elseif ($wa_phone !== '' && !str_starts_with($wa_phone, '880') && strlen($wa_phone) === 10) {
        $wa_phone = '880' . $wa_phone;
    }
    $wa_text = $shop_name . "\n"
        . ($shop_address !== '' ? $shop_address . "\n" : '')
        . ame_l('উত্তোলন রসিদ', 'Payout receipt') . ': #' . $ref . "\n"
        . ame_l('তারিখ', 'Date') . ': ' . $formatted_when . "\n"
        . ame_l('কাস্টমার', 'Customer') . ': ' . $name . "\n"
        . ($phone !== '' ? (ame_l('ফোন', 'Phone') . ': ' . $phone . "\n") : '')
        . ame_l('মাধ্যম', 'Method') . ': ' . $method . "\n"
        . ame_l('তোলা হয়েছে', 'Withdrawn') . ': ৳' . number_format($amount, 2) . "\n"
        . ($note !== '' ? (ame_l('বিবরণ', 'Note') . ': ' . $note . "\n") : '')
        . ame_l('ধন্যবাদ!', 'Thank you!');
    $wa_url = 'https://wa.me/' . ($wa_phone !== '' ? $wa_phone : '') . '?text=' . rawurlencode($wa_text);
}
$file_base = $row ? 'withdraw-' . preg_replace('/[^A-Za-z0-9_-]+/', '-', $ref) : 'withdraw';
?>
<!DOCTYPE html>
<html lang="<?php echo is_en() ? 'en' : 'bn'; ?>" data-ame-memo-standalone="1">
<head>
<meta charset="UTF-8">
<?php echo defined('AME_VIEWPORT_META') ? AME_VIEWPORT_META : '<meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">'; ?>
<script>
(function () {
    var m = document.querySelector('meta[name="viewport"]');
    if (m) {
        m.setAttribute('content', 'width=device-width, initial-scale=1, minimum-scale=1, maximum-scale=5, user-scalable=yes, viewport-fit=cover');
    }
    document.documentElement.classList.add('ame-memo-standalone-fit');
})();
</script>
<title><?php echo htmlspecialchars(ame_l('উত্তোলন রসিদ', 'Payout receipt'), ENT_QUOTES, 'UTF-8'); ?><?php echo $row ? ' #' . htmlspecialchars($ref, ENT_QUOTES, 'UTF-8') : ''; ?></title>
<link rel="stylesheet" href="/assets/css/ame-front-colors.css?v=<?php echo htmlspecialchars($ame_ver, ENT_QUOTES, 'UTF-8'); ?>">
<link rel="stylesheet" href="/assets/css/memo-clear.css?v=<?php echo htmlspecialchars($ame_ver, ENT_QUOTES, 'UTF-8'); ?>">
<link rel="stylesheet" href="/assets/css/customer-pay-receipt-memo.css?v=<?php echo htmlspecialchars($ame_ver, ENT_QUOTES, 'UTF-8'); ?>">
<script src="/assets/js/ame-desktop-site.js?v=<?php echo htmlspecialchars($ame_ver, ENT_QUOTES, 'UTF-8'); ?>"></script>
<?php
if (function_exists('ame_global_responsive_tier_script_echo')) {
    ame_global_responsive_tier_script_echo();
}
?>
<script src="/assets/js/html2canvas.min.js?v=<?php echo htmlspecialchars($ame_ver, ENT_QUOTES, 'UTF-8'); ?>"></script>
</head>
<body class="ame-customer-pay-receipt ame-withdraw-receipt<?php echo htmlspecialchars($body_paper_class, ENT_QUOTES, 'UTF-8'); ?>" data-ame-memo-standalone="1">
<?php if (!$row): ?>
<div class="memo-missing no-print">
    <p><?php echo htmlspecialchars(ame_l('উত্তোলন রসিদ পাওয়া যায়নি।', 'Payout receipt not found.'), ENT_QUOTES, 'UTF-8'); ?></p>
    <a class="inv-btn inv-btn-back" href="withdraw.php"><?php echo htmlspecialchars(ame_l('ফিরে যান', 'Go back'), ENT_QUOTES, 'UTF-8'); ?></a>
</div>
<?php else: ?>
<nav class="inv-action-bar no-print" aria-label="<?php echo htmlspecialchars(ame_l('রসিদ অপশন', 'Receipt options'), ENT_QUOTES, 'UTF-8'); ?>">
    <button type="button" class="inv-btn inv-btn-print" data-pay-act="print-image"><?php echo htmlspecialchars(ame_l('প্রিন্ট', 'Print'), ENT_QUOTES, 'UTF-8'); ?></button>
    <button type="button" class="inv-btn inv-btn-pdf" data-pay-act="download"><?php echo htmlspecialchars(ame_l('পিডিএফ', 'PDF'), ENT_QUOTES, 'UTF-8'); ?></button>
    <button type="button" class="inv-btn inv-btn-img" data-pay-act="download-image"><?php echo htmlspecialchars(ame_l('ছবি', 'Image'), ENT_QUOTES, 'UTF-8'); ?></button>
    <button type="button" class="inv-btn inv-btn-share" data-pay-act="share"><?php echo htmlspecialchars(ame_l('শেয়ার', 'Share'), ENT_QUOTES, 'UTF-8'); ?></button>
    <a class="inv-btn inv-btn-wa" href="<?php echo htmlspecialchars($wa_url, ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener"><?php echo htmlspecialchars(ame_l('হোয়াটসঅ্যাপ', 'WhatsApp'), ENT_QUOTES, 'UTF-8'); ?></a>
    <button type="button" class="inv-btn inv-btn-tg" data-pay-act="share-telegram"><?php echo htmlspecialchars(ame_l('টেলিগ্রাম', 'Telegram'), ENT_QUOTES, 'UTF-8'); ?></button>
    <?php ame_memo_nav_back_home('withdraw.php', ame_l('ফিরে যান', 'Back')); ?>
    <a class="inv-btn inv-btn-back" href="withdraw.php"><?php echo htmlspecialchars(ame_l('আরেকজন কাস্টমার', 'Another customer'), ENT_QUOTES, 'UTF-8'); ?></a>
</nav>
<p class="pay-share-hint no-print"><?php echo htmlspecialchars(ame_l('শেয়ার চাপলে মেমোর ছবি যাবে।', 'Share sends a memo image.'), ENT_QUOTES, 'UTF-8'); ?></p>

<div class="cpay-sheet">
<div id="memo-container" class="memo-wrapper" data-ame-capture="clone">
    <div class="memo-head">
        <?php echo function_exists('shop_print_logo_tag') ? shop_print_logo_tag(72) : ''; ?>
        <h1 class="memo-shop-name"><?php echo htmlspecialchars($shop_name, ENT_QUOTES, 'UTF-8'); ?></h1>
        <?php if ($shop_address !== ''): ?>
        <p class="memo-shop-desc"><?php echo htmlspecialchars($shop_address, ENT_QUOTES, 'UTF-8'); ?></p>
        <?php endif; ?>
        <?php if ($shop_phone !== ''): ?>
        <p class="memo-shop-phone">📞 <?php echo htmlspecialchars($shop_phone, ENT_QUOTES, 'UTF-8'); ?></p>
        <?php endif; ?>
        <div class="memo-badge"><?php echo htmlspecialchars(ame_l('টাকা উত্তোলন', 'Cash payout'), ENT_QUOTES, 'UTF-8'); ?></div>
    </div>

    <div class="memo-meta-grid">
        <div class="memo-meta-item">
            <span class="lbl"><?php echo htmlspecialchars(ame_l('রসিদ নম্বর', 'Receipt no.'), ENT_QUOTES, 'UTF-8'); ?></span>
            <span class="val">#<?php echo htmlspecialchars($ref, ENT_QUOTES, 'UTF-8'); ?></span>
        </div>
        <div class="memo-meta-item">
            <span class="lbl"><?php echo htmlspecialchars(ame_l('তারিখ ও সময়', 'Date & time'), ENT_QUOTES, 'UTF-8'); ?></span>
            <span class="val"><?php echo htmlspecialchars($formatted_when, ENT_QUOTES, 'UTF-8'); ?></span>
        </div>
        <div class="memo-meta-item">
            <span class="lbl"><?php echo htmlspecialchars(ame_l('কাস্টমারের নাম', 'Customer name'), ENT_QUOTES, 'UTF-8'); ?></span>
            <span class="val"><span class="memo-customer-name"><?php
                echo htmlspecialchars($name, ENT_QUOTES, 'UTF-8');
                echo $code !== '' ? ' (' . htmlspecialchars($code, ENT_QUOTES, 'UTF-8') . ')' : '';
            ?></span></span>
        </div>
        <div class="memo-meta-item">
            <span class="lbl"><?php echo htmlspecialchars(ame_l('মোবাইল', 'Mobile'), ENT_QUOTES, 'UTF-8'); ?></span>
            <span class="val"><?php echo $phone !== '' ? htmlspecialchars($phone, ENT_QUOTES, 'UTF-8') : '—'; ?></span>
        </div>
        <?php if ($account !== ''): ?>
        <div class="memo-meta-item" style="grid-column: 1 / -1;">
            <span class="lbl"><?php echo htmlspecialchars(ame_l('অ্যাকাউন্ট', 'Account'), ENT_QUOTES, 'UTF-8'); ?></span>
            <span class="val"><?php echo htmlspecialchars($account, ENT_QUOTES, 'UTF-8'); ?></span>
        </div>
        <?php endif; ?>
    </div>

    <table class="memo-table">
        <thead>
            <tr>
                <th style="width:28px;" class="tc"><?php echo htmlspecialchars(ame_l('নং', 'No.'), ENT_QUOTES, 'UTF-8'); ?></th>
                <th><?php echo htmlspecialchars(ame_l('বিবরণ', 'Description'), ENT_QUOTES, 'UTF-8'); ?></th>
                <th><?php echo htmlspecialchars(ame_l('মাধ্যম', 'Method'), ENT_QUOTES, 'UTF-8'); ?></th>
                <th style="width:90px;" class="tr"><?php echo htmlspecialchars(ame_l('টাকা', 'Amount'), ENT_QUOTES, 'UTF-8'); ?></th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td class="tc" data-k="<?php echo htmlspecialchars(ame_l('নং', 'No.'), ENT_QUOTES, 'UTF-8'); ?>"><span class="cpay-val">1</span></td>
                <td data-k="<?php echo htmlspecialchars(ame_l('বিবরণ', 'Description'), ENT_QUOTES, 'UTF-8'); ?>"><span class="cpay-val">
                    <span style="font-weight:600;"><?php echo htmlspecialchars(ame_l('টাকা উত্তোলন', 'Cash payout'), ENT_QUOTES, 'UTF-8'); ?></span>
                    <?php if ($note !== ''): ?>
                    <span class="sku-text"><?php echo htmlspecialchars($note, ENT_QUOTES, 'UTF-8'); ?></span>
                    <?php endif; ?>
                </span></td>
                <td data-k="<?php echo htmlspecialchars(ame_l('মাধ্যম', 'Method'), ENT_QUOTES, 'UTF-8'); ?>"><span class="cpay-val"><?php echo htmlspecialchars($method_label . ($method !== '' && strcasecmp($method_label, $method) !== 0 ? ' (' . $method . ')' : ''), ENT_QUOTES, 'UTF-8'); ?></span></td>
                <td class="tr" data-k="<?php echo htmlspecialchars(ame_l('টাকা', 'Amount'), ENT_QUOTES, 'UTF-8'); ?>"><span class="cpay-val" style="font-weight:700;"><?php echo number_format($amount, 2); ?></span></td>
            </tr>
        </tbody>
    </table>

    <div class="memo-summary">
        <div class="memo-sum-row highlight">
            <span><?php echo htmlspecialchars(ame_l('এই রসিদে তোলা হয়েছে', 'Withdrawn on this receipt'), ENT_QUOTES, 'UTF-8'); ?></span>
            <span>৳<?php echo number_format($amount, 2); ?></span>
        </div>

        <div class="memo-sum-row sabek-box">
            <div class="sabek-line" style="color:<?php echo htmlspecialchars($prev_color, ENT_QUOTES, 'UTF-8'); ?>;font-weight:700;">
                <span><?php echo htmlspecialchars(ame_l('সাবেক (উত্তোলনের আগে)', 'Previous (before payout)'), ENT_QUOTES, 'UTF-8'); ?> — <?php echo htmlspecialchars($prev_label, ENT_QUOTES, 'UTF-8'); ?></span>
                <span><?php echo htmlspecialchars(ame_memo_paper_money($prev_balance, true), ENT_QUOTES, 'UTF-8'); ?></span>
            </div>
            <div class="sabek-line">
                <span><?php echo htmlspecialchars(ame_l('এই উত্তোলন (−)', 'This payout (−)'), ENT_QUOTES, 'UTF-8'); ?></span>
                <span><?php echo htmlspecialchars(ame_memo_paper_money(-$amount, true), ENT_QUOTES, 'UTF-8'); ?></span>
            </div>
            <div class="total-due-line" style="color:<?php echo htmlspecialchars($now_color, ENT_QUOTES, 'UTF-8'); ?>;">
                <span><?php echo htmlspecialchars(ame_l('এখন', 'Now'), ENT_QUOTES, 'UTF-8'); ?> — <?php echo htmlspecialchars($now_label, ENT_QUOTES, 'UTF-8'); ?></span>
                <span><?php echo htmlspecialchars(ame_memo_paper_money($post_balance, true), ENT_QUOTES, 'UTF-8'); ?></span>
            </div>
            <div class="pay-proof ame-paper-proof"><?php echo htmlspecialchars(ame_l('সাবেক − এই উত্তোলন = বর্তমান', 'Previous − this payout = now'), ENT_QUOTES, 'UTF-8'); ?></div>
        </div>
    </div>

    <div class="memo-foot">
        <?php if ($account !== '' && !empty($inv['show_payment_method'])): ?>
        <p style="margin:0 0 3px;"><?php echo htmlspecialchars(ame_l('মাধ্যম', 'Method'), ENT_QUOTES, 'UTF-8'); ?>: <b><?php echo htmlspecialchars($account, ENT_QUOTES, 'UTF-8'); ?></b></p>
        <?php endif; ?>
            <?php
            $ame_shop_qr_name = (string) $shop_name;
            $ame_shop_qr_addr = function_exists('shop_address') ? (string) shop_address() : (string) $shop_address;
            $ame_shop_qr_phone = function_exists('shop_phone') ? (string) shop_phone() : (string) $shop_phone;
            $ame_shop_qr_parts = [];
            foreach ([$ame_shop_qr_name, $ame_shop_qr_addr, $ame_shop_qr_phone] as $ame_shop_qr_part) {
                $ame_shop_qr_part = trim((string) $ame_shop_qr_part);
                if ($ame_shop_qr_part !== '') {
                    $ame_shop_qr_parts[] = $ame_shop_qr_part;
                }
            }
            $ame_shop_qr_text = $ame_shop_qr_parts !== [] ? implode("\n", $ame_shop_qr_parts) : $ame_shop_qr_name;
            $ame_shop_qr_src = 'https://api.qrserver.com/v1/create-qr-code/?size=148x148&margin=1&ecc=M&color=0f172a&bgcolor=ffffff&data=' . rawurlencode($ame_shop_qr_text);
            $ame_shop_qr_h = static function ($value): string {
                return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
            };
            ?>
            <style>
                .ame-memo-verify{display:flex !important;flex-direction:row !important;flex-wrap:nowrap !important;align-items:flex-end;justify-content:space-between;gap:12px;width:100%;margin:8px 0 10px;box-sizing:border-box;page-break-inside:avoid;-webkit-print-color-adjust:exact;print-color-adjust:exact;}
                @media print {
                    .ame-memo-verify{display:flex !important;flex-direction:row !important;flex-wrap:nowrap !important;}
                }
            </style>
            <div class="ame-memo-verify">
                <div style="flex:0 0 auto;width:76px;text-align:center;">
                    <div style="width:72px;height:72px;margin:0 auto;padding:2px;box-sizing:border-box;border:1px solid #15803d;background:#ffffff;display:flex;align-items:center;justify-content:center;">
                        <img src="<?php echo $ame_shop_qr_h($ame_shop_qr_src); ?>" width="68" height="68" alt="" crossorigin="anonymous" style="width:68px;height:68px;display:block;image-rendering:pixelated;">
                    </div>
                    <div style="margin-top:4px;font-size:9px;line-height:1.25;font-weight:600;color:#0f172a;">স্ক্যান করে দোকানের তথ্য দেখুন</div>
                </div>
                <div style="flex:1 1 auto;min-width:0;text-align:right;">
                    <div style="display:inline-block;text-align:center;min-width:128px;max-width:100%;">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 152 36" width="152" height="36" role="img" aria-label="Mamun" style="max-height:36px;width:auto;display:block;margin:0 auto;">
                            <g fill="none" stroke="#0f172a" stroke-width="1.65" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M4 29C6 11 9 5 13 9c2 8 3.2 14 4.5 20C19.5 12 23 4 28 8c2 7 3 14 4.5 21"/>
                                <path d="M43 21c-.8-5.5-7.5-6.5-10.5-1.8-3 4.8.2 10.2 6 9.6 4.6-.5 7.6-4.2 7.2-8.6-.4-3.6-3.2-6.2-6.6-5.4 4.2.8 8 4 8.8 9.6v4.4"/>
                                <path d="M54 29V16.5c3.2-5.8 9.2-5.2 10.2 2.2V29m0-10.3c3.2-5.8 9.4-5 10.4 2.4V29"/>
                                <path d="M80 16.2c.2 10.4 1.4 14.2 6.2 14.2s6.2-3.8 6.2-14.2"/>
                                <path d="M98 29V16.2c4.2-5.8 11.2-4.2 12.2 4.6V29m0-8.4c5.4-6.2 14.5-2.2 21.5 6"/>
                            </g>
                        </svg>
                        <div style="border-top:1px solid #0f172a;margin-top:2px;"></div>
                        <div style="font-size:11px;font-weight:700;color:#0f172a;margin-top:2px;">মালিকের স্বাক্ষর</div>
                        <div style="font-size:9px;color:#334155;margin-top:2px;line-height:1.3;font-weight:500;">এটি ডিজিটাল অরিজিনাল মেমো, এতে অফলাইন স্বাক্ষরের প্রয়োজন নেই।</div>
                    </div>
                </div>
            </div>
        <p class="thanks"><?php echo htmlspecialchars($footer_note, ENT_QUOTES, 'UTF-8'); ?></p>
        <?php echo function_exists('ame_operator_stamp_html') ? ame_operator_stamp_html($db, (int) ($row['created_by'] ?? 0)) : ''; ?>
    </div>
</div>
</div>

<script src="/assets/js/ame-memo-file.js?v=<?php echo htmlspecialchars($ame_ver, ENT_QUOTES, 'UTF-8'); ?>"></script>
<script>
(function () {
    var fileBase = <?php echo json_encode($file_base, JSON_UNESCAPED_UNICODE); ?>;
    document.querySelectorAll('[data-pay-act]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var act = btn.getAttribute('data-pay-act');
            if (typeof window.ameMemoCapture === 'function') {
                window.ameMemoCapture(act, fileBase, 'memo-container');
            } else if (act === 'print-image') {
                window.print();
            }
        });
    });
    window.addEventListener('DOMContentLoaded', function () {
        var params = new URLSearchParams(window.location.search);
        var act = '';
        if (params.get('print') === '1') act = 'print-image';
        else if (params.get('share') === '1') act = 'share';
        else if (params.get('download') === '1') act = 'download';
        else if (params.get('image') === '1') act = 'download-image';
        else if (params.get('tg') === '1' || params.get('telegram') === '1') act = 'share-telegram';
        if (!act) return;
        setTimeout(function () {
            if (typeof window.ameMemoCapture === 'function') {
                window.ameMemoCapture(act, fileBase, 'memo-container');
            } else if (act === 'print-image') {
                window.print();
            }
        }, 400);
    });
})();
</script>
<?php endif; ?>
<?php
$confirm = __DIR__ . '/../../partials/confirm_actions.php';
if (is_file($confirm)) {
    include $confirm;
}
if (function_exists('ame_global_responsive_assets_echo')) {
    echo "\n";
    ame_global_responsive_assets_echo();
}
?>
</body>
</html>