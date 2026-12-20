<?php
/**
 * Fast customer-list photo save. Writes the already-shrunk JPEG.
 * Does not touch receivable/payable or sale posting.
 */
declare(strict_types=1);

require_once __DIR__ . '/includes/config.php';
if (is_file(__DIR__ . '/modules/customers/customer_schema.php')) {
    require_once __DIR__ . '/modules/customers/customer_schema.php';
}

header('Content-Type: application/json; charset=utf-8');

if (empty($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'লগইন করুন।'], JSON_UNESCAPED_UNICODE);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'শুধু পোস্ট করা যাবে।'], JSON_UNESCAPED_UNICODE);
    exit;
}

$submitted = (string)($_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
if (empty($_SESSION['csrf_token']) || $submitted === '' || !hash_equals((string)$_SESSION['csrf_token'], $submitted)) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'নিরাপত্তা যাচাই ব্যর্থ। পেজ রিফ্রেশ করে আবার চেষ্টা করুন।'], JSON_UNESCAPED_UNICODE);
    exit;
}

$id = (int)($_POST['customer_id'] ?? 0);
if ($id <= 0) {
    echo json_encode(['success' => false, 'message' => 'কাস্টমার পাওয়া যায়নি।'], JSON_UNESCAPED_UNICODE);
    exit;
}

$check = $db->prepare('SELECT id FROM customers WHERE id = ?');
if (!$check) {
    echo json_encode(['success' => false, 'message' => 'কাস্টমার খোঁজা যায়নি।'], JSON_UNESCAPED_UNICODE);
    exit;
}
$check->bind_param('i', $id);
$check->execute();
$row = $check->get_result()->fetch_assoc();
$check->close();
if (!$row) {
    echo json_encode(['success' => false, 'message' => 'কাস্টমার পাওয়া যায়নি।'], JSON_UNESCAPED_UNICODE);
    exit;
}

if (!isset($_FILES['photo']) || (int)($_FILES['photo']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || !is_uploaded_file((string)$_FILES['photo']['tmp_name'])) {
    echo json_encode(['success' => false, 'message' => 'একটা ছবি সিলেক্ট করুন।'], JSON_UNESCAPED_UNICODE);
    exit;
}

$maxBytes = 1500000;
$size = (int)($_FILES['photo']['size'] ?? 0);
if ($size <= 32 || $size > $maxBytes) {
    echo json_encode(['success' => false, 'message' => 'ছবি খুব বড়। আবার ছোট করে দিন।'], JSON_UNESCAPED_UNICODE);
    exit;
}

$tmp = (string)$_FILES['photo']['tmp_name'];
$binary = (string)file_get_contents($tmp);
if (strlen($binary) < 32 || strncmp($binary, "\xFF\xD8", 2) !== 0) {
    echo json_encode(['success' => false, 'message' => 'শুধু JPG ছবি চলবে।'], JSON_UNESCAPED_UNICODE);
    exit;
}

$uploadDir = __DIR__ . '/uploads/customers/';
if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true) && !is_dir($uploadDir)) {
    echo json_encode(['success' => false, 'message' => 'ছবি ফোল্ডার তৈরি হয়নি।'], JSON_UNESCAPED_UNICODE);
    exit;
}

$filename = 'cus_' . substr(sha1($binary), 0, 12) . '.jpg';
$dest = $uploadDir . $filename;
if (!is_file($dest) && file_put_contents($dest, $binary, LOCK_EX) === false) {
    echo json_encode(['success' => false, 'message' => 'ছবি সেভ হয়নি। আবার চেষ্টা করুন।'], JSON_UNESCAPED_UNICODE);
    exit;
}

$photoPath = 'uploads/customers/' . $filename;
$stmt = $db->prepare('UPDATE customers SET photo = ? WHERE id = ?');
if (!$stmt) {
    echo json_encode(['success' => false, 'message' => 'ডাটাবেসে ছবি বসানো যায়নি।'], JSON_UNESCAPED_UNICODE);
    exit;
}
$stmt->bind_param('si', $photoPath, $id);
if (!$stmt->execute()) {
    echo json_encode(['success' => false, 'message' => 'ডাটাবেসে ছবি বসানো যায়নি।'], JSON_UNESCAPED_UNICODE);
    exit;
}
$stmt->close();

$url = function_exists('ame_customer_photo_url') ? ame_customer_photo_url($photoPath) : ('/' . $photoPath);
echo json_encode([
    'success' => true,
    'message' => 'ছবি সেভ হয়েছে।',
    'photo_url' => $url,
], JSON_UNESCAPED_UNICODE);
