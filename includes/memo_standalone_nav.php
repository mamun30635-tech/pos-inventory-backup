<?php
declare(strict_types=1);

/**
 * স্ট্যান্ডঅ্যালোন মেমো/রসিদ — আন্তর্জাতিক মানের «ফিরে যান» + «হোম» (প্রিন্টে লুকানো)।
 */
function ame_memo_nav_label_back(): string
{
    if (function_exists('ame_ui')) {
        return ame_ui('ফিরে যান', 'Back');
    }
    if (function_exists('ame_l')) {
        return ame_l('ফিরে যান', 'Back');
    }
    return 'ফিরে যান';
}

function ame_memo_nav_label_home(): string
{
    if (function_exists('ame_ui')) {
        return ame_ui('হোম', 'Home');
    }
    if (function_exists('ame_l')) {
        return ame_l('হোম', 'Home');
    }
    return 'হোম';
}

function ame_memo_nav_back_home(
    string $backHref,
    ?string $backLabel = null,
    string $homeHref = '/index.php',
    ?string $homeLabel = null
): void {
    $backHref = trim($backHref);
    $homeHref = trim($homeHref) !== '' ? trim($homeHref) : '/index.php';
    $backLabel = $backLabel !== null && $backLabel !== '' ? $backLabel : ame_memo_nav_label_back();
    $homeLabel = $homeLabel !== null && $homeLabel !== '' ? $homeLabel : ame_memo_nav_label_home();
    echo '<span class="inv-nav-crumb no-print" role="group" aria-label="'
        . htmlspecialchars(ame_memo_nav_label_back() . ' / ' . ame_memo_nav_label_home(), ENT_QUOTES, 'UTF-8')
        . '">';
    if ($backHref !== '') {
        echo '<a class="inv-btn inv-btn-back" data-ame-nav-back="1" href="'
            . htmlspecialchars($backHref, ENT_QUOTES, 'UTF-8')
            . '" title="'
            . htmlspecialchars($backLabel, ENT_QUOTES, 'UTF-8')
            . '"><span aria-hidden="true">←</span><span>'
            . htmlspecialchars($backLabel, ENT_QUOTES, 'UTF-8')
            . '</span></a>';
    }
    echo '<a class="inv-btn inv-btn-home" data-ame-nav-home="1" href="'
        . htmlspecialchars($homeHref, ENT_QUOTES, 'UTF-8')
        . '" title="'
        . htmlspecialchars($homeLabel, ENT_QUOTES, 'UTF-8')
        . '"><span aria-hidden="true">⌂</span><span>'
        . htmlspecialchars($homeLabel, ENT_QUOTES, 'UTF-8')
        . '</span></a>';
    echo '</span>';
}