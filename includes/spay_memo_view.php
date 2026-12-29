<?php
/**
 * সাপ্লায়ার পেমেন্ট রসিদের দেখানোর লাইন।
 * মডিউল ফাইল সিল করা, তাই অঙ্ক পাতা থেকেই নেওয়া হয়। হিসাব আবার করা হয় না।
 */

function ame_spay_memo_view_boot(): void
{
    if (PHP_SAPI === 'cli' || headers_sent()) {
        return;
    }
    $script = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? $_SERVER['PHP_SELF'] ?? ''));
    if (preg_match('#/modules/(?:suppliers/)?receipt\.php$#', $script)) {
        ob_start('ame_spay_memo_view_filter');
        return;
    }
    if (str_ends_with($script, '/modules/customers/receipt.php')) {
        ob_start('ame_cpay_memo_view_filter');
    }
}

function ame_spay_memo_view_amount(string $chunk): ?float
{
    $chunk = html_entity_decode(strip_tags($chunk), ENT_QUOTES, 'UTF-8');
    if (preg_match('/([+−\-])\s*৳\s*(\-?[0-9,]+(?:\.[0-9]+)?)/u', $chunk, $m)) {
        $num = (float) str_replace(',', '', $m[2]);
        if ($m[1] === '-' || $m[1] === '−') {
            return -abs($num);
        }
        return $num;
    }
    if (preg_match('/৳\s*([+−\-]?[0-9,]+(?:\.[0-9]+)?)/u', $chunk, $m)) {
        return (float) str_replace([',', '−'], ['', '-'], $m[1]);
    }
    return null;
}

function ame_spay_memo_view_row_amount(string $html, string $class): ?float
{
    if (!preg_match('/<tr[^>]*\b' . preg_quote($class, '/') . '\b[^>]*>.*?<\/tr>/su', $html, $m)) {
        return null;
    }
    return ame_spay_memo_view_amount($m[0]);
}

function ame_spay_memo_view_lines(float $due, float $paid, float $remain, float $advance): string
{
    $red = '#C41212';
    $green = '#008C30';
    $h = static function (string $s): string {
        return htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
    };
    $money = static function (float $n) use ($h): string {
        return $h('৳' . number_format(abs($n), 2));
    };
    $line = static function (string $labelHtml, string $valueHtml, string $color): string {
        return '<div class="ame-sale-line" style="display:flex;justify-content:space-between;align-items:baseline;gap:12px;padding:7px 0;border-bottom:1px solid #D7DEE8;background:transparent;">'
            . '<span>' . $labelHtml . '</span>'
            . '<span style="font-weight:800;color:' . $color . ';">' . $valueHtml . '</span></div>';
    };
    $html = '<style id="ame-spay-memo-view">'
        . '#spayMemo.memo-wrapper .memo-head{position:relative;}'
        . '#spayMemo.memo-wrapper .memo-head .ame-print-logo{display:none !important;}'
        . '#spayMemo.memo-wrapper .memo-head::before{content:"";position:absolute;left:50%;top:42px;width:150px;height:190px;transform:translateX(-50%);background:url("/assets/img/memo-mark.png?v=10.98.1385") center/contain no-repeat;opacity:.22;pointer-events:none;z-index:0;-webkit-print-color-adjust:exact;print-color-adjust:exact;}'
        . '#spayMemo.memo-wrapper .memo-head>*{position:relative;z-index:1;}'
        . '#spayMemo .memo-table,#ame-memo-capture-clone.spay-memo .memo-table{display:none !important;}'
        . '</style><div class="ame-sale-account" id="spayLedgerBox">';
    if ($due < -0.009) {
        $html .= $line($h('সাবেক') . ' <span style="color:' . $green . ';font-weight:800;">' . $h('জমা') . '</span>', $money($due), $green);
    } else {
        $html .= $line($h('সাবেক') . ' <span style="color:' . $red . ';font-weight:800;">' . $h('বাকি') . '</span>', $money($due), $red);
    }
    if (abs($paid) > 0.009) {
        $html .= $line('<span style="color:' . $green . ';font-weight:800;">' . $h('জমা') . '</span>', $money($paid), $green);
    }
    if ($advance <= 0.009 && abs($remain) <= 0.009) {
        $html .= $line('<span style="color:#334155;font-weight:800;">' . $h('বর্তমান হিসাব সমান') . '</span>', $money(0), '#334155');
    } elseif ($advance > 0.009) {
        $html .= $line('<span style="color:' . $red . ';font-weight:800;">' . $h('দোকান পাবে') . '</span>', $money($advance), $red);
    } else {
        $navy = '#0B3D91';
        $html .= $line('<span style="color:' . $navy . ';font-weight:800;">' . $h('দোকানের কাছে পাবে') . '</span>', $money($remain), $navy);
    }
    $html .= '</div>';
    return $html;
}

