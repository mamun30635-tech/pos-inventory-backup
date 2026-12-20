<?php
/**
 * 10.98.1091 — ব্যবসার ঋণ UI: শাখা টাইল, রুম লিংক, রঙ।
 */
declare(strict_types=1);

if (!function_exists('ame_biz_loan_branch_label')) {
    function ame_biz_loan_branch_label(array $loan): string
    {
        $branch = trim((string)($loan['branch_name'] ?? ''));
        if ($branch !== '') {
            return $branch;
        }
        $addr = trim((string)($loan['address'] ?? ''));
        if (preg_match('/শাখা[:\s]*([^,|]+)/u', $addr, $m)) {
            return trim($m[1]);
        }
        if ($addr !== '' && mb_strlen($addr) <= 48) {
            return $addr;
        }

        return 'প্রধান শাখা';
    }
}

if (!function_exists('ame_biz_loan_icon_initials')) {
    function ame_biz_loan_icon_initials(string $name): string
    {
        $name = trim($name);
        if ($name === '') {
            return 'ঋ';
        }
        $parts = preg_split('/\s+/u', $name) ?: [];
        if (count($parts) >= 2) {
            return mb_strtoupper(mb_substr($parts[0], 0, 1) . mb_substr($parts[1], 0, 1));
        }

        return mb_strtoupper(mb_substr($name, 0, 2));
    }
}

if (!function_exists('ame_biz_loan_icon_hue')) {
    function ame_biz_loan_icon_hue(string $seed): int
    {
        return (int)(crc32(mb_strtolower(trim($seed))) % 360);
    }
}

if (!function_exists('ame_biz_loan_type_class')) {
    function ame_biz_loan_type_class(string $type): string
    {
        return match ($type) {
            'bank' => 'bl-type-bank',
            'ngo' => 'bl-type-ngo',
            'person' => 'bl-type-person',
            default => 'bl-type-other',
        };
    }
}

/** @return array{mark:string,card:string,border:string,accent:string} */
if (!function_exists('ame_biz_loan_icon_palette')) {
    function ame_biz_loan_icon_palette(string $type, string $seed): array
    {
        $hue = ame_biz_loan_icon_hue($seed);
        $mark = match ($type) {
            'bank' => '#1e40af',
            'ngo' => '#0f766e',
            'person' => '#9a3412',
            default => '#475569',
        };
        $accent = 'hsl(' . $hue . ' 52% 42%)';

        return [
            'mark' => $mark,
            'card' => 'hsl(' . $hue . ' 55% 97%)',
            'border' => 'hsl(' . $hue . ' 35% 82%)',
            'accent' => $accent,
        ];
    }
}

if (!function_exists('ame_biz_loan_render_tiles')) {
    /**
     * @param list<array<string, mixed>> $rows
     * @param array<string, list<int>> $dupGroups
     */
    function ame_biz_loan_render_tiles(array $rows, array $dupGroups, callable $remainingFn, callable $takaFn, callable $h, ?mysqli $db = null): void
    {
        if ($rows === []) {
            echo '<div class="bl-hub-empty" role="status">';
            echo '<p>এই খোঁজে কোনো ঋণ নেই।</p>';
            echo '<p class="bl-hub-empty-hint">নতুন ঋণ নিতে <b>+ নতুন ঋণ</b> চাপুন।</p>';
            echo '</div>';

            return;
        }
        $dupIds = [];
        foreach ($dupGroups as $ids) {
            foreach ($ids as $id) {
                $id = (int)$id;
                $dupIds[$id] = max($dupIds[$id] ?? 0, count($ids));
            }
        }
        echo '<div class="bl-hub" role="list" aria-label="ঋণের তালিকা">';
        foreach ($rows as $r) {
            $id = (int)($r['id'] ?? 0);
            if ($id < 1) {
                continue;
            }
            $name = (string)($r['lender_name'] ?? '');
            $branch = ame_biz_loan_branch_label($r);
            $left = $remainingFn($r);
            $init = ame_biz_loan_icon_initials($name);
            $src = (string)($r['source_type'] ?? 'other');
            $typeCls = ame_biz_loan_type_class($src);
            $typeLab = function_exists('ame_biz_loan_source_label') ? ame_biz_loan_source_label($src) : $src;
            $pal = ame_biz_loan_icon_palette($src, $name . '|' . $branch);
            $paid = (string)($r['status'] ?? '') === 'paid';
            $href = 'room.php?loan=' . $id;
            $isDup = isset($dupIds[$id]) && $dupIds[$id] > 1;
            echo '<div class="bl-tile-wrap' . ($isDup ? ' is-dup' : '') . '" role="listitem" style="--bl-card:' . $h($pal['card']) . ';--bl-border:' . $h($pal['border']) . ';--bl-mark:' . $h($pal['mark']) . '">';
            echo '<a class="bl-tile' . ($paid ? ' is-settled' : '') . '" href="' . $h($href) . '">';
            echo '<span class="bl-tile-mark ' . $h($typeCls) . '" aria-hidden="true"><span class="bl-tile-init">' . $h($init) . '</span></span>';
            echo '<span class="bl-loan-main">';
            echo '<span class="bl-tile-name" title="' . $h($name) . '">' . $h($name) . '</span>';
            echo '<span class="bl-loan-line">';
            echo '<span class="bl-tile-branch" title="' . $h($branch) . '">' . $h($branch) . '</span>';
            echo '<span class="bl-loan-type">' . $h($typeLab) . '</span>';
            echo '</span>';
            echo '</span>';
            echo '<span class="bl-loan-side">';
            echo '<span class="bl-loan-kicker">' . ($paid ? 'স্ট্যাটাস' : 'বাকি আসল') . '</span>';
            echo '<span class="bl-tile-meta">' . ($paid ? 'সম্পন্ন' : $h($takaFn($left))) . '</span>';
            echo '<span class="bl-tile-go">' . ($paid ? 'স্টেটমেন্ট' : 'পেমেন্ট') . '</span>';
            echo '</span>';
            echo '</a>';
            if ($isDup) {
                $payN = ($db instanceof mysqli && function_exists('ame_biz_loan_non_receive_txn_count'))
                    ? ame_biz_loan_non_receive_txn_count($db, $id)
                    : 0;
                $lockCls = $payN > 0 ? ' bl-dup-del-locked' : '';
                echo '<form class="bl-tile-del" method="post" action="desk.php" data-bl-dup-form="1">';
                echo csrf_field();
                echo '<input type="hidden" name="act" value="delete">';
                echo '<input type="hidden" name="loan_id" value="' . $id . '">';
                echo '<button type="button" class="bl-dup-del' . $lockCls . '" data-bl-dup-del="1" data-pay-n="' . $payN . '" data-loan-id="' . $id . '"';
                echo ' title="' . ($payN > 0 ? 'পেমেন্ট আছে — বার্তা দেখতে চাপুন' : 'ডুপ্লিকেট মুছুন') . '">×</button>';
                echo '</form>';
            }
            echo '</div>';
        }
        echo '</div>';
    }
}

