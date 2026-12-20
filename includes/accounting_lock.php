<?php
/**
 * Money files Easy Update must not overwrite.
 * UI/zoom/tools may still update. Unlock only with ACCOUNTING_UNLOCK.txt on the live server.
 */

function ame_accounting_lock_root(): string
{
    return dirname(__DIR__);
}

function ame_accounting_unlocked(?string $liveRoot = null): bool
{
    if (defined('AME_ACCOUNTING_UNLOCK') && AME_ACCOUNTING_UNLOCK) {
        return true;
    }
    $env = getenv('AME_ACCOUNTING_UNLOCK');
    if ($env === '1' || strtolower((string) $env) === 'true' || strtolower((string) $env) === 'yes') {
        return true;
    }
    $root = $liveRoot !== null && $liveRoot !== ''
        ? rtrim(str_replace('\\', '/', $liveRoot), '/')
        : ame_accounting_lock_root();
    return is_file($root . '/ACCOUNTING_UNLOCK.txt');
}

/** @return list<string> */
function ame_accounting_lock_prefixes(): array
{
    return [
        'modules/accounts/',
        'includes/sales/',
    ];
}

/** @return list<string> */
function ame_accounting_lock_files(): array
{
    $files = [
        'ACCOUNTING_LOCK.txt',
        'includes/party_amount_shield.php',
        'includes/pre_domain_amount_restore.php',
        'includes/pre_domain_party_amounts.json',
        'modules/sales/process_sale.php',
        'modules/sales/sale_inventory.php',
        'modules/sales/sale_common.php',
    ];
    $lock = ame_accounting_lock_root() . '/ACCOUNTING_LOCK.txt';
    if (is_file($lock)) {
        foreach (preg_split('/\R/', (string) file_get_contents($lock)) ?: [] as $line) {
            if (preg_match('#^- ([A-Za-z0-9_./-]+)$#', trim((string) $line), $m)) {
                $path = str_replace('\\', '/', $m[1]);
                if ($path !== '' && !str_ends_with($path, '/')) {
                    $files[] = $path;
                }
            }
        }
    }
    return array_values(array_unique($files));
}

function ame_accounting_lock_protects(string $rel, ?string $liveRoot = null): bool
{
    $rel = str_replace('\\', '/', ltrim($rel, '/'));
    if (str_starts_with($rel, 'public_html/')) {
        $rel = substr($rel, strlen('public_html/'));
    }
    if ($rel === '' || str_contains($rel, '..')) {
        return false;
    }
    if ($rel === 'includes/accounting_lock.php' || $rel === 'includes/easy_update_functions.php') {
        return false;
    }
    if (ame_accounting_unlocked($liveRoot)) {
        return false;
    }
    foreach (ame_accounting_lock_prefixes() as $prefix) {
        if ($rel === rtrim($prefix, '/') || str_starts_with($rel, $prefix)) {
            return true;
        }
    }
    return in_array($rel, ame_accounting_lock_files(), true);
}
