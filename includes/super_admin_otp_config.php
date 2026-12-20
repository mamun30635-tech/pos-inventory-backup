<?php
/**
 * Super Admin login OTP — গন্তব্য জিমেইল (.env থেকে)।
 * SUPER_ADMIN_OTP_EMAIL অথবা AME_SUPER_ADMIN_OTP_EMAIL সেট করুন।
 */
if (!defined('AME_SUPER_ADMIN_OTP_EMAIL')) {
    $mail = function_exists('ame_env_str')
        ? ame_env_str('SUPER_ADMIN_OTP_EMAIL', ame_env_str('AME_SUPER_ADMIN_OTP_EMAIL'))
        : (string) (getenv('SUPER_ADMIN_OTP_EMAIL') ?: getenv('AME_SUPER_ADMIN_OTP_EMAIL') ?: '');
    define('AME_SUPER_ADMIN_OTP_EMAIL', $mail);
}
if (!defined('AME_SUPER_ADMIN_OTP_ENABLED')) {
    define('AME_SUPER_ADMIN_OTP_ENABLED', true);
}
if (!defined('AME_SUPER_ADMIN_OTP_TTL_SEC')) {
    define('AME_SUPER_ADMIN_OTP_TTL_SEC', 300);
}
if (!defined('AME_SUPER_ADMIN_OTP_RESEND_SEC')) {
    define('AME_SUPER_ADMIN_OTP_RESEND_SEC', 20);
}
if (!defined('AME_SUPER_ADMIN_OTP_MAX_TRIES')) {
    define('AME_SUPER_ADMIN_OTP_MAX_TRIES', 5);
}
if (!defined('AME_SUPER_ADMIN_OTP_PENDING_SEC')) {
    define('AME_SUPER_ADMIN_OTP_PENDING_SEC', 900);
}
if (!defined('AME_SUPER_ADMIN_OTP_MAX_RESEND')) {
    define('AME_SUPER_ADMIN_OTP_MAX_RESEND', 4);
}
if (!defined('AME_SUPER_ADMIN_OTP_HOUR_CAP')) {
    define('AME_SUPER_ADMIN_OTP_HOUR_CAP', 40);
}