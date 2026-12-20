<?php
/**
 * ক্রয় মেমো স্ট্যাম্প গণিত — DB ছাড়া ইনভ্যারিয়েন্ট।
 * Usage: php tools/test_purchase_balance_invariant.php
 */
declare(strict_types=1);

$root = dirname(__DIR__);
require_once $root . '/includes/memo_functions.php';
require_once $root . '/includes/purchase_functions.php';

$failures = 0;
$ok = static function (string $label, bool $pass) use (&$failures): void {
    echo ($pass ? 'OK  ' : 'FAIL ') . $label . "\n";
    if (!$pass) {
        $failures++;
    }
};

$ok('ame_purchase_assert_memo_stamp_invariant exists', function_exists('ame_purchase_assert_memo_stamp_invariant'));
$ok('ame_purchase_post_commit_supplier_ledger exists', function_exists('ame_purchase_post_commit_supplier_ledger'));

$cases = [
    ['purchase_supplier', 1000.0, 81240.0, 81240.0, 1000.0],
    ['purchase_supplier', 5000.0, 1200.0, 400.0, 5800.0],
    ['purchase_customer', -3000.0, 1000.0, 200.0, -3800.0],
];

foreach ($cases as $i => $c) {
    [$kind, $prev, $bill, $paid, $after] = $c;
    $book = ame_balance_book($kind, $prev, $bill, $paid);
    $pass = abs((float)$book['total'] - $after) < 0.02;
    $ok('balance_book case ' . ($i + 1) . " ($kind)", $pass);
    try {
        ame_purchase_assert_memo_stamp_invariant($kind, $prev, $bill, $paid, $after);
        $ok('assert accepts case ' . ($i + 1), true);
    } catch (Throwable $e) {
        $ok('assert accepts case ' . ($i + 1), false);
    }
}

try {
    ame_purchase_assert_memo_stamp_invariant('purchase_supplier', 100.0, 50.0, 10.0, 999.0);
    $ok('assert rejects bad after', false);
} catch (Throwable $e) {
    $ok('assert rejects bad after', true);
}

echo "\nRule: stamp after = previous(live lock) + bill − paid for this memo only — no full rebuild on complete.\n";

exit($failures > 0 ? 1 : 0);