<?php
/**
 * Daily Summary — SELECT only. Never INSERT/UPDATE/DELETE.
 * Same completed-sale window as sales history; same cash/bank list as the desk.
 */

function ame_daily_summary_date(): string
{
    $today = (new DateTime('now', new DateTimeZone('Asia/Dhaka')))->format('Y-m-d');
    $date = trim((string) ($_GET['date'] ?? $today));
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
        return $today;
    }
    $dt = DateTime::createFromFormat('Y-m-d', $date);
    if (!$dt || $dt->format('Y-m-d') !== $date) {
        return $today;
    }
    return $date;
}

function ame_ds_table_exists(mysqli $db, string $name): bool
{
    static $cache = [];
    if (isset($cache[$name])) {
        return $cache[$name];
    }
    if (!preg_match('/^[a-zA-Z0-9_]+$/', $name)) {
        $cache[$name] = false;
        return false;
    }
    $res = @$db->query("SHOW TABLES LIKE '" . $db->real_escape_string($name) . "'");
    $ok = $res && $res->num_rows > 0;
    $cache[$name] = $ok;
    return $ok;
}

function ame_ds_has_col(mysqli $db, string $table, string $col): bool
{
    static $cache = [];
    $key = $table . '.' . $col;
    if (isset($cache[$key])) {
        return $cache[$key];
    }
    if (!preg_match('/^[a-zA-Z0-9_]+$/', $table) || !preg_match('/^[a-zA-Z0-9_]+$/', $col)) {
        $cache[$key] = false;
        return false;
    }
    $res = @$db->query("SHOW COLUMNS FROM `{$table}` LIKE '" . $db->real_escape_string($col) . "'");
    $ok = $res && $res->num_rows > 0;
    $cache[$key] = $ok;
    return $ok;
}

function ame_ds_money(float $n): string
{
    return '৳' . number_format($n, 2);
}

function ame_ds_fetch_all(mysqli $db, string $sql, string $types = '', array $params = []): array
{
    $stmt = @$db->prepare($sql);
    if (!$stmt) {
        return [];
    }
    if ($types !== '' && $params !== []) {
        $stmt->bind_param($types, ...$params);
    }
    if (!$stmt->execute()) {
        $stmt->close();
        return [];
    }
    $res = $stmt->get_result();
    $rows = $res ? $res->fetch_all(MYSQLI_ASSOC) : [];
    $stmt->close();
    return $rows ?: [];
}

function ame_ds_fetch_one(mysqli $db, string $sql, string $types = '', array $params = []): array
{
    $rows = ame_ds_fetch_all($db, $sql, $types, $params);
    return $rows[0] ?? [];
}

function ame_ds_sale_status_sql(string $alias = 's'): string
{
    return "({$alias}.status IS NULL OR TRIM({$alias}.status) = ''"
        . " OR LOWER(TRIM({$alias}.status)) IN ('completed','posted','final','done'))"
        . " AND LOWER(TRIM(COALESCE({$alias}.status, ''))) NOT IN ('draft','cancelled','canceled','void')";
}

function ame_ds_sale_day_sql(mysqli $db, string $alias = 's'): string
{
    $parts = [];
    if (ame_ds_has_col($db, 'sales', 'completed_at')) {
        $parts[] = "NULLIF({$alias}.completed_at, '0000-00-00 00:00:00')";
    }
    if (ame_ds_has_col($db, 'sales', 'created_at')) {
        $parts[] = "NULLIF({$alias}.created_at, '0000-00-00 00:00:00')";
    }
    $parts[] = "{$alias}.sale_date";
    if (count($parts) === 1) {
        return "DATE({$parts[0]})";
    }
    return 'DATE(COALESCE(' . implode(', ', $parts) . '))';
}

function ame_ds_customer_name_sql(mysqli $db): string
{
    $bits = [];
    if (ame_ds_table_exists($db, 'customers')) {
        $bits[] = "NULLIF(c.name, '')";
    }
    if (ame_ds_has_col($db, 'sales', 'guest_customer_name')) {
        $bits[] = "NULLIF(s.guest_customer_name, '')";
    }
    if ($bits === []) {
        return "''";
    }
    return 'COALESCE(' . implode(', ', $bits) . ", '')";
}

