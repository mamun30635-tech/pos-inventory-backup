<?php
/**
 * Secrets live in .env or private_data (outside public_html), not MySQL dumps.
 * If APP_KEY is set (32+ hex or 16+ chars), files are encrypted at rest.
 */

function ame_secret_file(string $name): string
{
    $dir = defined('AME_PRIVATE_DATA_DIR')
        ? AME_PRIVATE_DATA_DIR
        : dirname(__DIR__, 2) . '/private_data';
    if (!is_dir($dir)) {
        @mkdir($dir, 0700, true);
    }
    return rtrim($dir, '/') . '/' . $name . '.secret.json';
}

function ame_secret_app_key(): string
{
    $key = trim((string) (getenv('APP_KEY') ?: ''));
    if (strlen($key) < 16) {
        return '';
    }
    return hash('sha256', $key, true);
}

function ame_secret_encrypt_payload(string $json): string
{
    $bin = ame_secret_app_key();
    if ($bin === '' || !function_exists('openssl_encrypt')) {
        return $json;
    }
    $iv = random_bytes(16);
    $raw = openssl_encrypt($json, 'AES-256-CBC', $bin, OPENSSL_RAW_DATA, $iv);
    if ($raw === false) {
        return $json;
    }
    return 'ENC1:' . base64_encode($iv . $raw);
}

function ame_secret_decrypt_payload(string $raw): string
{
    $raw = trim($raw);
    if (!str_starts_with($raw, 'ENC1:')) {
        return $raw;
    }
    $bin = ame_secret_app_key();
    if ($bin === '' || !function_exists('openssl_decrypt')) {
        return '';
    }
    $blob = base64_decode(substr($raw, 5), true);
    if ($blob === false || strlen($blob) < 17) {
        return '';
    }
    $iv = substr($blob, 0, 16);
    $ct = substr($blob, 16);
    $plain = openssl_decrypt($ct, 'AES-256-CBC', $bin, OPENSSL_RAW_DATA, $iv);
    return $plain === false ? '' : $plain;
}

function ame_secret_read(string $name): array
{
    $path = ame_secret_file($name);
    if (!is_readable($path)) {
        return [];
    }
    $raw = ame_secret_decrypt_payload((string) file_get_contents($path));
    $data = json_decode($raw, true);
    return is_array($data) ? $data : [];
}

function ame_secret_write(string $name, array $data): bool
{
    $path = ame_secret_file($name);
    $json = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if ($json === false) {
        return false;
    }
    $payload = ame_secret_encrypt_payload($json);
    $ok = @file_put_contents($path, $payload, LOCK_EX);
    if ($ok === false) {
        return false;
    }
    @chmod($path, 0600);
    return true;
}

function ame_env_nonempty(string $key): string
{
    $v = getenv($key);
    if ($v === false) {
        return '';
    }
    return trim((string)$v);
}
