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

@set_time_limit(120);
$root = dirname(__DIR__, 2);
$index = ame_easy_update_project_file_index($root);
$text = ame_easy_update_project_file_index_text($index);

try {
    log_activity('Engine Room File Map Download', 'Settings', (int)($index['total'] ?? 0) . ' files');
} catch (Throwable $e) {
}

if (session_status() === PHP_SESSION_ACTIVE) {
    session_write_close();
}

$name = 'aponshop_file_map_v' . preg_replace('/[^\d.]/', '', (string)($index['version'] ?? '0')) . '.txt';
header('Content-Type: text/plain; charset=UTF-8');
header('Content-Disposition: attachment; filename="' . $name . '"');
header('Cache-Control: no-store');
echo $text;
exit();