function ame_cpay_memo_view_filter(string $html, int $phase = 0): string
{
    if ($html === '' || !str_contains($html, 'memo-sum-row sabek-box')) {
        return $html;
    }
    $pattern = '/<div class="memo-sum-row sabek-box">\s*(?:<div class="sabek-line"[^>]*>.*?<\/div>\s*)+<div class="total-due-line"[^>]*>.*?<\/div>\s*(?:<div class="sabek-line"[^>]*>.*?<\/div>\s*)*<div class="pay-proof[^"]*">.*?<\/div>\s*<\/div>/su';
    if (!preg_match($pattern, $html, $box)) {
        return $html;
    }
    if (!preg_match('/<div class="total-due-line"[^>]*>(.*?)<\/div>/su', $box[0], $totalRow)) {
        return $html;
    }
    $after = ame_spay_memo_view_amount($totalRow[1]);
    $before = preg_split('/<div class="total-due-line"/u', $box[0], 2)[0] ?? '';
    if (!preg_match_all('/<div class="sabek-line"[^>]*>(.*?)<\/div>/su', $before, $rows) || $rows[1] === []) {
        return $html;
    }
    $previous = ame_spay_memo_view_amount($rows[1][0]);
    $paid = 0.0;
    foreach (array_slice($rows[1], 1) as $rowHtml) {
        $part = ame_spay_memo_view_amount($rowHtml);
        if ($part !== null) {
            $paid += abs($part);
        }
    }
    if ($previous === null || $after === null) {
        return $html;
    }
    $next = ame_cpay_memo_view_lines($previous, $paid, $after);
    $replaced = preg_replace($pattern, $next, $html, 1);
    return is_string($replaced) ? $replaced : $html;
}

function ame_cpay_memo_view_lines(float $previous, float $paid, float $after): string
{
    $red = '#C41212';
    $green = '#008C30';
    $navy = '#0B3D91';
    $h = static function (string $s): string {
        return htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
    };
    $money = static function (float $n) use ($h): string {
        return $h('৳' . number_format(abs($n), 2));
    };
    $line = static function (string $labelHtml, string $valueHtml, string $color): string {
        return '<div class="ame-sale-line" style="display:flex;justify-content:space-between;align-items:baseline;gap:12px;padding:7px 0;border-bottom:1px solid #D7DEE8;background:transparent;">'
            . '<span>' . $labelHtml . '</span>'
            . '<span style="font-weight:800;color:' . $color . ';">' . $valueHtml . '</span></div>';
    };
    $html = '<style id="ame-cpay-memo-view">#memo-container.memo-wrapper .memo-sum-row.bold,#memo-container.memo-wrapper .memo-sum-row.highlight{display:none !important;}</style>';
    $html .= '<div class="ame-sale-account">';
    if ($previous < -0.009) {
        $html .= $line($h('সাবেক') . ' <span style="color:' . $green . ';font-weight:800;">' . $h('জমা') . '</span>', $money($previous), $green);
    } else {
        $html .= $line($h('সাবেক') . ' <span style="color:' . $red . ';font-weight:800;">' . $h('বাকি') . '</span>', $money($previous), $red);
    }
    if ($paid > 0.009) {
        $html .= $line('<span style="color:' . $green . ';font-weight:800;">' . $h('জমা') . '</span>', $money($paid), $green);
    }
    if (abs($after) <= 0.009) {
        $html .= $line('<span style="color:#334155;font-weight:800;">' . $h('বর্তমান হিসাব সমান') . '</span>', $money(0), '#334155');
    } elseif ($after > 0) {
        $html .= $line('<span style="color:' . $red . ';font-weight:800;">' . $h('দোকান পাবে') . '</span>', $money($after), $red);
    } else {
        $html .= $line('<span style="color:' . $navy . ';font-weight:800;">' . $h('দোকানের কাছে পাবে') . '</span>', $money($after), $navy);
    }
    $html .= '</div>';
    return $html;
}

