<?php
/** In-module left navigation (v2 shell). Expects $fam_nav_here from _shell.php */
$fam_nav_here = $fam_nav_here ?? fam_here();
echo '<aside class="fam-rail" id="famRail" aria-label="' . esc_attr(t('fam_brand_title')) . '">';
echo '<div class="fam-rail-brand"><span>' . esc_html(t('fam_brand_kicker')) . '</span><b>' . esc_html(t('fam_brand_title')) . '</b></div>';
foreach (fam_nav() as $gid => $g) {
    echo '<div class="fam-nav-g" data-g="' . esc_html((string)$gid) . '"><em>' . esc_html($g['label']) . '</em>';
    foreach ($g['items'] as $it) {
        $base = basename(parse_url($it['href'], PHP_URL_PATH) ?: $it['href']);
        $on = str_contains($fam_nav_here, $base) ? ' on' : '';
        $itemKey = pathinfo($base, PATHINFO_FILENAME);
        echo '<a class="fam-nav-a' . $on . '" data-item="' . esc_html($itemKey) . '" href="' . esc_html($it['href']) . '">'
            . '<span class="fam-nav-ico" aria-hidden="true">' . esc_html($it['icon'] ?? '') . '</span>'
            . '<span class="fam-nav-lab">' . esc_html($it['label']) . '</span>'
            . '</a>';
    }
    echo '</div>';
}
echo '</aside>';