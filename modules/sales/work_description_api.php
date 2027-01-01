<?php
/*
 * POS Engineer & Repair — save a per-engineer service description.
 */

require_once '../../includes/config.php';
require_once '../../includes/lang_helper.php';
if (is_file('../../includes/hrm_functions.php')) {
    require_once '../../includes/hrm_functions.php';
}

header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store, no-cache, must-revalidate, private');

$english = function_exists('current_lang') && current_lang() === 'en';

$out = static function (array $payload, int $code = 200) {
    http_response_code($code);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
};

$fetchSite = strtolower((string)($_SERVER['HTTP_SEC_FETCH_SITE'] ?? ''));
if ($fetchSite !== '' && $fetchSite !== 'same-origin' && $fetchSite !== 'none') {
    $out([
        'ok' => false,
        'status' => 'error',
        'message' => $english ? 'Blocked cross-site request.' : 'ক্রস-সাইট অনুরোধ বন্ধ।',
    ], 403);
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    $out([
        'ok' => false,
        'status' => 'error',
        'message' => $english ? 'Use the form to save.' : 'শুধু ফর্ম জমা দিয়ে সেভ হয়।',
    ], 405);
}

$jsonBody = [];
$raw = file_get_contents('php://input');
$contentType = strtolower((string)($_SERVER['CONTENT_TYPE'] ?? $_SERVER['HTTP_CONTENT_TYPE'] ?? ''));
$looksJson = strpos($contentType, 'application/json') !== false
    || ($raw !== '' && $raw !== false && isset($raw[0]) && ($raw[0] === '{' || $raw[0] === '['));
if ($looksJson && is_string($raw) && $raw !== '') {
    $decoded = json_decode($raw, true);
    if (is_array($decoded)) {
        $jsonBody = $decoded;
        foreach (['engineer_id', 'engineer_code', 'description', 'csrf_token'] as $key) {
            if (!isset($_POST[$key]) && array_key_exists($key, $jsonBody)) {
                $_POST[$key] = $jsonBody[$key];
            }
        }
    }
}

