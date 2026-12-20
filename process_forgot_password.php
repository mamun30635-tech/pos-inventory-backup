<?php
require_once __DIR__ . '/includes/config.php';
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && function_exists('csrf_verify')) {
    csrf_verify();
    header('Location: /process_password_reset.php', true, 307);
    exit();
}
header('Location: forgot_password.php');
exit();
