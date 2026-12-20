<?php
/**
 * চিরস্থায়ী মডিউল সিল — Easy Update লক করা মডিউল ফোল্ডার আর বদলাবে না।
 * তালিকা: MODULE_LOCK.txt | সিল চালু: MODULE_SEAL.txt
 * এক মডিউল এডিট: MODULE_UNLOCK.txt (কমিট করবেন না)
 */
declare(strict_types=1);

/* Soft-load: Easy Update may copy this file before module_lock_lib.php.
 * Hard require_once fatals mid-apply and rolls back (seen on 10.98.1371). */
if (!function_exists('ame_module_lock_root')) {
    $__ameModuleLockLib = __DIR__ . '/module_lock_lib.php';
    if (is_file($__ameModuleLockLib)) {
        require_once $__ameModuleLockLib;
    }
}

if (!function_exists('ame_module_lock_root')) {
    /** @internal inert stubs until module_lock_lib.php lands */
    function ame_module_lock_root(): string
    {
        return dirname(__DIR__);
    }

    function ame_module_lock_normalize(string $path): string
    {
        $path = str_replace('\\', '/', trim($path));
        $dir = str_ends_with($path, '/');
        $parts = [];
        foreach (explode('/', $path) as $part) {
            if ($part === '' || $part === '.') {
                continue;
            }
            if ($part === '..') {
                array_pop($parts);
                continue;
            }
            $parts[] = $part;
        }
        $out = implode('/', $parts);
        if ($dir && $out !== '') {
            $out .= '/';
        }
        return $out;
    }

    /** @return array{dirs: list<string>, files: list<string>, unlocks: list<string>} */
    function ame_module_lock_state(?string $root = null): array
    {
        return ['dirs' => [], 'files' => [], 'unlocks' => []];
    }

    /** @param array{dirs: list<string>, files: list<string>} $locks */
    function ame_module_lock_is_protected(string $path, array $locks): bool
    {
        return false;
    }
}

function ame_module_seal_root(): string
{
    return ame_module_lock_root();
}

function ame_module_seal_bypassed(): bool
{
    if (defined('AME_MODULE_SEAL_UNLOCK') && AME_MODULE_SEAL_UNLOCK) {
        return true;
    }
    $env = getenv('AME_MODULE_SEAL_UNLOCK');
    if ($env === '1' || strtolower((string)$env) === 'true') {
        return true;
    }
    return is_file(ame_module_seal_root() . '/MODULE_SEAL_UNLOCK.txt');
}

function ame_module_seal_active(?string $root = null): bool
{
    $root = $root !== null && $root !== ''
        ? rtrim(str_replace('\\', '/', $root), '/')
        : ame_module_seal_root();
    return is_file($root . '/MODULE_SEAL.txt');
}

function ame_module_seal_rel(string $rel): string
{
    $rel = ame_module_lock_normalize($rel);
    if (str_starts_with($rel, 'public_html/')) {
        $rel = substr($rel, strlen('public_html/'));
    }
    return $rel;
}

function ame_module_seal_path_unlocked(string $rel, ?string $root = null): bool
{
    $state = ame_module_lock_state($root);
    $rel = ame_module_seal_rel($rel);
    foreach ($state['unlocks'] as $unlock) {
        $unlock = ame_module_lock_normalize($unlock);
        if ($unlock === $rel) {
            return true;
        }
        if (str_ends_with($unlock, '/') && str_starts_with($rel, $unlock)) {
            return true;
        }
    }
    return false;
}

function ame_module_seal_protects(string $rel, ?string $liveRoot = null): bool
{
    if (ame_module_seal_bypassed()) {
        return false;
    }
    $root = $liveRoot !== null && $liveRoot !== '' ? $liveRoot : ame_module_seal_root();
    if (!ame_module_seal_active($root)) {
        return false;
    }
    $rel = ame_module_seal_rel($rel);
    if ($rel === 'includes/module_seal_lock.php'
        || $rel === 'includes/module_lock_lib.php'
        || $rel === 'includes/easy_update_functions.php'
        || $rel === 'MODULE_LOCK.txt') {
        return false;
    }
    if (ame_module_seal_path_unlocked($rel, $root)) {
        return false;
    }
    $locks = ame_module_lock_state($root);
    return ame_module_lock_is_protected($rel, ['dirs' => $locks['dirs'], 'files' => $locks['files']]);
}

function ame_module_seal_install(?string $root = null): void
{
    $root = $root !== null && $root !== ''
        ? rtrim(str_replace('\\', '/', $root), '/')
        : ame_module_seal_root();
    if ($root === '' || ame_module_seal_bypassed()) {
        return;
    }
    $state = ame_module_lock_state($root);
    $body = "Aponshop module seal active.\n"
        . 'Locked folders: ' . count($state['dirs']) . "\n"
        . 'Locked files: ' . count($state['files']) . "\n"
        . "Easy Update skips sealed paths unless MODULE_UNLOCK.txt lists that module.\n"
        . "Remove MODULE_SEAL.txt + MODULE_SEAL_UNLOCK.txt only when rebuilding all modules.\n"
        . date('c') . "\n";
    @file_put_contents($root . '/MODULE_SEAL.txt', $body);
}