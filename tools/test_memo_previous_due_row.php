<?php
declare(strict_types=1);

$root = dirname(__DIR__);
require_once $root . '/includes/memo_lang.php';
require_once $root . '/includes/memo_paper.php';

function ame_test_paper(array $over): array
{
    return array_merge([
        'kind' => 'sale',
        'previous' => 0.0,
        'current' => 10.0,
        'bill' => 10.0,
        'paid' => 10.0,
        'extra' => 0.0,
        'total' => 0.0,
    ], $over);
}

function ame_test_has_due_row(string $html): bool
{
    return str_contains($html, 'বাকি') && str_contains($html, 'ame-sale-line');
}

function ame_test_has_deposit_row(string $html): bool
{
    return str_contains($html, 'জমা') && str_contains($html, '#008C30');
}

$cases = [];

$html = ame_memo_paper_rows_html(ame_test_paper([
    'registered_customer' => false,
    'customer_id' => 0,
    'previous' => 0.0,
]));
$cases[] = [!ame_test_has_due_row($html), 'walk-in with 0 due must hide সাবেক বাকি'];

$html = ame_memo_paper_rows_html(ame_test_paper([
    'registered_customer' => true,
    'customer_id' => 12,
    'previous' => 0.0,
]));
$cases[] = [!ame_test_has_due_row($html), 'registered customer with 0 due must hide সাবেক বাকি'];

$html = ame_memo_paper_rows_html(ame_test_paper([
    'registered_customer' => false,
    'customer_id' => 0,
    'previous' => 50.0,
    'total' => 40.0,
]));
$cases[] = [!ame_test_has_due_row($html), 'walk-in with leftover due must hide সাবেক বাকি'];

$html = ame_memo_paper_rows_html(ame_test_paper([
    'registered_customer' => true,
    'customer_id' => 12,
    'previous' => 50.0,
    'total' => 40.0,
]));
$cases[] = [ame_test_has_due_row($html), 'registered customer with due > 0 must show সাবেক বাকি'];

$html = ame_memo_paper_rows_html(ame_test_paper([
    'registered_customer' => true,
    'customer_id' => 12,
    'previous' => -20.0,
    'total' => -10.0,
]));
$cases[] = [ame_test_has_deposit_row($html) && !ame_test_has_due_row($html), 'registered deposit stays সাবেক জমা'];

$html = ame_memo_paper_rows_html(ame_test_paper([
    'kind' => 'purchase_supplier',
    'previous' => 0.0,
]));
$cases[] = [ame_test_has_due_row($html), 'purchase memo 0-due row stays unchanged'];

$failed = 0;
foreach ($cases as [$ok, $label]) {
    if ($ok) {
        echo "OK  {$label}\n";
        continue;
    }
    $failed++;
    echo "FAIL {$label}\n";
}

if ($failed > 0) {
    fwrite(STDERR, "{$failed} memo previous-due checks failed\n");
    exit(1);
}

echo "OK memo_previous_due_row tests\n";