$token = (string)($_POST['csrf_token'] ?? $jsonBody['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
if (empty($_SESSION['csrf_token']) || $token === '' || !hash_equals((string)$_SESSION['csrf_token'], $token)) {
    $out([
        'ok' => false,
        'status' => 'error',
        'message' => $english ? 'Security check failed. Refresh the page.' : 'নিরাপত্তা যাচাই ব্যর্থ হয়েছে। পেজ রিফ্রেশ করুন।',
    ], 403);
}

if (!isset($db) || !($db instanceof mysqli)) {
    $out([
        'ok' => false,
        'status' => 'error',
        'message' => $english ? 'Database is not ready.' : 'ডেটাবেজ প্রস্তুত নয়।',
    ], 500);
}

if (function_exists('ensure_hrm_schema')) {
    ensure_hrm_schema($db);
}

$normalizeDesc = static function (string $text): string {
    $text = trim($text);
    $collapsed = preg_replace('/\s+/u', ' ', $text);
    if (is_string($collapsed)) {
        $text = $collapsed;
    }
    if (function_exists('mb_strtolower')) {
        return mb_strtolower($text, 'UTF-8');
    }
    return strtolower($text);
};

$engineerRaw = trim((string)($_POST['engineer_id'] ?? $jsonBody['engineer_id'] ?? ''));
$engineerCode = trim((string)($_POST['engineer_code'] ?? $jsonBody['engineer_code'] ?? ''));
$engineerId = preg_match('/^\d+$/', $engineerRaw) ? (int)$engineerRaw : 0;
if ($engineerCode === '' && $engineerId <= 0) {
    $engineerCode = $engineerRaw;
}
$description = trim((string)($_POST['description'] ?? $jsonBody['description'] ?? ''));
$collapsed = preg_replace('/\s+/u', ' ', $description);
if (is_string($collapsed)) {
    $description = $collapsed;
}
if (function_exists('mb_substr')) {
    $description = mb_substr($description, 0, 255);
} else {
    $description = substr($description, 0, 255);
}
$descKey = $normalizeDesc($description);

if ($description === '' || ($engineerId <= 0 && $engineerCode === '')) {
    $out([
        'ok' => false,
        'status' => 'error',
        'message' => $english
            ? 'Choose an engineer and write a description.'
            : 'ইঞ্জিনিয়ার বাছুন এবং বিবরণ লিখুন।',
    ], 400);
}

$lookupEngineer = static function (mysqli $db, int $engineerId, string $engineerCode): ?array {
    if ($engineerId > 0) {
        $chk = $db->prepare('SELECT id, employee_id FROM engineers WHERE id = ? LIMIT 1');
        if ($chk) {
            $chk->bind_param('i', $engineerId);
            $chk->execute();
            $found = $chk->get_result();
            $row = $found ? $found->fetch_assoc() : null;
            $chk->close();
            if ($row) {
                return $row;
            }
        }
    }
    $code = trim($engineerCode);
    if ($code === '') {
        return null;
    }
    $queries = [
        'SELECT id, employee_id FROM engineers WHERE emp_code = ? LIMIT 1',
        'SELECT id, employee_id FROM engineers WHERE code = ? LIMIT 1',
        'SELECT e.id, e.employee_id FROM engineers e INNER JOIN employees emp ON emp.id = e.employee_id WHERE emp.emp_code = ? LIMIT 1',
    ];
    foreach ($queries as $sql) {
        $chk = @$db->prepare($sql);
        if (!$chk) {
            continue;
        }
        $chk->bind_param('s', $code);
        $chk->execute();
        $found = $chk->get_result();
        $row = $found ? $found->fetch_assoc() : null;
        $chk->close();
        if ($row) {
            return $row;
        }
    }
    return null;
};

$row = $lookupEngineer($db, $engineerId, $engineerCode);
if (!$row) {
    $out([
        'ok' => false,
        'status' => 'error',
        'message' => $english ? 'Engineer not found.' : 'ইঞ্জিনিয়ার পাওয়া যায়নি।',
    ], 404);
}
$engineerId = (int)($row['id'] ?? 0);
$employeeId = (int)($row['employee_id'] ?? 0);
if ($engineerId <= 0) {
    $out([
        'ok' => false,
        'status' => 'error',
        'message' => $english ? 'Engineer not found.' : 'ইঞ্জিনিয়ার পাওয়া যায়নি।',
    ], 404);
}

$exists = false;
$existingText = $description;
$dup = $db->prepare('SELECT id, description FROM employee_work_descriptions WHERE engineer_id = ?');
if ($dup) {
    $dup->bind_param('i', $engineerId);
    $dup->execute();
    $dupRes = $dup->get_result();
    if ($dupRes) {
        while ($dupRow = $dupRes->fetch_assoc()) {
            if ($normalizeDesc((string)($dupRow['description'] ?? '')) === $descKey) {
                $exists = true;
                $existingText = trim((string)($dupRow['description'] ?? $description));
                break;
            }
        }
    }
    $dup->close();
}
if ($exists) {
    $out([
        'ok' => true,
        'status' => 'ok',
        'duplicate' => true,
        'engineer_id' => $engineerId,
        'description' => $existingText,
        'message' => $english
            ? 'This engineer already has that description.'
            : 'এই ইঞ্জিনিয়ারের এই বিবরণ আগেই আছে।',
    ]);
}

$ins = $db->prepare('INSERT INTO employee_work_descriptions (engineer_id, employee_id, description) VALUES (?, ?, ?)');
if (!$ins) {
    $out([
        'ok' => false,
        'status' => 'error',
        'message' => $english ? 'Could not save the description.' : 'বিবরণ সেভ করা যায়নি।',
    ], 500);
}
$storedEmployee = $employeeId > 0 ? $employeeId : 0;
$ins->bind_param('iis', $engineerId, $storedEmployee, $description);
$ok = $ins->execute();
$newId = $ok ? (int)$ins->insert_id : 0;
$ins->close();
if (!$ok) {
    $out([
        'ok' => false,
        'status' => 'error',
        'message' => $english ? 'Could not save the description.' : 'বিবরণ সেভ করা যায়নি।',
    ], 500);
}

$out([
    'ok' => true,
    'status' => 'ok',
    'id' => $newId,
    'engineer_id' => $engineerId,
    'description' => $description,
    'message' => $english ? 'Description saved.' : 'বিবরণ সেভ হয়েছে।',
]);
