<?php
require_once '../../includes/config.php';
require_once '../../includes/easy_update_functions.php';

admin_only();
if (function_exists('ame_require_owner_platform_tools')) {
    ame_require_owner_platform_tools();
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Location: easy_update.php');
    exit();
}

csrf_verify();

$folder = trim((string)($_POST['folder_rel'] ?? ''));
$fileName = trim((string)($_POST['file_name'] ?? ''));
$combined = trim((string)($_POST['target_path'] ?? ''));

$relBuilt = ame_easy_update_build_rel_path($folder, $fileName, $combined);
if ($relBuilt === null) {
    header('Location: easy_update.php?dl_error=' . rawurlencode('ফোল্ডার ও ফাইলের নাম দিন, অথবা এক লাইনে পূর্ণ পাথ লিখুন।'));
    exit();
}

$root = dirname(__DIR__, 2);
$prep = ame_easy_update_prepare_file_download($root, $relBuilt);
if (empty($prep['ok'])) {
    header('Location: easy_update.php?dl_error=' . rawurlencode((string)($prep['message'] ?? 'ডাউনলোড ব্যর্থ।')));
    exit();
}

$path = (string)$prep['path'];
$name = (string)($prep['name'] ?? basename($relBuilt));
$mime = (string)($prep['mime'] ?? 'application/octet-stream');
$size = (int)($prep['size'] ?? 0);

try {
    log_activity('Engine Room File Download', 'Settings', $relBuilt . ' (' . $size . ' bytes)');
} catch (Throwable $e) {
}

if (session_status() === PHP_SESSION_ACTIVE) {
    session_write_close();
}

header('Content-Type: ' . $mime);
header('Content-Disposition: attachment; filename="' . str_replace('"', '', $name) . '"');
header('Content-Length: ' . $size);
header('Cache-Control: no-store, no-cache, must-revalidate');
header('Pragma: no-cache');
header('X-Robots-Tag: noindex');

$fp = @fopen($path, 'rb');
if (!$fp) {
    header('Location: easy_update.php?dl_error=' . rawurlencode('ফাইল খোলা যায়নি।'));
    exit();
}

while (!feof($fp)) {
    $chunk = fread($fp, 1024 * 512);
    if ($chunk === false) {
        break;
    }
    echo $chunk;
}
fclose($fp);
exit();