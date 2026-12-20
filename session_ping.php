<?php
define('AME_READ_ONLY_REQUEST', true);
require_once __DIR__ . '/includes/config.php';

header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store');

$uid = (int) ($_SESSION['user_id'] ?? 0);
if ($uid <= 0) {
    http_response_code(401);
    echo json_encode(['ok' => false], JSON_UNESCAPED_UNICODE);
    exit;
}

require_once __DIR__ . '/includes/user_presence.php';

$page = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $raw = (string) file_get_contents('php://input');
    if ($raw !== '' && str_starts_with(ltrim($raw), '{')) {
        $j = json_decode($raw, true);
        if (is_array($j)) {
            $page = (string) ($j['page'] ?? $j['path'] ?? '');
        }
    }
    if ($page === '') {
        $page = (string) ($_POST['page'] ?? $_POST['path'] ?? '');
    }
}
if ($page === '') {
    $page = (string) ($_GET['page'] ?? $_GET['path'] ?? '');
}

ame_presence_touch($db, $uid, $page);

echo json_encode([
    'ok' => true,
    'status' => 'success',
    'csrf' => function_exists('csrf_token') ? csrf_token() : '',
    'at' => date('c'),
], JSON_UNESCAPED_UNICODE);
