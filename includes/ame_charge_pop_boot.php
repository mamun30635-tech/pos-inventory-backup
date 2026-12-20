<?php
/**
 * 10.98.1365 — boot; পণ্য স্পিড + desktop-site parity
 */
if (defined('AME_CHARGE_POP_BOOT')) {
    return;
}
define('AME_CHARGE_POP_BOOT', '10.98.1372');

if (PHP_SAPI === 'cli' || headers_sent()) {
    return;
}

if (!function_exists('ame_charge_pop_boot_inject')) {
    function ame_charge_pop_boot_inject(string $html): string
    {
        if ($html === '' || stripos($html, 'ameChargePopBootCss') !== false) {
            return $html;
        }
        $isPos = stripos($html, 'ame-pos-terminal-page') !== false
            || stripos($html, 'ame-sale-desk') !== false
            || stripos($html, 'id="ameCustomerSuggestModal"') !== false
            || stripos($html, "id='ameCustomerSuggestModal'") !== false;
        if (!$isPos) {
            return $html;
        }
        $v = defined('AME_ASSET_VERSION') ? rawurlencode((string) AME_ASSET_VERSION) : '10.98.1372';
        $tags = "\n<link rel=\"stylesheet\" href=\"/assets/css/ame-charge-pop.css?v={$v}\" id=\"ameChargePopBootCss\">\n"
            . "<script src=\"/assets/js/ame-desktop-site.js?v={$v}\" id=\"ameDesktopSiteBootJs\"></script>\n"
            . "<script src=\"/assets/js/ame-charge-pop.js?v={$v}\" defer id=\"ameChargePopBootJs\"></script>\n";
        if (stripos($html, '</body>') !== false) {
            return preg_replace('/<\/body>/i', $tags . '</body>', $html, 1) ?? ($html . $tags);
        }
        return $html . $tags;
    }
}

if (!defined('AME_CHARGE_POP_OB')) {
    define('AME_CHARGE_POP_OB', 1);
    ob_start('ame_charge_pop_boot_inject');
}
