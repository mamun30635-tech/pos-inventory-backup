<?php
/**
 * Display-name change for staff and login users (not admin).
 * IDs stay the same so work history and amounts stay with that person.
 * Snapshots on bills are updated so sales/invoices show the new name.
 */

if (!function_exists('ame_staff_has_table') && is_file(__DIR__ . '/staff_duty.php')) {
    require_once __DIR__ . '/staff_duty.php';
}

function ame_staff_rename_role_locked(string $role): bool
{
    $role = strtolower(trim($role));
    return in_array($role, ['admin', 'superadmin', 'super_admin', 'super-admin', 'owner'], true);
}

function ame_staff_name_is_locked(mysqli $db, int $userId = 0, int $empId = 0): bool
{
    if ($userId > 0 && is_file(__DIR__ . '/super_admin.php')) {
        require_once __DIR__ . '/super_admin.php';
        if (function_exists('ame_super_admin_user_ids') && in_array($userId, ame_super_admin_user_ids($db), true)) {
            return true;
        }
    }
    if ($userId > 0 && function_exists('ame_staff_has_table') && ame_staff_has_table($db, 'users')) {
        $st = @$db->prepare('SELECT role FROM users WHERE id = ? LIMIT 1');
        if ($st) {
            $st->bind_param('i', $userId);
            $st->execute();
            $role = strtolower(trim((string) ($st->get_result()->fetch_assoc()['role'] ?? '')));
            $st->close();
            if (ame_staff_rename_role_locked($role)) {
                return true;
            }
        }
    }
    if ($empId > 0 && function_exists('ame_staff_has_table') && ame_staff_has_table($db, 'employees')) {
        $st = @$db->prepare('SELECT user_role FROM employees WHERE id = ? LIMIT 1');
        if ($st) {
            $st->bind_param('i', $empId);
            $st->execute();
            $role = strtolower(trim((string) ($st->get_result()->fetch_assoc()['user_role'] ?? '')));
            $st->close();
            if (ame_staff_rename_role_locked($role)) {
                return true;
            }
        }
    }
    return false;
}

function ame_staff_rename_set(mysqli $db, string $table, string $nameCol, string $idCol, int $id, string $name): void
{
    if ($id <= 0 || $name === '') {
        return;
    }
    if (!function_exists('ame_staff_has_table') || !ame_staff_has_table($db, $table)) {
        return;
    }
    if (!function_exists('ame_staff_has_col') || !ame_staff_has_col($db, $table, $nameCol) || !ame_staff_has_col($db, $table, $idCol)) {
        return;
    }
    $sql = 'UPDATE `' . str_replace('`', '', $table) . '` SET `' . str_replace('`', '', $nameCol) . '` = ? WHERE `' . str_replace('`', '', $idCol) . '` = ?';
    $st = @$db->prepare($sql);
    if (!$st) {
        return;
    }
    $st->bind_param('si', $name, $id);
    $st->execute();
    $st->close();
}

/**
 * @return list<int>
 */
function ame_staff_rename_engineer_ids(mysqli $db, int $empId): array
{
    $ids = [];
    if ($empId <= 0 || !function_exists('ame_staff_has_table') || !ame_staff_has_table($db, 'engineers')) {
        return $ids;
    }
    if (!ame_staff_has_col($db, 'engineers', 'employee_id')) {
        return $ids;
    }
    $st = @$db->prepare('SELECT id FROM engineers WHERE employee_id = ?');
    if (!$st) {
        return $ids;
    }
    $st->bind_param('i', $empId);
    $st->execute();
    $res = $st->get_result();
    while ($res && ($row = $res->fetch_assoc())) {
        $id = (int) ($row['id'] ?? 0);
        if ($id > 0) {
            $ids[] = $id;
        }
    }
    $st->close();
    return $ids;
}

/**
 * Apply a new display name. Login username is not changed. Money is not touched.
 *
 * @return array{ok:bool,error:string,name:string,emp_id:int,user_id:int}
 */
