<?php
/**
 * 10.98.1089 — ক্রয় মূল্য UI: একই ৳ ফরম্যাট ও ERP স্টাইল অ্যাসেট।
 * হিসাব/ব্যাল্যান্স লজিক এখানে নেই।
 */

if (!function_exists('ame_purchase_format_money')) {
  /**
   * @param float $amount মুদ্রা মান (চিহ্ন ছাড়া ইনপুটের জন্য $withSymbol = false)
   */
    function ame_purchase_format_money(float $amount, bool $withSymbol = true): string
    {
        $neg = $amount < -0.009;
        $abs = abs($amount);
        $body = number_format($abs, 2, '.', ',');
        $sym = $withSymbol ? '৳' : '';

        return ($neg ? '−' : '') . $sym . $body;
    }
}

if (!function_exists('ame_purchase_price_assets')) {
    /** @param bool $syncJs true = add.php ইনলাইন স্ক্রিপ্টের আগে লোড */
    function ame_purchase_price_assets(bool $syncJs = false): void
    {
        $v = defined('AME_ASSET_VERSION') ? (string) AME_ASSET_VERSION : '10.98.1089';
        $ve = htmlspecialchars($v, ENT_QUOTES, 'UTF-8');
        echo '<link rel="stylesheet" href="/assets/css/purchase-price-system.css?v=' . $ve . '">' . "\n";
        if ($syncJs) {
            echo '<script src="/assets/js/purchase-price-format.js?v=' . $ve . '"></script>' . "\n";
        } else {
            echo '<script src="/assets/js/purchase-price-format.js?v=' . $ve . '" defer></script>' . "\n";
        }
    }
}