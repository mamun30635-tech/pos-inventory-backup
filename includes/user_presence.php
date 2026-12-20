<?php
/**
 * Logged-in presence: heartbeat, real client IP, Live Active vs Offline.
 */

/** সেশন আইডল (২০ মিনিট) পর্যন্ত লগইন ধরে রাখা — পেজ লোড + পিং মিলিয়ে অনলাইন */
const AME_PRESENCE_LIVE_SEC = 20 * 60;

if (!function_exists('ame_client_ip')) {
    require_once __DIR__ . '/login_lockout.php';
}

function ame_client_ip_real(): string
{
    return ame_client_ip();
}

function ame_ua_device_label(string $ua): string
{
    $low = strtolower($ua);
    $os = 'কম্পিউটার';
    if (str_contains($low, 'android')) {
        $os = 'অ্যান্ড্রয়েড';
    } elseif (str_contains($low, 'iphone') || str_contains($low, 'ipad') || str_contains($low, 'ios')) {
        $os = 'আইফোন';
    } elseif (str_contains($low, 'windows')) {
        $os = 'উইন্ডোজ';
    } elseif (str_contains($low, 'mac os') || str_contains($low, 'macintosh')) {
        $os = 'ম্যাক';
    } elseif (str_contains($low, 'linux')) {
        $os = 'লিনাক্স';
    }
    $br = 'ব্রাউজার';
    if (str_contains($low, 'edg/')) {
        $br = 'Edge';
    } elseif (str_contains($low, 'opr/') || str_contains($low, 'opera')) {
        $br = 'Opera';
    } elseif (str_contains($low, 'chrome') && !str_contains($low, 'edg/')) {
        $br = 'Chrome';
    } elseif (str_contains($low, 'firefox')) {
        $br = 'Firefox';
    } elseif (str_contains($low, 'safari')) {
        $br = 'Safari';
    }
    return $os . ' · ' . $br;
}

function ame_presence_page_label(string $path): string
{
    $path = strtok($path, '?') ?: $path;
    $path = '/' . ltrim($path, '/');
    $map = [
        '/index.php' => 'হোম',
        '/modules/sales/pos.php' => 'বিক্রয় / POS',
        '/modules/sales/' => 'বিক্রয়',
        '/modules/purchase/' => 'ক্রয়',
        '/modules/customers/' => 'ক্রেতা',
        '/modules/inventory/' => 'স্টক',
        '/modules/hrm/' => 'কর্মী',
        '/modules/accounts/' => 'হিসাব',
        '/modules/reports/live_work.php' => 'কে কী করলো',
        '/modules/reports/' => 'রিপোর্ট',
        '/modules/settings/' => 'সেটিংস',
        '/modules/workshop/' => 'ওয়ার্কশপ',
        '/login.php' => 'লগইন',
    ];
    foreach ($map as $needle => $label) {
        if ($needle !== '/' && (str_ends_with($path, $needle) || str_contains($path, $needle))) {
            return $label;
        }
    }
    if ($path === '/' || $path === '') {
        return 'হোম';
    }
    return $path;
}

function ame_presence_ensure_schema(mysqli $db): void
{
    static $done = false;
    if ($done) {
        return;
    }
    $done = true;
    @$db->query(
        "CREATE TABLE IF NOT EXISTS user_presence (
            user_id INT UNSIGNED NOT NULL,
            last_activity_at DATETIME NOT NULL,
            ip_address VARCHAR(45) NOT NULL DEFAULT '',
            user_agent VARCHAR(255) NOT NULL DEFAULT '',
            current_page VARCHAR(190) NOT NULL DEFAULT '',
            device_label VARCHAR(80) NOT NULL DEFAULT '',
            updated_at DATETIME NOT NULL,
            PRIMARY KEY (user_id),
            KEY idx_presence_last (last_activity_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
    );
}

/**
 * প্রতিটি প্রমাণিত পেজ লোডে কল করুন — লগইন ব্যবহারকারী «কে কী করলো»-তে অনলাইন দেখা যায়।
 */
function ame_presence_sync_logged_in(mysqli $db): void
{
    $uid = (int) ($_SESSION['user_id'] ?? 0);
    if ($uid <= 0) {
        return;
    }
    if (defined('AME_READ_ONLY_REQUEST') && AME_READ_ONLY_REQUEST) {
        return;
    }
    $script = basename((string) ($_SERVER['SCRIPT_NAME'] ?? ''));
    if ($script === 'session_ping.php' || $script === 'live_work_api.php') {
        return;
    }
    ame_presence_touch($db, $uid, (string) ($_SERVER['REQUEST_URI'] ?? ''));
}

function ame_presence_touch(mysqli $db, int $userId, string $page = ''): void
{
    if ($userId <= 0) {
        return;
    }
    ame_presence_ensure_schema($db);
    $page = trim($page);
    if ($page === '') {
        $page = (string) ($_SERVER['HTTP_REFERER'] ?? '');
        if ($page !== '') {
            $parts = parse_url($page);
            $page = (string) (($parts['path'] ?? '') . (empty($parts['query']) ? '' : '?' . $parts['query']));
        }
    }
    if ($page === '') {
        $page = (string) ($_SERVER['REQUEST_URI'] ?? '');
    }
    $page = '/' . ltrim((string) parse_url($page, PHP_URL_PATH), '/');
    $page = mb_substr($page, 0, 190);
    $ua = mb_substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255);
    $ip = ame_client_ip_real();
    $device = ame_ua_device_label($ua);
    $now = date('Y-m-d H:i:s');
    $stmt = $db->prepare(
        'INSERT INTO user_presence (user_id, last_activity_at, ip_address, user_agent, current_page, device_label, updated_at)
         VALUES (?, ?, ?, ?, ?, ?, ?)
         ON DUPLICATE KEY UPDATE
            last_activity_at = VALUES(last_activity_at),
            ip_address = VALUES(ip_address),
            user_agent = VALUES(user_agent),
            current_page = VALUES(current_page),
            device_label = VALUES(device_label),
            updated_at = VALUES(updated_at)'
    );
    if (!$stmt) {
        return;
    }
    $stmt->bind_param('issssss', $userId, $now, $ip, $ua, $page, $device, $now);
    $stmt->execute();
    $stmt->close();
}

/**
 * @return array<int, array<string, mixed>>
 */
function ame_presence_map(mysqli $db): array
{
    ame_presence_ensure_schema($db);
    $out = [];
    $res = @$db->query(
        'SELECT user_id, last_activity_at, ip_address, user_agent, current_page, device_label
         FROM user_presence'
    );
    if (!$res) {
        return $out;
    }
    $now = time();
    while ($r = $res->fetch_assoc()) {
        $uid = (int) $r['user_id'];
        $ts = strtotime((string) $r['last_activity_at']) ?: 0;
        $age = $ts > 0 ? max(0, $now - $ts) : 99999;
        $live = $age <= AME_PRESENCE_LIVE_SEC;
        $out[$uid] = [
            'user_id' => $uid,
            'last_activity_at' => (string) $r['last_activity_at'],
            'last_clock' => $ts ? date('h:i A', $ts) : '',
            'ip' => (string) $r['ip_address'],
            'user_agent' => (string) $r['user_agent'],
            'page' => (string) $r['current_page'],
            'page_label' => ame_presence_page_label((string) $r['current_page']),
            'device' => (string) $r['device_label'],
            'live' => $live,
            'age_sec' => $age,
        ];
    }
    return $out;
}
