<?php
/**
 * process_purchase bootstrap — duplicate function fatal নেই কিনা (CLI)।
 */
declare(strict_types=1);

$root = dirname(__DIR__);
$diag = $root . '/modules/purchase/purchase_diag_inc.php';
$rtMod = $root . '/modules/purchase/purchase_process_runtime.php';
$rtInc = $root . '/includes/purchase_process_runtime.php';
$pf = $root . '/includes/purchase_functions.php';

foreach ([$diag, $rtMod, $rtInc, $pf] as $p) {
    if (!is_file($p)) {
        fwrite(STDERR, "MISSING {$p}\n");
        exit(1);
    }
}
require_once $diag;
require_once $rtMod;
require_once $rtInc;
if (function_exists('ame_purchase_runtime_ensure_polyfills')) {
    ame_purchase_runtime_ensure_polyfills();
}
require_once $pf;

$need = [
    'ame_purchase_respond_success',
    'ame_purchase_process_uncaught',
    'ame_purchase_payment_result',
    'ame_purchase_stamp_party_dues',
];
foreach ($need as $fn) {
    echo (function_exists($fn) ? 'OK  ' : 'FAIL ') . $fn . "\n";
    if (!function_exists($fn)) {
        exit(1);
    }
}
echo "No redeclare fatal — bootstrap OK\n";
exit(0);