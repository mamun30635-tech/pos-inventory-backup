<?php
/**
 * Bangladesh midnight duty logout.
 * Hostinger cron, Asia/Dhaka:
 * 0 0 * * * php /path/to/public_html/cron/duty_midnight.php
 * The same pass also runs on the first page after 00:00 if cron is late.
 * It marks the new day. Yesterday's Present rows stay as work history.
 */
define('AME_DUTY_CRON', true);
putenv('AME_PARTY_LEDGER_CLI=1');
$_ENV['AME_PARTY_LEDGER_CLI'] = '1';
require_once dirname(__DIR__) . '/includes/config.php';
require_once dirname(__DIR__) . '/includes/attendance_functions.php';
require_once dirname(__DIR__) . '/includes/staff_duty.php';
require_once dirname(__DIR__) . '/includes/worker_desk.php';

$seed = ame_worker_seed($db);
ame_staff_duty_tick($db);
$today = ame_staff_duty_today();
$on = ame_staff_on_duty_ids($db);
$backup = ['ok' => false, 'skipped' => false, 'file' => '', 'message' => 'চলেনি'];
try {
    require_once dirname(__DIR__) . '/includes/daily_backup.php';
    $backup = ame_daily_backup_tick($db, false);
} catch (Throwable $e) {
    $backup['message'] = $e->getMessage();
}
$retention = ['ok' => false, 'kept' => 0, 'deleted' => 0, 'error' => ''];
try {
    $retention = ame_duty_gfs_backup_retention();
} catch (Throwable $e) {
    $retention['error'] = $e->getMessage();
    error_log('duty midnight backup retention: ' . $e->getMessage());
}
$hire = ['ok' => false, 'posted' => 0, 'error' => ''];
try {
    require_once dirname(__DIR__) . '/includes/hire_functions.php';
    date_default_timezone_set('Asia/Dhaka');
    hire_boot($db);
    $hire['posted'] = hire_accrue_all($db, true);
    $hire['ok'] = true;
} catch (Throwable $e) {
    $hire['error'] = $e->getMessage();
    error_log('duty midnight hire accrue: ' . $e->getMessage());
}

echo json_encode([
    'ok' => true,
    'day' => $today,
    'on_duty' => count($on),
    'employees_before' => (int)($seed['employees_before'] ?? 0),
    'employees_after' => (int)($seed['employees_after'] ?? 0),
    'backup_ok' => !empty($backup['ok']),
    'backup_skipped' => !empty($backup['skipped']),
    'backup_file' => basename((string)($backup['file'] ?? '')),
    'backup_message' => (string)($backup['message'] ?? ''),
    'hire_ok' => !empty($hire['ok']),
    'hire_posted' => (int) ($hire['posted'] ?? 0),
    'hire_error' => (string) ($hire['error'] ?? ''),
    'retention_ok' => !empty($retention['ok']),
    'retention_kept' => (int) ($retention['kept'] ?? 0),
    'retention_deleted' => (int) ($retention['deleted'] ?? 0),
    'retention_error' => (string) ($retention['error'] ?? ''),
], JSON_UNESCAPED_UNICODE) . PHP_EOL;

/**
 * Keep every backup_*.sql.gz from the last 7 calendar days (Asia/Dhaka),
 * plus one copy from the 1st of each month for up to 90 days.
 * Delete every other older backup_*.sql.gz in the private backup folder.
 */
function ame_duty_gfs_backup_retention()
{
    $out = ['ok' => false, 'kept' => 0, 'deleted' => 0, 'error' => ''];
    if (!function_exists('ame_daily_backup_dir')) {
        $out['error'] = 'backup dir unavailable';
        return $out;
    }

    $dir = ame_daily_backup_dir();
    if (!is_string($dir) || $dir === '' || !is_dir($dir)) {
        $out['error'] = 'backup dir missing';
        return $out;
    }

    $tz = new DateTimeZone('Asia/Dhaka');
    $today = new DateTimeImmutable('today', $tz);
    $recentFrom = $today->modify('-6 days')->format('Y-m-d');
    $monthFrom = $today->modify('-90 days')->format('Y-m-d');

    $paths = glob(rtrim($dir, '/\\') . DIRECTORY_SEPARATOR . 'backup_*.sql.gz');
    if ($paths === false) {
        $out['error'] = 'backup list failed';
        return $out;
    }

    $monthly = [];
    $keep = [];
    foreach ($paths as $path) {
        $name = basename((string) $path);
        if (!preg_match('/^backup_(\d{4}-\d{2}-\d{2})_(\d{2}-\d{2}-\d{2})\.sql\.gz$/', $name, $m)) {
            continue;
        }
        $day = $m[1];
        $stamp = $m[1] . ' ' . str_replace('-', ':', $m[2]);
        if ($day >= $recentFrom) {
            $keep[$name] = true;
            continue;
        }
        if (substr($day, 8, 2) === '01' && $day >= $monthFrom) {
            $monthKey = substr($day, 0, 7);
            if (!isset($monthly[$monthKey]) || $stamp < $monthly[$monthKey]['stamp']) {
                $monthly[$monthKey] = ['name' => $name, 'stamp' => $stamp];
            }
        }
    }
    foreach ($monthly as $row) {
        $keep[$row['name']] = true;
    }

    $kept = 0;
    $deleted = 0;
    foreach ($paths as $path) {
        $name = basename((string) $path);
        if (!preg_match('/^backup_\d{4}-\d{2}-\d{2}_\d{2}-\d{2}-\d{2}\.sql\.gz$/', $name)) {
            continue;
        }
        if (isset($keep[$name])) {
            $kept++;
            continue;
        }
        $realDir = realpath($dir);
        $realFile = realpath($path);
        if ($realDir === false || $realFile === false || strpos($realFile, $realDir . DIRECTORY_SEPARATOR) !== 0) {
            continue;
        }
        if (@unlink($realFile)) {
            $deleted++;
        }
    }

    $out['ok'] = true;
    $out['kept'] = $kept;
    $out['deleted'] = $deleted;
    return $out;
}
