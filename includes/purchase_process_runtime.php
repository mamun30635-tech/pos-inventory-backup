<?php
/**
 * ক্রয় process_purchase.php — কমিট/guard ফাংশন (লাইভ purchase_functions পুরোনো থাকলেও fatal বন্ধ)।
 * process_purchase.php ও includes উভয় পথ থেকে লোড হয়।
 */
declare(strict_types=1);

$__amePurchaseDiag = dirname(__DIR__) . '/modules/purchase/purchase_diag_inc.php';
if (is_file($__amePurchaseDiag)) {
    require_once $__amePurchaseDiag;
}

if (!function_exists('ame_purchase_success_redirect_url')) {
    function ame_purchase_success_redirect_url(string $memo_no, int $supplier_id): string
    {
        return '/modules/purchase/memo_digital.php?memo='
            . rawurlencode($memo_no)
            . '&supplier_id=' . max(0, $supplier_id)
            . '&ok=1';
    }
}

if (!function_exists('ame_purchase_row_ref_lookup')) {
    function ame_purchase_row_ref_lookup(mysqli $db, int $purchase_row_id): ?array
    {
        if ($purchase_row_id <= 0) {
            return null;
        }
        $stmt = $db->prepare('SELECT memo_no, supplier_id FROM purchases WHERE id = ? LIMIT 1');
        if (!$stmt) {
            return null;
        }
        $stmt->bind_param('i', $purchase_row_id);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        if (!$row || trim((string)($row['memo_no'] ?? '')) === '') {
            return null;
        }
        return [
            'memo_no' => trim((string)$row['memo_no']),
            'supplier_id' => (int)($row['supplier_id'] ?? 0),
        ];
    }
}

if (!function_exists('ame_purchase_idempotency_ref_lookup')) {
    function ame_purchase_idempotency_ref_lookup(mysqli $db, string $scope, string $token): int
    {
        $scope = substr(trim($scope), 0, 40);
        $token = substr(trim($token), 0, 80);
        if ($scope === '' || $token === '') {
            return 0;
        }
        $stmt = $db->prepare('SELECT ref_id FROM idempotency_keys WHERE scope = ? AND token = ? LIMIT 1');
        if (!$stmt) {
            return 0;
        }
        $stmt->bind_param('ss', $scope, $token);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        return (int)($row['ref_id'] ?? 0);
    }
}

if (!function_exists('ame_purchase_recover_saved_payload')) {
    function ame_purchase_recover_saved_payload(mysqli $db, string $token, string $memo_no, int $supplier_id): ?array
    {
        if ($token !== '') {
            $ref = ame_purchase_idempotency_ref_lookup($db, 'purchase', $token);
            if ($ref > 0) {
                $hit = ame_purchase_row_ref_lookup($db, $ref);
                if ($hit) {
                    return $hit;
                }
            }
        }
        $memo_no = trim($memo_no);
        $supplier_id = (int)$supplier_id;
        if ($memo_no !== '' && $supplier_id > 0 && function_exists('purchase_memo_exists')
            && purchase_memo_exists($db, $supplier_id, $memo_no)) {
            return ['memo_no' => $memo_no, 'supplier_id' => $supplier_id];
        }
        return null;
    }
}

if (!function_exists('ame_purchase_safe_rollback')) {
    function ame_purchase_safe_rollback(mysqli $db): void
    {
        try {
            if ($db->connect_errno) {
                return;
            }
            $db->rollback();
        } catch (Throwable $e) {
            error_log('ame_purchase_safe_rollback: ' . $e->getMessage());
        }
    }
}

