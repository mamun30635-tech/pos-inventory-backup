<?php
require_once __DIR__ . '/../../includes/config.php';
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && function_exists('csrf_verify')) {
    csrf_verify();
}
header('Location: /modules/accounts/actions/process_transaction.php', true, 307);
exit;
