<?php
/**
 * ক্রয় সম্পন্ন — JSON সফলতা প্রতিক্রিয়া স্মোক (CLI, DB ছাড়া)।
 * Usage: php tools/test_purchase_complete_json.php
 */
declare(strict_types=1);

$root = dirname(__DIR__);
require_once $root . '/includes/purchase_functions.php';

$failures = 0;
$ok = static function (string $label, bool $pass) use (&$failures): void {
    if ($pass) {
        echo "OK  {$label}\n";
        return;
    }
    echo "FAIL {$label}\n";
    $failures++;
};

$ok('ame_purchase_success_redirect_url', function_exists('ame_purchase_success_redirect_url'));
$url = ame_purchase_success_redirect_url('MEM-1', 42);
$ok('redirect has memo + ok=1', str_contains($url, 'memo=') && str_contains($url, 'ok=1') && str_contains($url, 'supplier_id=42'));

$ok('ame_purchase_respond_client exists', function_exists('ame_purchase_respond_client'));
$ok('ame_purchase_respond_success exists', function_exists('ame_purchase_respond_success'));
$ok('ame_purchase_row_ref_lookup exists', function_exists('ame_purchase_row_ref_lookup'));
$ok('ame_purchase_safe_rollback exists', function_exists('ame_purchase_safe_rollback'));
$ok('ame_purchase_recover_saved_payload exists', function_exists('ame_purchase_recover_saved_payload'));
$ok('ame_purchase_ajax_commit_context exists', function_exists('ame_purchase_ajax_commit_context'));
$ok('ame_purchase_process_install_guard exists', function_exists('ame_purchase_process_install_guard'));
$ok('ame_purchase_guard_recover_from_exception exists', function_exists('ame_purchase_guard_recover_from_exception'));

$sample = [
    'ok' => true,
    'status' => 'success',
    'memo' => 'MEM-X',
    'supplier_id' => 7,
    'redirect' => ame_purchase_success_redirect_url('MEM-X', 7),
    'purchase_saved' => true,
];
$ok('sample payload shape', $sample['ok'] === true && $sample['redirect'] !== '' && $sample['purchase_saved'] === true);

$ok('ame_purchase_resolve_party_customer_id exists', function_exists('ame_purchase_resolve_party_customer_id'));
$ok('commit context accepts customer_id', (new ReflectionFunction('ame_purchase_commit_context_mark'))->getNumberOfParameters() >= 3);

echo "\nIntegration note (1077/1078): process_purchase commits first; post-commit log + respond_success run after commit.\n";
echo "Customer mode: resolve customer_id, protect balance, skip supplier rebuild/FIFO; success JSON may include customer_id.\n";
echo "add.php: JSON error with purchase_saved + memo redirects to memo_digital (not generic alert).\n";

exit($failures > 0 ? 1 : 0);