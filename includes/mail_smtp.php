<?php
/**
 * Direct SMTP (STARTTLS / SMTPS). Used for Super Admin Gmail OTP on Hostinger.
 * Credentials come from .env — never logged.
 */

if (!function_exists('ame_mail_last_error')) {
    function ame_mail_last_error(?string $set = null): string
    {
        static $err = '';
        if ($set !== null) {
            $err = $set;
        }
        return $err;
    }
}

if (!function_exists('ame_smtp_settings')) {
    function ame_smtp_settings(): array
    {
        $user = function_exists('ame_env_str') ? ame_env_str('SMTP_USER') : (string) (getenv('SMTP_USER') ?: '');
        if ($user === '' && function_exists('ame_env_str')) {
            $user = ame_env_str('SMTP_USERNAME');
        }
        $pass = function_exists('ame_env_str') ? ame_env_str('SMTP_PASS') : (string) (getenv('SMTP_PASS') ?: '');
        if ($pass === '' && function_exists('ame_env_str')) {
            $pass = ame_env_str('SMTP_PASSWORD');
        }
        $host = function_exists('ame_env_str') ? ame_env_str('SMTP_HOST') : (string) (getenv('SMTP_HOST') ?: '');
        $port = (int) (function_exists('ame_env_str') ? ame_env_str('SMTP_PORT') : (getenv('SMTP_PORT') ?: 0));
        $secure = strtolower(function_exists('ame_env_str') ? ame_env_str('SMTP_SECURE') : (string) (getenv('SMTP_SECURE') ?: ''));
        $from = function_exists('ame_env_str') ? ame_env_str('SMTP_FROM') : (string) (getenv('SMTP_FROM') ?: '');
        $userLow = strtolower($user);
        if ($host === '' && $user !== '' && (str_ends_with($userLow, '@gmail.com') || str_ends_with($userLow, '@googlemail.com'))) {
            $host = 'smtp.gmail.com';
        }
        if ($port <= 0) {
            $port = ($secure === 'ssl') ? 465 : 587;
        }
        if ($secure === '') {
            $secure = ($port === 465) ? 'ssl' : 'tls';
        }
        if ($from === '') {
            $from = $user;
        }
        return [
            'user' => $user,
            'pass' => $pass,
            'host' => $host,
            'port' => $port,
            'secure' => $secure,
            'from' => $from,
        ];
    }
}

if (!function_exists('ame_smtp_ready')) {
    function ame_smtp_ready(): bool
    {
        $s = ame_smtp_settings();
        return $s['user'] !== '' && $s['pass'] !== '' && $s['host'] !== '' && $s['from'] !== '';
    }
}

if (!function_exists('ame_mail_can_reach_gmail')) {
    function ame_mail_can_reach_gmail(): bool
    {
        if (ame_smtp_ready()) {
            return true;
        }
        return defined('BREVO_API_KEY') && BREVO_API_KEY !== '';
    }
}

if (!function_exists('ame_smtp_cmd')) {
    /**
     * @param resource $fp
     */
    function ame_smtp_cmd($fp, string $line, string $expectPrefix): bool
    {
        if ($line !== '') {
            fwrite($fp, $line . "\r\n");
        }
        $reply = '';
        while (!feof($fp)) {
            $chunk = fgets($fp, 2048);
            if ($chunk === false) {
                break;
            }
            $reply .= $chunk;
            if (isset($chunk[3]) && $chunk[3] === ' ') {
                break;
            }
        }
        $ok = str_starts_with(trim($reply), $expectPrefix);
        if (!$ok) {
            $clean = trim(preg_replace('/[\x00-\x08\x0b\x0c\x0e-\x1f]/', '', $reply) ?? '');
            if (strlen($clean) > 180) {
                $clean = substr($clean, 0, 180);
            }
            ame_mail_last_error('SMTP: ' . ($clean !== '' ? $clean : 'no reply'));
        }
        return $ok;
    }
}