if (!function_exists('ame_purchase_ajax_commit_context')) {
    function ame_purchase_ajax_commit_context(bool $wants_json): void
    {
        if (function_exists('ame_purchase_diag_trace_from_request')) {
            ame_purchase_diag_trace_from_request();
        }
        $GLOBALS['ame_purchase_commit_ctx'] = [
            'wants_json' => $wants_json,
            'committed' => false,
            'memo' => '',
            'supplier_id' => 0,
            'customer_id' => 0,
        ];
        static $registered = false;
        if ($registered) {
            return;
        }
        $registered = true;
        register_shutdown_function(static function (): void {
            if (function_exists('ame_purchase_shutdown_json_guard')) {
                ame_purchase_shutdown_json_guard();
                return;
            }
            ame_purchase_shutdown_recover_success();
        });
    }
}

if (!function_exists('ame_purchase_commit_context_mark')) {
    function ame_purchase_commit_context_mark(string $memo_no, int $supplier_id, int $customer_id = 0): void
    {
        if (!isset($GLOBALS['ame_purchase_commit_ctx']) || !is_array($GLOBALS['ame_purchase_commit_ctx'])) {
            return;
        }
        $GLOBALS['ame_purchase_commit_ctx']['committed'] = true;
        $GLOBALS['ame_purchase_commit_ctx']['memo'] = trim($memo_no);
        $GLOBALS['ame_purchase_commit_ctx']['supplier_id'] = max(0, $supplier_id);
        $GLOBALS['ame_purchase_commit_ctx']['customer_id'] = max(0, $customer_id);
    }
}

if (!function_exists('ame_purchase_shutdown_recover_success')) {
    function ame_purchase_shutdown_recover_success(): void
    {
        $ctx = $GLOBALS['ame_purchase_commit_ctx'] ?? null;
        if (!is_array($ctx) || empty($ctx['committed']) || !empty($GLOBALS['ame_purchase_response_sent'])) {
            return;
        }
        $err = error_get_last();
        if ($err && !in_array((int)($err['type'] ?? 0), [E_ERROR, E_PARSE, E_COMPILE_ERROR, E_CORE_ERROR, E_USER_ERROR], true)) {
            return;
        }
        if (!function_exists('ame_purchase_respond_success')) {
            return;
        }
        if (function_exists('ame_error_clear_output')) {
            ame_error_clear_output();
        }
        ame_purchase_respond_success((bool)($ctx['wants_json'] ?? false), (string)($ctx['memo'] ?? ''), (int)($ctx['supplier_id'] ?? 0), false, true);
    }
}

if (!function_exists('ame_purchase_guard_recover_from_exception')) {
    function ame_purchase_guard_recover_from_exception(?Throwable $error = null): bool
    {
        $ctx = $GLOBALS['ame_purchase_commit_ctx'] ?? null;
        if (is_array($ctx) && !empty($ctx['committed']) && empty($GLOBALS['ame_purchase_response_sent'])
            && function_exists('ame_purchase_respond_success')) {
            error_log('Purchase guard recover after commit: ' . ($error ? $error->getMessage() : 'shutdown'));
            if (function_exists('ame_error_clear_output')) {
                ame_error_clear_output();
            }
            ame_purchase_respond_success(
                (bool)($ctx['wants_json'] ?? false),
                (string)($ctx['memo'] ?? ''),
                (int)($ctx['supplier_id'] ?? 0),
                false,
                true
            );
        }
        global $db;
        if (!empty($GLOBALS['ame_purchase_response_sent']) || !isset($db) || !($db instanceof mysqli)) {
            return !empty($GLOBALS['ame_purchase_response_sent']);
        }
        $work = is_array($GLOBALS['ame_purchase_work'] ?? null) ? $GLOBALS['ame_purchase_work'] : [];
        $wants_json = (bool)($ctx['wants_json'] ?? false);
        $recover = ame_purchase_recover_saved_payload(
            $db,
            (string)($work['token'] ?? ''),
            (string)($work['memo'] ?? ''),
            (int)($work['supplier_id'] ?? 0)
        );
        if ($recover && $wants_json && function_exists('ame_purchase_respond_success')) {
            error_log('Purchase guard recover from saved memo: ' . $recover['memo_no']);
            if (function_exists('ame_error_clear_output')) {
                ame_error_clear_output();
            }
            ame_purchase_respond_success($wants_json, $recover['memo_no'], $recover['supplier_id'], false, true);
        }
        return !empty($GLOBALS['ame_purchase_response_sent']);
    }
}

