<?php
/**
 * সুপার অ্যাডমিন (is_super_admin=1) — ইমেইল OTP গেট। অন্য ইউজারে প্রযোজ্য নয়।
 */
require_once __DIR__ . '/super_admin_otp_config.php';
require_once __DIR__ . '/mail_functions.php';

if (!function_exists('ame_sa_otp_secret')) {
    function ame_sa_otp_secret(): string
    {
        if (function_exists('ame_audit_secret')) {
            return ame_audit_secret();
        }
        return hash('sha256', __DIR__ . '|sa_otp');
    }
}

if (!function_exists('ame_sa_otp_hash')) {
    function ame_sa_otp_hash(int $userId, string $code): string
    {
        return hash_hmac('sha256', $code, ame_sa_otp_secret() . '|uid:' . $userId);
    }
}

if (!function_exists('ame_sa_otp_ensure_schema')) {
    function ame_sa_otp_ensure_schema(mysqli $db): void
    {
        static $done = false;
        if ($done) {
            return;
        }
        $done = true;
        @$db->query(
            "CREATE TABLE IF NOT EXISTS super_admin_otp (
                id INT UNSIGNED NOT NULL AUTO_INCREMENT,
                user_id INT UNSIGNED NOT NULL,
                gate_token CHAR(64) NOT NULL,
                code_hash CHAR(64) NOT NULL,
                expires_at DATETIME NOT NULL,
                sent_at DATETIME NOT NULL,
                attempts INT UNSIGNED NOT NULL DEFAULT 0,
                used TINYINT(1) NOT NULL DEFAULT 0,
                ip_hint VARCHAR(64) DEFAULT NULL,
                PRIMARY KEY (id),
                KEY sa_otp_user_active (user_id, used, expires_at),
                KEY sa_otp_gate (gate_token)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
        );
        @$db->query(
            "CREATE TABLE IF NOT EXISTS super_admin_gate_settings (
                id TINYINT UNSIGNED NOT NULL PRIMARY KEY,
                otp_email VARCHAR(190) NOT NULL DEFAULT '',
                otp_enabled TINYINT(1) NOT NULL DEFAULT 1,
                updated_at DATETIME NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
        );
    }
}

if (!function_exists('ame_user_row_requires_sa_otp')) {
    function ame_user_row_requires_sa_otp(array $row): bool
    {
        if (!AME_SUPER_ADMIN_OTP_ENABLED) {
            return false;
        }
        if ((int) ($row['is_super_admin'] ?? 0) === 1) {
            return true;
        }
        $role = strtolower(trim((string) ($row['role'] ?? '')));
        $role = str_replace([' ', '-'], '_', $role);
        return in_array($role, ['admin', 'super_admin', 'superadmin'], true);
    }
}

if (!function_exists('ame_sa_otp_destination_email')) {
    function ame_sa_otp_destination_email(mysqli $db, array $row): ?string
    {
        $env = trim(AME_SUPER_ADMIN_OTP_EMAIL);
        if ($env !== '' && filter_var($env, FILTER_VALIDATE_EMAIL)) {
            return $env;
        }
        ame_sa_otp_ensure_schema($db);
        $stored = '';
        $res = @$db->query('SELECT otp_email FROM super_admin_gate_settings WHERE id = 1 LIMIT 1');
        if ($res instanceof mysqli_result) {
            $srow = $res->fetch_assoc();
            $stored = trim((string) ($srow['otp_email'] ?? ''));
            $res->free();
        }
        if ($stored !== '' && filter_var($stored, FILTER_VALIDATE_EMAIL)) {
            return $stored;
        }
        $mail = trim((string) ($row['email'] ?? ''));
        if ($mail !== '' && filter_var($mail, FILTER_VALIDATE_EMAIL)) {
            return $mail;
        }
        return null;
    }
}

