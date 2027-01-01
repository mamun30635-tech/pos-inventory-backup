<?php
/**
 * Purchase payment account selector stays collapsed by default.
 * Usage: php tools/test_purchase_pay_account_toggle.php
 */
declare(strict_types=1);

$root = dirname(__DIR__);
$failures = 0;
$ok = static function (string $label, bool $pass) use (&$failures): void {
    echo ($pass ? 'OK  ' : 'FAIL ') . $label . "\n";
    if (!$pass) {
        $failures++;
    }
};

$add = file_get_contents($root . '/modules/purchase/add.php') ?: '';
$css = file_get_contents($root . '/assets/css/purchase-classic.css') ?: '';
$lock = file_get_contents($root . '/assets/css/purchase-desk-lock.css') ?: '';

$ok('toggle button exists', str_contains($add, 'id="amePayAccToggle"'));
$ok('grid is hidden by default', str_contains($add, 'id="amePayAccGrid"') && str_contains($add, 'hidden aria-label'));
$ok('desk sheet skips shared overlay', str_contains($add, 'data-ame-sheet="desk"'));
$ok('accountSelect still drives payment', str_contains($add, "document.getElementById('accountSelect').value") && str_contains($add, 'accountIdHidden'));
$ok('selecting an account collapses the grid', str_contains($add, 'setAccOpen(false)'));
$ok('existing paint helper still syncs picked state', str_contains($add, 'window.amePaintPayAccounts') && str_contains($add, "btn.classList.toggle('is-picked'"));
$ok('classic CSS hides the grid until open', str_contains($css, '.ame-pay-acc-grid') && str_contains($css, '.ame-paydesk.is-acc-open .ame-pay-acc-grid'));
$ok('lock CSS hides the grid until open', str_contains($lock, '.ame-pay-acc-grid') && str_contains($lock, '.ame-paydesk.is-acc-open .ame-pay-acc-grid'));
$ok('three-color palette kept on pills', str_contains($css, '#15803d') && str_contains($css, '#0f172a') && str_contains($css, '#b91c1c'));

exit($failures > 0 ? 1 : 0);
