<?php
/**
 * storage/login_reset.pending থাকলে শুধু users টেবিলে admin বসায়।
 * কাস্টমার/সাপ্লায়ার খাতা ছুঁয় না।
 */
if (!function_exists('ame_pending_admin_credentials')) {
    function ame_pending_admin_credentials(): array
    {
        $username = 'admin';
        $fromEnv = trim((string)(getenv('ADMIN_RESET_PASSWORD') ?: ''));
        if ($fromEnv !== '' && strlen($fromEnv) >= 10) {
            return ['username' => $username, 'password' => $fromEnv, 'generated' => false];
        }
        $root = dirname(__DIR__);
        $once = $root . '/storage/admin_reset_password.txt';
        if (is_file($once)) {
            $existing = trim((string)file_get_contents($once));
            if (strlen($existing) >= 10) {
                return ['username' => $username, 'password' => $existing, 'generated' => false];
            }
        }
        try {
            $password = bin2hex(random_bytes(8));
        } catch (Throwable $e) {
            $password = sha1(uniqid('aponshop', true));
        }
        @mkdir($root . '/storage', 0750, true);
        @file_put_contents($once, $password . "\n");
        @chmod($once, 0600);
        return ['username' => $username, 'password' => $password, 'generated' => true];
    }
}

if (!function_exists('ame_apply_pending_admin_login')) {
    function ame_apply_pending_admin_login(mysqli $db): bool
    {
        $root = dirname(__DIR__);
        $flag = $root . '/storage/login_reset.pending';
        if (!is_file($flag)) {
            return false;
        }

        $creds = ame_pending_admin_credentials();
        $username = $creds['username'];
        $hash = password_hash($creds['password'], PASSWORD_DEFAULT);

        @$db->query("ALTER TABLE users ADD COLUMN IF NOT EXISTS is_super_admin TINYINT(1) NOT NULL DEFAULT 0");

        $stmt = $db->prepare(
            "UPDATE users
             SET password = ?, status = 1, role = 'Admin', is_super_admin = 0,
                 must_change_password = 1, locked_until = NULL, removed_at = NULL, purged_at = NULL
             WHERE username = ? LIMIT 1"
        );
        if (!$stmt) {
            return false;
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
                return false;
            }
            $ins->bind_param('ss', $username, $hash);
            if (!$ins->execute()) {
                $ins->close();
                return false;
            }
            $ins->close();
        }

        @$db->query("DELETE FROM login_attempts WHERE username = 'admin'");
        @unlink($flag);
        return true;
    }
}