if (!function_exists('ame_sa_otp_save_email')) {
    function ame_sa_otp_save_email(mysqli $db, string $email): string
    {
        $email = trim($email);
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return 'সঠিক জিমেইল লিখুন।';
        }
        ame_sa_otp_ensure_schema($db);
        $stmt = $db->prepare(
            'INSERT INTO super_admin_gate_settings (id, otp_email, otp_enabled, updated_at)
             VALUES (1, ?, 1, NOW())
             ON DUPLICATE KEY UPDATE otp_email = VALUES(otp_email), otp_enabled = 1, updated_at = NOW()'
        );
        if (!$stmt) {
            return 'সংরক্ষণ যায়নি।';
        }
        $stmt->bind_param('s', $email);
        $ok = $stmt->execute();
        $stmt->close();
        return $ok ? '' : 'সংরক্ষণ যায়নি।';
    }
}

if (!function_exists('ame_sa_otp_mask_email')) {
    function ame_sa_otp_mask_email(string $email): string
    {
        $at = strpos($email, '@');
        if ($at === false || $at < 2) {
            return '***';
        }
        return substr($email, 0, 2) . str_repeat('*', max(1, $at - 2)) . substr($email, $at);
    }
}

if (!function_exists('ame_sa_otp_invalidate_user')) {
    function ame_sa_otp_invalidate_user(mysqli $db, int $userId): void
    {
        $stmt = $db->prepare('UPDATE super_admin_otp SET used = 1 WHERE user_id = ? AND used = 0');
        if ($stmt) {
            $stmt->bind_param('i', $userId);
            $stmt->execute();
            $stmt->close();
        }
    }
}

if (!function_exists('ame_sa_otp_send_new')) {
    function ame_sa_otp_send_new(mysqli $db, int $userId, string $gateToken, string $toEmail, string $username): bool
    {
        $hourStmt = $db->prepare(
            'SELECT COUNT(*) AS c FROM super_admin_otp WHERE user_id = ? AND sent_at > DATE_SUB(NOW(), INTERVAL 1 HOUR)'
        );
        if ($hourStmt) {
            $hourStmt->bind_param('i', $userId);
            $hourStmt->execute();
            $hourRow = $hourStmt->get_result()->fetch_assoc();
            $hourStmt->close();
            if ((int) ($hourRow['c'] ?? 0) >= AME_SUPER_ADMIN_OTP_HOUR_CAP) {
                if (function_exists('ame_mail_last_error')) {
                    ame_mail_last_error('এই এক ঘণ্টায় অনেকবার OTP পাঠানো হয়েছে। কিছুক্ষণ পর আবার চেষ্টা করুন।');
                }
                return false;
            }
        }
        ame_sa_otp_invalidate_user($db, $userId);
        $code = (string) random_int(100000, 999999);
        $hash = ame_sa_otp_hash($userId, $code);
        $expires = date('Y-m-d H:i:s', time() + AME_SUPER_ADMIN_OTP_TTL_SEC);
        $sent = date('Y-m-d H:i:s');
        $ip = substr((string) ($_SERVER['REMOTE_ADDR'] ?? ''), 0, 64);

        $stmt = $db->prepare(
            'INSERT INTO super_admin_otp (user_id, gate_token, code_hash, expires_at, sent_at, ip_hint)
             VALUES (?, ?, ?, ?, ?, ?)'
        );
        if (!$stmt) {
            return false;
        }
        $stmt->bind_param('isssss', $userId, $gateToken, $hash, $expires, $sent, $ip);
        $ok = $stmt->execute();
        $stmt->close();
        if (!$ok) {
            return false;
        }

        $shop = function_exists('shop_name') ? shop_name() : 'Shop Management';
        $ttlMin = (int) ceil(AME_SUPER_ADMIN_OTP_TTL_SEC / 60);
        $subject = $shop . ' — সুপার অ্যাডমিন লগইন কোড';
        $inner = '<!DOCTYPE html><html><body style="background:#f8fafc;margin:0;padding:20px;">'
            . '<div style="font-family:system-ui,sans-serif;max-width:420px;margin:0 auto;background:#fff;border:1px solid #e2e8f0;border-radius:12px;padding:20px;">'
            . '<h2 style="margin:0 0 12px;color:#0f172a;">সুপার অ্যাডমিন লগইন OTP</h2>'
            . '<p style="color:#334155;">হ্যালো <strong>' . htmlspecialchars($username, ENT_QUOTES, 'UTF-8') . '</strong>,</p>'
            . '<p style="font-size:32px;font-weight:800;letter-spacing:8px;margin:20px 0;color:#0f172a;">' . htmlspecialchars($code, ENT_QUOTES, 'UTF-8') . '</p>'
            . '<p style="color:#334155;">মেয়াদ: <strong>' . $ttlMin . ' মিনিট</strong>। ভুল চেষ্টা সীমা আছে।</p>'
            . '<p style="color:#94a3b8;font-size:13px;">আপনি চেষ্টা করেননি? এই ইমেইল উপেক্ষা করুন।</p></div></body></html>';

        $sentOk = send_simple_email($toEmail, $subject, $inner);
        if (!$sentOk) {
            $why = function_exists('ame_mail_last_error') ? ame_mail_last_error() : '';
            error_log('[SA-OTP] email send failed for user ' . $userId . ($why !== '' ? (' — ' . $why) : ''));
            $del = $db->prepare('DELETE FROM super_admin_otp WHERE user_id = ? AND gate_token = ?');
            if ($del) {
                $del->bind_param('is', $userId, $gateToken);
                $del->execute();
                $del->close();
            }
            ame_sa_otp_invalidate_user($db, $userId);
        }
        if (function_exists('log_activity')) {
            log_activity('SuperAdmin OTP sent', 'Security', $username, [
                'action_type' => 'sa_otp_send',
                'entity_type' => 'user',
                'entity_id' => (string) $userId,
                'reference' => ame_sa_otp_mask_email($toEmail),
                'success' => $sentOk ? '1' : '0',
            ]);
        }
        return $sentOk;
    }
}

