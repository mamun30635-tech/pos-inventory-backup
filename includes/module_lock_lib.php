<?php
/**
 * MODULE_LOCK.txt পার্স — git চেক ও Easy Update সিল দুটোতেই একই তালিকা।
 */
declare(strict_types=1);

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

/** @return array{dirs: list<string>, files: list<string>} */
function ame_module_lock_parse(string $text): array
{
    $dirs = [];
    $files = [];
    foreach (preg_split('/\R/', $text) ?: [] as $line) {
        if (!preg_match('#^- ([A-Za-z0-9_./-]+)$#', trim($line), $m)) {
            continue;
        }
        $path = ame_module_lock_normalize($m[1]);
        if ($path === '') {
            continue;
        }
        if (str_ends_with($path, '/')) {
            $dirs[$path] = true;
        } else {
            $files[$path] = true;
        }
    }
    return ['dirs' => array_keys($dirs), 'files' => array_keys($files)];
}

/** @return list<string> */
function ame_module_lock_parse_unlock(string $text): array
{
    $out = [];
    foreach (preg_split('/\R/', $text) ?: [] as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#')) {
            continue;
        }
        $line = (string)preg_replace('/^- /', '', $line);
        $path = ame_module_lock_normalize($line);
        if ($path !== '') {
            $out[] = $path;
        }
    }
    return $out;
}

/** @param array{dirs: list<string>, files: list<string>} $locks */
function ame_module_lock_unlock_is_specific(string $unlock, array $locks): bool
{
    $unlock = ame_module_lock_normalize($unlock);
    if ($unlock === '') {
        return false;
    }
    if (in_array($unlock, $locks['files'], true) || in_array($unlock, $locks['dirs'], true)) {
        return true;
    }
    $inside = 0;
    $covers = 0;
    foreach ($locks['dirs'] as $dir) {
        if (str_starts_with($unlock, $dir)) {
            $inside++;
        } elseif (str_starts_with($dir, $unlock)) {
            $covers++;
        }
    }
    if ($covers > 0) {
        return false;
    }
    if ($inside === 1) {
        return true;
    }
    foreach ($locks['files'] as $file) {
        if ($file === $unlock) {
            return true;
        }
    }
    return false;
}

/** @param array{dirs: list<string>, files: list<string>} $locks */
function ame_module_lock_is_protected(string $path, array $locks): bool
{
    $path = ame_module_lock_normalize($path);
    if ($path === '' || str_ends_with($path, '/')) {
        return false;
    }
    if (in_array($path, $locks['files'], true)) {
        return true;
    }
    foreach ($locks['dirs'] as $dir) {
        if (str_starts_with($path, $dir)) {
            return true;
        }
    }
    return false;
}

/** @return list<string> */
function ame_module_lock_violations(array $paths, array $locks, array $unlocks): array
{
    $bad = [];
    foreach ($paths as $path) {
        $norm = ame_module_lock_normalize((string)$path);
        if ($norm === 'MODULE_UNLOCK.txt') {
            $bad[] = $norm;
            continue;
        }
        if (!ame_module_lock_is_protected($norm, $locks)) {
            continue;
        }
        $open = false;
        foreach ($unlocks as $unlock) {
            $unlock = ame_module_lock_normalize($unlock);
            if ($unlock === $norm) {
                $open = true;
                break;
            }
            if (str_ends_with($unlock, '/') && str_starts_with($norm, $unlock)) {
                $open = true;
                break;
            }
        }
        if (!$open) {
            $bad[] = $norm;
        }
    }
    return array_values(array_unique($bad));
}

function ame_module_lock_root(): string
{
    return dirname(__DIR__);
}

function ame_module_lock_file(): string
{
    return ame_module_lock_root() . '/MODULE_LOCK.txt';
}

/** @return array{dirs: list<string>, files: list<string>, unlocks: list<string>} */
function ame_module_lock_state(?string $root = null): array
{
    $root = $root ?? ame_module_lock_root();
    $text = is_file($root . '/MODULE_LOCK.txt') ? (string)file_get_contents($root . '/MODULE_LOCK.txt') : '';
    $locks = ame_module_lock_parse($text);
    $unlocks = is_file($root . '/MODULE_UNLOCK.txt')
        ? ame_module_lock_parse_unlock((string)file_get_contents($root . '/MODULE_UNLOCK.txt'))
        : [];
    return ['dirs' => $locks['dirs'], 'files' => $locks['files'], 'unlocks' => $unlocks];
}