<?php
declare(strict_types=1);
/**
 * CLI: php tools/test_fam_opts.php
 * Ensures id-keyed option values post numeric group_id (not Bengali labels).
 */
define('AME_DUTY_CRON', true);
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/family_functions.php';

$html = fam_opts([9 => 'মাহফিলের', 3 => 'অন্যান্য'], 9);
if (!preg_match('/value="9"[^>]*selected/', $html)) {
    fwrite(STDERR, "Expected selected option value=9\n$html\n");
    exit(1);
}
if (preg_match('/value="মাহফিলের"/', $html)) {
    fwrite(STDERR, "Must not use label as option value\n$html\n");
    exit(1);
}
$html2 = fam_group_opts(3, false);
if (!preg_match('/value="3"/', $html2)) {
    fwrite(STDERR, "fam_group_opts must emit numeric ids\n$html2\n");
    exit(1);
}
echo "fam_opts group values OK\n";