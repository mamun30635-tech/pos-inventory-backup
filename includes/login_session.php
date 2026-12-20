<?php
/**
 * সফল পাসওয়ার্ড যাচাইয়ের পর সেশন সেটআপ (সাধারণ লগইন ও সুপার অ্যাডমিন OTP শেষে)।
 */
if (!function_exists('ame_login_finish_session')) {
    function ame_login_finish_session(mysqli $db, array $row, string $pass, bool $super_persistent = false, bool $password_already_verified = false): void
    {
        session_regenerate_id(true);
        $_SESSION['user_id'] = $row['id'];
        $_SESSION['username'] = $row['username'];
        $_SESSION['role'] = $row['role'];
        $_SESSION['auth_version'] = (int) ($row['auth_version'] ?? 0);

        if ($super_persistent && !empty($row['is_super_admin'])) {
            $_SESSION['is_super_admin'] = 1;
            $_SESSION['sa_persistent_session'] = 1;
            $_SESSION['last_activity'] = time();
        } else {
            $_SESSION['is_super_admin'] = 0;
            unset($_SESSION['sa_persistent_session']);
        }

        $needs_change = (int) ($row['must_change_password'] ?? 0) === 1;
        if (!$needs_change && !$password_already_verified && function_exists('ame_is_default_password')) {
            $needs_change = ame_is_default_password($pass, $row['password']);
        }
        if ($needs_change) {
            $_SESSION['must_change_password'] = 1;
            if ((int) ($row['must_change_password'] ?? 0) !== 1) {
                $flag = $db->prepare('UPDATE users SET must_change_password = 1 WHERE id = ? LIMIT 1');
                if ($flag) {
                    $uid = (int) $row['id'];
                    $flag->bind_param('i', $uid);
                    $flag->execute();
                    $flag->close();
                }
            }
        } else {
            unset($_SESSION['must_change_password']);
        }

        try {
            require_once __DIR__ . '/hrm_functions.php';
            ensure_hrm_schema($db);
            $employeeId = ensure_employee_for_user($db, (int) $row['id']);
            if ($employeeId > 0) {
                $_SESSION['employee_id'] = $employeeId;
            }
        } catch (Throwable $identityError) {
            error_log('Login identity sync failed: ' . $identityError->getMessage());
        }

        if (is_file(__DIR__ . '/user_presence.php')) {
            require_once __DIR__ . '/user_presence.php';
            if (function_exists('ame_presence_touch')) {
                ame_presence_touch($db, (int) $row['id'], '/index.php');
            }
        }

        if (function_exists('ensure_store_schema')) {
            try {
                ensure_store_schema($db);
                $assigned = ame_user_store_ids($db, (int) $row['id']);
                if (count($assigned) > 0) {
                    $_SESSION['current_store_id'] = (int) $assigned[0];
                }
                ame_resolve_current_store($db);
            } catch (Throwable $e) {
                error_log('Store login bind failed: ' . $e->getMessage());
            }
        }
    }
}