function ame_staff_apply_display_name(mysqli $db, int $empId, int $userId, string $name): array
{
    $name = trim(preg_replace('/\s+/u', ' ', $name) ?? $name);
    $out = ['ok' => false, 'error' => '', 'name' => $name, 'emp_id' => $empId, 'user_id' => $userId];
    if ($name === '') {
        $out['error'] = 'নাম খালি রাখা যাবে না।';
        return $out;
    }
    if (function_exists('mb_strlen') ? mb_strlen($name, 'UTF-8') > 150 : strlen($name) > 150) {
        $out['error'] = 'নাম খুব লম্বা।';
        return $out;
    }
    if ($userId <= 0 && $empId > 0 && function_exists('ame_staff_has_col') && ame_staff_has_col($db, 'users', 'employee_id')) {
        $st = @$db->prepare('SELECT id FROM users WHERE employee_id = ? ORDER BY id ASC LIMIT 1');
        if ($st) {
            $st->bind_param('i', $empId);
            $st->execute();
            $userId = (int) ($st->get_result()->fetch_assoc()['id'] ?? 0);
            $st->close();
            $out['user_id'] = $userId;
        }
    }
    if ($empId <= 0 && $userId > 0 && function_exists('ame_staff_has_col') && ame_staff_has_col($db, 'users', 'employee_id')) {
        $st = @$db->prepare('SELECT employee_id FROM users WHERE id = ? LIMIT 1');
        if ($st) {
            $st->bind_param('i', $userId);
            $st->execute();
            $empId = (int) ($st->get_result()->fetch_assoc()['employee_id'] ?? 0);
            $st->close();
            $out['emp_id'] = $empId;
        }
    }
    if ($empId <= 0 && $userId <= 0) {
        $out['error'] = 'সঠিক ইউজার বা কর্মী বাছুন।';
        return $out;
    }
    if (ame_staff_name_is_locked($db, $userId, $empId)) {
        $out['error'] = 'অ্যাডমিনের নাম বদলানো যায় না।';
        return $out;
    }

    if ($empId > 0 && function_exists('ame_staff_has_table') && ame_staff_has_table($db, 'employees')) {
        if (ame_staff_has_col($db, 'employees', 'name_snapshot')) {
            $st = @$db->prepare('UPDATE employees SET name = ?, name_snapshot = ? WHERE id = ? LIMIT 1');
            if ($st) {
                $st->bind_param('ssi', $name, $name, $empId);
                $st->execute();
                $st->close();
            }
        } else {
            ame_staff_rename_set($db, 'employees', 'name', 'id', $empId, $name);
        }
    }
    if ($userId > 0 && function_exists('ame_staff_has_table') && ame_staff_has_table($db, 'users')) {
        if (ame_staff_has_col($db, 'users', 'full_name')) {
            ame_staff_rename_set($db, 'users', 'full_name', 'id', $userId, $name);
        }
        if (ame_staff_has_col($db, 'users', 'name')) {
            ame_staff_rename_set($db, 'users', 'name', 'id', $userId, $name);
        }
        if (function_exists('ame_remember_user_name')) {
            ame_remember_user_name($db, $userId, $name);
        }
        if ((int) ($_SESSION['user_id'] ?? 0) === $userId) {
            $_SESSION['full_name'] = $name;
            $_SESSION['name'] = $name;
        }
    }

    $engIds = $empId > 0 ? ame_staff_rename_engineer_ids($db, $empId) : [];
    foreach ($engIds as $engId) {
        ame_staff_rename_set($db, 'engineers', 'name', 'id', $engId, $name);
        ame_staff_rename_set($db, 'sale_services', 'engineer_name', 'engineer_id', $engId, $name);
    }
    if ($empId > 0 && function_exists('ame_staff_has_col') && ame_staff_has_col($db, 'sale_services', 'employee_id')) {
        ame_staff_rename_set($db, 'sale_services', 'engineer_name', 'employee_id', $empId, $name);
    }
    if ($empId > 0) {
        ame_staff_rename_set($db, 'employee_works', 'employee_name', 'employee_id', $empId, $name);
        ame_staff_rename_set($db, 'employee_snacks', 'employee_name', 'employee_id', $empId, $name);
        ame_staff_rename_set($db, 'employee_advances', 'employee_name', 'employee_id', $empId, $name);
        ame_staff_rename_set($db, 'employee_salaries', 'employee_name', 'employee_id', $empId, $name);
        ame_staff_rename_set($db, 'service_commissions', 'employee_name', 'employee_id', $empId, $name);
        ame_staff_rename_set($db, 'service_commissions', 'worker_name', 'employee_id', $empId, $name);
    }
    if ($empId > 0 && function_exists('sync_employee_as_engineer')) {
        sync_employee_as_engineer($db, $empId);
    }
    if (function_exists('ame_staff_duty_forget_roster')) {
        ame_staff_duty_forget_roster();
    }
    if (function_exists('log_activity')) {
        log_activity('Staff rename', 'HRM', $name . ' · emp ' . $empId . ' · user ' . $userId);
    }
    $out['ok'] = true;
    return $out;
}