if (!function_exists('ame_sa_otp_begin_after_password')) {
    /**
     * @return array{ok:bool,need_email?:bool,error?:string}
     */
    function ame_sa_otp_begin_after_password(mysqli $db, array $row): array
    {
        $userId = (int) ($row['id'] ?? 0);
        if ($userId <= 0) {
            return ['ok' => false, 'error' => 'ইউজার পাওয়া যায়নি।'];
        }
        unset($_SESSION['user_id'], $_SESSION['is_super_admin'], $_SESSION['sa_persistent_session']);
        $email = ame_sa_otp_destination_email($db, $row);
        if ($email === null) {
            $_SESSION['sa_otp_need_email'] = [
                'uid' => $userId,
                'until' => time() + AME_SUPER_ADMIN_OTP_PENDING_SEC,
            ];
            error_log('[SA-OTP] no destination email for user ' . $userId);
            return ['ok' => false, 'need_email' => true, 'error' => 'আগে OTP-এর জিমেইল সেট করুন।'];
        }
        unset($_SESSION['sa_otp_need_email']);
        ame_sa_otp_ensure_schema($db);
        $gate = bin2hex(random_bytes(24));
        $_SESSION['sa_otp_gate'] = [
            'uid' => $userId,
            'token' => $gate,
            'until' => time() + AME_SUPER_ADMIN_OTP_PENDING_SEC,
            'email_mask' => ame_sa_otp_mask_email($email),
            'sent_at' => time(),
            'expires_at' => time() + AME_SUPER_ADMIN_OTP_TTL_SEC,
            'resends' => 0,
        ];

        $sent = ame_sa_otp_send_new($db, $userId, $gate, $email, (string) ($row['username'] ?? 'super'));
        if (!$sent) {
            unset($_SESSION['sa_otp_gate']);
            $why = function_exists('ame_mail_last_error') ? ame_mail_last_error() : '';
            return [
                'ok' => false,
                'error' => $why !== ''
                    ? $why
                    : 'জিমেইলে OTP পাঠানো যায়নি। SMTP অথবা Brevo সেট করুন।',
            ];
        }
        return ['ok' => true];
    }
}

if (!function_exists('ame_sa_otp_need_email_valid')) {
    function ame_sa_otp_need_email_valid(): ?array
    {
        $gate = $_SESSION['sa_otp_need_email'] ?? null;
        if (!is_array($gate)) {
            return null;
        }
        if (time() > (int) ($gate['until'] ?? 0) || (int) ($gate['uid'] ?? 0) <= 0) {
            unset($_SESSION['sa_otp_need_email']);
            return null;
        }
        return $gate;
    }
}

