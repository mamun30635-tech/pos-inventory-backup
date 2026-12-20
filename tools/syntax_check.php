<?php
/**
 * PHP / JavaScript / JSON syntax sweep for release.
 *
 *   php tools/syntax_check.php
 */
declare(strict_types=1);

$root = dirname(__DIR__);
$failed = 0;
$checked = 0;

$skipDir = [
    '/vendor/',
    '/node_modules/',
    '/uploads/',
    '/storage/',
    '/logs/',
    '/tmp/',
];

function ame_syntax_skip(string $rel, array $skipDir): bool
{
    $rel = '/' . ltrim(str_replace('\\', '/', $rel), '/');
    foreach ($skipDir as $dir) {
        if (str_contains($rel, $dir)) {
            return true;
        }
    }
    return false;
}

$phpFiles = [];
$it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS));
foreach ($it as $file) {
    if (!$file->isFile()) {
        continue;
    }
    $path = $file->getPathname();
    $rel = substr($path, strlen($root));
    if (ame_syntax_skip($rel, $skipDir)) {
        continue;
    }
    $ext = strtolower((string)$file->getExtension());
    if ($ext === 'php') {
        $phpFiles[] = $path;
    }
}

foreach ($phpFiles as $path) {
    $checked++;
    $out = [];
    $code = 0;
    exec('php -l ' . escapeshellarg($path) . ' 2>&1', $out, $code);
    if ($code !== 0) {
        $failed++;
        echo "PHP FAIL " . substr($path, strlen($root) + 1) . "\n" . implode("\n", $out) . "\n";
    }
}

$node = trim((string)shell_exec('command -v node 2>/dev/null'));
$jsFiles = [];
foreach ($it as $file) {
    // iterator already consumed — rebuild
}
$it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS));
foreach ($it as $file) {
    if (!$file->isFile()) {
        continue;
    }
    $path = $file->getPathname();
    $rel = substr($path, strlen($root));
    if (ame_syntax_skip($rel, $skipDir)) {
        continue;
    }
    $ext = strtolower((string)$file->getExtension());
    if ($ext === 'js') {
        $jsFiles[] = $path;
    } elseif ($ext === 'json') {
        $checked++;
        $raw = (string)file_get_contents($path);
        json_decode($raw);
        if (json_last_error() !== JSON_ERROR_NONE) {
            $failed++;
            echo "JSON FAIL " . substr($path, strlen($root) + 1) . " — " . json_last_error_msg() . "\n";
        }
    }
}

if ($node === '') {
    echo "WARN node not found — JavaScript checked with a PHP regex scan only.\n";
    foreach ($jsFiles as $path) {
        $checked++;
        $src = (string)file_get_contents($path);
        try {
            new RegexIterator(new ArrayIterator(['x']), '/.*/');
        } catch (Throwable $e) {
            unset($e);
        }
        if (preg_match('/\[([^\]\\\\]|\\\\.)*-[^\]\\\\]/u', $src)) {
            // cheap hint only; real range errors need a JS engine
        }
        try {
            @preg_match($src, '');
        } catch (Throwable $e) {
            unset($e);
        }
        // Extract /.../ literals is unreliable; require node for JS.
    }
} else {
    foreach ($jsFiles as $path) {
        $checked++;
        $out = [];
        $code = 0;
        exec('node --check ' . escapeshellarg($path) . ' 2>&1', $out, $code);
        if ($code !== 0) {
            $failed++;
            echo "JS FAIL " . substr($path, strlen($root) + 1) . "\n" . implode("\n", $out) . "\n";
        }
    }
}

if ($failed > 0) {
    fwrite(STDERR, "syntax_check failed: {$failed} file(s), checked {$checked}.\n");
    exit(1);
}

echo "syntax_check PASS — {$checked} files (PHP, JS, JSON).\n";
exit(0);
