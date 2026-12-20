<?php
/**
 * ক্রয় সম্পন্ন — স্ট্রাকচার্ড ত্রুটি + trace (১০.৯৮.১০৮৫)।
 */
declare(strict_types=1);

if (!function_exists('ame_purchase_diag_trace_from_request')) {
    function ame_purchase_diag_trace_from_request(): string
    {
        static $trace = null;
        if ($trace !== null) {
            return $trace;
        }
        $h = trim((string)($_SERVER['HTTP_X_PURCHASE_TRACE_ID'] ?? ''));
        if ($h === '') {
            $h = trim((string)($_POST['diag_trace'] ?? $_GET['trace'] ?? ''));
        }
        $h = preg_replace('/[^A-Za-z0-9_-]/', '', substr($h, 0, 64));
        if ($h === '') {
            try {
                $h = 'PTR-' . date('Ymd-His') . '-' . strtoupper(bin2hex(random_bytes(3)));
            } catch (Throwable $e) {
                $h = 'PTR-' . date('Ymd-His') . '-' . strtoupper(substr(sha1(uniqid('', true)), 0, 6));
            }
        }
        $trace = $h;
        $GLOBALS['ame_purchase_diag_trace'] = $h;
        return $h;
    }
}

if (!function_exists('ame_purchase_diag_trace_id')) {
    function ame_purchase_diag_trace_id(): string
    {
        if (!empty($GLOBALS['ame_purchase_diag_trace'])) {
            return (string)$GLOBALS['ame_purchase_diag_trace'];
        }
        return ame_purchase_diag_trace_from_request();
    }
}

if (!function_exists('ame_purchase_is_active_request')) {
    function ame_purchase_is_active_request(): bool
    {
        $path = strtolower(str_replace('\\', '/', (string)($_SERVER['SCRIPT_NAME'] ?? '')));
        if (str_contains($path, '/modules/purchase/process_purchase')) {
            return true;
        }
        if (isset($GLOBALS['ame_purchase_commit_ctx']) && is_array($GLOBALS['ame_purchase_commit_ctx'])) {
            return !empty($GLOBALS['ame_purchase_commit_ctx']['wants_json']);
        }
        return false;
    }
}

if (!function_exists('ame_purchase_hint_bn_for_code')) {
    function ame_purchase_hint_bn_for_code(string $code, string $stage = ''): string
    {
        $code = strtolower(trim($code));
        $stage = strtolower(trim($stage));
        $map = [
            'deploy_skew' => '১০.৯৮.১০৮৫ জিপ: add.php + process_purchase + উভয় purchase_process_runtime + purchase_functions একসাথে ওভাররাইট করুন। probe → ok:true হতে হবে।',
            'request_failed' => 'error_monitor লক্ষণ: purchase_functions/runtime guard মিসিং বা কমিটের পর uncaught। PURCHASE_DIAG জিপ পুরোটা আপলোড করুন; /tools/purchase_runtime_probe.php চালান।',
            'server_error' => 'Error ID দিয়ে private_data/logs/php_errors.log খুঁজুন। একই মেমো DB-তে COMPLETE আছে কিনা memo_digital দিয়ে দেখুন।',
            'validation' => 'লাইন আইটেম, মূল্য, মেমো ডুপ্লিকেট বা তারিখ ঠিক করুন; পেজ রিফ্রেশ করে আবার চেষ্টা করুন।',
            'insufficient_balance' => 'পেমেন্ট মোডালে পর্যাপ্ত ব্যালেন্সযুক্ত অ্যাকাউন্ট বেছে নিন।',
            'account_missing' => 'টাকা দিলে অ্যাকাউন্ট বাধ্যতামূলক — পেমেন্ট থেকে অ্যাকাউন্ট সিলেক্ট করুন।',
            'account_invalid' => 'নির্বাচিত অ্যাকাউন্ট সক্রিয় নেই — অন্য অ্যাকাউন্ট বেছে নিন।',
            'duplicate' => 'এই মেমো নম্বর ইতিমধ্যে আছে — নতুন নম্বর দিন অথবা ওই মেমো এডিট মোডে খুলুন।',
        ];
        if ($code !== '' && isset($map[$code])) {
            return $map[$code];
        }
        if ($stage === 'error_monitor') {
            return 'ক্রয় সম্পন্নের সময় সার্ভারে অপ্রত্যাশিত ত্রুটি — ১০৮৫ জিপে add.php সহ সব ফাইল একসাথে দিন।';
        }
        if ($stage === 'post_commit') {
            return 'ক্রয় ডেটাবেজে সেভ হয়েছিল; রিডাইরেক্ট ব্যর্থ — মেমো তালিকা থেকে মেমো খুলে দেখুন।';
        }
        return 'সমস্যা চললে probe স্ক্রিনশট + Error ID সাপোর্টে পাঠান।';
    }
}