if (!function_exists('ame_sa_otp_gate_valid')) {
    function ame_sa_otp_gate_valid(): ?array
    {
        $gate = $_SESSION['sa_otp_gate'] ?? null;
        if (!is_array($gate)) {
            return null;
        }
        if (time() > (int) ($gate['until'] ?? 0)) {
            unset($_SESSION['sa_otp_gate']);
            return null;
        }
        if ((int) ($gate['uid'] ?? 0) <= 0 || trim((string) ($gate['token'] ?? '')) === '') {
            return null;
        }
        return $gate;
    }
}

if (!function_exists('ame_sa_otp_verify_submitted')) {
    function ame_sa_otp_verify_submitted(mysqli $db, string $code): array
    {
        $gate = ame_sa_otp_gate_valid();
        if ($gate === null) {
            return ['ok' => false, 'error' => 'সময় শেষ। আবার লগইন করুন।'];
        }
        $code = preg_replace('/\D/', '', $code) ?? '';
        if (strlen($code) !== 6) {
            return ['ok' => false, 'error' => '৬ অঙ্কের কোড লিখুন।'];
        }

        $uid = (int) $gate['uid'];
        $token = (string) $gate['token'];
        ame_sa_otp_ensure_schema($db);

        $db->begin_transaction();
        try {
            $stmt = $db->prepare(
                "SELECT id, code_hash, attempts, expires_at FROM super_admin_otp
                 WHERE user_id = ? AND gate_token = ? AND used = 0
                 ORDER BY id DESC LIMIT 1 FOR UPDATE"
            );
            if (!$stmt) {
                throw new RuntimeException('db');
            }
            $stmt->bind_param('is', $uid, $token);
            $stmt->execute();
            $otpRow = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if (!$otpRow) {
                $db->rollback();
                return ['ok' => false, 'error' => 'কোডের মেয়াদ শেষ। Resend চাপুন বা আবার লগইন করুন।'];
            }
            if (strtotime((string) $otpRow['expires_at']) < time()) {
                $db->query('UPDATE super_admin_otp SET used = 1 WHERE id = ' . (int) $otpRow['id']);
                $db->commit();
                return ['ok' => false, 'error' => 'কোডের মেয়াদ শেষ হয়েছে। নতুন কোড পাঠান।'];
            }
            $attempts = (int) ($otpRow['attempts'] ?? 0);
            if ($attempts >= AME_SUPER_ADMIN_OTP_MAX_TRIES) {
                $db->query('UPDATE super_admin_otp SET used = 1 WHERE id = ' . (int) $otpRow['id']);
                $db->commit();
                return ['ok' => false, 'error' => 'অনেকবার ভুল চেষ্টা। নতুন কোড পাঠান।'];
            }

            $expected = (string) $otpRow['code_hash'];
            $given = ame_sa_otp_hash($uid, $code);
            if (!hash_equals($expected, $given)) {
                $stmt = $db->prepare('UPDATE super_admin_otp SET attempts = attempts + 1 WHERE id = ?');
                $oid = (int) $otpRow['id'];
                $stmt->bind_param('i', $oid);
                $stmt->execute();
                $stmt->close();
                $db->commit();
                if (function_exists('log_activity')) {
                    log_activity('SuperAdmin OTP fail', 'Security', (string) ($_SESSION['sa_otp_gate']['email_mask'] ?? ''), [
                        'action_type' => 'sa_otp_fail',
                        'entity_type' => 'user',
                        'entity_id' => (string) $uid,
                    ]);
                }
                $left = AME_SUPER_ADMIN_OTP_MAX_TRIES - $attempts - 1;
                return ['ok' => false, 'error' => 'ভুল কোড। বাকি চেষ্টা: ' . max(0, $left)];
            }

            $stmt = $db->prepare('UPDATE super_admin_otp SET used = 1 WHERE id = ?');
            $oid = (int) $otpRow['id'];
            $stmt->bind_param('i', $oid);
            $stmt->execute();
            $stmt->close();
            $db->commit();
        } catch (Throwable $e) {
            $db->rollback();
            error_log('[SA-OTP] verify: ' . $e->getMessage());
            return ['ok' => false, 'error' => 'সার্ভার ত্রুটি। পরে চেষ্টা করুন।'];
        }

        $stmt = $db->prepare('SELECT * FROM users WHERE id = ? AND is_super_admin = 1 LIMIT 1');
        $stmt->bind_param('i', $uid);
        $stmt->execute();
        $userRow = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$userRow || (int) ($userRow['status'] ?? 0) !== 1) {
            unset($_SESSION['sa_otp_gate']);
            return ['ok' => false, 'error' => 'অ্যাকাউন্ট বৈধ নয়।'];
        }

        unset($_SESSION['sa_otp_gate']);
        return ['ok' => true, 'row' => $userRow];
    }
}

