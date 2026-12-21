<?php
/**
 * Shared no-cache redirect & AJAX JSON response helpers for Sales Return v2 actions.
 * Keeps both direct PHP POST redirects (PRG 303 + no-cache + clean OB) and
 * fetch/AJAX instant top-window memo redirects consistent across all return forms.
 */
declare(strict_types=1);

if (!function_exists('ame_ret_v2_no_cache_headers')) {
    function ame_ret_v2_no_cache_headers(): void
    {
        if (!headers_sent()) {
            header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
            header('Pragma: no-cache');
            header('Expires: 0');
        }
    }
}

if (!function_exists('ame_ret_v2_wants_json')) {
    function ame_ret_v2_wants_json(): bool
    {
        $accept = strtolower((string)($_SERVER['HTTP_ACCEPT'] ?? ''));
        $xhr = strtolower((string)($_SERVER['HTTP_X_REQUESTED_WITH'] ?? ''));
        if (str_contains($accept, 'application/json')) {
            return true;
        }
        if ($xhr === 'fetch' || $xhr === 'xmlhttprequest') {
            return true;
        }
        if ((string)($_POST['_ajax'] ?? '') === '1') {
            return true;
        }
        return false;
    }
}

if (!function_exists('ame_ret_v2_clean_buffers')) {
    function ame_ret_v2_clean_buffers(): void
    {
        while (ob_get_level() > 0) {
            if (ob_get_length() === false || !@ob_end_clean()) {
                break;
            }
        }
    }
}

if (!function_exists('ame_ret_v2_view_url')) {
    function ame_ret_v2_view_url(int $return_id): string
    {
        $script = str_replace('\\', '/', (string)($_SERVER['SCRIPT_NAME'] ?? ''));
        $baseDir = rtrim(str_replace('\\', '/', dirname($script, 2)), '/');
        if ($baseDir === '' || $baseDir === '.') {
            $baseDir = '/modules/returns/v2';
        }
        return $baseDir . '/view.php?id=' . $return_id;
    }
}

if (!function_exists('ame_ret_v2_respond_success')) {
    function ame_ret_v2_respond_success(int $return_id, string $message, string $return_no = ''): void
    {
        $_SESSION['success'] = $message;
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_write_close();
        }
        ame_ret_v2_clean_buffers();
        ame_ret_v2_no_cache_headers();

        $viewUrl = ame_ret_v2_view_url($return_id);
        if (ame_ret_v2_wants_json()) {
            header('Content-Type: application/json; charset=UTF-8');
            echo json_encode([
                'ok' => true,
                'success' => true,
                'return_id' => $return_id,
                'return_no' => $return_no,
                'redirect' => $viewUrl,
                'message' => $message,
            ], JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
            exit;
        }

        header('Location: ' . $viewUrl . '&_t=' . time(), true, 303);
        exit;
    }
}

if (!function_exists('ame_ret_v2_respond_error')) {
    function ame_ret_v2_respond_error(string $message, string $fallback_relative, int $http_code = 400): void
    {
        if (ame_ret_v2_wants_json()) {
            if (session_status() === PHP_SESSION_ACTIVE) {
                session_write_close();
            }
            ame_ret_v2_clean_buffers();
            ame_ret_v2_no_cache_headers();
            http_response_code($http_code);
            header('Content-Type: application/json; charset=UTF-8');
            echo json_encode([
                'ok' => false,
                'success' => false,
                'message' => $message,
                'error' => $message,
            ], JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
            exit;
        }

        $_SESSION['error'] = $message;
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_write_close();
        }
        ame_ret_v2_clean_buffers();
        ame_ret_v2_no_cache_headers();
        header('Location: ' . $fallback_relative, true, 303);
        exit;
    }
}
