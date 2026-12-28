<?php
/**
 * লিংকড পার্টি ইউনিফায়েড স্টেটমেন্ট — ৳78 বনাম ৳332,141.13 অমিল (CLI, DB ছাড়া)।
 * Usage: php tools/test_party_unified_statement.php
 */
declare(strict_types=1);

$root = dirname(__DIR__);
require_once $root . '/modules/customers/customer_ledger_functions.php';

$failures = 0;
$ok = static function (string $label, bool $pass) use (&$failures): void {
    if ($pass) {
        echo "OK  {$label}\n";
        return;
    }
    echo "FAIL {$label}\n";
    $failures++;
};

$ok('ame_party_row_token exists', function_exists('ame_party_row_token'));
$ok('ame_party_unmatched_supplier_rows_fit exists', function_exists('ame_party_unmatched_supplier_rows_fit'));
$ok('PUR-1926 token is 1926', ame_party_row_token('PUR-1926') === '1926');
$ok('memo in description token', ame_party_row_token('', 'পণ্য ক্রয় (মেমো: 1926)') === '1926');
$ok('SALE-63700 token stays SALE-63700', ame_party_row_token('SALE-63700') === 'SALE-63700');

$ok(
    'live bug: ledger 78 + unmatched 332063 does not fit list 78',
    ame_party_unmatched_supplier_rows_fit(78.00, 332063.13, 78.00, true) === false
);
$ok(
    'empty customer book keeps supplier rows',
    ame_party_unmatched_supplier_rows_fit(0.0, 78.00, 78.00, false) === true
);
$ok(
    'extras that fill the gap to the list balance are kept',
    ame_party_unmatched_supplier_rows_fit(-332063.13, 332141.13, 78.00, true) === true
);
$ok(
    'zero-net extras are kept',
    ame_party_unmatched_supplier_rows_fit(78.00, 0.0, 78.00, true) === true
);

$src = (string)file_get_contents($root . '/modules/customers/customer_ledger_functions.php');
$ok('unified collects unmatched extras before merge', str_contains($src, '$extras[] = $merged'));
$ok('unified asks fit helper before appending extras', str_contains($src, 'ame_party_unmatched_supplier_rows_fit'));
$ok('unified re-attaches sale work lines', str_contains($src, 'ame_statement_attach_sale_work($db, $shown)'));
$ok('unified anchors to receivable_balance', str_contains($src, 'SELECT receivable_balance FROM customers'));

$supLedger = (string)file_get_contents($root . '/modules/suppliers/ledger.php');
$ok('supplier ledger renders work_lines', str_contains($supLedger, "e['work_lines']") && str_contains($supLedger, 'cdesk-work-table'));
$ok('supplier ledger uses unified customer book', str_contains($supLedger, "ame_party_unified_statement(\$db, \$linked_customer_id, \$sup_id, \$from, \$to, 'customer')"));

$supStmt = (string)file_get_contents($root . '/modules/suppliers/statement.php');
$ok('supplier statement copies work_lines onto the sheet', str_contains($supStmt, 'ame_party_unified_sheet') && str_contains($supStmt, 'work_lines'));
$ok('supplier statement renders work table', str_contains($supStmt, 'sst-work-table'));

$ok(
    'SALE-63700 kind is sales',
    ame_party_ledger_kind(['ref_no' => 'SALE-63700', 'module_type' => 'বিক্রয়', 'debit' => 150, 'credit' => 0]) === 'sales'
);
$payHref = ame_customer_row_memo_href(['ref_no' => 'PAY-009999']);
$ok(
    'PAY-009999 has receipt share/print',
    ($payHref['view'] ?? '') === '/modules/customers/receipt.php?payment_id=9999'
        && str_ends_with((string)($payHref['print'] ?? ''), 'print=1')
        && str_ends_with((string)($payHref['share'] ?? ''), 'share=1')
);
$wdHref = ame_customer_row_memo_href(['ref_no' => 'WD-000161']);
$ok(
    'WD-000161 has withdrawal receipt share/print',
    ($wdHref['view'] ?? '') === '/modules/customers/withdraw_receipt.php?id=161'
        && str_ends_with((string)($wdHref['print'] ?? ''), 'print=1')
        && str_ends_with((string)($wdHref['share'] ?? ''), 'share=1')
);
$wdMemoHref = ame_customer_row_memo_href(['memo_no' => 'WD-000155']);
$ok(
    'WD memo_no fallback has withdrawal receipt',
    ($wdMemoHref['view'] ?? '') === '/modules/customers/withdraw_receipt.php?id=155'
);
$wdPartyHref = ame_party_row_memo_href(['ref_no' => 'WD-000157']);
$ok(
    'party helper maps WD-* to withdraw_receipt',
    ($wdPartyHref['view'] ?? '') === '/modules/customers/withdraw_receipt.php?id=157'
        && str_contains((string)($wdPartyHref['share'] ?? ''), 'share=1')
);
$ok('no href for blank ref', ame_customer_row_memo_href(['ref_no' => '']) === []);
$ok(
    'shadow supplier-customer loses to real customer',
    ame_party_best_customer_id([
        ['id' => 5, 'is_customer' => 0, 'is_supplier' => 1],
        ['id' => 12, 'is_customer' => 1, 'is_supplier' => 1],
    ]) === 12
);
$ok(
    'link score prefers directory customer',
    ame_party_customer_link_score(['is_customer' => 1, 'is_supplier' => 1])
        > ame_party_customer_link_score(['is_customer' => 0, 'is_supplier' => 1])
);

