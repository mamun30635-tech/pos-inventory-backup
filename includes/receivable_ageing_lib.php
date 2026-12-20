<?php
/**
 * বকেয়া বয়স — শুধু হিসাব। পেজ বা ডাটাবেস এখানে নেই।
 * দিন = শেষ বৈধ পেমেন্ট থেকে, না থাকলে প্রথম বৈধ বাকি থেকে, নির্বাচিত তারিখ পর্যন্ত।
 */

if (!function_exists('ame_rar_valid_date')) {
    function ame_rar_valid_date($value): bool
    {
        if (!is_string($value) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return false;
        }
        $dt = DateTime::createFromFormat('Y-m-d', $value);
        return $dt instanceof DateTime && $dt->format('Y-m-d') === $value;
    }
}

if (!function_exists('ame_rar_plausible_date')) {
    function ame_rar_plausible_date(?string $value, string $as_of): bool
    {
        $day = substr((string)$value, 0, 10);
        if (!ame_rar_valid_date($day) || !ame_rar_valid_date($as_of)) {
            return false;
        }
        if ($day < '2015-01-01' || $day > $as_of) {
            return false;
        }
        return !in_array($day, ['1970-01-01', '1990-01-01', '2000-01-01'], true);
    }
}

if (!function_exists('ame_rar_days')) {
    function ame_rar_days(string $as_of, ?string $ref): ?int
    {
        if (!ame_rar_plausible_date($ref, $as_of)) {
            return null;
        }
        $a = new DateTime($as_of);
        $b = new DateTime(substr((string)$ref, 0, 10));
        $days = (int)$a->diff($b)->days;
        if ($b > $a || $days > 4500) {
            return null;
        }
        return $days;
    }
}

if (!function_exists('ame_rar_bucket')) {
    function ame_rar_bucket(?int $days): string
    {
        if ($days === null || $days > 90) {
            return '90+';
        }
        if ($days <= 30) {
            return '0-30';
        }
        if ($days <= 60) {
            return '31-60';
        }
        return '61-90';
    }
}

if (!function_exists('ame_rar_cents')) {
    /** বাকেটের টাকা যোগ করলে সর্বমোটের সমান থাকে। */
    function ame_rar_cents(array $buckets, float $total): array
    {
        $totalC = (int)round($total * 100);
        $out = [];
        $sum = 0;
        $maxK = null;
        $maxV = -1;
        foreach ($buckets as $key => $value) {
            $cents = (int)round(((float)$value) * 100);
            if ($cents < 0) {
                $cents = 0;
            }
            $out[$key] = $cents;
            $sum += $cents;
            if ($cents >= $maxV) {
                $maxV = $cents;
                $maxK = $key;
            }
        }
        if ($maxK !== null && $sum !== $totalC) {
            $out[$maxK] += $totalC - $sum;
            if ($out[$maxK] < 0) {
                $out[$maxK] = 0;
            }
        }
        foreach ($out as $key => $cents) {
            $out[$key] = round($cents / 100, 2);
        }
        return $out;
    }
}

if (!function_exists('ame_rar_percents')) {
    /** এক দশমিকের শতাংশ, যোগফল ১০০.০। */
    function ame_rar_percents(array $amounts, float $total): array
    {
        $keys = array_keys($amounts);
        $out = [];
        foreach ($keys as $key) {
            $out[$key] = 0.0;
        }
        if ($total <= 0.009) {
            return $out;
        }
        $floors = [];
        $remainders = [];
        $used = 0;
        foreach ($amounts as $key => $amount) {
            $exact = ((float)$amount) * 1000 / $total;
            $floors[$key] = (int)floor($exact + 1e-9);
            $remainders[$key] = $exact - $floors[$key];
            $used += $floors[$key];
        }
        $left = 1000 - $used;
        arsort($remainders);
        foreach ($remainders as $key => $_frac) {
            if ($left <= 0) {
                break;
            }
            $floors[$key]++;
            $left--;
        }
        foreach ($floors as $key => $tenths) {
            $out[$key] = round($tenths / 10, 1);
        }
        return $out;
    }
}