if (!function_exists('ame_sa_otp_resend')) {
    function ame_sa_otp_resend(mysqli $db): array
    {
        $gate = ame_sa_otp_gate_valid();
        if ($gate === null) {
            return ['ok' => false, 'error' => 'সময় শেষ। আবার লগইন করুন।'];
        }
        $uid = (int) $gate['uid'];
        $token = (string) $gate['token'];
        ame_sa_otp_ensure_schema($db);

        $stmt = $db->prepare(
            'SELECT sent_at FROM super_admin_otp WHERE user_id = ? AND gate_token = ? AND used = 0 ORDER BY id DESC LIMIT 1'
        );
        if ($stmt) {
            $stmt->bind_param('is', $uid, $token);
            $stmt->execute();
            $last = $stmt->get_result()->fetch_assoc();
            $stmt->close();
            if ($last && (time() - strtotime((string) $last['sent_at'])) < AME_SUPER_ADMIN_OTP_RESEND_SEC) {
                $wait = AME_SUPER_ADMIN_OTP_RESEND_SEC - (time() - strtotime((string) $last['sent_at']));
                return ['ok' => false, 'error' => $wait . ' সেকেন্ড পর আবার পাঠান।'];
            }
        }
        $resends = (int) ($gate['resends'] ?? 0);
        if ($resends >= AME_SUPER_ADMIN_OTP_MAX_RESEND) {
            return ['ok' => false, 'error' => 'এই সেশনে আর OTP পাঠানো যাবে না। আবার লগইন করুন।'];
        }

        $stmt = $db->prepare('SELECT * FROM users WHERE id = ? AND is_super_admin = 1 LIMIT 1');
        $stmt->bind_param('i', $uid);
        $stmt->execute();
        $userRow = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        if (!$userRow) {
            return ['ok' => false, 'error' => 'অ্যাকাউন্ট পাওয়া যায়নি।'];
        }
        $email = ame_sa_otp_destination_email($db, $userRow);
        if ($email === null) {
            return ['ok' => false, 'error' => 'ইমেইল সেট করা নেই।'];
        }
        if (!ame_sa_otp_send_new($db, $uid, $token, $email, (string) ($userRow['username'] ?? ''))) {
            $why = function_exists('ame_mail_last_error') ? ame_mail_last_error() : '';
            return ['ok' => false, 'error' => $why !== '' ? $why : 'ইমেইল পাঠানো যায়নি। SMTP/Brevo চেক করুন।'];
        }
        $_SESSION['sa_otp_gate']['resends'] = $resends + 1;
        $_SESSION['sa_otp_gate']['sent_at'] = time();
        $_SESSION['sa_otp_gate']['expires_at'] = time() + AME_SUPER_ADMIN_OTP_TTL_SEC;
        return ['ok' => true];
    }
}

if (!function_exists('ame_sa_session_skip_idle')) {
    function ame_sa_session_skip_idle(): bool
    {
        if (empty($_SESSION['sa_persistent_session'])) {
            return false;
        }
        if (function_exists('ame_is_super_admin') && ame_is_super_admin()) {
            return true;
        }
        return !empty($_SESSION['is_super_admin']);
    }
}