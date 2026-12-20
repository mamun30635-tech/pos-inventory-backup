<?php
/**
 * Family module v2 page shell — left nav, top bar, assets (10.98.1071).
 */

function fam_shell_asset_ver(): string
{
    return esc_html($GLOBALS['sys_version'] ?? AME_ASSET_VERSION);
}

function fam_shell_open(string $title, string $lead = ''): void
{
    $fam_nav_here = fam_here();
    $desk = fam_desk_key();
    $role = fam_role();
    $title = tx($title);
    $lead = $lead !== '' ? tx($lead) : '';
    $shop = function_exists('shop_name') ? shop_name() : t('fam_brand_title');
    $v = fam_shell_asset_ver();
    echo '<link rel="stylesheet" href="/assets/css/family.css?v=' . $v . '">';
    echo '<link rel="stylesheet" href="/assets/css/family-theme.css?v=' . $v . '">';
    echo '<link rel="stylesheet" href="/assets/css/family-desks.818.css?v=' . $v . '">';
    if ($desk === 'contacts') {
        echo '<link rel="stylesheet" href="/assets/css/family-contacts.css?v=' . $v . '">';
    }
    if ($desk === 'library' || $desk === 'read') {
        echo '<link rel="stylesheet" href="/assets/css/family-os.817.css?v=' . $v . '">';
        echo '<link rel="stylesheet" href="/assets/css/library-desk.css?v=' . $v . '">';
    }
    $appClass = 'fam-app' . ($desk === 'contacts' ? ' fc-contacts-page' : '');
    echo '<div class="' . esc_attr($appClass) . '" id="famApp" data-lang="' . esc_html(current_lang()) . '" data-desk="' . esc_attr($desk) . '" data-desk-lock="' . esc_attr($desk) . '">';
    require __DIR__ . '/_nav.php';
    echo '<div class="fam-main">';
    echo '<header class="fam-top">';
    echo '<div class="fam-top-l"><p class="fam-kicker">' . esc_html($shop) . ' · ' . esc_html(t('fam_page_kicker')) . '</p><h1>' . esc_html($title) . '</h1>';
    if ($lead !== '') {
        echo '<p class="fam-lead">' . esc_html($lead) . '</p>';
    }
    echo '</div><div class="fam-top-r">';
    echo '<form class="fam-q" action="/modules/family/search.php" method="get"><input name="q" placeholder="' . esc_html(t('fam_search_ph')) . '" value="' . esc_html($_GET['q'] ?? '') . '"><button class="fam-q-btn" type="submit">' . esc_html(t('fam_search_btn')) . '</button></form>';
    echo '<button type="button" class="fam-ghost" id="famThemeBtn" title="' . esc_html(t('fam_theme')) . '">◐</button>';
    echo '<span class="fam-role">' . esc_html(ame_word($role['role'])) . '</span>';
    echo '</div></header>';
    echo fam_flash();
}

function fam_shell_close(): void
{
    echo '</div></div>';
    echo '<script src="/assets/js/family.js?v=' . fam_shell_asset_ver() . '"></script>';
}