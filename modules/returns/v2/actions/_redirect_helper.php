<?php
/**
 * Shared no-cache native PRG 303 redirect helpers for Sales Return v2 actions.
 * Always cleans output buffers, sends no-store/no-cache headers, and performs
 * a direct HTTP 303 redirect to view.php (or back to the form on error).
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

if (!function_exists('ame_ret_v2_clean_buffers')) {
    function ame_ret_v2_clean_buffers(): void
    {
        while (ob_get_level() > 0) {
            if (!@ob_end_clean()) {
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
        header('Location: ' . $viewUrl . '&_t=' . time(), true, 303);
        exit;
    }
}

if (!function_exists('ame_ret_v2_respond_error')) {
    function ame_ret_v2_respond_error(string $message, string $fallback_relative, int $http_code = 400): void
    {
        $_SESSION['error'] = $message;
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_write_close();
        }
        ame_ret_v2_clean_buffers();
        ame_ret_v2_no_cache_headers();

        $sep = str_contains($fallback_relative, '?') ? '&' : '?';
        header('Location: ' . $fallback_relative . $sep . '_t=' . time(), true, 303);
        exit;
    }
}
