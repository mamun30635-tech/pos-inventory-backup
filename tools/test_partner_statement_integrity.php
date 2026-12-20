<?php
/**
 * Partner statement money invariants (no DB). Run: php tools/test_partner_statement_integrity.php
 */
declare(strict_types=1);

$root = dirname(__DIR__);
require_once $root . '/includes/partner_accounting.php';

$fail = 0;
$assert = static function (bool $ok, string $label) use (&$fail): void {
    if (!$ok) {
        echo "FAIL: {$label}\n";
        $fail++;
    } else {
        echo "OK: {$label}\n";
    }
};

$pcts = [1 => 50.0, 2 => 50.0];
$cuts = pa_share_cuts(1000.0, 333.33, $pcts);
$sumProfit = 0.0;
$sumExp = 0.0;
foreach ($cuts as $c) {
    $sumProfit += (float)$c['gross'];
    $sumExp += (float)$c['expense'];
}
$assert(abs($sumProfit - 1000.0) < 0.02, 'share_cuts profit sums to invoice');
$assert(abs($sumExp - 333.33) < 0.02, 'share_cuts expense sums to total');

$amounts = [100.0, 100.0, 133.33];
$targets = [1 => 166.67, 2 => 166.66];
$split = pa_split_rows($amounts, $pcts, 'expense', $targets);
$col1 = 0.0;
$col2 = 0.0;
foreach ($split as $row) {
    $col1 += (float)$row[1];
    $col2 += (float)$row[2];
}
$assert(abs($col1 - 166.67) < 0.02 && abs($col2 - 166.66) < 0.02, 'split_rows hits expense targets');

$sums = ['open' => 5000.0, 'profit' => 627.0, 'exp' => 500.0, 'total' => 5127.0];
$grand = pa_statement_expense_grand(500.0, 500.0, 500.0);
$derived = pa_statement_derived_totals($sums, $grand);
$assert(abs($derived['carry'] - 5627.0) < 0.01, 'carry = open + profit');
$assert(abs($derived['carry_net'] - 5127.0) < 0.01, 'carry_net = carry - expense_grand');

$book = [[
    'p' => ['id' => 1],
    'open' => 2500.0,
    'profit' => 313.5,
    'exp' => 250.0,
    'draw' => 0.0,
    'other' => 0.0,
    'total' => 2563.5,
    'net' => 63.5,
]];
$report = pa_statement_integrity_report(
    $book,
    ['open' => 2500.0, 'profit' => 313.5, 'exp' => 250.0, 'draw' => 0.0, 'other' => 0.0, 'total' => 2563.5],
    250.0,
    313.5,
    [1 => 250.0],
    [1 => 313.5]
);
$assert($report['ok'], 'integrity report clean for balanced row');

$fx = pa_statement_grand_formula_parts(5596434.0, 30900.0, 500.0, 0.0, -30900.0, 5595934.0);
$assert($fx['ok'], 'July-style grand formula (profit + capital adj cancel)');

$derivedFull = pa_statement_derived_totals(
    ['open' => 5596434.0, 'profit' => 30900.0, 'exp' => 500.0, 'draw' => 0.0, 'other' => -30900.0, 'total' => 5595934.0],
    500.0
);
$assert(abs($derivedFull['grand_path'] - $derivedFull['grand']) < 0.02, 'grand_path from carry_net matches total');
$assert(abs($derivedFull['fund_net'] - 5626834.0) < 0.02, 'July fund_net = sabek+profit-expense');
$julyBook = [
    ['p' => ['id' => 1, 'name' => 'A'], 'open' => 2798217.0, 'profit' => 15450.0, 'exp' => 250.0],
    ['p' => ['id' => 2, 'name' => 'B'], 'open' => 2798217.0, 'profit' => 15450.0, 'exp' => 250.0],
];
$jfund = pa_statement_partner_fund_shares($julyBook);
$assert(abs($jfund['total'] - 5626834.0) < 0.02, 'partner fund sum = fund_net');
$assert(abs($jfund['rows'][0]['fund'] - 2813417.0) < 0.02, '50/50 partner fund half');

$ladder = pa_statement_fund_ladder($derivedFull, 5596434.0, 30900.0, '+লাভ', '−খরচ');
$assert(count($ladder) === 5 && ($ladder[4]['key'] ?? '') === 'fund', 'fund_ladder helper still 5 steps');

exit($fail > 0 ? 1 : 0);