if (!function_exists('ame_purchase_process_install_guard')) {
    function ame_purchase_process_install_guard(): void
    {
        static $installed = false;
        if ($installed) {
            return;
        }
        $installed = true;
        $previous = set_exception_handler(static function (Throwable $error) use (&$previous): void {
            if (ame_purchase_guard_recover_from_exception($error)) {
                return;
            }
            if (is_callable($previous)) {
                $previous($error);
                return;
            }
            if (function_exists('ame_error_write_event') && function_exists('ame_error_render')) {
                $id = ame_error_write_event(
                    'UNCAUGHT_EXCEPTION',
                    $error->getMessage(),
                    $error->getFile(),
                    $error->getLine()
                );
                if (function_exists('ame_error_clear_output')) {
                    ame_error_clear_output();
                }
                ame_error_render($id, 500);
            }
        });
    }
}

if (!function_exists('ame_purchase_work_context_update')) {
    function ame_purchase_work_context_update(string $token, string $memo_no, int $supplier_id): void
    {
        $GLOBALS['ame_purchase_work'] = [
            'token' => substr(trim($token), 0, 80),
            'memo' => trim($memo_no),
            'supplier_id' => max(0, $supplier_id),
        ];
    }
}

if (!function_exists('ame_purchase_process_release_lock')) {
    function ame_purchase_process_release_lock(mysqli $db, ?string $memo_lock_key): void
    {
        if ($memo_lock_key === null || $memo_lock_key === '' || !function_exists('ame_unlock')) {
            return;
        }
        try {
            ame_unlock($db, $memo_lock_key);
        } catch (Throwable $e) {
            error_log('Purchase unlock: ' . $e->getMessage());
        }
    }
}

if (!defined('AME_PURCHASE_RUNTIME_VERSION')) {
    define('AME_PURCHASE_RUNTIME_VERSION', '10.98.1088');
}

