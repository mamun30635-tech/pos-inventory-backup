<?php
/**
 * অ্যাডমিন OTP ছাড়া এক দিনের লগইন — /one_day_login.php
 * প্রথম সফল লগইনের পর ২৪ ঘণ্টা। খাতা ছুঁয় না।
 */
if (!function_exists('ame_one_day_bypass_until_file')) {
    function ame_one_day_bypass_until_file(): string
    {
        return dirname(__DIR__) . '/storage/one_day_bypass.until';
    }
}

if (!function_exists('ame_one_day_bypass_until')) {
    function ame_one_day_bypass_until(): int
    {
        $f = ame_one_day_bypass_until_file();
        if (!is_file($f)) {
            return 0;
        }
        return (int) trim((string) @file_get_contents($f));
    }
}

if (!function_exists('ame_one_day_bypass_active')) {
    function ame_one_day_bypass_active(): bool
    {
        return ame_one_day_bypass_until() > time();
    }
}

if (!function_exists('ame_one_day_bypass_activate')) {
    function ame_one_day_bypass_activate(): int
    {
        $have = ame_one_day_bypass_until();
        if ($have > time()) {
            return $have;
        }
        $until = time() + 86400;
        @file_put_contents(ame_one_day_bypass_until_file(), (string) $until, LOCK_EX);
        return $until;
    }
}