if (!function_exists('ame_purchase_diag_error_id')) {
    function ame_purchase_diag_error_id(): string
    {
        if (function_exists('ame_error_request_id')) {
            return ame_error_request_id();
        }
        try {
            return 'PUR-' . date('Ymd-His') . '-' . strtoupper(bin2hex(random_bytes(3)));
        } catch (Throwable $e) {
            return 'PUR-' . date('Ymd-His') . '-' . strtoupper(substr(sha1(uniqid('', true)), 0, 6));
        }
    }
}

if (!function_exists('ame_purchase_enrich_client_payload')) {
    /**
     * @param array<string,mixed> $payload
     * @return array<string,mixed>
     */
    function ame_purchase_enrich_client_payload(array $payload, string $code, string $stage): array
    {
        $payload['stage'] = $stage !== '' ? $stage : ($payload['stage'] ?? 'purchase');
        if (empty($payload['error_id'])) {
            $payload['error_id'] = ame_purchase_diag_error_id();
        }
        $hint = trim((string)($payload['hint_bn'] ?? ''));
        if ($hint === '') {
            $payload['hint_bn'] = ame_purchase_hint_bn_for_code($code, $payload['stage']);
        }
        $payload['diag_trace'] = ame_purchase_diag_trace_id();
        if (!isset($payload['error']) && isset($payload['code'])) {
            $payload['error'] = (string)$payload['code'];
        }
        return $payload;
    }
}

if (!function_exists('ame_purchase_shutdown_json_guard')) {
    /**
     * ajax_complete: কমিট-পর recover, তারপর fatal হলে শেষ উপায়ে structured JSON।
     */
    function ame_purchase_shutdown_json_guard(): void
    {
        if (function_exists('ame_purchase_shutdown_recover_success')) {
            ame_purchase_shutdown_recover_success();
        }
        if (!empty($GLOBALS['ame_purchase_response_sent'])) {
            return;
        }
        $ctx = $GLOBALS['ame_purchase_commit_ctx'] ?? null;
        if (!is_array($ctx) || empty($ctx['wants_json'])) {
            return;
        }
        $err = error_get_last();
        if (!$err || !in_array((int)($err['type'] ?? 0), [E_ERROR, E_PARSE, E_COMPILE_ERROR, E_CORE_ERROR, E_USER_ERROR], true)) {
            return;
        }
        if (function_exists('ame_error_clear_output')) {
            ame_error_clear_output();
        }
        $fatalMsg = trim((string)($err['message'] ?? 'fatal'));
        $payload = [
            'ok' => false,
            'code' => 'fatal_shutdown',
            'error' => 'fatal_shutdown',
            'stage' => 'shutdown',
            'message' => 'ক্রয় সম্পন্নের সময় সার্ভারে গুরুতর ত্রুটি — পুরো ১০.৯৮.১০৮৬ জিপ ওভাররাইট করুন।',
            'fatal' => [
                'type' => (int)($err['type'] ?? 0),
                'message' => $fatalMsg,
                'file' => basename((string)($err['file'] ?? '')),
                'line' => (int)($err['line'] ?? 0),
            ],
        ];
        if (function_exists('ame_purchase_enrich_client_payload')) {
            $payload = ame_purchase_enrich_client_payload($payload, 'fatal_shutdown', 'shutdown');
        }
        $GLOBALS['ame_purchase_response_sent'] = true;
        if (function_exists('ame_purchase_emit_structured_json')) {
            ame_purchase_emit_structured_json($payload, 500);
            return;
        }
        if (!headers_sent()) {
            http_response_code(500);
            header('Content-Type: application/json; charset=UTF-8');
        }
        echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    }
}

if (!function_exists('ame_purchase_emit_structured_json')) {
    /**
     * @param array<string,mixed> $payload
     */
    function ame_purchase_emit_structured_json(array $payload, int $status = 500): void
    {
        if (!headers_sent()) {
            http_response_code($status);
            header('Content-Type: application/json; charset=UTF-8');
            header('Cache-Control: no-store');
            header('X-Purchase-Trace-Id: ' . ame_purchase_diag_trace_id());
        }
        echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    }
}

if (!function_exists('ame_purchase_error_monitor_payload')) {
    /**
     * @return array<string,mixed>
     */
    function ame_purchase_error_monitor_payload(string $error_id, string $type = 'request_failed'): array
    {
        $code = 'request_failed';
        $message = 'ক্রয় সম্পন্নের সময় সার্ভার ত্রুটি — নিচের Error ID সাপোর্টে দিন।';
        $payload = [
            'ok' => false,
            'error' => $code,
            'code' => $code,
            'stage' => 'error_monitor',
            'message' => $message,
            'error_id' => $error_id,
            'event_type' => $type,
        ];
        return ame_purchase_enrich_client_payload($payload, $code, 'error_monitor');
    }
}