function ame_ds_load_account_rows(mysqli $db): array
{
    if (!ame_ds_table_exists($db, 'accounts')) {
        return [];
    }
    $accFile = __DIR__ . '/account_functions.php';
    if (is_file($accFile)) {
        require_once $accFile;
    }
    if (function_exists('ame_shop_pay_accounts')) {
        $rows = ame_shop_pay_accounts($db);
        if ($rows) {
            return $rows;
        }
    }
    $tries = [
        "SELECT id, account_name, account_type, COALESCE(balance, 0) AS balance, status FROM accounts ORDER BY account_name ASC, id ASC",
        "SELECT id, account_name, account_type, COALESCE(balance, 0) AS balance FROM accounts ORDER BY id ASC",
        "SELECT * FROM accounts ORDER BY id ASC LIMIT 200",
    ];
    foreach ($tries as $sql) {
        $res = @$db->query($sql);
        if ($res) {
            $rows = $res->fetch_all(MYSQLI_ASSOC);
            if ($rows) {
                return $rows;
            }
        }
    }
    return [];
}

function ame_daily_summary_load(mysqli $db, string $date): array
{
    $empty = [
        'date' => $date,
        'date_bn' => '',
        'last_sale_date' => '',
        'sales' => ['rows' => [], 'count' => 0, 'total' => 0.0, 'cash' => 0.0, 'due' => 0.0, 'service' => 0.0, 'product' => 0.0],
        'due_collection' => ['rows' => [], 'count' => 0, 'customers' => 0, 'total' => 0.0],
        'staff' => ['rows' => [], 'by_staff' => [], 'count' => 0, 'total' => 0.0],
        'expenses' => ['rows' => [], 'count' => 0, 'total' => 0.0],
        'other_income' => ['rows' => [], 'count' => 0, 'total' => 0.0],
        'daily_expense' => ['rows' => [], 'count' => 0, 'total' => 0.0],
        'accounts' => [],
    ];
    $empty['date_bn'] = ame_ds_format_date_bn($date);

    $saleStatuses = ame_ds_sale_status_sql('s');
    $saleDay = ame_ds_table_exists($db, 'sales') ? ame_ds_sale_day_sql($db) : 'DATE(s.sale_date)';

    if (ame_ds_table_exists($db, 'sales')) {
        $last = ame_ds_fetch_one(
            $db,
            "SELECT {$saleDay} AS d FROM sales s
             WHERE {$saleStatuses}
             ORDER BY s.id DESC
             LIMIT 1"
        );
        $empty['last_sale_date'] = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) ($last['d'] ?? ''))
            ? (string) $last['d']
            : '';

        $custJoin = ame_ds_table_exists($db, 'customers')
            ? 'LEFT JOIN customers c ON c.id = s.customer_id'
            : '';
        $custName = ame_ds_customer_name_sql($db);
        $cashCol = ame_ds_has_col($db, 'sales', 'cash_paid_amount')
            ? 'COALESCE(s.cash_paid_amount, 0)'
            : '0';
        $svcCol = ame_ds_has_col($db, 'sales', 'service_amount')
            ? 'COALESCE(s.service_amount, 0)'
            : '0';
        $salesRows = ame_ds_fetch_all(
            $db,
            "SELECT s.id, s.invoice_number, s.sale_date, s.net_payable, s.paid_amount, s.due_amount,
                    {$cashCol} AS cash_paid_amount,
                    {$svcCol} AS service_amount,
                    {$custName} AS customer_name
             FROM sales s
             {$custJoin}
             WHERE {$saleStatuses} AND {$saleDay} = ?
             ORDER BY s.id DESC
             LIMIT 2000",
            's',
            [$date]
        );
        $cash = 0.0;
        $due = 0.0;
        $total = 0.0;
        $service = 0.0;
        foreach ($salesRows as $row) {
            $total += (float) $row['net_payable'];
            $due += (float) $row['due_amount'];
            $paid = (float) $row['paid_amount'];
            $cashPaid = (float) $row['cash_paid_amount'];
            $cash += $cashPaid > 0.009 ? min($cashPaid, $paid) : $paid;
            $service += (float) ($row['service_amount'] ?? 0);
        }
        $total = round($total, 2);
        $service = round($service, 2);
        $empty['sales'] = [
            'rows' => $salesRows,
            'count' => count($salesRows),
            'total' => $total,
            'cash' => round($cash, 2),
            'due' => round($due, 2),
            'service' => $service,
            'product' => round(max(0, $total - $service), 2),
        ];
    }

    $dueRows = [];
    if (ame_ds_table_exists($db, 'customer_payments')) {
        $payDay = ame_ds_has_col($db, 'customer_payments', 'payment_date')
            ? 'DATE(p.payment_date)'
            : 'DATE(p.created_at)';
        $revSql = ame_ds_has_col($db, 'customer_payments', 'reversed_at')
            ? " AND (p.reversed_at IS NULL OR p.reversed_at = '0000-00-00 00:00:00')"
            : '';
        $dueRows = ame_ds_fetch_all(
            $db,
            "SELECT p.id, p.amount, p.discount, p.payment_date, p.method, p.reference_no, p.note,
                    COALESCE(c.name, '') AS customer_name, COALESCE(c.phone, '') AS phone
             FROM customer_payments p
             LEFT JOIN customers c ON c.id = p.customer_id
             WHERE {$payDay} = ? {$revSql}
             ORDER BY p.id DESC
             LIMIT 2000",
            's',
            [$date]
        );
        if ($dueRows === [] && $revSql !== '') {
            $dueRows = ame_ds_fetch_all(
                $db,
                "SELECT p.id, p.amount, p.discount, p.payment_date, p.method, p.reference_no, p.note,
                        COALESCE(c.name, '') AS customer_name, COALESCE(c.phone, '') AS phone
                 FROM customer_payments p
                 LEFT JOIN customers c ON c.id = p.customer_id
                 WHERE {$payDay} = ?
                 ORDER BY p.id DESC
                 LIMIT 2000",
                's',
                [$date]
            );
        }
    }
    if (ame_ds_table_exists($db, 'sales') && ame_ds_has_col($db, 'sales', 'due_adjustment_amount')) {
        $custJoin = ame_ds_table_exists($db, 'customers')
            ? 'LEFT JOIN customers c ON c.id = s.customer_id'
            : '';
        $custName = ame_ds_customer_name_sql($db);
        $adj = ame_ds_fetch_all(
            $db,
            "SELECT s.id, s.invoice_number, s.due_adjustment_amount AS amount,
                    {$custName} AS customer_name
             FROM sales s
             {$custJoin}
             WHERE {$saleStatuses} AND {$saleDay} = ?
               AND COALESCE(s.due_adjustment_amount, 0) > 0.009
             ORDER BY s.id DESC",
            's',
            [$date]
        );
        foreach ($adj as $row) {
            $dueRows[] = [
                'id' => 'sale-adj-' . $row['id'],
                'amount' => $row['amount'],
                'discount' => 0,
                'payment_date' => $date,
                'method' => 'SALE',
                'reference_no' => $row['invoice_number'],
                'note' => 'ইনভয়েসে পুরনো বাকি আদায়',
                'customer_name' => $row['customer_name'],
                'phone' => '',
            ];
        }
    }
    $dueTotal = 0.0;
    $dueNames = [];
    foreach ($dueRows as $row) {
        $dueTotal += (float) $row['amount'];
        $nm = trim((string) ($row['customer_name'] ?? ''));
        if ($nm !== '') {
            $dueNames[$nm] = true;
        }
    }
    $empty['due_collection'] = [
        'rows' => $dueRows,
        'count' => count($dueRows),
        'customers' => count($dueNames),
        'total' => round($dueTotal, 2),
    ];

    $staffRows = [];
    if (ame_ds_table_exists($db, 'sale_services') && ame_ds_table_exists($db, 'sales')) {
        $empJoin = ame_ds_table_exists($db, 'employees')
            ? 'LEFT JOIN employees e ON e.id = ss.engineer_id'
            : '';
        $empName = $empJoin !== '' ? 'e.name' : 'NULL';
        $staffRows = ame_ds_fetch_all(
            $db,
            "SELECT ss.id, ss.amount, ss.service_type, ss.engineer_id, ss.engineer_name,
                    s.id AS sale_id, s.invoice_number,
                    COALESCE(NULLIF(ss.engineer_name, ''), NULLIF({$empName}, ''), CONCAT('#', COALESCE(ss.engineer_id, 0))) AS staff_name
             FROM sale_services ss
             INNER JOIN sales s ON s.id = ss.sale_id
             {$empJoin}
             WHERE {$saleStatuses} AND {$saleDay} = ?
             ORDER BY staff_name ASC, ss.id DESC
             LIMIT 2000",
            's',
            [$date]
        );
    }
    $byStaff = [];
    $staffTotal = 0.0;
    foreach ($staffRows as $row) {
        $name = trim((string) ($row['staff_name'] ?? '')) ?: '—';
        if (!isset($byStaff[$name])) {
            $byStaff[$name] = ['name' => $name, 'total' => 0.0, 'jobs' => 0];
        }
        $amt = (float) $row['amount'];
        $byStaff[$name]['total'] += $amt;
        $byStaff[$name]['jobs']++;
        $staffTotal += $amt;
    }
    $empty['staff'] = [
        'rows' => $staffRows,
        'by_staff' => array_values($byStaff),
        'count' => count($staffRows),
        'total' => round($staffTotal, 2),
    ];

    $expRows = [];
    if (ame_ds_table_exists($db, 'expenses')) {
        $expDay = ame_ds_has_col($db, 'expenses', 'expense_date')
            ? 'DATE(expense_date)'
            : (ame_ds_has_col($db, 'expenses', 'created_at') ? 'DATE(created_at)' : 'DATE(expense_date)');
        $expRows = ame_ds_fetch_all(
            $db,
            "SELECT id, category, amount, note, expense_date, account_id
             FROM expenses WHERE {$expDay} = ? ORDER BY id DESC LIMIT 2000",
            's',
            [$date]
        );
    }
    $expTotal = 0.0;
    foreach ($expRows as $row) {
        $expTotal += (float) $row['amount'];
    }
    $empty['expenses'] = [
        'rows' => $expRows,
        'count' => count($expRows),
        'total' => round($expTotal, 2),
    ];

    $incomeSkip = "'sale','sales','customer_payment','transfer','account_transfer','opening_balance','reversal'";
    $expenseSkip = "'transfer','account_transfer','opening_balance','reversal'";

    $incRows = [];
    if (ame_ds_table_exists($db, 'account_ledger')) {
        $incRows = ame_ds_fetch_all(
            $db,
            "SELECT al.id, al.amount, al.note, al.ref_type, al.created_at,
                    COALESCE(a.account_name, '') AS account_name
             FROM account_ledger al
             LEFT JOIN accounts a ON a.id = al.account_id
             WHERE al.type = 'credit' AND DATE(al.created_at) = ?
               AND LOWER(COALESCE(al.ref_type, '')) NOT IN ({$incomeSkip})
             ORDER BY al.id DESC
             LIMIT 2000",
            's',
            [$date]
        );
    }
    $incTotal = 0.0;
    foreach ($incRows as $row) {
        $incTotal += (float) $row['amount'];
    }
    $empty['other_income'] = [
        'rows' => $incRows,
        'count' => count($incRows),
        'total' => round($incTotal, 2),
    ];

    $outRows = [];
    if (ame_ds_table_exists($db, 'account_ledger')) {
        $outRows = ame_ds_fetch_all(
            $db,
            "SELECT al.id, al.amount, al.note, al.ref_type, al.created_at,
                    COALESCE(a.account_name, '') AS account_name
             FROM account_ledger al
             LEFT JOIN accounts a ON a.id = al.account_id
             WHERE al.type = 'debit' AND DATE(al.created_at) = ?
               AND LOWER(COALESCE(al.ref_type, '')) NOT IN ({$expenseSkip})
             ORDER BY al.id DESC
             LIMIT 2000",
            's',
            [$date]
        );
    }
    $outTotal = 0.0;
    foreach ($outRows as $row) {
        $outTotal += (float) $row['amount'];
    }
    $empty['daily_expense'] = [
        'rows' => $outRows,
        'count' => count($outRows),
        'total' => round($outTotal, 2),
    ];

    $accounts = [];
    $endStamp = $date . ' 23:59:59';
    foreach (ame_ds_load_account_rows($db) as $acc) {
        $aid = (int) ($acc['id'] ?? 0);
        if ($aid < 1) {
            continue;
        }
        $flow = ['inflow' => 0, 'outflow' => 0];
        $later = ['later_in' => 0, 'later_out' => 0];
        if (ame_ds_table_exists($db, 'account_ledger')) {
            $flow = ame_ds_fetch_one(
                $db,
                "SELECT
                    COALESCE(SUM(CASE WHEN type = 'credit' THEN amount ELSE 0 END), 0) AS inflow,
                    COALESCE(SUM(CASE WHEN type = 'debit' THEN amount ELSE 0 END), 0) AS outflow
                 FROM account_ledger
                 WHERE account_id = ? AND DATE(created_at) = ?",
                'is',
                [$aid, $date]
            ) ?: $flow;
            $later = ame_ds_fetch_one(
                $db,
                "SELECT
                    COALESCE(SUM(CASE WHEN type = 'credit' THEN amount ELSE 0 END), 0) AS later_in,
                    COALESCE(SUM(CASE WHEN type = 'debit' THEN amount ELSE 0 END), 0) AS later_out
                 FROM account_ledger
                 WHERE account_id = ? AND created_at > ?",
                'is',
                [$aid, $endStamp]
            ) ?: $later;
        }
        $current = (float) ($acc['balance'] ?? $acc['current_balance'] ?? 0);
        $eod = $current - (float) ($later['later_in'] ?? 0) + (float) ($later['later_out'] ?? 0);
        $accounts[] = [
            'id' => $aid,
            'name' => (string) ($acc['account_name'] ?? $acc['name'] ?? ('#' . $aid)),
            'type' => (string) ($acc['account_type'] ?? ''),
            'in' => round((float) ($flow['inflow'] ?? 0), 2),
            'out' => round((float) ($flow['outflow'] ?? 0), 2),
            'balance' => round($eod, 2),
            'live_balance' => round($current, 2),
        ];
    }
    $empty['accounts'] = $accounts;

    return $empty;
}

