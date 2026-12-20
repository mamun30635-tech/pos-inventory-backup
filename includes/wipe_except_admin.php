<?php
/**
 * শুধু admin ইউজার রাখে। বাকি লগইন ইউজার চিরতরে মুছে।
 * অ্যাডমিনের সাথে না-জোড়া কর্মী purged হয় (তালিকা থেকে সরে)।
 * কাস্টমার, সাপ্লায়ার, বিক্রয়, খাতার টাকা — ছুঁয় না।
 */
if (!function_exists('ame_wipe_except_admin')) {
    function ame_wipe_except_admin(mysqli $db): array
    {
        $out = [
            'ok' => false,
            'users_deleted' => 0,
            'employees_purged' => 0,
            'kept_username' => 'admin',
            'kept_user_id' => 0,
            'kept_employee_id' => 0,
            'error' => '',
        ];

        $keep = 'admin';
        $stmt = $db->prepare('SELECT id, employee_id FROM users WHERE username = ? LIMIT 1');
        if (!$stmt) {
            $out['error'] = 'users টেবিল পড়া যায়নি।';
            return $out;
        }
        $stmt->bind_param('s', $keep);
        $stmt->execute();
        $admin = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        if (!$admin) {
            $out['error'] = 'admin ইউজার নেই। আগে লগইন রিসেট করুন।';
            return $out;
        }
        $keepId = (int) $admin['id'];
        $keepEmp = (int) ($admin['employee_id'] ?? 0);
        $out['kept_user_id'] = $keepId;
        $out['kept_employee_id'] = $keepEmp;

        @$db->query('SET FOREIGN_KEY_CHECKS=0');

        foreach (['user_permissions', 'password_resets', 'password_reset_otps', 'critical_action_otps'] as $table) {
            $chk = @$db->query("SHOW TABLES LIKE '" . $db->real_escape_string($table) . "'");
            if ($chk && $chk->num_rows > 0) {
                @$db->query('DELETE FROM `' . $table . '` WHERE user_id <> ' . $keepId);
            }
        }

        $la = @$db->prepare("DELETE FROM login_attempts WHERE username <> ?");
        if ($la) {
            $la->bind_param('s', $keep);
            @$la->execute();
            $la->close();
        }

        $cnt = @$db->query('SELECT COUNT(*) AS c FROM users WHERE id <> ' . $keepId);
        $before = 0;
        if ($cnt && ($row = $cnt->fetch_assoc())) {
            $before = (int) $row['c'];
        }
        @$db->query('DELETE FROM users WHERE id <> ' . $keepId);
        $out['users_deleted'] = $before;

        @$db->query(
            "UPDATE users SET is_super_admin = 1, status = 1, role = 'Admin',
             must_change_password = 0, locked_until = NULL, removed_at = NULL, purged_at = NULL
             WHERE id = " . $keepId . ' LIMIT 1'
        );

        $empChk = @$db->query("SHOW TABLES LIKE 'employees'");
        if ($empChk && $empChk->num_rows > 0) {
            $where = '1=1';
            if ($keepEmp > 0) {
                $where = 'id <> ' . $keepEmp;
            }
            $cols = [];
            $cr = @$db->query('SHOW COLUMNS FROM employees');
            if ($cr) {
                while ($c = $cr->fetch_assoc()) {
                    $cols[strtolower((string) ($c['Field'] ?? ''))] = true;
                }
            }
            $sets = [];
            if (isset($cols['purged_at'])) {
                $sets[] = 'purged_at = NOW()';
            }
            if (isset($cols['removed_at'])) {
                $sets[] = 'removed_at = IFNULL(removed_at, NOW())';
            }
            if (isset($cols['status'])) {
                $sets[] = "status = 'inactive'";
            }
            if ($sets) {
                $n = @$db->query('SELECT COUNT(*) AS c FROM employees WHERE ' . $where . ' AND (purged_at IS NULL OR purged_at = \'\')');
                $empN = 0;
                if ($n && ($er = $n->fetch_assoc())) {
                    $empN = (int) $er['c'];
                }
                @$db->query('UPDATE employees SET ' . implode(', ', $sets) . ' WHERE ' . $where);
                $out['employees_purged'] = $empN;
            }
        }

        @$db->query('SET FOREIGN_KEY_CHECKS=1');
        $out['ok'] = true;
        return $out;
    }
}