function ame_spay_memo_view_blank(string $value): bool
{
    $value = trim(html_entity_decode($value, ENT_QUOTES, 'UTF-8'));
    return $value === '' || in_array($value, ['—', '–', '-', '−', 'N/A', 'n/a'], true);
}

function ame_spay_memo_view_hide_blank_codes(string $html): string
{
    $replaced = preg_replace_callback(
        '/<div class="memo-meta-item[^"]*">\s*<span class="lbl">(.*?)<\/span>\s*<span class="val[^"]*">(.*?)<\/span>\s*<\/div>/su',
        static function (array $m): string {
            $label = trim(html_entity_decode(strip_tags($m[1]), ENT_QUOTES, 'UTF-8'));
            $value = trim(html_entity_decode(strip_tags($m[2]), ENT_QUOTES, 'UTF-8'));
            $optional = $label !== '' && (
                str_contains($label, 'কোড')
                || str_contains($label, 'রেফারেন্স')
                || str_contains($label, 'চেক')
                || stripos($label, 'code') !== false
                || stripos($label, 'reference') !== false
                || stripos($label, 'cheque') !== false
                || stripos($label, 'check') !== false
            );
            if ($optional && ame_spay_memo_view_blank($value)) {
                return '';
            }
            return $m[0];
        },
        $html
    );
    return is_string($replaced) ? $replaced : $html;
}

function ame_spay_memo_view_filter(string $html, int $phase = 0): string
{
    if ($html === '') {
        return $html;
    }
    $html = ame_spay_memo_view_hide_blank_codes($html);
    $noInvoice = preg_replace(
        '/<table\b[^>]*\bclass="[^"]*\bmemo-table\b[^"]*"[^>]*>.*?<\/table>/su',
        '',
        $html,
        1
    );
    if (is_string($noInvoice)) {
        $html = $noInvoice;
    }
    if (!str_contains($html, 'id="spayLedgerBox"')) {
        return $html;
    }
    $pattern = '/<div[^>]*id="spayLedgerBox"[^>]*>\s*<table\b.*?<\/table>\s*<div[^>]*\bame-paper-proof\b[^>]*>.*?<\/div>\s*<\/div>/su';
    if (!preg_match($pattern, $html, $box)) {
        return $html;
    }
    $due = ame_spay_memo_view_row_amount($box[0], 'spay-row-due');
    $paid = ame_spay_memo_view_row_amount($box[0], 'spay-row-paid');
    $remain = ame_spay_memo_view_row_amount($box[0], 'spay-row-left');
    $advance = ame_spay_memo_view_row_amount($box[0], 'spay-row-adv');
    if ($due === null || $paid === null || $remain === null || $advance === null) {
        return $html;
    }
    $next = ame_spay_memo_view_lines($due, $paid, $remain, abs($advance));
    $replaced = preg_replace($pattern, $next, $html, 1);
    return is_string($replaced) ? $replaced : $html;
}
