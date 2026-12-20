<?php
/**
 * কাস্টমারের টাকা দেওয়ার নির্ধারিত বার। ০ = রবিবার … ৬ = শনিবার।
 */

if (!function_exists('ame_pay_weekday_names')) {
    function ame_pay_weekday_names(): array
    {
        return [
            0 => 'রবিবার',
            1 => 'সোমবার',
            2 => 'মঙ্গলবার',
            3 => 'বুধবার',
            4 => 'বৃহস্পতিবার',
            5 => 'শুক্রবার',
            6 => 'শনিবার',
        ];
    }
}

if (!function_exists('ame_pay_weekday_boot')) {
    function ame_pay_weekday_boot(mysqli $db): bool
    {
        static $ready = null;
        if ($ready !== null) {
            return $ready;
        }
        $col = @$db->query("SHOW COLUMNS FROM customers LIKE 'pay_weekday'");
        if ($col && $col->num_rows > 0) {
            $ready = true;
            return true;
        }
        $ready = (bool)@$db->query('ALTER TABLE customers ADD COLUMN pay_weekday TINYINT NULL DEFAULT NULL');
        return $ready;
    }
}

if (!function_exists('ame_pay_weekday_normalize')) {
    function ame_pay_weekday_normalize($value): ?int
    {
        if ($value === null || $value === '') {
            return null;
        }
        if (!is_numeric($value)) {
            return null;
        }
        $day = (int)$value;
        return ($day >= 0 && $day <= 6) ? $day : null;
    }
}

if (!function_exists('ame_pay_weekday_next_date')) {
    function ame_pay_weekday_next_date(string $from, int $weekday): ?string
    {
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $from) || $weekday < 0 || $weekday > 6) {
            return null;
        }
        $dt = DateTime::createFromFormat('Y-m-d', $from);
        if (!$dt || $dt->format('Y-m-d') !== $from) {
            return null;
        }
        $current = (int)$dt->format('w');
        $add = ($weekday - $current + 7) % 7;
        if ($add === 0) {
            $add = 7;
        }
        $dt->modify('+' . $add . ' days');
        return $dt->format('Y-m-d');
    }
}