if (!function_exists('ame_send_email_via_smtp')) {
    function ame_send_email_via_smtp(string $to, string $subject, string $bodyHtml): bool
    {
        $s = ame_smtp_settings();
        if ($s['user'] === '' || $s['pass'] === '' || $s['host'] === '') {
            ame_mail_last_error('SMTP ইউজার/পাসওয়ার্ড/.হোস্ট সেট নেই।');
            return false;
        }
        $to = trim($to);
        if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
            ame_mail_last_error('প্রাপক ইমেইল সঠিক নয়।');
            return false;
        }
        $from = $s['from'];
        if (!filter_var($from, FILTER_VALIDATE_EMAIL)) {
            ame_mail_last_error('প্রেরক ইমেইল সঠিক নয়।');
            return false;
        }

        $remote = ($s['secure'] === 'ssl' ? 'ssl://' : '') . $s['host'] . ':' . $s['port'];
        $errno = 0;
        $errstr = '';
        $fp = @stream_socket_client(
            $remote,
            $errno,
            $errstr,
            20,
            STREAM_CLIENT_CONNECT,
            stream_context_create(['ssl' => ['verify_peer' => true, 'verify_peer_name' => true]])
        );
        if (!is_resource($fp)) {
            ame_mail_last_error('SMTP সংযোগ হয়নি: ' . trim($errstr . ' #' . $errno));
            return false;
        }
        stream_set_timeout($fp, 20);

        $ehloHost = preg_replace('/^www\./', '', (string) ($_SERVER['HTTP_HOST'] ?? 'localhost')) ?: 'localhost';
        $ok = ame_smtp_cmd($fp, '', '220')
            && ame_smtp_cmd($fp, 'EHLO ' . $ehloHost, '250');
        if ($ok && $s['secure'] === 'tls') {
            $ok = ame_smtp_cmd($fp, 'STARTTLS', '220');
            if ($ok) {
                $crypto = @stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLS_CLIENT);
                $ok = $crypto === true;
                if (!$ok) {
                    ame_mail_last_error('SMTP STARTTLS হয়নি।');
                } else {
                    $ok = ame_smtp_cmd($fp, 'EHLO ' . $ehloHost, '250');
                }
            }
        }
        if ($ok) {
            $ok = ame_smtp_cmd($fp, 'AUTH LOGIN', '334')
                && ame_smtp_cmd($fp, base64_encode($s['user']), '334')
                && ame_smtp_cmd($fp, base64_encode($s['pass']), '235');
        }

        $shop = function_exists('shop_name') ? shop_name() : 'Shop Management';
        $encSubject = '=?UTF-8?B?' . base64_encode($subject) . '?=';
        $encFrom = '=?UTF-8?B?' . base64_encode($shop) . '?=';
        $headers = "MIME-Version: 1.0\r\n"
            . "Content-Type: text/html; charset=UTF-8\r\n"
            . "From: {$encFrom} <{$from}>\r\n"
            . "To: <{$to}>\r\n"
            . "Subject: {$encSubject}\r\n"
            . "Date: " . date('r') . "\r\n";

        if ($ok) {
            $ok = ame_smtp_cmd($fp, 'MAIL FROM:<' . $from . '>', '250')
                && ame_smtp_cmd($fp, 'RCPT TO:<' . $to . '>', '250')
                && ame_smtp_cmd($fp, 'DATA', '354');
        }
        if ($ok) {
            fwrite($fp, $headers . "\r\n" . $bodyHtml . "\r\n.\r\n");
            $ok = ame_smtp_cmd($fp, '', '250');
        }
        fwrite($fp, "QUIT\r\n");
        fclose($fp);
        if ($ok) {
            ame_mail_last_error('');
            error_log('[Mail/SMTP] sent to ' . $to . ' via ' . $s['host']);
            return true;
        }
        error_log('[Mail/SMTP] failed to ' . $to . ' — ' . ame_mail_last_error());
        return false;
    }
}
