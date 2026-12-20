<?php
/**
 * কাস্টমার-ক্রয় পার্টি রেজোলিউশন স্মোক (CLI, DB ছাড়া)।
 * Usage: php tools/test_purchase_customer_party.php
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

$ok('ame_purchase_resolve_party_customer_id exists', function_exists('ame_purchase_resolve_party_customer_id'));
$ok('ame_purchase_protect_customer_balance exists', function_exists('ame_purchase_protect_customer_balance'));
$ok('ame_purchase_customer_ids_for_supplier exists', function_exists('ame_purchase_customer_ids_for_supplier'));

$proc = file_get_contents($root . '/modules/purchase/process_purchase.php') ?: '';
$ok('process uses resolve_party_customer_id', str_contains($proc, 'ame_purchase_resolve_party_customer_id'));
$ok('post_commit_supplier_ledger after commit', str_contains($proc, 'ame_purchase_post_commit_supplier_ledger'));
$ok('no running_rebuild inside transaction', !preg_match('/begin_transaction[\s\S]*ame_running_rebuild_supplier/s', $proc));
$ok('customer path uses protect only', str_contains($proc, 'ame_purchase_protect_customer_balance'));
$ok('stamp invariant helper', function_exists('ame_purchase_assert_memo_stamp_invariant'));

$add = file_get_contents($root . '/modules/purchase/add.php') ?: '';
$ok('add.php blocks submit without customer_id in customer mode', str_contains($add, "selectedPartyType === 'customer'") && str_contains($add, 'selectedCustomerId'));
$ok('stale 10.98.495 note removed', !str_contains($add, '১০.৯৮.৪৯৫') && !str_contains($add, '10.98.495'));

$lock = file_get_contents($root . '/assets/css/purchase-desk-lock.css') ?: '';
$ok('purchase-desk-lock shows customer adj boxes', str_contains($lock, 'ame-pc-cust-adj-box') && !preg_match('/ame-pc-cust-adj-box\s*\{[^}]*display:\s*none/s', $lock));

echo "\nIntegration note (1082): customer = stamp/protect; supplier = stamp only in txn; optional FIFO allocate post-commit.\n";

exit($failures > 0 ? 1 : 0);