if (!function_exists('ame_biz_loan_render_dup_banner')) {
    /**
     * @param array<string, list<int>> $dupGroups
     * @param list<array<string, mixed>> $rows
     */
    function ame_biz_loan_render_dup_banner(array $dupGroups, array $rows, callable $h, ?mysqli $db = null): void
    {
        if ($dupGroups === []) {
            return;
        }
        $byId = [];
        foreach ($rows as $r) {
            $byId[(int)$r['id']] = $r;
        }
        echo '<aside class="bl-dup-box"><h3>একই নাম দুবার</h3><p>লাল <b>×</b> চাপলে মুছবে (পেমেন্ট নেই)। ধূসর × চাপলে কেন মুছবে না সেটা বলবে।</p><ul>';
        foreach ($dupGroups as $ids) {
            $first = $byId[$ids[0]] ?? null;
            if (!$first) {
                continue;
            }
            $label = ame_biz_loan_branch_label($first) . ' — ' . ($first['lender_name'] ?? '');
            $hint = '';
            if ($db instanceof mysqli && function_exists('ame_biz_loan_non_receive_txn_count')) {
                $delIds = [];
                foreach ($ids as $lid) {
                    if (ame_biz_loan_non_receive_txn_count($db, (int)$lid) < 1) {
                        $delIds[] = (int)$lid;
                    }
                }
                if ($delIds !== []) {
                    $hint = ' — মুছতে পারবেন: কার্ড #' . implode(', #', $delIds) . ' এর লাল ×';
                } else {
                    $hint = ' — দুটোতেই পেমেন্ট; একটির রুমে স্টেটমেন্ট থেকে বাতিল করুন';
                }
            }
            echo '<li>' . $h($label) . ' <span class="bl-dup-count">×' . count($ids) . '</span>' . $h($hint) . '</li>';
        }
        echo '</ul></aside>';
    }
}

if (!function_exists('ame_biz_loan_shell_tags')) {
    function ame_biz_loan_shell_tags(): string
    {
        $ver = htmlspecialchars(defined('AME_ASSET_VERSION') ? AME_ASSET_VERSION : '10.98.1093', ENT_QUOTES, 'UTF-8');

        return '<link rel="stylesheet" href="/assets/css/bloan-shell.css?v=' . $ver . '">' . "\n"
            . '<script src="/assets/js/bloan-shell.js?v=' . $ver . '" defer></script>' . "\n";
    }
}

if (!function_exists('ame_biz_loan_shell_fabs')) {
    function ame_biz_loan_shell_fabs(): void
    {
        $home = '/index.php';
        echo '<nav class="ame-bloan-dock" id="ameBloanDock" aria-label="ঋণ ডেস্ক নেভিগেশন">';
        echo '<a class="ame-bloan-phone-fab" id="ameBloanPhoneFab" href="' . htmlspecialchars($home, ENT_QUOTES, 'UTF-8') . '" aria-label="হোম মেনু (ফোন আইকন)">';
        echo '<svg viewBox="0 0 24 24" width="22" height="22" aria-hidden="true"><path fill="currentColor" d="M6.6 2h10.8c1.1 0 2 .9 2 2v16c0 1.1-.9 2-2 2H6.6c-1.1 0-2-.9-2-2V4c0-1.1.9-2 2-2zm5.4 18.5a1.25 1.25 0 1 0 0-2.5 1.25 1.25 0 0 0 0 2.5z"/></svg>';
        echo '<span>ফোন</span></a>';
        echo '</nav>';
    }
}