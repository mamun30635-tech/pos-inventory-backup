<?php
define('AME_READ_ONLY_REQUEST', true);
require_once __DIR__ . '/../../../includes/config.php';
require_once __DIR__ . '/../../../includes/user_presence.php';

header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store');

$uid = (int) ($_SESSION['user_id'] ?? 0);
if ($uid > 0) {
    ame_presence_touch($db, $uid, (string) ($_GET['page'] ?? $_POST['page'] ?? ''));
}

echo json_encode([
    'ok' => true,
    'status' => 'success',
    'csrf' => csrf_token(),
], JSON_UNESCAPED_UNICODE);
