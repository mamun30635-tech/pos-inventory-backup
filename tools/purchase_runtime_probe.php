<?php
/**
 * ক্রয় runtime + ডায়াগনস্টিক ডিপ্লয় যাচাই — কোনো গোপন তথ্য নেই; ব্রাউজারে খুলে দেখুন।
 */
declare(strict_types=1);

header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store');

$root = dirname(__DIR__);
$versionFile = $root . '/VERSION.txt';
$appVersion = is_file($versionFile) ? trim((string)file_get_contents($versionFile)) : 'unknown';

foreach ([
    $root . '/includes/purchase_process_runtime.php',
    $root . '/modules/purchase/purchase_process_runtime.php',
    $root . '/modules/purchase/purchase_diag_inc.php',
] as $ppr) {
    if (is_file($ppr)) {
        require_once $ppr;
    }
}
if (function_exists('ame_purchase_runtime_ensure_polyfills')) {
    ame_purchase_runtime_ensure_polyfills();
}

$checks = [
    'ame_purchase_ajax_commit_context' => function_exists('ame_purchase_ajax_commit_context'),
    'ame_purchase_process_install_guard' => function_exists('ame_purchase_process_install_guard'),
    'ame_purchase_process_uncaught' => function_exists('ame_purchase_process_uncaught'),
    'ame_purchase_respond_success' => function_exists('ame_purchase_respond_success'),
    'ame_purchase_resolve_party_customer_id' => function_exists('ame_purchase_resolve_party_customer_id'),
    'ame_purchase_guard_recover_from_exception' => function_exists('ame_purchase_guard_recover_from_exception'),
    'ame_purchase_enrich_client_payload' => function_exists('ame_purchase_enrich_client_payload'),
    'ame_purchase_error_monitor_payload' => function_exists('ame_purchase_error_monitor_payload'),
];

$runtimeVer = defined('AME_PURCHASE_RUNTIME_VERSION') ? (string)AME_PURCHASE_RUNTIME_VERSION : 'missing';
$modulesShim = is_file($root . '/modules/purchase/purchase_process_runtime.php');
$includesShim = is_file($root . '/includes/purchase_process_runtime.php');
$diagInc = is_file($root . '/modules/purchase/purchase_diag_inc.php');
$addPhp = is_file($root . '/modules/purchase/add.php');
$addHasErrAlert = false;
$addHasTraceHeader = false;
$addSrc = '';
$addPath = $root . '/modules/purchase/add.php';
if (is_file($addPath)) {
    $addSrc = (string)file_get_contents($addPath);
    $addHasErrAlert = str_contains($addSrc, 'amePcPurchaseErrAlert');
    $addHasTraceHeader = str_contains($addSrc, 'X-Purchase-Trace-Id');
}
$processNew = false;
$processPath = $root . '/modules/purchase/process_purchase.php';
if (is_file($processPath)) {
    $src = (string)file_get_contents($processPath);
    $processNew = str_contains($src, 'purchase_diag_inc.php')
        && str_contains($src, 'ame_purchase_runtime_ensure_polyfills')
        && str_contains($src, "dirname(__DIR__, 2) . '/includes/purchase_process_runtime.php'");
}

$addHasNetGuard = $addHasErrAlert && str_contains($addSrc, 'amePcIsRealNetworkError');
$shutdownGuard = function_exists('ame_purchase_shutdown_json_guard');
$runtimeOk = $runtimeVer === '10.98.1088';
$allOk = $modulesShim && $includesShim && $diagInc && $addPhp && $addHasErrAlert && $addHasTraceHeader && $addHasNetGuard && $shutdownGuard && $processNew
    && $runtimeOk;
foreach ($checks as $pass) {
    $allOk = $allOk && $pass;
}

$issues = [];
if ($runtimeVer !== '10.98.1088') {
    $issues[] = 'AME_PURCHASE_RUNTIME_VERSION ১০.৯৮.১০৮৮ নয় (ক্রয় স্ট্যাক; অ্যাপ ভার্সন আলাদা: ' . $appVersion . ')';
}
if (!$addHasErrAlert || !$addHasTraceHeader || !$addHasNetGuard) {
    $issues[] = 'modules/purchase/add.php পুরনো — amePcPurchaseErrAlert + amePcIsRealNetworkError + single body read (১০৮৬)';
}
if (!$shutdownGuard) {
    $issues[] = 'ame_purchase_shutdown_json_guard নেই — purchase_diag_inc.php (১০৮৬) ওভাররাইট করুন';
}
if (!$diagInc) {
    $issues[] = 'modules/purchase/purchase_diag_inc.php নেই';
}
if (!$processNew) {
    $issues[] = 'process_purchase.php bootstrap পুরনো — purchase_diag_inc লোড চাই';
}

$hint = $allOk
    ? 'সব ঠিক — add.php তে ?trace=test123 দিয়ে সম্পন্ন চাপলে alert-এ code/stage/error_id/hint_bn দেখাবে।'
    : implode(' | ', $issues ?: ['ওভাররাইট: add.php, process_purchase, উভয় runtime, purchase_diag_inc, purchase_functions, probe, config, VERSION (১০.৯৮.১০৮৬ PURCHASE_COMPLETE জিপ)']);

echo json_encode([
    'ok' => $allOk,
    'app_version' => $appVersion,
    'purchase_runtime_version' => $runtimeVer,
    'expected_runtime' => '10.98.1087',
    'shutdown_json_guard' => $shutdownGuard,
    'add_net_error_guard_js' => $addHasNetGuard,
    'diag_inc' => $diagInc,
    'add_php' => $addPhp,
    'add_err_alert_js' => $addHasErrAlert,
    'add_trace_header_js' => $addHasTraceHeader,
    'shim_modules' => $modulesShim,
    'shim_includes' => $includesShim,
    'process_purchase_bootstrap' => $processNew,
    'functions' => $checks,
    'issues' => $issues,
    'hint' => $hint,
    'hint_bn' => $hint,
    'probe_doc' => 'স্ক্রিনশট পাঠান: ok, app_version, add_err_alert_js, issues ব্লক',
], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);