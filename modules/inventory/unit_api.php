<?php
require_once '../../includes/config.php';
require_once '../../includes/unit_engine.php';
ame_unit_ensure($db);
$can_read_units = !empty($_SESSION['user_id']) && (
    (function_exists('ame_role_is_full_access') && ame_role_is_full_access($_SESSION['role'] ?? ''))
    || (function_exists('has_permission') && (
        has_permission($db, 'm-sales')
        || has_permission($db, 'm-inv')
        || has_permission($db, 'm-purchase')
    ))
);
if (!$can_read_units) {
    if (function_exists('ame_json_deny')) {
        ame_json_deny(403, 'ইউনিট দেখার অনুমতি নেই।', 'You cannot read product units.');
    }
    http_response_code(403);
    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode(['units' => [], 'hint' => '', 'base_id' => 0, 'status' => 'error']);
    exit;
}
header('Content-Type: application/json; charset=UTF-8');
$id = (int)($_GET['product_id'] ?? 0);
$role = ($_GET['role'] ?? '') === 'purchase' ? 'purchase' : 'sale';
if ($id <= 0) {
    echo json_encode(['units' => [], 'hint' => '', 'base_id' => 0]);
    exit;
}
echo json_encode([
    'base_id' => ame_unit_base_id($db, $id),
    'hint' => ame_unit_hint($db, $id),
    'stock' => ame_unit_stock_base($db, $id),
    'units' => ame_unit_options($db, $id, $role),
], JSON_UNESCAPED_UNICODE);