$srcLink = (string)file_get_contents($root . '/modules/customers/customer_ledger_functions.php');
$ok(
    'supplier→customer lookup no longer returns LIMIT 1 blindly',
    !str_contains($srcLink, 'SELECT id FROM customers WHERE linked_supplier_id = ? ORDER BY id ASC LIMIT 1')
        && str_contains($srcLink, 'ame_party_best_customer_id')
);

$config = (string)file_get_contents($root . '/includes/config.php');
$ok('asset version bumped', str_contains($config, "define('AME_ASSET_VERSION', '10.98.1444')"));

$ok(
    'SALE-63700 with work lines is labelled servicing',
    str_contains(
        ame_party_ledger_caption([
            'ref_no' => 'SALE-63700',
            'module_type' => 'বিক্রয়',
            'description' => 'বিক্রয় ইনভয়েস SALE-63700',
            'debit' => 150,
            'work_lines' => [['engineer_name' => 'করিম', 'service_type' => 'সার্ভিসিং', 'amount' => 150]],
        ]),
        'সার্ভিসিং'
    )
);
$ok(
    'Bengali sale module without description is বিক্রয় not লেনদেন',
    ame_party_ledger_caption(['module_type' => 'বিক্রয়', 'ref_no' => 'SALE-63700', 'description' => '']) === 'বিক্রয়'
);
$ok('linked customer ledger heading', ame_party_ledger_heading(true, 'customer')[0] === 'কাস্টমার + সাপ্লায়ার লেজার');
$ok('plain customer ledger heading', ame_party_ledger_heading(false, 'customer')[0] === 'কাস্টমার লেজার');
$ok('plain supplier ledger heading', ame_party_ledger_heading(false, 'supplier')[0] === 'সাপ্লায়ার লেজার');
$ok('customer statement heading', ame_party_statement_heading(false, 'customer')[0] === 'কাস্টমার স্টেটমেন্ট');
$ok('sale bill ref helper', ame_party_is_sale_bill_ref('SALE-63700') && !ame_party_is_sale_bill_ref('SALE-63700-PAY'));
$ok('unified sheet helper exists', function_exists('ame_party_unified_sheet'));
$ok(
    'customer statement.php exists',
    is_file($root . '/modules/customers/statement.php')
);
$custLedger = (string)file_get_contents($root . '/modules/customers/ledger.php');
$ok('customer ledger heading is no longer Full statement', !str_contains($custLedger, "ame_pair('সম্পূর্ণ স্টেটমেন্ট'"));
$ok('customer ledger links to statement.php', str_contains($custLedger, 'statement.php?'));
$ok('unified skips matching against SALE bill slots', str_contains($src, 'ame_party_is_sale_bill_ref((string)($slot[\'ref\'] ?? \'\'))'));
$ok('WD-* mapped in customer memo href helper', str_contains($src, "preg_match('/^WD-0*(\\d+)$/i'"));
$wdReceipt = (string)file_get_contents($root . '/modules/customers/withdraw_receipt.php');
$ok('withdraw receipt auto-prints', str_contains($wdReceipt, "params.get('print') === '1'"));
$ok('withdraw receipt auto-shares', str_contains($wdReceipt, "params.get('share') === '1'"));
$ok('customer ledger still prints share/print from memo href', str_contains($custLedger, "href['share']") && str_contains($custLedger, "href['print']"));

exit($failures > 0 ? 1 : 0);
