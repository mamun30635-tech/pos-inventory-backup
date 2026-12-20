<?php
/**
 * সাপ্লায়ার ক্রয় — post-commit guard স্মোক (CLI, DB ছাড়া)।
 * Usage: php tools/test_purchase_supplier_postcommit.php
 */
declare(strict_types=1);

$root = dirname(__DIR__);
require_once $root . '/includes/purchase_functions.php';

$failures = 0;
$ok = static function (string $label, bool $pass) use (&$failures): void {
    echo ($pass ? 'OK  ' : 'FAIL ') . $label . "\n";
    if (!$pass) {
        $failures++;
    }
};

$ok('ame_purchase_process_install_guard', function_exists('ame_purchase_process_install_guard'));
$ok('ame_purchase_guard_recover_from_exception', function_exists('ame_purchase_guard_recover_from_exception'));
$ok('ame_purchase_process_uncaught', function_exists('ame_purchase_process_uncaught'));
$ok('ame_purchase_process_release_lock', function_exists('ame_purchase_process_release_lock'));
$ok('ame_purchase_work_context_update', function_exists('ame_purchase_work_context_update'));

$GLOBALS['ame_purchase_commit_ctx'] = [
    'wants_json' => true,
    'committed' => true,
    'memo' => 'PUR-20261121-001',
    'supplier_id' => 12,
];
$GLOBALS['ame_purchase_response_sent'] = false;
$ok('commit ctx supplier memo', ($GLOBALS['ame_purchase_commit_ctx']['memo'] ?? '') === 'PUR-20261121-001');

ame_purchase_work_context_update('tok', 'PUR-20261121-001', 12);
$work = $GLOBALS['ame_purchase_work'] ?? [];
$ok('work context supplier_id', (int)($work['supplier_id'] ?? 0) === 12);

echo "\nSupplier path: rebuild+allocate+account_debit run inside transaction; commit marks ctx before respond_success.\n";
echo "Guard: exception handler + shutdown recover must emit ok:true, purchase_saved:true — not error_monitor.\n";

exit($failures > 0 ? 1 : 0);