function ame_ds_format_date_bn(string $date): string
{
    $dt = DateTime::createFromFormat('Y-m-d', $date, new DateTimeZone('Asia/Dhaka'));
    if (!$dt) {
        return $date;
    }
    $months = [1 => 'জানুয়ারি', 2 => 'ফেব্রুয়ারি', 3 => 'মার্চ', 4 => 'এপ্রিল', 5 => 'মে', 6 => 'জুন', 7 => 'জুলাই', 8 => 'আগস্ট', 9 => 'সেপ্টেম্বর', 10 => 'অক্টোবর', 11 => 'নভেম্বর', 12 => 'ডিসেম্বর'];
    $days = ['রবিবার', 'সোমবার', 'মঙ্গলবার', 'বুধবার', 'বৃহস্পতিবার', 'শুক্রবার', 'শনিবার'];
    $bn = static function (string $n): string {
        return strtr($n, ['0' => '০', '1' => '১', '2' => '২', '3' => '৩', '4' => '৪', '5' => '৫', '6' => '৬', '7' => '৭', '8' => '৮', '9' => '৯']);
    };
    $m = (int) $dt->format('n');
    return $bn($dt->format('j')) . ' ' . ($months[$m] ?? '') . ' ' . $bn($dt->format('Y')) . ' · ' . $days[(int) $dt->format('w')];
}
