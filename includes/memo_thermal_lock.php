<?php
/**
 * 80mm/58mm মেমো হেডার — চিরস্থায়ী লক।
 * প্রথম সহজ আপডেটে ছোট হেডার বসে, তারপর এই ফাইলগুলো আর ওভাররাইট হয় না।
 * খুলতে সার্ভার রুটে MEMO_THERMAL_UNLOCK.txt; কাজ শেষে মুছুন।
 */

function ame_memo_thermal_lock_root(): string
{
    return dirname(__DIR__);
}

function ame_memo_thermal_unlocked(?string $liveRoot = null): bool
{
    if (defined('AME_MEMO_THERMAL_UNLOCK') && AME_MEMO_THERMAL_UNLOCK) {
        return true;
    }
    $env = getenv('AME_MEMO_THERMAL_UNLOCK');
    if ($env === '1' || strtolower((string) $env) === 'true' || strtolower((string) $env) === 'yes') {
        return true;
    }
    $root = $liveRoot !== null && $liveRoot !== ''
        ? rtrim(str_replace('\\', '/', $liveRoot), '/')
        : ame_memo_thermal_lock_root();
    return is_file($root . '/MEMO_THERMAL_UNLOCK.txt');
}

function ame_memo_thermal_sealed(?string $root = null): bool
{
    $root = $root !== null && $root !== ''
        ? rtrim(str_replace('\\', '/', $root), '/')
        : ame_memo_thermal_lock_root();
    return is_file($root . '/MEMO_THERMAL_SEAL.txt');
}

/** @return list<string> */
function ame_memo_thermal_locked_files(): array
{
    return [
        'MEMO_THERMAL_LOCK.txt',
        'assets/css/invoice-print-fix.css',
        'assets/css/memo-clear.css',
        'assets/js/ame-memo-file.js',
    ];
}

function ame_memo_thermal_lock_rel(string $rel): string
{
    $rel = str_replace('\\', '/', ltrim($rel, '/'));
    if (str_starts_with($rel, 'public_html/')) {
        $rel = substr($rel, strlen('public_html/'));
    }
    return $rel;
}

function ame_memo_thermal_lock_matches(string $rel): bool
{
    $rel = ame_memo_thermal_lock_rel($rel);
    if ($rel === 'includes/memo_thermal_lock.php' || $rel === 'includes/easy_update_functions.php') {
        return false;
    }
    return in_array($rel, ame_memo_thermal_locked_files(), true);
}

function ame_memo_thermal_lock_protects(string $rel, ?string $liveRoot = null): bool
{
    if (ame_memo_thermal_unlocked($liveRoot)) {
        return false;
    }
    if (!ame_memo_thermal_lock_matches($rel)) {
        return false;
    }
    return ame_memo_thermal_sealed($liveRoot);
}

function ame_memo_thermal_lock_seal(string $root): void
{
    $root = rtrim(str_replace('\\', '/', $root), '/');
    if ($root === '' || ame_memo_thermal_unlocked($root)) {
        return;
    }
    @file_put_contents(
        $root . '/MEMO_THERMAL_SEAL.txt',
        "80mm memo header sealed. Easy Update will not replace compact thermal CSS/JS.\n"
        . "To edit: put MEMO_THERMAL_UNLOCK.txt in this folder, then delete it when done.\n"
        . date('c') . "\n"
    );
}
