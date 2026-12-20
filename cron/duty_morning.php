<?php
/**
 * Optional 09:00 tick. Duty is manual — nobody is auto-started.
 * Hostinger cron, Asia/Dhaka:
 * 0 9 * * * php /path/to/public_html/cron/duty_morning.php
 */
define('AME_DUTY_CRON', true);
require_once dirname(__DIR__) . '/includes/config.php';
require_once dirname(__DIR__) . '/includes/attendance_functions.php';
require_once dirname(__DIR__) . '/includes/staff_duty.php';

ame_staff_duty_tick($db);
$today = ame_staff_duty_today();
$on = ame_staff_on_duty_ids($db);

echo json_encode([
    'ok' => true,
    'day' => $today,
    'clock' => ame_staff_duty_now()->format('H:i'),
    'on_duty' => count($on),
], JSON_UNESCAPED_UNICODE) . PHP_EOL;