if (!function_exists('ame_purchase_runtime_ensure_polyfills')) {
function ame_purchase_runtime_ensure_polyfills(): void
{
    if (!function_exists('ame_purchase_respond_client')) {
        function ame_purchase_respond_client(bool $as_json, string $message, string $code = 'error', int $status = 422, ?array $extra = null): void
        {
            $GLOBALS['ame_purchase_response_sent'] = true;
            if ($as_json) {
                if (!headers_sent()) {
                    http_response_code($status);
                    header('Content-Type: application/json; charset=UTF-8');
                    if (function_exists('ame_purchase_diag_trace_id')) {
                        header('X-Purchase-Trace-Id: ' . ame_purchase_diag_trace_id());
                    }
                }
                $stage = 'respond';
                if (is_array($extra) && isset($extra['stage']) && is_string($extra['stage'])) {
                    $stage = $extra['stage'];
                }
                $payload = [
                    'ok' => false,
                    'status' => 'error',
                    'code' => $code,
                    'error' => $code,
                    'message' => $message,
                    'stage' => $stage,
                ];
                if (is_array($extra) && $extra !== []) {
                    foreach (['purchase_saved', 'memo', 'supplier_id', 'redirect', 'error_id', 'customer_id', 'party_type', 'stage', 'hint_bn'] as $k) {
                        if (array_key_exists($k, $extra)) {
                            $payload[$k] = $extra[$k];
                        }
                    }
                }
                if (function_exists('ame_purchase_enrich_client_payload')) {
                    $payload = ame_purchase_enrich_client_payload($payload, $code, $stage);
                }
                echo json_encode($payload, JSON_UNESCAPED_UNICODE);
                exit;
            }
            die('❌ ' . htmlspecialchars($message, ENT_QUOTES, 'UTF-8') . ' <a href="add.php">ফিরে যান</a>');
        }
    }

    if (!function_exists('ame_purchase_respond_success')) {
        function ame_purchase_respond_success(bool $as_json, string $memo_no, int $supplier_id, bool $replayed = false, bool $recovered = false): void
        {
            $memo_no = trim($memo_no);
            $supplier_id = max(0, $supplier_id);
            $redirect = ame_purchase_success_redirect_url($memo_no, $supplier_id);
            $GLOBALS['ame_purchase_response_sent'] = true;
            if ($as_json) {
                if (!headers_sent()) {
                    http_response_code(200);
                    header('Content-Type: application/json; charset=UTF-8');
                }
                if ($replayed) {
                    $msg_bn = 'এই ক্রয় আগেই সংরক্ষিত হয়েছে।';
                    $code = 'replayed';
                } elseif ($recovered) {
                    $msg_bn = 'ক্রয় সংরক্ষিত হয়েছে — মেমোতে যাচ্ছেন।';
                    $code = 'recovered';
                } else {
                    $msg_bn = 'পণ্য ক্রয় সংরক্ষণ হয়েছে।';
                    $code = 'complete';
                }
                $payload = [
                    'ok' => true,
                    'status' => 'success',
                    'code' => $code,
                    'message' => $msg_bn,
                    'memo' => $memo_no,
                    'supplier_id' => $supplier_id,
                    'redirect' => $redirect,
                    'replayed' => $replayed,
                    'recovered' => $recovered,
                    'purchase_saved' => true,
                ];
                $ctx_cid = (int)($GLOBALS['ame_purchase_commit_ctx']['customer_id'] ?? 0);
                if ($ctx_cid > 0) {
                    $payload['customer_id'] = $ctx_cid;
                    $payload['party_type'] = 'customer';
                }
                echo json_encode($payload, JSON_UNESCAPED_UNICODE);
                exit;
            }
            header('Location: success.php?memo=' . rawurlencode($memo_no) . '&supplier_id=' . $supplier_id);
            exit;
        }
    }

    if (!function_exists('ame_purchase_resolve_party_customer_id')) {
        function ame_purchase_resolve_party_customer_id(mysqli $db, int $supplier_id, int $customer_id, string $party_type): int
        {
            $customer_id = max(0, $customer_id);
            $party_type = trim($party_type);
            if ($party_type !== 'customer') {
                return $customer_id;
            }
            if ($customer_id > 0) {
                return $customer_id;
            }
            if ($supplier_id <= 0) {
                return 0;
            }
            if (function_exists('ame_purchase_customer_ids_for_supplier')) {
                foreach (ame_purchase_customer_ids_for_supplier($db, $supplier_id) as $cid) {
                    if ($cid > 0) {
                        return $cid;
                    }
                }
            }
            if (function_exists('ame_purchase_find_customer_for_supplier')) {
                $found = ame_purchase_find_customer_for_supplier($db, $supplier_id);
                return $found > 0 ? $found : 0;
            }
            return 0;
        }
    }

    if (!function_exists('ame_purchase_process_uncaught')) {
        function ame_purchase_process_uncaught(
            Throwable $e,
            mysqli $db,
            bool $wants_json,
            bool $committed,
            string $token,
            string $memo_no,
            int $supplier_id
        ): void {
            if ($committed) {
                error_log('Purchase outer uncaught after commit: ' . $e->getMessage());
                ame_purchase_respond_success($wants_json, $memo_no, $supplier_id, false, true);
            }
            if (ame_purchase_guard_recover_from_exception($e)) {
                return;
            }
            error_log('Purchase outer uncaught: ' . $e->getMessage());
            $recover = ame_purchase_recover_saved_payload($db, $token, $memo_no, $supplier_id);
            if ($recover) {
                ame_purchase_respond_success($wants_json, $recover['memo_no'], $recover['supplier_id'], false, true);
            }
            $msg = 'সিস্টেম এরর হয়েছে, ক্রয় সংরক্ষণ করা যায়নি।';
            ame_purchase_respond_client($wants_json, $msg, 'server_error', 500, ['stage' => 'uncaught_outer']);
        }
    }
}
}