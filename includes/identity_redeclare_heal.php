<?php
/**
 * সিল থাকায় customer_identity.php পুরনো থেকে গেলে প্রোফাইল সেভ FATAL হয়।
 * শুধু সেই PHP ফাইল বদলায়। কাস্টমার/সাপ্লায়ারের টাকা, বকেয়া, জমা, লেজার স্পর্শ করে না।
 */
if (!function_exists('ame_heal_customer_identity_redeclare')) {
    function ame_heal_customer_identity_redeclare(): void
    {
        $root = dirname(__DIR__);
        $target = $root . '/modules/customers/customer_identity.php';
        $safe = __DIR__ . '/customer_identity_safe.php';
        if (!is_file($safe) || !is_dir(dirname($target))) {
            return;
        }
        $head = is_file($target) ? (string) @file_get_contents($target, false, null, 0, 1600) : '';
        if ($head !== '' && str_contains($head, 'AME_IDENTITY_GUARD 1377')) {
            return;
        }
        $body = (string) @file_get_contents($safe);
        if ($body === '' || !str_contains($body, "function_exists('ame_customer_live_sql')")) {
            return;
        }
        if (preg_match('/total_due|opening_balance|add_ledger_entry|previous_balance/', $body)) {
            return;
        }
        $tmp = $target . '.ame-heal';
        if (@file_put_contents($tmp, $body, LOCK_EX) === false) {
            return;
        }
        if (!@rename($tmp, $target)) {
            @unlink($tmp);
            return;
        }
        if (function_exists('opcache_invalidate')) {
            @opcache_invalidate($target, true);
        }
    }
}
ame_heal_customer_identity_redeclare();
