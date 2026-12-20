<?php
/**
 * শুধু users টেবিলে নতুন অ্যাডমিন লগইন বসায়।
 * কাস্টমার/সাপ্লায়ার খাতা, বকেয়া, লেজার — কিছুই ছুঁয় না।
 */
if (PHP_SAPI !== 'cli') {
    fwrite(STDERR, "CLI only.\n");
    exit(1);
}

$root = dirname(__DIR__);
require_once $root . '/includes/env_bootstrap.php';
require_once $root . '/includes/ame_db_connect.php';

$db = function_exists('ame_open_mysqli') ? ame_open_mysqli() : null;
if (!($db instanceof mysqli)) {
    fwrite(STDERR, "DB connection failed.\n");
    exit(1);
}

$username = 'admin';
$plain = '';
foreach (array_slice($argv, 1) as $arg) {
    if (str_starts_with($arg, '--password=')) {
        $plain = substr($arg, strlen('--password='));
    }
}
if ($plain === '') {
    $plain = bin2hex(random_bytes(8));
}
if (strlen($plain) < 10) {
    fwrite(STDERR, "Password must be at least 10 characters. Pass --password=...\n");
    exit(1);
}
$hash = password_hash($plain, PASSWORD_DEFAULT);

@$db->query("ALTER TABLE users ADD COLUMN IF NOT EXISTS is_super_admin TINYINT(1) NOT NULL DEFAULT 0");

$stmt = $db->prepare(
    "UPDATE users
     SET password = ?, status = 1, role = 'Admin', is_super_admin = 0,
         must_change_password = 1, locked_until = NULL, removed_at = NULL, purged_at = NULL
     WHERE username = ? LIMIT 1"
);
if (!$stmt) {
    fwrite(STDERR, "Prepare failed: {$db->error}\n");
    exit(1);
}
$stmt->bind_param('ss', $hash, $username);
$stmt->execute();
$affected = $stmt->affected_rows;
$stmt->close();

if ($affected < 1) {
    $ins = $db->prepare(
        "INSERT INTO users (username, password, role, status, is_super_admin, must_change_password)
         VALUES (?, ?, 'Admin', 1, 0, 1)"
    );
    if (!$ins) {
        fwrite(STDERR, "Insert prepare failed: {$db->error}\n");
        exit(1);
    }
    $ins->bind_param('ss', $username, $hash);
    if (!$ins->execute()) {
        fwrite(STDERR, "Insert failed: {$ins->error}\n");
        exit(1);
    }
    $ins->close();
}

$check = $db->prepare('SELECT id, username FROM users WHERE username = ? LIMIT 1');
$check->bind_param('s', $username);
$check->execute();
$row = $check->get_result()->fetch_assoc();
$check->close();
if (!$row) {
    fwrite(STDERR, "Admin row missing after write.\n");
    exit(1);
}

echo "users table only: id={$row['id']} username={$username} password set (must change on login). ledgers untouched.\n";
echo "One-time password (not stored in git): {$plain}\n";
