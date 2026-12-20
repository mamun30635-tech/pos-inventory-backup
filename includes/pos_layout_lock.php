<?php
/**
 * বিক্রয় মডিউল — চিরস্থায়ী লক (10.98.1321+ লেআউট 1316/1320)।
 * সহজ আপডেট sealed থাকলে modules/sales, POS CSS/JS, header/footer POS ব্লক বদলাবে না।
 * ম্যানুয়ালি বদলাতে public_html-এ POS_LAYOUT_UNLOCK.txt রাখুন; শেষে মুছুন।
 */

function ame_pos_layout_lock_root(): string
{
    return dirname(__DIR__);
}

function ame_pos_layout_unlocked(): bool
{
    if (defined('AME_POS_LAYOUT_UNLOCK') && AME_POS_LAYOUT_UNLOCK) {
        return true;
    }
    $env = getenv('AME_POS_LAYOUT_UNLOCK');
    if ($env === '1' || strtolower((string) $env) === 'true' || strtolower((string) $env) === 'yes') {
        return true;
    }
    return is_file(ame_pos_layout_lock_root() . '/POS_LAYOUT_UNLOCK.txt');
}

function ame_pos_layout_sealed(?string $root = null): bool
{
    $root = $root !== null && $root !== ''
        ? rtrim(str_replace('\\', '/', $root), '/')
        : ame_pos_layout_lock_root();
    return is_file($root . '/POS_LAYOUT_SEAL.txt');
}

/** @return list<string> */
function ame_pos_layout_locked_prefixes(): array
{
    return [
        'modules/sales/',
        'includes/sales/',
        'assets/css/pos-',
        'assets/css/ame-pos-',
        'assets/css/ame-sale-',
        'assets/css/sale-',
        'assets/js/pos-',
        'assets/js/ame-pos-',
        'assets/js/ame-sales-',
    ];
}

/** Extra exact files (not covered by a prefix). @return list<string> */
function ame_pos_layout_locked_files(): array
{
    return [
        'assets/js/ame-sale-desk.js',
        'assets/css/ame-sales-pro.css',
        'assets/js/ame-sales-pro.js',
        'assets/css/partner-cost-discount-box.css',
        'assets/js/pos-top-nav-fill.js',
        'assets/css/pos-top-final.css',
        'assets/css/pos-add-boxes.css',
        'assets/css/pos-box-type.css',
        'assets/css/pos-right-center.css',
        'assets/css/pos-skins.css',
        'assets/js/pos-skins.js',
        'assets/js/pos-cart.js',
        'assets/js/pos-payment.js',
        'assets/js/pos-cash-paid.js',
        'assets/js/pos-exchange.js',
        'assets/js/pos-pop-fit.js',
        'assets/css/product-charge-viewport-fix.css',
        'assets/js/charge-viewport-fix.js',
        'partials/header.php',
        'partials/footer.php',
        'modules/sales/search_product.php',
    ];
}

function ame_pos_layout_lock_rel(string $rel): string
{
    $rel = str_replace('\\', '/', ltrim($rel, '/'));
    if (str_starts_with($rel, 'public_html/')) {
        $rel = substr($rel, strlen('public_html/'));
    }
    return $rel;
}

function ame_pos_layout_lock_matches(string $rel): bool
{
    $rel = ame_pos_layout_lock_rel($rel);
    if ($rel === 'includes/pos_layout_lock.php' || $rel === 'includes/easy_update_functions.php') {
        return false;
    }
    foreach (ame_pos_layout_locked_prefixes() as $prefix) {
        if ($rel === rtrim($prefix, '/') || str_starts_with($rel, $prefix)) {
            return true;
        }
    }
    return in_array($rel, ame_pos_layout_locked_files(), true);
}

function ame_pos_layout_lock_protects(string $rel, ?string $liveRoot = null): bool
{
    if (ame_pos_layout_unlocked()) {
        return false;
    }
    if (!ame_pos_layout_lock_matches($rel)) {
        return false;
    }
    return ame_pos_layout_sealed($liveRoot);
}

function ame_pos_layout_lock_seal(string $root): void
{
    $root = rtrim(str_replace('\\', '/', $root), '/');
    if ($root === '' || ame_pos_layout_unlocked()) {
        return;
    }
    @file_put_contents(
        $root . '/POS_LAYOUT_SEAL.txt',
        "Sales module sealed (layout lock 10.98.1321). Easy Update skips modules/sales, POS assets, header/footer, charge fix.\n"
        . "Unlock: POS_LAYOUT_UNLOCK.txt in this folder; delete when finished.\n"
        . "See SALES_MODULE_LAYOUT_LOCK.txt in update ZIP.\n"
        . date('c') . "\n"
    );
}
