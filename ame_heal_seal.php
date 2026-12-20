<?php
/**
 * One-shot: incomplete Easy Update left module_seal_lock.php without module_lock_lib.php.
 * Visit once in the browser, then run Easy Update, then delete this file.
 */
declare(strict_types=1);

header('Content-Type: text/plain; charset=utf-8');

$inc = __DIR__ . '/includes';
$seal = $inc . '/module_seal_lock.php';
$lib = $inc . '/module_lock_lib.php';

if (!is_dir($inc)) {
    echo "FAIL: includes/ পাওয়া যায়নি\n";
    exit;
}

$notes = [];
if (is_file($seal) && !is_file($lib)) {
    $bak = $seal . '.broken-' . date('YmdHis');
    if (@rename($seal, $bak)) {
        $notes[] = 'OK: module_seal_lock.php → ' . basename($bak);
    } else {
        if (@unlink($seal)) {
            $notes[] = 'OK: module_seal_lock.php মুছেছে';
        } else {
            $notes[] = 'FAIL: module_seal_lock.php সরানো যায়নি — File Manager দিয়ে মুছুন';
        }
    }
} elseif (is_file($seal) && is_file($lib)) {
    $notes[] = 'OK: seal + lib দুটোই আছে — সরাসরি সহজ আপডেট চালান';
} elseif (!is_file($seal)) {
    $notes[] = 'OK: module_seal_lock.php নেই — এখন সহজ আপডেট চালান';
}

$notes[] = 'seal=' . (is_file($seal) ? 'yes' : 'no') . ' lib=' . (is_file($lib) ? 'yes' : 'no');
$notes[] = 'পরের ধাপ: সহজ আপডেট → নতুন লিংক → এই ame_heal_seal.php মুছুন';

echo implode("\n", $notes) . "\n";
