<?php
/* 10.98.717 — pa_book_withdrawals (শুধু পড়া), বইয়ের লাইনে kind/sub; 10.98.716 — pa_split_rows, pa_ledger_purchase_lines, কাস্টমার আইডি; 10.98.702 — pa_expense_lines (শুধু পড়া), বিক্রয় লাইনে বিক্রয় মূল্য */
/**
 * Partner Accounting — invoice profit, shared expenses, ledger.
 * Invoice cost and partnership expense stay separate.
 */

function pa_guard()
{
    global $db;
    if (!isset($_SESSION['user_id'])) {
        header('Location: /login.php');
        exit;
    }
    $role = strtolower((string)($_SESSION['role'] ?? ''));
    if ($role === 'admin') {
        return;
    }
    if (isset($db) && $db instanceof mysqli && function_exists('has_permission') && has_permission($db, 'm-acc')) {
        return;
    }
    echo "<script>alert('অনুমতি নেই!'); window.location='/index.php';</script>";
    exit;
}

function pa_is_admin()
{
    return strtolower((string)($_SESSION['role'] ?? '')) === 'admin';
}

function pa_taka($amount)
{
    return '৳' . number_format((float)$amount, 2);
}

function pa_money($value)
{
    if (!is_numeric($value)) {
        return 0.0;
    }
    return round((float)$value, 2);
}

function pa_month($ym = '')
{
    $ym = trim((string)$ym);
    if (!preg_match('/^\d{4}-\d{2}$/', $ym)) {
        $ym = date('Y-m');
    }
    $start = $ym . '-01';
    $end = date('Y-m-t', strtotime($start));
    if ($end === false || $end === '') {
        $end = $start;
    }
    $months = ['জানুয়ারি', 'ফেব্রুয়ারি', 'মার্চ', 'এপ্রিল', 'মে', 'জুন', 'জুলাই', 'আগস্ট', 'সেপ্টেম্বর', 'অক্টোবর', 'নভেম্বর', 'ডিসেম্বর'];
    $n = (int)date('n', strtotime($start));
    $label = ($n >= 1 && $n <= 12) ? ($months[$n - 1] . ' ' . date('Y', strtotime($start))) : $ym;
    return ['ym' => $ym, 'from' => $start, 'to' => $end, 'label' => $label];
}

function pa_table_exists($db, $table)
{
    try {
        $table = preg_replace('/[^a-zA-Z0-9_]/', '', (string)$table);
        if ($table === '') {
            return false;
        }
        $res = @$db->query("SHOW TABLES LIKE '" . $db->real_escape_string($table) . "'");
        return $res && $res->num_rows > 0;
    } catch (Throwable $e) {
        return false;
    }
}

function pa_column_exists($db, $table, $column)
{
    try {
        if (!pa_table_exists($db, $table)) {
            return false;
        }
        $column = preg_replace('/[^a-zA-Z0-9_]/', '', (string)$column);
        $res = @$db->query("SHOW COLUMNS FROM `{$table}` LIKE '" . $db->real_escape_string($column) . "'");
        return $res && $res->num_rows > 0;
    } catch (Throwable $e) {
        return false;
    }
}

function ensure_partner_accounting_schema($db)
{
    try {
        if (function_exists('ensure_partnership_schema')) {
            ensure_partnership_schema($db);
        }
        if (function_exists('ensure_capital_schema')) {
            ensure_capital_schema($db);
        }

        if (pa_table_exists($db, 'partners') && !pa_column_exists($db, 'partners', 'initial_capital')) {
            @$db->query("ALTER TABLE partners ADD COLUMN initial_capital DECIMAL(14,2) NOT NULL DEFAULT 0");
            if (pa_column_exists($db, 'partners', 'opening_balance')) {
                @$db->query("UPDATE partners SET initial_capital = opening_balance WHERE ABS(initial_capital) < 0.005 AND ABS(opening_balance) > 0.005");
            }
        }

        $db->query("CREATE TABLE IF NOT EXISTS partner_acct_expenses (
            id INT AUTO_INCREMENT PRIMARY KEY,
            expense_date DATE NOT NULL,
            category VARCHAR(40) NOT NULL DEFAULT 'other',
            description VARCHAR(255) NOT NULL,
            amount DECIMAL(14,2) NOT NULL,
            period_ym CHAR(7) NOT NULL,
            reference VARCHAR(80) NULL,
            note VARCHAR(255) NULL,
            created_by INT NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NULL,
            INDEX idx_period (period_ym),
            INDEX idx_date (expense_date)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        /* 10.98.714 */
        foreach ([
            'voucher_no' => "ALTER TABLE partner_acct_expenses ADD COLUMN voucher_no VARCHAR(40) NULL",
            'payee' => "ALTER TABLE partner_acct_expenses ADD COLUMN payee VARCHAR(120) NULL",
            'payment_method' => "ALTER TABLE partner_acct_expenses ADD COLUMN payment_method VARCHAR(40) NOT NULL DEFAULT 'cash'",
            'receipt_path' => "ALTER TABLE partner_acct_expenses ADD COLUMN receipt_path VARCHAR(255) NULL",
            'status' => "ALTER TABLE partner_acct_expenses ADD COLUMN status VARCHAR(12) NOT NULL DEFAULT 'active'",
            'void_reason' => "ALTER TABLE partner_acct_expenses ADD COLUMN void_reason VARCHAR(255) NULL",
            'voided_by' => "ALTER TABLE partner_acct_expenses ADD COLUMN voided_by INT NULL",
            'voided_at' => "ALTER TABLE partner_acct_expenses ADD COLUMN voided_at DATETIME NULL",
            'idempotency_token' => "ALTER TABLE partner_acct_expenses ADD COLUMN idempotency_token VARCHAR(80) NULL",
            'account_id' => "ALTER TABLE partner_acct_expenses ADD COLUMN account_id INT NULL DEFAULT NULL",
        ] as $col => $ddl) {
            static $expCols = null;
            if ($expCols === null) {
                $expCols = [];
                $cr = @$db->query('SHOW COLUMNS FROM partner_acct_expenses');
                while ($cr && ($c = $cr->fetch_assoc())) {
                    $expCols[(string)$c['Field']] = true;
                }
            }
            if (!isset($expCols[$col])) {
                @$db->query($ddl);
            }
        }

        $db->query("CREATE TABLE IF NOT EXISTS partner_acct_payments (
            id INT AUTO_INCREMENT PRIMARY KEY,
            partner_id INT NOT NULL,
            payment_date DATE NOT NULL,
            amount DECIMAL(14,2) NOT NULL,
            payment_method VARCHAR(40) NOT NULL DEFAULT 'cash',
            period_ym CHAR(7) NOT NULL,
            reference VARCHAR(80) NULL,
            note VARCHAR(255) NULL,
            created_by INT NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_partner (partner_id),
            INDEX idx_period (period_ym)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        $db->query("CREATE TABLE IF NOT EXISTS partner_acct_months (
            period_ym CHAR(7) PRIMARY KEY,
            status VARCHAR(20) NOT NULL DEFAULT 'open',
            closed_by INT NULL,
            closed_at DATETIME NULL,
            note VARCHAR(255) NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        $db->query("CREATE TABLE IF NOT EXISTS partner_acct_audit (
            id INT AUTO_INCREMENT PRIMARY KEY,
            actor_id INT NULL,
            action VARCHAR(40) NOT NULL,
            entity VARCHAR(40) NOT NULL,
            entity_id INT NULL,
            period_ym CHAR(7) NULL,
            details TEXT NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_entity (entity, entity_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        $db->query("CREATE TABLE IF NOT EXISTS partner_acct_books_start (
            id TINYINT NOT NULL PRIMARY KEY,
            start_date DATE NOT NULL,
            opening_total DECIMAL(14,2) NOT NULL DEFAULT 0,
            opening_note VARCHAR(255) NULL,
            set_at DATETIME NOT NULL,
            created_by INT NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        if (pa_table_exists($db, 'partner_acct_books_start') && !pa_column_exists($db, 'partner_acct_books_start', 'opening_total')) {
            @$db->query("ALTER TABLE partner_acct_books_start ADD COLUMN opening_total DECIMAL(14,2) NOT NULL DEFAULT 0 AFTER start_date");
        }
        if (pa_table_exists($db, 'partner_acct_books_start') && !pa_column_exists($db, 'partner_acct_books_start', 'opening_note')) {
            @$db->query("ALTER TABLE partner_acct_books_start ADD COLUMN opening_note VARCHAR(255) NULL AFTER opening_total");
        }

        $db->query("CREATE TABLE IF NOT EXISTS partner_acct_balance_edits (
            id INT AUTO_INCREMENT PRIMARY KEY,
            partner_id INT NOT NULL,
            period_ym CHAR(7) NOT NULL,
            amount DECIMAL(14,2) NOT NULL DEFAULT 0,
            note VARCHAR(255) NULL,
            created_by INT NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NULL,
            UNIQUE KEY uniq_partner_period (partner_id, period_ym)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        $db->query("CREATE TABLE IF NOT EXISTS partner_expense_categories (
            id INT AUTO_INCREMENT PRIMARY KEY,
            slug VARCHAR(40) NOT NULL,
            name VARCHAR(100) NOT NULL,
            sort_order INT NOT NULL DEFAULT 0,
            is_active TINYINT(1) NOT NULL DEFAULT 1,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY uniq_slug (slug),
            INDEX idx_active (is_active, sort_order)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    } catch (Throwable $e) {
        error_log('ensure_partner_accounting_schema: ' . $e->getMessage());
    }
}

function pa_audit($db, $action, $entity, $entity_id, $period, $details)
{
    try {
        $stmt = $db->prepare("INSERT INTO partner_acct_audit (actor_id, action, entity, entity_id, period_ym, details) VALUES (?,?,?,?,?,?)");
        if (!$stmt) {
            return;
        }
        $actor = (int)($_SESSION['user_id'] ?? 0);
        $entity_id = (int)$entity_id;
        $stmt->bind_param('ississ', $actor, $action, $entity, $entity_id, $period, $details);
        $stmt->execute();
        $stmt->close();
    } catch (Throwable $e) {
        error_log('pa_audit: ' . $e->getMessage());
    }
}

function pa_month_status($db, $ym)
{
    try {
        $stmt = $db->prepare("SELECT status FROM partner_acct_months WHERE period_ym = ? LIMIT 1");
        if (!$stmt) {
            return 'open';
        }
        $stmt->bind_param('s', $ym);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        $status = strtolower((string)($row['status'] ?? 'open'));
        return $status === 'closed' ? 'closed' : 'open';
    } catch (Throwable $e) {
        return 'open';
    }
}

function pa_month_locked($db, $ym)
{
    return pa_month_status($db, $ym) === 'closed' && !pa_is_admin();
}

/** পুরনো হার্ডকোড — শুধু আগের খরচের লেবেল দেখানোর জন্য। */
function pa_expense_categories_legacy(): array
{
    return [
        'office' => 'অফিস খরচ',
        'transport' => 'যাতায়াত',
        'salary' => 'বেতন',
        'electricity' => 'বিদ্যুৎ',
        'internet' => 'ইন্টারনেট',
        'rent' => 'ভাড়া',
        'marketing' => 'মার্কেটিং',
        'other' => 'অন্যান্য',
    ];
}

/**
 * সক্রিয় খরচের খাত (slug => নাম) — DB থেকে; খালি থাকলে ব্যবহারকারী নিজে যোগ করবেন।
 *
 * @return array<string, string>
 */
function pa_expense_categories($db = null): array
{
    if (!$db instanceof mysqli) {
        return [];
    }
    ensure_partner_accounting_schema($db);
    $out = [];
    $res = @$db->query(
        'SELECT slug, name FROM partner_expense_categories
         WHERE is_active = 1
         ORDER BY sort_order ASC, name ASC'
    );
    if ($res) {
        while ($row = $res->fetch_assoc()) {
            $slug = trim((string)($row['slug'] ?? ''));
            $name = trim((string)($row['name'] ?? ''));
            if ($slug !== '' && $name !== '') {
                $out[$slug] = $name;
            }
        }
        $res->free();
    }
    return $out;
}

/** টেবিল/ফিল্টার: সক্রিয় + পুরনো স্লাগ লেবেল */
function pa_expense_category_labels($db): array
{
    return array_merge(pa_expense_categories_legacy(), pa_expense_categories($db));
}

/**
 * @return list<array{id:int,slug:string,name:string,sort_order:int,is_active:int}>
 */
function pa_expense_category_list($db, bool $active_only = true): array
{
    if (!$db instanceof mysqli) {
        return [];
    }
    ensure_partner_accounting_schema($db);
    $sql = 'SELECT id, slug, name, sort_order, is_active FROM partner_expense_categories';
    if ($active_only) {
        $sql .= ' WHERE is_active = 1';
    }
    $sql .= ' ORDER BY sort_order ASC, name ASC';
    $res = @$db->query($sql);
    $rows = [];
    if ($res) {
        while ($row = $res->fetch_assoc()) {
            $rows[] = [
                'id' => (int)($row['id'] ?? 0),
                'slug' => (string)($row['slug'] ?? ''),
                'name' => (string)($row['name'] ?? ''),
                'sort_order' => (int)($row['sort_order'] ?? 0),
                'is_active' => (int)($row['is_active'] ?? 1),
            ];
        }
        $res->free();
    }
    return $rows;
}

function pa_expense_category_create($db, string $name): int
{
    $name = trim($name);
    if ($name === '') {
        throw new InvalidArgumentException('খরচের খাতের নাম দিন।');
    }
    ensure_partner_accounting_schema($db);
    if (function_exists('mb_substr')) {
        $name = mb_substr($name, 0, 100, 'UTF-8');
    } else {
        $name = substr($name, 0, 100);
    }
    $bootSlug = 'boot_' . bin2hex(random_bytes(6));
    $stmt = $db->prepare(
        'INSERT INTO partner_expense_categories (slug, name, sort_order, is_active) VALUES (?, ?, 0, 1)'
    );
    if (!$stmt) {
        throw new RuntimeException('খাত সেভ করা যায়নি।');
    }
    $stmt->bind_param('ss', $bootSlug, $name);
    $stmt->execute();
    $id = (int)$db->insert_id;
    $stmt->close();
    if ($id <= 0) {
        throw new RuntimeException('খাত সেভ করা যায়নি।');
    }
    $slug = 'c' . $id;
    $up = $db->prepare('UPDATE partner_expense_categories SET slug = ? WHERE id = ?');
    if ($up) {
        $up->bind_param('si', $slug, $id);
        $up->execute();
        $up->close();
    }
    return $id;
}

function pa_expense_category_deactivate($db, int $id): void
{
    $id = (int)$id;
    if ($id <= 0) {
        throw new InvalidArgumentException('খাত পাওয়া যায়নি।');
    }
    $stmt = $db->prepare('UPDATE partner_expense_categories SET is_active = 0 WHERE id = ?');
    if (!$stmt) {
        throw new RuntimeException('খাত বাতিল করা যায়নি।');
    }
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $stmt->close();
}

function pa_payment_methods()
{
    return [
        'cash' => 'ক্যাশ',
        'bank' => 'ব্যাংক',
        'mobile' => 'মোবাইল',
        'other' => 'অন্যান্য',
    ];
}

function pa_kind_label($kind)
{
    $methods = pa_payment_methods();
    $kind = (string)$kind;
    return $methods[$kind] ?? $methods['other'];
}

function pa_account_choices($db)
{
    if (!function_exists('ame_active_accounts')) {
        $lib = __DIR__ . '/account_functions.php';
        if (is_file($lib)) {
            require_once $lib;
        }
    }
    if (!function_exists('ame_active_accounts')) {
        return [];
    }
    try {
        $accounts = ame_active_accounts($db);
    } catch (Throwable $e) {
        return [];
    }
    $choices = [];
    foreach ($accounts as $account) {
        $name = trim((string)($account['account_name'] ?? ''));
        if ($name === '') {
            continue;
        }
        $kind = function_exists('ame_account_payment_method')
            ? (string)ame_account_payment_method($account)
            : 'other';
        if (!isset(pa_payment_methods()[$kind])) {
            $kind = 'other';
        }
        $label = function_exists('ame_account_option_label')
            ? ame_account_option_label($account)
            : (pa_kind_label($kind) . ' · ' . $name);
        $choices[] = [
            'id' => (int)($account['id'] ?? 0),
            'name' => $name,
            'kind' => $kind,
            'label' => $label,
        ];
    }
    return $choices;
}

/** টেবিল/ভাউচার: সেভ করা অ্যাকাউন্ট বা পুরনো মাধ্যম লেবেল */
function pa_expense_payment_label($db, array $row, bool $full_label = false): string
{
    if (!function_exists('ame_active_accounts')) {
        $lib = __DIR__ . '/account_functions.php';
        if (is_file($lib)) {
            require_once $lib;
        }
    }
    $aid = (int)($row['account_id'] ?? 0);
    if ($aid > 0 && $db instanceof mysqli) {
        $stmt = $db->prepare(
            'SELECT id, account_name, account_type, balance FROM accounts WHERE id = ? LIMIT 1'
        );
        if ($stmt) {
            $stmt->bind_param('i', $aid);
            $stmt->execute();
            $acc = $stmt->get_result()->fetch_assoc();
            $stmt->close();
            if ($acc) {
                if ($full_label && function_exists('ame_account_option_label')) {
                    return ame_account_option_label($acc);
                }
                $name = trim((string)($acc['account_name'] ?? ''));
                $type = trim((string)($acc['account_type'] ?? ''));
                if ($name !== '') {
                    return $type !== '' ? ($name . ' · ' . $type) : $name;
                }
            }
        }
    }
    $methods = pa_payment_methods();
    $pm = (string)($row['payment_method'] ?? 'cash');
    return $methods[$pm] ?? $pm;
}

function pa_account_box($db, $name = 'payment_method')
{
    $choices = pa_account_choices($db);
    if (!$choices) {
        foreach (pa_payment_methods() as $kind => $label) {
            $choices[] = ['id' => 0, 'name' => $label, 'kind' => $kind, 'label' => $label];
        }
    }
    $first = $choices[0];
    $html = '<div class="pa-acct" data-pa-acct>';
    $html .= '<button type="button" class="pa-acct-btn" aria-haspopup="listbox">';
    $html .= '<span class="pa-acct-txt">' . htmlspecialchars($first['label'], ENT_QUOTES, 'UTF-8') . '</span>';
    $html .= '<span class="pa-acct-caret" aria-hidden="true">▾</span>';
    $html .= '</button>';
    $html .= '<input type="hidden" name="' . htmlspecialchars($name, ENT_QUOTES, 'UTF-8') . '" value="' . htmlspecialchars($first['kind'], ENT_QUOTES, 'UTF-8') . '">';
    $html .= '<input type="hidden" name="account_id" value="' . (int)($first['id'] ?? 0) . '">';
    $html .= '<div class="pa-acct-list" hidden role="listbox">';
    foreach ($choices as $choice) {
        $html .= '<button type="button" role="option" data-kind="' . htmlspecialchars($choice['kind'], ENT_QUOTES, 'UTF-8')
            . '" data-account-id="' . (int)($choice['id'] ?? 0) . '">'
            . htmlspecialchars($choice['label'], ENT_QUOTES, 'UTF-8') . '</button>';
    }
    $html .= '</div></div>';
    return $html;
}

function pa_partners($db, $active_only = false)
{
    try {
        $sql = "SELECT * FROM partners";
        if ($active_only) {
            $sql .= " WHERE status = 'active' OR status IS NULL OR status = ''";
        }
        $sql .= " ORDER BY id ASC";
        $res = @$db->query($sql);
        return $res ? $res->fetch_all(MYSQLI_ASSOC) : [];
    } catch (Throwable $e) {
        return [];
    }
}

function pa_share_total($db)
{
    $sum = 0.0;
    foreach (pa_partners($db, true) as $p) {
        $sum += (float)($p['share_percentage'] ?? 0);
    }
    return round($sum, 2);
}

function pa_shares_ok($db)
{
    return abs(pa_share_total($db) - 100.0) <= 0.05;
}

function pa_sales_date_expr($db)
{
    if (function_exists('partnership_sales_date_expr')) {
        return partnership_sales_date_expr($db);
    }
    if (pa_column_exists($db, 'sales', 'completed_at')) {
        return "DATE(COALESCE(NULLIF(s.completed_at, '0000-00-00 00:00:00'), s.created_at))";
    }
    if (pa_column_exists($db, 'sales', 'sale_date')) {
        return 'DATE(s.sale_date)';
    }
    return 'DATE(s.created_at)';
}

function pa_invoice_expr($db)
{
    if (pa_column_exists($db, 'sales', 'invoice_number')) {
        return "COALESCE(NULLIF(s.invoice_number, ''), CONCAT('INV-', s.id))";
    }
    if (pa_column_exists($db, 'sales', 'invoice_no')) {
        return "COALESCE(NULLIF(s.invoice_no, ''), CONCAT('INV-', s.id))";
    }
    return "CONCAT('INV-', s.id)";
}

function pa_shared_category_names($db): array
{
    if (!pa_table_exists($db, 'categories') || !pa_column_exists($db, 'categories', 'is_partnership_shared')) {
        return [];
    }
    try {
        $res = @$db->query("SELECT name FROM categories WHERE is_partnership_shared = 1 ORDER BY name ASC");
        if (!$res) {
            return [];
        }
        $names = [];
        while ($row = $res->fetch_assoc()) {
            $name = trim((string)($row['name'] ?? ''));
            if ($name !== '') {
                $names[] = $name;
            }
        }
        return $names;
    } catch (Throwable $e) {
        return [];
    }
}

function pa_balance_delta(float $current, float $target): float
{
    return pa_money($target - $current);
}

function pa_date_counts(string $date, string $start): bool
{
    if ($start === '') {
        return true;
    }
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
        return false;
    }
    return $date >= $start;
}

function pa_books_start($db): array
{
    static $cache = null;
    if (is_array($cache)) {
        return $cache;
    }
    $cache = ['date' => '', 'set_at' => '', 'opening_total' => 0.0, 'opening_note' => ''];
    if (!$db instanceof mysqli || !pa_table_exists($db, 'partner_acct_books_start')) {
        return $cache;
    }
    try {
        $res = @$db->query('SELECT start_date, opening_total, opening_note, set_at FROM partner_acct_books_start WHERE id = 1 LIMIT 1');
        $row = $res ? $res->fetch_assoc() : null;
        $date = substr((string)($row['start_date'] ?? ''), 0, 10);
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            $cache = [
                'date' => $date,
                'set_at' => (string)($row['set_at'] ?? ''),
                'opening_total' => pa_money($row['opening_total'] ?? 0),
                'opening_note' => trim((string)($row['opening_note'] ?? '')),
            ];
        }
    } catch (Throwable $e) {
        $cache = ['date' => '', 'set_at' => '', 'opening_total' => 0.0, 'opening_note' => ''];
    }
    return $cache;
}

if (!defined('PA_INTL100_DEFAULT_START')) {
    define('PA_INTL100_DEFAULT_START', '2026-07-01');
}

if (!defined('PA_DEFAULT_OPENING_TOTAL')) {
    define('PA_DEFAULT_OPENING_TOTAL', 5596434.0);
}

/** ১ জুলাই ২০২৬ এর আগের তারিখ PA-INTL-100 পার্টনার হিসাবে চলে না। */
function pa_normalize_books_start_date(string $date): string
{
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', trim($date))) {
        return PA_INTL100_DEFAULT_START;
    }
    $date = trim($date);
    if ($date < PA_INTL100_DEFAULT_START) {
        return PA_INTL100_DEFAULT_START;
    }
    return $date;
}

/**
 * PA-INTL-100 — নতুন সফটওয়্যার হিসাব শুরু (সংরক্ষিত খাতা বা ডিফল্ট ০১-০৭-২০২৬ · ১ জুলাই)।
 * আগের সমস্ত বিক্রয় · লাভ · লোকসান · ক্রয় · খরচ পার্টনার অংশে ঢোকে না — শুধু ৫৫৯৬৪৩৪ প্রারম্ভিক মূলধন (÷২)।
 */
function pa_intl100_start($db): string
{
    $d = trim((string)(pa_books_start($db)['date'] ?? ''));
    if ($d !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $d)) {
        return pa_normalize_books_start_date($d);
    }
    $def = PA_INTL100_DEFAULT_START;
    return preg_match('/^\d{4}-\d{2}-\d{2}$/', $def) ? $def : '';
}

/** @return array{from:string,to:string,dead:bool,start:string} */
function pa_intl100_clamp_range($db, string $from, string $to): array
{
    $start = pa_intl100_start($db);
    $dead = $start !== '' && $to < $start;
    if (!$dead && $start !== '' && $from < $start) {
        $from = $start;
    }
    return ['from' => $from, 'to' => $to, 'dead' => $dead, 'start' => $start];
}

/** সংরক্ষিত ব্যবসা শুরুর মোট (০ = এখনও সেভ হয়নি) */
function pa_business_opening_total_saved($db): float
{
    return pa_money(pa_books_start($db)['opening_total'] ?? 0);
}

/**
 * মোট ওপেনিং ব্যালেন্স — সংরক্ষিত বা শপ ডিফল্ট (৫৫,৯৬,৪৩৪) যখন শেয়ার ১০০%।
 */
function pa_business_opening_total_effective($db): float
{
    $saved = pa_business_opening_total_saved($db);
    if ($saved > 0.009) {
        return $saved;
    }
    $pcts = pa_active_share_pcts($db);
    $sum = 0.0;
    foreach ($pcts as $v) {
        $sum += (float)$v;
    }
    if (abs($sum - 100.0) > 0.05 || !$pcts) {
        return 0.0;
    }
    return pa_money(PA_DEFAULT_OPENING_TOTAL);
}

/** @return list<array{id:int,name:string,amount:float,share:float}> */
function pa_business_opening_splits($db, float $total): array
{
    $total = pa_money($total);
    if ($total < 0.009) {
        return [];
    }
    $pcts = pa_active_share_pcts($db);
    $cuts = pa_share_cuts($total, 0, $pcts);
    $out = [];
    foreach (pa_partners($db, false) as $p) {
        $st = strtolower((string)($p['status'] ?? 'active'));
        if ($st !== '' && $st !== 'active') {
            continue;
        }
        $pid = (int)$p['id'];
        $out[] = [
            'id' => $pid,
            'name' => (string)($p['name'] ?? ''),
            'amount' => pa_money($cuts[$pid]['gross'] ?? 0),
            'share' => pa_money($p['share_percentage'] ?? 0),
        ];
    }
    return $out;
}

/** খাতার শুরুর আগের ব্যালেন্স সমন্বয় মুছে দেয় (ভুল ৫৬ লাখ+ ওপেনিং ঠিক করতে) */
function pa_purge_balance_edits_before($db, string $start_ym): int
{
    if (!preg_match('/^\d{4}-\d{2}$/', $start_ym) || !pa_table_exists($db, 'partner_acct_balance_edits')) {
        return 0;
    }
    try {
        $stmt = $db->prepare('DELETE FROM partner_acct_balance_edits WHERE period_ym < ?');
        if (!$stmt) {
            return 0;
        }
        $stmt->bind_param('s', $start_ym);
        $stmt->execute();
        $n = (int)$stmt->affected_rows;
        $stmt->close();
        return $n;
    } catch (Throwable $e) {
        return 0;
    }
}

/**
 * মাসের শুরু ওপেনিং লক্ষ্য মান সেট — গত মাসের সমন্বয় লাইন দিয়ে।
 */
function pa_set_month_start_opening($db, array $partner, string $ym, float $target): bool
{
    $pid = (int)($partner['id'] ?? 0);
    if ($pid < 1 || !preg_match('/^\d{4}-\d{2}$/', $ym)) {
        return false;
    }
    $target = pa_money($target);
    $pack = pa_opening($db, $partner, $ym);
    $current = (float)($pack['opening'] ?? 0);
    $delta = pa_money($target - $current);
    if (abs($delta) < 0.009) {
        return true;
    }
    $prev_ym = date('Y-m', strtotime($ym . '-01 -1 month'));
    if ($prev_ym < '2000-01') {
        return false;
    }
    $cur_adj = pa_balance_edit_amount($db, $pid, $prev_ym);
    $new_adj = pa_money($cur_adj + $delta);
    $note = 'মাসের শুরু ওপেনিং সমন্বয় (PA-INTL-100)';
    $uid = (int)($_SESSION['user_id'] ?? 0);
    $stmt = $db->prepare('INSERT INTO partner_acct_balance_edits (partner_id, period_ym, amount, note, created_by) VALUES (?,?,?,?,?)
        ON DUPLICATE KEY UPDATE amount = VALUES(amount), note = VALUES(note), updated_at = NOW()');
    if (!$stmt) {
        return false;
    }
    $stmt->bind_param('isdsi', $pid, $prev_ym, $new_adj, $note, $uid);
    $ok = $stmt->execute();
    $stmt->close();
    return (bool)$ok;
}

/** প্রারম্ভিক মূলধন ৫৫৯৬৪৩৪ · নতুন হিসাব ১ জুলাই ২০২৬ · পুরনো সমন্বয় পরিষ্কার */
function pa_apply_default_business_opening($db, string $note = ''): array
{
    $date = PA_INTL100_DEFAULT_START;
    $total = PA_DEFAULT_OPENING_TOTAL;
    $start_ym = substr($date, 0, 7);
    pa_purge_balance_edits_before($db, $start_ym);
    if ($note === '') {
        $note = '৫,৫৯৬,৪৩৪ ÷ ২ = ২,৭৯,৮,২১৭ প্রতিজন — নতুন সফটওয়্যার ০১-০৭-২০২৬ (PA-INTL-100)';
    }
    return pa_apply_business_opening($db, $total, $date, $note);
}

/** @deprecated শুধু পুরনো অ্যাকশন নামের জন্য */
function pa_apply_calculator_opening($db, string $note = ''): array
{
    return pa_apply_default_business_opening($db, $note);
}

/** সংরক্ষিত মোট অনুযায়ী partners.initial_capital মিলিয়ে নেয় (ভুল এন্ট্রি ঠিক) */
function pa_resync_initial_from_opening($db): bool
{
    $total = pa_business_opening_total_saved($db);
    $start = trim((string)(pa_books_start($db)['date'] ?? ''));
    if ($total < 0.009 || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $start)) {
        return false;
    }
    $changed = false;
    foreach (pa_business_opening_splits($db, $total) as $row) {
        $pid = (int)($row['id'] ?? 0);
        $amt = (float)($row['amount'] ?? 0);
        if ($pid < 1) {
            continue;
        }
        $stmt = $db->prepare('SELECT initial_capital FROM partners WHERE id = ? LIMIT 1');
        if (!$stmt) {
            continue;
        }
        $stmt->bind_param('i', $pid);
        $stmt->execute();
        $cur = pa_money($stmt->get_result()->fetch_assoc()['initial_capital'] ?? 0);
        $stmt->close();
        if (abs($cur - $amt) < 0.009) {
            continue;
        }
        $up = $db->prepare('UPDATE partners SET initial_capital = ?, updated_at = NOW() WHERE id = ?');
        if ($up) {
            $up->bind_param('di', $amt, $pid);
            $up->execute();
            $up->close();
            $changed = true;
        }
    }
    return $changed;
}

/**
 * PA-INTL-100 — ব্যবসা শুরুর মোট ব্যালেন্স; শেয়ার অনুযায়ী প্রারম্ভিক মূলধন + খাতার শুরু।
 *
 * @return array{ok:bool,message:string,splits:array<int,array{id:int,name:string,amount:float,share:float}>}
 */
function pa_apply_business_opening($db, float $total, string $start_date, string $note = ''): array
{
    $total = pa_money($total);
    if ($total < 0.009) {
        return ['ok' => false, 'message' => 'মোট ব্যালেন্স ০ এর বেশি হতে হবে।', 'splits' => []];
    }
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $start_date)) {
        return ['ok' => false, 'message' => 'খাতা শুরুর তারিখ দিন।', 'splits' => []];
    }
    $start_date = pa_normalize_books_start_date($start_date);
    $partners = [];
    foreach (pa_partners($db, false) as $p) {
        $st = strtolower((string)($p['status'] ?? 'active'));
        if ($st === '' || $st === 'active') {
            $partners[] = $p;
        }
    }
    if (!$partners) {
        return ['ok' => false, 'message' => 'সক্রিয় পার্টনার নেই।', 'splits' => []];
    }
    $pcts = pa_active_share_pcts($db);
    $share_sum = 0.0;
    foreach ($pcts as $v) {
        $share_sum += (float)$v;
    }
    if (abs($share_sum - 100.0) > 0.05) {
        return ['ok' => false, 'message' => 'সক্রিয় শেয়ার মোট ১০০% করুন (এখন ' . number_format($share_sum, 2) . '%)।', 'splits' => []];
    }
    $cuts = pa_share_cuts($total, 0, $pcts);
    $start_ym = substr($start_date, 0, 7);
    $uid = (int)($_SESSION['user_id'] ?? 0);
    $splits = [];
    foreach ($partners as $p) {
        $pid = (int)$p['id'];
        $amt = pa_money($cuts[$pid]['gross'] ?? 0);
        $stmt = $db->prepare('UPDATE partners SET initial_capital = ?, updated_at = NOW() WHERE id = ?');
        if (!$stmt) {
            return ['ok' => false, 'message' => 'পার্টনার মূলধন সেভ হয়নি।', 'splits' => []];
        }
        $stmt->bind_param('di', $amt, $pid);
        $stmt->execute();
        $stmt->close();
        $splits[] = [
            'id' => $pid,
            'name' => (string)($p['name'] ?? ''),
            'amount' => $amt,
            'share' => (float)($p['share_percentage'] ?? 0),
        ];
        $book = pa_partner_book($db, $p, $start_ym);
        $current_adj = pa_balance_edit_amount($db, $pid, $start_ym);
        $base = pa_money((float)$book['total'] - $current_adj);
        $delta = pa_balance_delta($base, $amt);
        if (abs($delta) > 0.009) {
            $edit_note = $note !== '' ? $note : 'ব্যবসা শুরুর প্রারম্ভিক সাবেক (PA-INTL-100)';
            $bal = $db->prepare('INSERT INTO partner_acct_balance_edits (partner_id, period_ym, amount, note, created_by) VALUES (?,?,?,?,?)
                ON DUPLICATE KEY UPDATE amount = VALUES(amount), note = VALUES(note), updated_at = NOW()');
            if ($bal) {
                $bal->bind_param('isdsi', $pid, $start_ym, $delta, $edit_note, $uid);
                $bal->execute();
                $bal->close();
            }
        }
    }
    $stmt = $db->prepare("INSERT INTO partner_acct_books_start (id, start_date, opening_total, opening_note, set_at, created_by) VALUES (1, ?, ?, ?, NOW(), ?)
        ON DUPLICATE KEY UPDATE start_date = VALUES(start_date), opening_total = VALUES(opening_total), opening_note = VALUES(opening_note), set_at = NOW(), created_by = VALUES(created_by)");
    if (!$stmt) {
        return ['ok' => false, 'message' => 'খাতার শুরু সেভ হয়নি।', 'splits' => $splits];
    }
    $note_trim = mb_substr(trim($note), 0, 255);
    $stmt->bind_param('sdsi', $start_date, $total, $note_trim, $uid);
    $stmt->execute();
    $stmt->close();
    pa_purge_balance_edits_before($db, $start_ym);
    pa_audit($db, 'business_opening', 'books', 1, $start_ym, 'total ' . $total . ' start ' . $start_date);
    $parts = [];
    foreach ($splits as $s) {
        $parts[] = $s['name'] . ' ৳' . number_format($s['amount'], 2);
    }
    return [
        'ok' => true,
        'message' => 'মোট ৳' . number_format($total, 2) . ' · ' . implode(' · ', $parts),
        'splits' => $splits,
    ];
}

function pa_balance_edit_is_live($db, array $row): bool
{
    $start = pa_books_start($db);
    if ($start['date'] === '') {
        return true;
    }
    $period = (string)($row['period_ym'] ?? '');
    if ($period !== '' && $period < substr($start['date'], 0, 7)) {
        return false;
    }
    $setAt = (string)$start['set_at'];
    $when = trim((string)($row['updated_at'] ?? ''));
    if ($when === '') {
        $when = trim((string)($row['created_at'] ?? ''));
    }
    if ($setAt !== '' && ($when === '' || $when < $setAt)) {
        return false;
    }
    return true;
}

function pa_balance_edit_amount($db, $partner_id, $ym): float
{
    $partner_id = (int)$partner_id;
    $ym = pa_month((string)$ym)['ym'];
    if ($partner_id < 1 || !pa_table_exists($db, 'partner_acct_balance_edits')) {
        return 0.0;
    }
    try {
        $stmt = $db->prepare("SELECT amount, period_ym, created_at, updated_at FROM partner_acct_balance_edits WHERE partner_id = ? AND period_ym = ? LIMIT 1");
        if (!$stmt) {
            return 0.0;
        }
        $stmt->bind_param('is', $partner_id, $ym);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        if (!$row || !pa_balance_edit_is_live($db, $row)) {
            return 0.0;
        }
        return pa_money($row['amount'] ?? 0);
    } catch (Throwable $e) {
        return 0.0;
    }
}

function pa_balance_edits_until($db, $partner_id, $through_ym): float
{
    $partner_id = (int)$partner_id;
    $through_ym = pa_month((string)$through_ym)['ym'];
    if ($partner_id < 1 || !pa_table_exists($db, 'partner_acct_balance_edits')) {
        return 0.0;
    }
    try {
        $stmt = $db->prepare("SELECT amount, period_ym, created_at, updated_at FROM partner_acct_balance_edits WHERE partner_id = ? AND period_ym <= ?");
        if (!$stmt) {
            return 0.0;
        }
        $stmt->bind_param('is', $partner_id, $through_ym);
        $stmt->execute();
        $res = $stmt->get_result();
        $rows = $res ? $res->fetch_all(MYSQLI_ASSOC) : [];
        $stmt->close();
        $sum = 0.0;
        foreach ($rows as $row) {
            if (!pa_balance_edit_is_live($db, $row)) {
                continue;
            }
            $sum += pa_money($row['amount'] ?? 0);
        }
        return pa_money($sum);
    } catch (Throwable $e) {
        return 0.0;
    }
}

/**
 * Every product category, with this month's main-ledger profit.
 * The flag is categories.is_partnership_shared — the same switch the invoice split already reads.
 *
 * @return list<array{id:int,name:string,shared:int,profit:float}>
 */
function pa_ledger_categories($db, $from, $to): array
{
    if (!pa_table_exists($db, 'categories')) {
        return [];
    }
    $clamp = pa_intl100_clamp_range($db, $from, $to);
    $from = $clamp['from'];
    $to = $clamp['to'];
    $rangeDead = $clamp['dead'];
    try {
        $shared_sql = pa_column_exists($db, 'categories', 'is_partnership_shared')
            ? 'c.is_partnership_shared'
            : '0';
        $profit_sql = '0';
        $join = '';
        $bind = false;
        if (!$rangeDead && pa_table_exists($db, 'products') && pa_table_exists($db, 'sale_items') && pa_table_exists($db, 'sales')
            && pa_column_exists($db, 'products', 'category_id')) {
            $date = pa_sales_date_expr($db);
            $status = pa_column_exists($db, 'sales', 'status')
                ? " AND (s.status = 'completed' OR s.status IS NULL OR s.status = '')"
                : '';
            $join = "LEFT JOIN products p ON p.category_id = c.id
                     LEFT JOIN sale_items si ON si.product_id = p.id
                     LEFT JOIN sales s ON s.id = si.sale_id AND {$date} BETWEEN ? AND ?{$status}";
            $profit_sql = 'COALESCE(SUM((si.sale_price - si.purchase_price) * si.qty), 0)';
            $bind = true;
        }
        $group = 'GROUP BY c.id, c.name' . ($shared_sql !== '0' ? ', c.is_partnership_shared' : '');
        $sql = "SELECT c.id, c.name, {$shared_sql} AS is_partnership_shared, {$profit_sql} AS month_profit
                FROM categories c
                {$join}
                {$group}
                ORDER BY c.name ASC";
        if ($bind) {
            $stmt = $db->prepare($sql);
            if (!$stmt) {
                return [];
            }
            $stmt->bind_param('ss', $from, $to);
            $stmt->execute();
            $res = $stmt->get_result();
            $raw = $res ? $res->fetch_all(MYSQLI_ASSOC) : [];
            $stmt->close();
        } else {
            $res = @$db->query($sql);
            $raw = $res ? $res->fetch_all(MYSQLI_ASSOC) : [];
        }
        $rows = [];
        foreach ($raw as $row) {
            $name = trim((string)($row['name'] ?? ''));
            if ($name === '') {
                continue;
            }
            $rows[] = [
                'id' => (int)($row['id'] ?? 0),
                'name' => $name,
                'shared' => ((int)($row['is_partnership_shared'] ?? 0) === 1) ? 1 : 0,
                'profit' => pa_money($row['month_profit'] ?? 0),
            ];
        }
        return $rows;
    } catch (Throwable $e) {
        error_log('pa_ledger_categories: ' . $e->getMessage());
        return [];
    }
}

/**
 * One row per sold product in a category that is marked as partner profit.
 * Newest sale first. The right-hand amount is that product's profit.
 *
 * @return array{lines:list<array{invoice_no:string,invoice_date:string,customer_name:string,product_name:string,category_name:string,profit:float}>,more:bool}
 */
function pa_ledger_sale_lines($db, $from, $to, int $limit = 200): array
{
    $limit = max(1, min(2000, $limit));
    $empty = ['lines' => [], 'more' => false];
    $clamp = pa_intl100_clamp_range($db, $from, $to);
    if ($clamp['dead']) {
        return $empty;
    }
    $from = $clamp['from'];
    $to = $clamp['to'];
    if (!pa_table_exists($db, 'sales') || !pa_table_exists($db, 'sale_items')
        || !pa_table_exists($db, 'products') || !pa_table_exists($db, 'categories')
        || !pa_column_exists($db, 'categories', 'is_partnership_shared')) {
        return $empty;
    }
    try {
        $date = pa_sales_date_expr($db);
        $inv = pa_invoice_expr($db);
        $status = pa_column_exists($db, 'sales', 'status')
            ? " AND (s.status = 'completed' OR s.status IS NULL OR s.status = '')"
            : '';
        $cust = pa_table_exists($db, 'customers')
            ? 'LEFT JOIN customers cu ON cu.id = s.customer_id'
            : '';
        $cust_name = pa_table_exists($db, 'customers')
            ? "COALESCE(NULLIF(cu.name, ''), NULLIF(s.guest_customer_name, ''), 'খুচরা ক্রেতা')"
            : "COALESCE(NULLIF(s.guest_customer_name, ''), 'খুচরা ক্রেতা')";
        if (!pa_column_exists($db, 'sales', 'guest_customer_name')) {
            $cust_name = pa_table_exists($db, 'customers')
                ? "COALESCE(NULLIF(cu.name, ''), CONCAT('#', s.id))"
                : "CONCAT('#', s.id)";
        }
        if (pa_column_exists($db, 'sale_items', 'item_name') && pa_column_exists($db, 'products', 'name')) {
            $product = "COALESCE(NULLIF(si.item_name, ''), NULLIF(p.name, ''), CONCAT('#', p.id))";
        } elseif (pa_column_exists($db, 'products', 'name')) {
            $product = "COALESCE(NULLIF(p.name, ''), CONCAT('#', p.id))";
        } elseif (pa_column_exists($db, 'sale_items', 'item_name')) {
            $product = "COALESCE(NULLIF(si.item_name, ''), CONCAT('#', p.id))";
        } else {
            $product = "CONCAT('#', p.id)";
        }
        $cust_code = '\'\'';
        if (pa_table_exists($db, 'customers')) {
            $codes = [];
            foreach (['customer_code', 'cus_id_code'] as $cc) {
                if (pa_column_exists($db, 'customers', $cc)) {
                    $codes[] = "NULLIF(cu.{$cc}, '')";
                }
            }
            if ($codes) {
                $cust_code = 'COALESCE(' . implode(', ', $codes) . ", '')";
            }
        }
        $sql = "SELECT {$inv} AS invoice_no,
                       {$date} AS invoice_date,
                       {$cust_name} AS customer_name,
                       {$cust_code} AS customer_code,
                       " . (pa_table_exists($db, 'customers') ? 'COALESCE(s.customer_id, 0)' : '0') . " AS customer_id,
                       {$product} AS product_name,
                       c.name AS category_name,
                       COALESCE(si.qty, 0) AS qty,
                       COALESCE(si.sale_price * si.qty, 0) AS sale_amount,
                       COALESCE((si.sale_price - si.purchase_price) * si.qty, 0) AS profit_amount
                FROM sales s
                JOIN sale_items si ON si.sale_id = s.id
                JOIN products p ON p.id = si.product_id
                JOIN categories c ON c.id = p.category_id AND c.is_partnership_shared = 1
                {$cust}
                WHERE {$date} BETWEEN ? AND ?
                {$status}
                ORDER BY {$date} DESC, s.id DESC
                LIMIT " . ($limit + 1);
        $stmt = $db->prepare($sql);
        if (!$stmt) {
            return $empty;
        }
        $stmt->bind_param('ss', $from, $to);
        $stmt->execute();
        $res = $stmt->get_result();
        $raw = $res ? $res->fetch_all(MYSQLI_ASSOC) : [];
        $stmt->close();
        $more = count($raw) > $limit;
        if ($more) {
            $raw = array_slice($raw, 0, $limit);
        }
        $lines = [];
        foreach ($raw as $row) {
            $lines[] = [
                'invoice_no' => trim((string)($row['invoice_no'] ?? '')),
                'invoice_date' => (string)($row['invoice_date'] ?? ''),
                'customer_name' => trim((string)($row['customer_name'] ?? '')),
                'customer_code' => trim((string)($row['customer_code'] ?? '')),
                'customer_id' => (int)($row['customer_id'] ?? 0),
                'product_name' => trim((string)($row['product_name'] ?? '')),
                'category_name' => trim((string)($row['category_name'] ?? '')),
                'qty' => (float)($row['qty'] ?? 0),
                'sale_amount' => pa_money($row['sale_amount'] ?? 0),
                'profit' => pa_money($row['profit_amount'] ?? 0),
            ];
        }
        return ['lines' => $lines, 'more' => $more];
    } catch (Throwable $e) {
        error_log('pa_ledger_sale_lines: ' . $e->getMessage());
        return $empty;
    }
}

function pa_month_invoices($db, $from, $to, $only_category = '')
{
    $clamp = pa_intl100_clamp_range($db, $from, $to);
    if ($clamp['dead']) {
        return [];
    }
    $from = $clamp['from'];
    $to = $clamp['to'];
    if (!pa_table_exists($db, 'sales') || !pa_table_exists($db, 'sale_items')
        || !pa_table_exists($db, 'products') || !pa_table_exists($db, 'categories')
        || !pa_column_exists($db, 'categories', 'is_partnership_shared')) {
        return [];
    }
    try {
        $date = pa_sales_date_expr($db);
        $inv = pa_invoice_expr($db);
        $status = pa_column_exists($db, 'sales', 'status')
            ? " AND (s.status = 'completed' OR s.status IS NULL OR s.status = '')"
            : '';
        $cust = pa_table_exists($db, 'customers')
            ? "LEFT JOIN customers cu ON cu.id = s.customer_id"
            : '';
        $cust_name = pa_table_exists($db, 'customers')
            ? "COALESCE(NULLIF(cu.name, ''), NULLIF(s.guest_customer_name, ''), 'খুচরা ক্রেতা')"
            : "COALESCE(NULLIF(s.guest_customer_name, ''), 'খুচরা ক্রেতা')";
        if (!pa_column_exists($db, 'sales', 'guest_customer_name')) {
            $cust_name = pa_table_exists($db, 'customers')
                ? "COALESCE(NULLIF(cu.name, ''), CONCAT('#', s.id))"
                : "CONCAT('#', s.id)";
        }
        $only_category = trim((string)$only_category);
        $cat_sql = $only_category !== '' ? ' AND c.name = ?' : '';
        $sql = "SELECT s.id,
                       {$inv} AS invoice_no,
                       {$date} AS invoice_date,
                       {$cust_name} AS customer_name,
                       GROUP_CONCAT(DISTINCT c.name ORDER BY c.name SEPARATOR ', ') AS category_names,
                       COALESCE(SUM(si.sale_price * si.qty), 0) AS sales_amount,
                       COALESCE(SUM(si.purchase_price * si.qty), 0) AS cost_amount,
                       COALESCE(SUM((si.sale_price - si.purchase_price) * si.qty), 0) AS profit_amount
                FROM sales s
                JOIN sale_items si ON si.sale_id = s.id
                JOIN products p ON p.id = si.product_id
                JOIN categories c ON c.id = p.category_id AND c.is_partnership_shared = 1
                {$cust}
                WHERE {$date} BETWEEN ? AND ?
                {$status}
                {$cat_sql}
                GROUP BY s.id
                ORDER BY {$date} ASC, s.id ASC";
        $stmt = $db->prepare($sql);
        if (!$stmt) {
            return [];
        }
        if ($only_category !== '') {
            $stmt->bind_param('sss', $from, $to, $only_category);
        } else {
            $stmt->bind_param('ss', $from, $to);
        }
        $stmt->execute();
        $res = $stmt->get_result();
        $rows = $res ? $res->fetch_all(MYSQLI_ASSOC) : [];
        $stmt->close();
        return $rows;
    } catch (Throwable $e) {
        error_log('pa_month_invoices: ' . $e->getMessage());
        return [];
    }
}

/**
 * Read-only expense lines for a date range, each with every active partner's share.
 *
 * @return array{lines:array<int,array>,more:bool,total:float,shares:array<int,float>}
 */
function pa_expense_lines($db, $from, $to, int $limit = 200): array
{
    $limit = max(1, min(2000, $limit));
    $out = ['lines' => [], 'more' => false, 'total' => 0.0, 'shares' => []];
    try {
        $clamp = pa_intl100_clamp_range($db, $from, $to);
        if ($clamp['dead']) {
            return $out;
        }
        $from = $clamp['from'];
        $to = $clamp['to'];
        $start = $clamp['start'];
        $stmt = $db->prepare("SELECT id, expense_date, category, description, note, amount FROM partner_acct_expenses WHERE COALESCE(status,'active') <> 'void' AND expense_date BETWEEN ? AND ? ORDER BY expense_date DESC, id DESC");
        if (!$stmt) {
            return $out;
        }
        $stmt->bind_param('ss', $from, $to);
        $stmt->execute();
        $res = $stmt->get_result();
        $raw = $res ? $res->fetch_all(MYSQLI_ASSOC) : [];
        $stmt->close();
        $pcts = pa_active_share_pcts($db);
        $cats = pa_expense_category_labels($db);
        $total = 0.0;
        $shares = [];
        foreach ($pcts as $pid => $pct) {
            $shares[(int)$pid] = 0.0;
        }
        $lines = [];
        foreach ($raw as $row) {
            if (!pa_date_counts((string)($row['expense_date'] ?? ''), $start)) {
                continue;
            }
            $amount = pa_money($row['amount'] ?? 0);
            $total += $amount;
            $cut = pa_share_cuts(0, $amount, $pcts);
            $by = [];
            foreach ($cut as $pid => $c) {
                $by[(int)$pid] = (float)$c['expense'];
                $shares[(int)$pid] = ($shares[(int)$pid] ?? 0.0) + (float)$c['expense'];
            }
            $desc = trim((string)($row['description'] ?? ''));
            $note = trim((string)($row['note'] ?? ''));
            $lines[] = [
                'id' => (int)$row['id'],
                'date' => (string)$row['expense_date'],
                'category' => (string)($cats[$row['category'] ?? ''] ?? ($row['category'] ?? 'খরচ')),
                'description' => $desc !== '' ? $desc : $note,
                'amount' => $amount,
                'by_partner' => $by,
            ];
        }
        $out['more'] = count($lines) > $limit;
        $out['lines'] = array_slice($lines, 0, $limit);
        $out['total'] = pa_money($total);
        $out['shares'] = array_map('pa_money', $shares);
        return $out;
    } catch (Throwable $e) {
        error_log('pa_expense_lines: ' . $e->getMessage());
        return $out;
    }
}

/**
 * Splits every row amount between partners with the same rounding as pa_share_cuts().
 * When $targets (partner id => total) is given, any paisa gap is put on the last row so
 * the column totals equal the ledger book exactly. Read-only helper, never writes.
 *
 * @param array<int,float|int|string> $amounts
 * @param array<int,float> $pcts partner id => share percent
 * @param string $field 'gross' (profit rows) or 'expense' (expense rows)
 * @param array<int,float>|null $targets
 * @return array<int,array<int,float>> row index => partner id => amount
 */
function pa_split_rows(array $amounts, array $pcts, string $field = 'gross', ?array $targets = null): array
{
    $out = [];
    $last = null;
    foreach ($amounts as $i => $amount) {
        $amount = pa_money($amount);
        $cut = $field === 'expense' ? pa_share_cuts(0, $amount, $pcts) : pa_share_cuts($amount, 0, $pcts);
        $row = [];
        foreach ($pcts as $pid => $_) {
            $row[(int)$pid] = (float)($cut[(int)$pid][$field === 'expense' ? 'expense' : 'gross'] ?? 0.0);
        }
        $out[$i] = $row;
        $last = $i;
    }
    if ($targets !== null && $last !== null) {
        foreach ($pcts as $pid => $_) {
            $pid = (int)$pid;
            $sum = 0.0;
            foreach ($out as $row) {
                $sum = pa_money($sum + $row[$pid]);
            }
            $gap = pa_money((float)($targets[$pid] ?? 0.0) - $sum);
            if (abs($gap) > 0.009) {
                $out[$last][$pid] = pa_money($out[$last][$pid] + $gap);
            }
        }
    }
    return $out;
}

/**
 * Read-only purchase lines of partner-shared categories (same category rule as the sales lines).
 * Does not touch any balance; only used for the printed purchase statement.
 *
 * @return array{lines:list<array<string,mixed>>,more:bool}
 */
function pa_ledger_purchase_lines($db, $from, $to, int $limit = 200): array
{
    $limit = max(1, min(2000, $limit));
    $empty = ['lines' => [], 'more' => false];
    if (!pa_table_exists($db, 'purchases') || !pa_table_exists($db, 'products') || !pa_table_exists($db, 'categories')
        || !pa_column_exists($db, 'categories', 'is_partnership_shared')) {
        return $empty;
    }
    $clamp = pa_intl100_clamp_range($db, $from, $to);
    if ($clamp['dead']) {
        return $empty;
    }
    $from = $clamp['from'];
    $to = $clamp['to'];
    try {
        $has_sup = pa_table_exists($db, 'suppliers') && pa_column_exists($db, 'purchases', 'supplier_id');
        $has_cus = pa_table_exists($db, 'customers') && pa_column_exists($db, 'purchases', 'customer_id');
        $join = '';
        $party = "''";
        $code = "''";
        if ($has_sup) {
            $join .= ' LEFT JOIN suppliers su ON su.id = pu.supplier_id';
        }
        if ($has_cus) {
            $join .= ' LEFT JOIN customers cu ON cu.id = pu.customer_id';
        }
        if ($has_sup && $has_cus) {
            $party = "COALESCE(NULLIF(su.name, ''), NULLIF(cu.name, ''), '')";
            $sup_code = pa_column_exists($db, 'suppliers', 'party_code') ? "NULLIF(su.party_code, '')" : 'NULL';
            $cus_code = pa_column_exists($db, 'customers', 'customer_code') ? "NULLIF(cu.customer_code, '')" : 'NULL';
            $code = "COALESCE(CASE WHEN su.id IS NOT NULL THEN {$sup_code} ELSE {$cus_code} END, '')";
        } elseif ($has_sup) {
            $party = "COALESCE(NULLIF(su.name, ''), '')";
            $code = pa_column_exists($db, 'suppliers', 'party_code') ? "COALESCE(NULLIF(su.party_code, ''), '')" : "''";
        }
        $memo = pa_column_exists($db, 'purchases', 'memo_no') ? "COALESCE(NULLIF(pu.memo_no, ''), CONCAT('#', pu.id))" : "CONCAT('#', pu.id)";
        $pname = pa_column_exists($db, 'products', 'name') ? "COALESCE(NULLIF(p.name, ''), CONCAT('#', p.id))" : "CONCAT('#', p.id)";
        $sql = "SELECT pu.id AS purchase_id, {$memo} AS memo_no, pu.created_at AS purchase_date,
                       {$party} AS party_name, {$code} AS party_code,
                       {$pname} AS product_name, c.name AS category_name,
                       COALESCE(pu.qty, 0) AS qty, COALESCE(pu.purchase_price, 0) AS unit_price,
                       COALESCE(pu.total_cost, 0) AS total_cost
                FROM purchases pu
                JOIN products p ON p.id = pu.product_id
                JOIN categories c ON c.id = p.category_id AND c.is_partnership_shared = 1
                {$join}
                WHERE DATE(pu.created_at) BETWEEN ? AND ?
                ORDER BY pu.created_at ASC, pu.id ASC
                LIMIT " . ($limit + 1);
        $stmt = $db->prepare($sql);
        if (!$stmt) {
            return $empty;
        }
        $stmt->bind_param('ss', $from, $to);
        $stmt->execute();
        $res = $stmt->get_result();
        $raw = $res ? $res->fetch_all(MYSQLI_ASSOC) : [];
        $stmt->close();
        $more = count($raw) > $limit;
        if ($more) {
            $raw = array_slice($raw, 0, $limit);
        }
        $lines = [];
        foreach ($raw as $row) {
            $lines[] = [
                'purchase_id' => (int)($row['purchase_id'] ?? 0),
                'memo_no' => trim((string)($row['memo_no'] ?? '')),
                'date' => substr((string)($row['purchase_date'] ?? ''), 0, 10),
                'party_name' => trim((string)($row['party_name'] ?? '')),
                'party_code' => trim((string)($row['party_code'] ?? '')),
                'product_name' => trim((string)($row['product_name'] ?? '')),
                'category_name' => trim((string)($row['category_name'] ?? '')),
                'qty' => (float)($row['qty'] ?? 0),
                'unit_price' => pa_money($row['unit_price'] ?? 0),
                'total_cost' => pa_money($row['total_cost'] ?? 0),
            ];
        }
        return ['lines' => $lines, 'more' => $more];
    } catch (Throwable $e) {
        error_log('pa_ledger_purchase_lines: ' . $e->getMessage());
        return $empty;
    }
}

/** বাতিল (void) খরচ — হিসাবে ধরা হয় না, শুধু অডিটের জন্য দেখানো হয়। */
function pa_month_voided_expenses($db, $ym)
{
    try {
        $stmt = $db->prepare("SELECT * FROM partner_acct_expenses WHERE status = 'void' AND period_ym = ? ORDER BY voided_at DESC, id DESC");
        if (!$stmt) {
            return [];
        }
        $stmt->bind_param('s', $ym);
        $stmt->execute();
        $res = $stmt->get_result();
        $rows = $res ? $res->fetch_all(MYSQLI_ASSOC) : [];
        $stmt->close();
        return $rows;
    } catch (Throwable $e) {
        return [];
    }
}

function pa_expense_voucher_label($row)
{
    $v = trim((string)($row['voucher_no'] ?? ''));
    return $v !== '' ? $v : ('PEX-LEGACY-' . str_pad((string)(int)($row['id'] ?? 0), 5, '0', STR_PAD_LEFT));
}

/**
 * কাস্টমার পেমেন্ট বা বিক্রয় থেকে পার্টনার খরচ রিপোর্টে স্বয়ংক্রিয় খরচ এন্ট্রি।
 * amount > 0 না হলে কিছু করে না। লক হওয়া মাসে বা ডুপ্লিকেট টোকেনে 0 ফেরায় (পেমেন্ট/বিক্রয় বাতিল করে না)।
 *
 * @param array{amount?:float|int|string,expense_date?:string,description?:string,note?:string,reference?:string,idempotency_token?:string} $opts
 */
function pa_record_linked_module_expense($db, array $opts): int
{
    if (!$db instanceof mysqli) {
        return 0;
    }
    $amount = pa_money($opts['amount'] ?? 0);
    if ($amount <= 0) {
        return 0;
    }
    ensure_partner_accounting_schema($db);
    $cut = static function ($v, int $n): string {
        $v = trim((string)$v);
        return function_exists('mb_substr') ? mb_substr($v, 0, $n, 'UTF-8') : substr($v, 0, $n);
    };
    $date = $cut($opts['expense_date'] ?? date('Y-m-d'), 10);
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
        $date = date('Y-m-d');
    }
  if ($date > date('Y-m-d')) {
        $date = date('Y-m-d');
    }
    $period = substr($date, 0, 7);
    if (pa_month_locked($db, $period)) {
        error_log('pa_record_linked_module_expense: month locked ' . $period);
        return 0;
    }
    $token = substr(trim((string)($opts['idempotency_token'] ?? '')), 0, 80);
    if ($token !== '') {
        $dup = $db->prepare('SELECT id FROM partner_acct_expenses WHERE idempotency_token = ? LIMIT 1');
        if ($dup) {
            $dup->bind_param('s', $token);
            $dup->execute();
            $hit = $dup->get_result()->fetch_assoc();
            $dup->close();
            if ($hit) {
                return (int)($hit['id'] ?? 0);
            }
        }
    }
    $desc = $cut($opts['description'] ?? 'পার্টনার খরচ · ডিসকাউন্ট', 255);
    if ($desc === '') {
        $desc = 'পার্টনার খরচ · ডিসকাউন্ট';
    }
    $reference = $cut($opts['reference'] ?? '', 80);
    $note = $cut($opts['note'] ?? '', 255);
    $cat = 'other';
    $method = 'cash';
    $uid = (int)($_SESSION['user_id'] ?? 0);
    $voucher = pa_next_expense_voucher($db, $period);
    $stmt = $db->prepare(
        "INSERT INTO partner_acct_expenses (expense_date, category, description, amount, period_ym, reference, note, created_by, voucher_no, payee, payment_method, receipt_path, status, idempotency_token) VALUES (?,?,?,?,?,?,?,?,?,?,?,NULL,'active',?)"
    );
    if (!$stmt) {
        error_log('pa_record_linked_module_expense: prepare failed');
        return 0;
    }
    $payee = '';
    $tokenOrNull = $token !== '' ? $token : null;
    $stmt->bind_param(
        'sssdsssissss',
        $date,
        $cat,
        $desc,
        $amount,
        $period,
        $reference,
        $note,
        $uid,
        $voucher,
        $payee,
        $method,
        $tokenOrNull
    );
    if (!$stmt->execute()) {
        $stmt->close();
        error_log('pa_record_linked_module_expense: insert failed');
        return 0;
    }
    $eid = (int)$db->insert_id;
    $stmt->close();
    if (function_exists('pa_audit')) {
        try {
            pa_audit($db, 'create', 'expense', $eid, $period, $voucher . ' ' . $desc . ' ' . $amount);
        } catch (Throwable $e) {
            /* ignore */
        }
    }
    return $eid;
}

/** PEX-YYYYMM-0001 — মাসভিত্তিক ক্রমিক ভাউচার নম্বর। */
function pa_next_expense_voucher($db, $ym)
{
    $prefix = 'PEX-' . str_replace('-', '', $ym) . '-';
    $like = $prefix . '%';
    $max = 0;
    $stmt = $db->prepare("SELECT voucher_no FROM partner_acct_expenses WHERE voucher_no LIKE ? ORDER BY voucher_no DESC LIMIT 1");
    if ($stmt) {
        $stmt->bind_param('s', $like);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        if ($row && preg_match('/-(\d+)$/', (string)$row['voucher_no'], $mm)) {
            $max = (int)$mm[1];
        }
    }
    return $prefix . str_pad((string)($max + 1), 4, '0', STR_PAD_LEFT);
}

function pa_expense_by_id($db, $id)
{
    $stmt = $db->prepare("SELECT * FROM partner_acct_expenses WHERE id = ?");
    if (!$stmt) {
        return null;
    }
    $id = (int)$id;
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    return $row ?: null;
}

function pa_month_expenses($db, $ym, $category = '')
{
    try {
        if ($category !== '') {
            $stmt = $db->prepare("SELECT * FROM partner_acct_expenses WHERE COALESCE(status,'active') <> 'void' AND period_ym = ? AND category = ? ORDER BY expense_date ASC, id ASC");
            if (!$stmt) {
                return [];
            }
            $stmt->bind_param('ss', $ym, $category);
        } else {
            $stmt = $db->prepare("SELECT * FROM partner_acct_expenses WHERE COALESCE(status,'active') <> 'void' AND period_ym = ? ORDER BY expense_date ASC, id ASC");
            if (!$stmt) {
                return [];
            }
            $stmt->bind_param('s', $ym);
        }
        $stmt->execute();
        $res = $stmt->get_result();
        $rows = $res ? $res->fetch_all(MYSQLI_ASSOC) : [];
        $stmt->close();
        return $rows;
    } catch (Throwable $e) {
        return [];
    }
}

function pa_month_payments($db, $ym, $partner_id = 0)
{
    try {
        if ($partner_id > 0) {
            $stmt = $db->prepare("SELECT * FROM partner_acct_payments WHERE period_ym = ? AND partner_id = ? ORDER BY payment_date ASC, id ASC");
            if (!$stmt) {
                return [];
            }
            $stmt->bind_param('si', $ym, $partner_id);
        } else {
            $stmt = $db->prepare("SELECT * FROM partner_acct_payments WHERE period_ym = ? ORDER BY payment_date ASC, id ASC");
            if (!$stmt) {
                return [];
            }
            $stmt->bind_param('s', $ym);
        }
        $stmt->execute();
        $res = $stmt->get_result();
        $rows = $res ? $res->fetch_all(MYSQLI_ASSOC) : [];
        $stmt->close();
        $start = pa_books_start($db)['date'];
        if ($start === '') {
            return $rows;
        }
        $live = [];
        foreach ($rows as $row) {
            if (pa_date_counts((string)($row['payment_date'] ?? ''), $start)) {
                $live[] = $row;
            }
        }
        return $live;
    } catch (Throwable $e) {
        return [];
    }
}

function pa_partner_capital($db, $partner_id, $as_of = '')
{
    $partner_id = (int)$partner_id;
    $books = trim((string)(pa_books_start($db)['date'] ?? ''));
    if ($books !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $as_of)) {
        if ($as_of < $books) {
            return [
                'initial' => 0.0,
                'invested' => 0.0,
                'withdrawn' => 0.0,
                'total' => 0.0,
            ];
        }
        $cap = pa_capital_since($db, $partner_id, $books, $as_of);
        return [
            'initial' => 0.0,
            'invested' => (float)($cap['invested'] ?? 0),
            'withdrawn' => (float)($cap['withdrawn'] ?? 0),
            'total' => (float)($cap['total'] ?? 0),
        ];
    }
    $initial = 0.0;
    try {
        $stmt = $db->prepare("SELECT initial_capital FROM partners WHERE id = ? LIMIT 1");
        if ($stmt) {
            $stmt->bind_param('i', $partner_id);
            $stmt->execute();
            $row = $stmt->get_result()->fetch_assoc();
            $stmt->close();
            $initial = pa_money($row['initial_capital'] ?? 0);
        }
    } catch (Throwable $e) {
        $initial = 0.0;
    }

    $invested = 0.0;
    $withdrawn = 0.0;
    if (pa_table_exists($db, 'partner_capital_transactions')) {
        try {
            $sql = "SELECT
                        COALESCE(SUM(CASE WHEN type = 'investment' THEN amount ELSE 0 END), 0) AS invested,
                        COALESCE(SUM(CASE WHEN type = 'capital_withdrawal' THEN amount ELSE 0 END), 0) AS withdrawn
                    FROM partner_capital_transactions WHERE partner_id = ?";
            $types = 'i';
            $args = [$partner_id];
            if ($as_of !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $as_of)) {
                $sql .= " AND transaction_date <= ?";
                $types .= 's';
                $args[] = $as_of;
            }
            $stmt = $db->prepare($sql);
            if ($stmt) {
                $stmt->bind_param($types, ...$args);
                $stmt->execute();
                $row = $stmt->get_result()->fetch_assoc();
                $stmt->close();
                $invested = pa_money($row['invested'] ?? 0);
                $withdrawn = pa_money($row['withdrawn'] ?? 0);
            }
        } catch (Throwable $e) {
            $invested = 0.0;
            $withdrawn = 0.0;
        }
    }

    return [
        'initial' => $initial,
        'invested' => $invested,
        'withdrawn' => $withdrawn,
        'total' => $initial + $invested - $withdrawn,
    ];
}

function pa_month_totals($db, $ym)
{
    $bounds = pa_month($ym);
    $start = pa_intl100_start($db);
    $from = $bounds['from'];
    $to = $bounds['to'];
    if ($start !== '' && $to < $start) {
        return [
            'bounds' => $bounds,
            'invoices' => [],
            'expenses' => [],
            'sales' => 0.0,
            'cost' => 0.0,
            'invoice_profit' => 0.0,
            'expense_total' => 0.0,
            'net_profit' => 0.0,
        ];
    }
    if ($start !== '' && $from < $start) {
        $from = $start;
    }
    $invoices = pa_month_invoices($db, $from, $to);
    $sales = 0.0;
    $cost = 0.0;
    $profit = 0.0;
    foreach ($invoices as $inv) {
        $sales += pa_money($inv['sales_amount']);
        $cost += pa_money($inv['cost_amount']);
        $profit += pa_money($inv['profit_amount']);
    }
    $expenses = pa_month_expenses($db, $bounds['ym']);
    if ($start !== '') {
        $expenses = array_values(array_filter($expenses, static function ($ex) use ($start) {
            return pa_date_counts((string)($ex['expense_date'] ?? ''), $start);
        }));
    }
    $expense_total = 0.0;
    foreach ($expenses as $ex) {
        $expense_total += pa_money($ex['amount']);
    }
    $net = $profit - $expense_total;
    return [
        'bounds' => $bounds,
        'invoices' => $invoices,
        'expenses' => $expenses,
        'sales' => $sales,
        'cost' => $cost,
        'invoice_profit' => $profit,
        'expense_total' => $expense_total,
        'net_profit' => $net,
    ];
}

/**
 * Partnership expense is cut from each partner's own profit share.
 * When the active shares add up to 100%, the last partner keeps the rounding remainder
 * so the cuts still add up to the expense.
 *
 * @param array<int,float> $pcts partner id => share percent, in display order
 * @return array<int,array{gross:float,expense:float,net:float}>
 */
function pa_share_cuts(float $profit, float $expense, array $pcts): array
{
    $profit = pa_money($profit);
    $expense = pa_money($expense);
    $shareSum = 0.0;
    foreach ($pcts as $pct) {
        $shareSum += (float)$pct;
    }
    $absorb = abs($shareSum - 100.0) <= 0.05 && $pcts !== [];
    $ids = array_keys($pcts);
    $last = $ids === [] ? null : $ids[count($ids) - 1];
    $grossUsed = 0.0;
    $expenseUsed = 0.0;
    $out = [];
    foreach ($pcts as $id => $pct) {
        if ($absorb && $id === $last) {
            $gross = pa_money($profit - $grossUsed);
            $cut = pa_money($expense - $expenseUsed);
        } else {
            $gross = pa_money($profit * ((float)$pct / 100));
            $cut = pa_money($expense * ((float)$pct / 100));
            $grossUsed = pa_money($grossUsed + $gross);
            $expenseUsed = pa_money($expenseUsed + $cut);
        }
        $out[(int)$id] = [
            'gross' => $gross,
            'expense' => $cut,
            'net' => pa_money($gross - $cut),
        ];
    }
    return $out;
}

function pa_active_share_pcts($db): array
{
    $pcts = [];
    foreach (pa_partners($db, true) as $p) {
        $pcts[(int)$p['id']] = pa_money($p['share_percentage'] ?? 0);
    }
    return $pcts;
}

function pa_partner_month_cut($db, array $month, array $partner): array
{
    $pcts = pa_active_share_pcts($db);
    $id = (int)($partner['id'] ?? 0);
    if (!isset($pcts[$id])) {
        $pcts[$id] = pa_money($partner['share_percentage'] ?? 0);
    }
    $cuts = pa_share_cuts(
        (float)($month['invoice_profit'] ?? 0),
        (float)($month['expense_total'] ?? 0),
        $pcts
    );
    return $cuts[$id] ?? ['gross' => 0.0, 'expense' => 0.0, 'net' => 0.0];
}

function pa_pay_status($share, $paid)
{
    $due = $share - $paid;
    if ($share <= 0.009 && $paid <= 0.009) {
        return ['key' => 'pending', 'label' => 'বকেয়া নেই', 'due' => 0.0];
    }
    if ($due <= 0.009) {
        return ['key' => 'paid', 'label' => 'পরিশোধ', 'due' => 0.0];
    }
    if ($paid > 0.009) {
        return ['key' => 'partial', 'label' => 'আংশিক', 'due' => $due];
    }
    return ['key' => 'pending', 'label' => 'বাকি', 'due' => $due];
}

function pa_dashboard($db, $ym)
{
    $month = pa_month_totals($db, $ym);
    $partners = pa_partners($db, false);
    $active = [];
    foreach ($partners as $p) {
        $st = strtolower((string)($p['status'] ?? 'active'));
        if ($st === '' || $st === 'active') {
            $active[] = $p;
        }
    }
    $payments = pa_month_payments($db, $month['bounds']['ym']);
    $paid_map = [];
    foreach ($payments as $pay) {
        $pid = (int)$pay['partner_id'];
        $paid_map[$pid] = ($paid_map[$pid] ?? 0) + pa_money($pay['amount']);
    }

    $rows = [];
    $cap_total = 0.0;
    $opening_total = 0.0;
    $seed_total = 0.0;
    $capital_core_total = 0.0;
    $share_total = 0.0;
    $profit_total = 0.0;
    $paid_total = 0.0;
    $due_total = 0.0;
    $cut_pcts = [];
    foreach ($active as $p) {
        $cut_pcts[(int)$p['id']] = pa_money($p['share_percentage'] ?? 0);
    }
    $cuts = pa_share_cuts((float)$month['invoice_profit'], (float)$month['expense_total'], $cut_pcts);
    $cap_from = $month['bounds']['from'];
    $cap_to = $month['bounds']['to'];
    $books = pa_intl100_start($db);
    if ($books !== '' && $cap_from < $books) {
        $cap_from = $books;
    }
    foreach ($active as $p) {
        $pid = (int)$p['id'];
        $pct = pa_money($p['share_percentage'] ?? 0);
        $cut = $cuts[$pid] ?? ['gross' => 0.0, 'expense' => 0.0, 'net' => 0.0];
        $share = (float)$cut['net'];
        $paid = $paid_map[$pid] ?? 0.0;
        $status = pa_pay_status($share, $paid);
        $open_pack = pa_opening($db, $p, $month['bounds']['ym']);
        $cap = $open_pack['capital'];
        $opening_start = (float)($open_pack['opening'] ?? 0);
        $seed_start = (float)($open_pack['seed'] ?? pa_partner_seed_baseline($db, $p));
        $cap_month = pa_capital_since($db, $pid, $cap_from, $cap_to);
        $cap_total += $opening_start;
        $opening_total += $opening_start;
        $seed_total += $seed_start;
        $capital_core_total += (float)($cap['total'] ?? 0);
        $share_total += $pct;
        $profit_total += $share;
        $paid_total += $paid;
        $due_total += $status['due'];
        $rows[] = [
            'partner' => $p,
            'capital' => $cap,
            'opening_start' => $opening_start,
            'capital_month' => $cap_month,
            'share_pct' => $pct,
            'gross_share' => (float)$cut['gross'],
            'expense_share' => (float)$cut['expense'],
            'profit_share' => $share,
            'paid' => $paid,
            'due' => $status['due'],
            'status' => $status,
            'balance' => $opening_start + $share - $paid,
        ];
    }

    return [
        'month' => $month,
        'partners' => $partners,
        'active' => $rows,
        'payments' => $payments,
        'capital_total' => round($cap_total, 2),
        'opening_total' => round($opening_total, 2),
        'seed_total' => round($seed_total, 2),
        'capital_core_total' => round($capital_core_total, 2),
        'share_total' => $share_total,
        'profit_total' => $profit_total,
        'paid_total' => $paid_total,
        'due_total' => $due_total,
        'shares_ok' => abs($share_total - 100.0) <= 0.05,
        'closed' => pa_month_status($db, $month['bounds']['ym']) === 'closed',
        'locked' => pa_month_locked($db, $month['bounds']['ym']),
    ];
}

function pa_invoice_shares($invoice, $active_rows)
{
    $profit = pa_money($invoice['profit_amount'] ?? 0);
    $out = [];
    foreach ($active_rows as $row) {
        $out[] = [
            'name' => (string)($row['partner']['name'] ?? ''),
            'pct' => (float)$row['share_pct'],
            'amount' => $profit * ((float)$row['share_pct'] / 100),
        ];
    }
    return $out;
}

function pa_capital_since($db, $partner_id, $from, $to): array
{
    $partner_id = (int)$partner_id;
    $invested = 0.0;
    $withdrawn = 0.0;
    if (!pa_table_exists($db, 'partner_capital_transactions') || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $from) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $to)) {
        return ['initial' => 0.0, 'invested' => 0.0, 'withdrawn' => 0.0, 'total' => 0.0];
    }
    try {
        $stmt = $db->prepare("SELECT
                COALESCE(SUM(CASE WHEN type = 'investment' THEN amount ELSE 0 END), 0) AS invested,
                COALESCE(SUM(CASE WHEN type = 'capital_withdrawal' THEN amount ELSE 0 END), 0) AS withdrawn
            FROM partner_capital_transactions
            WHERE partner_id = ? AND transaction_date >= ? AND transaction_date <= ?");
        if ($stmt) {
            $stmt->bind_param('iss', $partner_id, $from, $to);
            $stmt->execute();
            $row = $stmt->get_result()->fetch_assoc();
            $stmt->close();
            $invested = pa_money($row['invested'] ?? 0);
            $withdrawn = pa_money($row['withdrawn'] ?? 0);
        }
    } catch (Throwable $e) {
        $invested = 0.0;
        $withdrawn = 0.0;
    }
    return [
        'initial' => 0.0,
        'invested' => $invested,
        'withdrawn' => $withdrawn,
        'total' => pa_money($invested - $withdrawn),
    ];
}

function pa_payments_between($db, $partner_id, $from, $to): float
{
    $partner_id = (int)$partner_id;
    if ($partner_id < 1 || !pa_table_exists($db, 'partner_acct_payments')) {
        return 0.0;
    }
    try {
        $stmt = $db->prepare("SELECT COALESCE(SUM(amount),0) t FROM partner_acct_payments WHERE partner_id = ? AND payment_date >= ? AND payment_date <= ?");
        if (!$stmt) {
            return 0.0;
        }
        $stmt->bind_param('iss', $partner_id, $from, $to);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        return pa_money($row['t'] ?? 0);
    } catch (Throwable $e) {
        return 0.0;
    }
}

function pa_payments_until($db, $partner_id, $as_of)
{
    try {
        $stmt = $db->prepare("SELECT COALESCE(SUM(amount),0) t FROM partner_acct_payments WHERE partner_id = ? AND payment_date <= ?");
        if (!$stmt) {
            return 0.0;
        }
        $stmt->bind_param('is', $partner_id, $as_of);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        return pa_money($row['t'] ?? 0);
    } catch (Throwable $e) {
        return 0.0;
    }
}

function pa_payments_in_month($db, $partner_id, $ym)
{
    $sum = 0.0;
    foreach (pa_month_payments($db, $ym, (int)$partner_id) as $p) {
        $sum += pa_money($p['amount']);
    }
    return $sum;
}

/** প্রারম্ভিক সাবেক — সংরক্ষিত ব্যবসা মোট বা initial_capital (৫০-৫০ হলে ২৭,৯৮,২১৭) */
function pa_partner_seed_baseline($db, array $partner): float
{
    $pid = (int)($partner['id'] ?? 0);
    $saved_total = pa_business_opening_total_saved($db);
    $total_for_split = $saved_total > 0.009 ? $saved_total : pa_business_opening_total_effective($db);
    if ($total_for_split > 0.009 && $pid > 0) {
        $pcts = pa_active_share_pcts($db);
        $cuts = pa_share_cuts($total_for_split, 0, $pcts);
        if (isset($cuts[$pid])) {
            return pa_money($cuts[$pid]['gross'] ?? 0);
        }
    }
    $raw = pa_money($partner['initial_capital'] ?? 0);
    $pcts = pa_active_share_pcts($db);
    $sum = 0.0;
    foreach ($pcts as $v) {
        $sum += (float)$v;
    }
    if ($pid > 0 && abs($sum - 100.0) <= 0.05 && isset($pcts[$pid])) {
        $cuts = pa_share_cuts(PA_DEFAULT_OPENING_TOTAL, 0, $pcts);
        $expect = pa_money($cuts[$pid]['gross'] ?? 0);
        if ($expect > 0.009 && ($raw > $expect * 2.5 || $raw < 0.009)) {
            return $expect;
        }
    }
    return $raw;
}

function pa_profit_until($db, $partner, $through_ym)
{
    $end = pa_month($through_ym);
    $cursor = date('Y-m', strtotime('-48 months'));
    $start = pa_intl100_start($db);
    if ($start !== '') {
        $start_ym = substr($start, 0, 7);
        if (preg_match('/^\d{4}-\d{2}$/', $start_ym) && $start_ym > $cursor) {
            $cursor = $start_ym;
        }
    }
    $join = trim((string)($partner['join_date'] ?? ''));
    if (preg_match('/^\d{4}-\d{2}/', $join) && substr($join, 0, 7) > $cursor) {
        $cursor = substr($join, 0, 7);
    }
    $total = 0.0;
    $guard = 0;
    while ($cursor <= $end['ym'] && $guard < 240) {
        $m = pa_month_totals($db, $cursor);
        $total += (float)pa_partner_month_cut($db, $m, $partner)['net'];
        $cursor = date('Y-m', strtotime($cursor . '-01 +1 month'));
        $guard++;
    }
    return $total;
}

function pa_opening($db, $partner, $ym)
{
    $bounds = pa_month($ym);
    $prev = date('Y-m', strtotime($bounds['from'] . ' -1 day'));
    $prev_end = date('Y-m-t', strtotime($prev . '-01'));
    $start = pa_intl100_start($db);
    if ($start !== '' && $bounds['to'] < $start) {
        return [
            'capital' => ['initial' => 0.0, 'invested' => 0.0, 'withdrawn' => 0.0, 'total' => 0.0],
            'earned' => 0.0,
            'paid' => 0.0,
            'seed' => 0.0,
            'carried' => 0.0,
            'edits' => 0.0,
            'opening' => 0.0,
            'as_of' => $prev_end,
        ];
    }
    if ($start !== '' && $start > $prev_end) {
        $start_ym = substr($start, 0, 7);
        if ($bounds['ym'] < $start_ym) {
            return [
                'capital' => ['initial' => 0.0, 'invested' => 0.0, 'withdrawn' => 0.0, 'total' => 0.0],
                'earned' => 0.0,
                'paid' => 0.0,
                'seed' => 0.0,
                'carried' => 0.0,
                'edits' => 0.0,
                'opening' => 0.0,
                'as_of' => $prev_end,
            ];
        }
        if ($bounds['ym'] === $start_ym) {
            $seed = pa_partner_seed_baseline($db, $partner);
            $cap_since = pa_capital_since($db, (int)$partner['id'], $start, $prev_end);
            $cap_total = pa_money($seed + (float)($cap_since['total'] ?? 0));
            $edits = pa_balance_edits_until($db, (int)$partner['id'], $prev);
            $opening = pa_money($cap_total + $edits);
            $carried = pa_money(max(0.0, $opening - $seed));
            return [
                'capital' => [
                    'initial' => $seed,
                    'invested' => (float)($cap_since['invested'] ?? 0),
                    'withdrawn' => (float)($cap_since['withdrawn'] ?? 0),
                    'total' => $cap_total,
                ],
                'seed' => $seed,
                'carried' => $carried,
                'earned' => 0.0,
                'paid' => 0.0,
                'edits' => $edits,
                'opening' => $opening,
                'as_of' => $prev_end,
            ];
        }
    }
    $cap = $start === ''
        ? pa_partner_capital($db, (int)$partner['id'], $prev_end)
        : pa_capital_since($db, (int)$partner['id'], $start, $prev_end);
    $seed = pa_partner_seed_baseline($db, $partner);
    if ($start !== '') {
        $cap['initial'] = $seed;
        $cap['total'] = pa_money((float)($cap['total'] ?? 0) + $seed);
    }
    $earned = 0.0;
    $paid = 0.0;
    if ($prev >= '2000-01') {
        $first = date('Y-m', strtotime('-48 months'));
        if ($start !== '') {
            $start_ym = substr($start, 0, 7);
            if (preg_match('/^\d{4}-\d{2}$/', $start_ym) && $start_ym > $first) {
                $first = $start_ym;
            }
        }
        $join = substr((string)($partner['join_date'] ?? ''), 0, 7);
        if (preg_match('/^\d{4}-\d{2}$/', $join) && $join > $first) {
            $first = $join;
        }
        $cursor = $first;
        $guard = 0;
        while ($cursor <= $prev && $guard < 240) {
            $m = pa_month_totals($db, $cursor);
            $earned += (float)pa_partner_month_cut($db, $m, $partner)['net'];
            $cursor = date('Y-m', strtotime($cursor . '-01 +1 month'));
            $guard++;
        }
        $paid = $start === ''
            ? pa_payments_until($db, (int)$partner['id'], $prev_end)
            : pa_payments_between($db, (int)$partner['id'], $start, $prev_end);
    }
    $edits = pa_balance_edits_until($db, (int)$partner['id'], $prev);
    $opening = pa_money($cap['total'] + $earned - $paid + $edits);
    $carried = pa_money($opening - $seed);
    if ($carried < 0) {
        $carried = 0.0;
    }
    return [
        'capital' => $cap,
        'seed' => $seed,
        'carried' => $carried,
        'earned' => $earned,
        'paid' => $paid,
        'edits' => $edits,
        'opening' => $opening,
        'as_of' => $prev_end,
    ];
}

function pa_ledger_rows($db, $partner, $ym)
{
    $open = pa_opening($db, $partner, $ym);
    $month = pa_month_totals($db, $ym);
    $cut = pa_partner_month_cut($db, $month, $partner);
    $gross = (float)$cut['gross'];
    $expense = (float)$cut['expense'];
    $share = (float)$cut['net'];
    $pays = pa_month_payments($db, $ym, (int)$partner['id']);
    $rows = [];
    $bal = $open['opening'];
    $rows[] = [
        'date' => $month['bounds']['from'],
        'description' => 'মাসের শুরুর জের',
        'type' => 'opening',
        'debit' => 0.0,
        'credit' => $open['opening'],
        'balance' => $bal,
    ];
    $cap = pa_partner_capital($db, (int)$partner['id'], $month['bounds']['to']);
    if ($open['capital']['initial'] > 0 && $open['as_of'] < $month['bounds']['from']) {
        // already in opening
    }
    $rows[] = [
        'date' => $month['bounds']['to'],
        'description' => $month['bounds']['label'] . ' লাভের অংশ',
        'type' => 'profit',
        'debit' => 0.0,
        'credit' => $gross,
        'balance' => ($bal += $gross),
    ];
    if ($expense > 0.009) {
        $bal = pa_money($bal - $expense);
        $rows[] = [
            'date' => $month['bounds']['to'],
            'description' => 'পার্টনারশিপ খরচ · লাভের অংশ থেকে কাটা',
            'type' => 'expense',
            'debit' => $expense,
            'credit' => 0.0,
            'balance' => $bal,
        ];
    }
    foreach ($pays as $p) {
        $amt = pa_money($p['amount']);
        $bal -= $amt;
        $rows[] = [
            'date' => $p['payment_date'],
            'description' => 'লাভ পরিশোধ' . (($p['note'] ?? '') !== '' ? ' — ' . $p['note'] : ''),
            'type' => 'payment',
            'debit' => $amt,
            'credit' => 0.0,
            'balance' => $bal,
        ];
    }
    $adj = pa_balance_edit_amount($db, (int)$partner['id'], $ym);
    if (abs($adj) > 0.009) {
        if ($adj > 0) {
            $bal = pa_money($bal + $adj);
            $rows[] = [
                'date' => $month['bounds']['to'],
                'description' => 'ব্যালেন্স সমন্বয়',
                'type' => 'adjust',
                'debit' => 0.0,
                'credit' => $adj,
                'balance' => $bal,
            ];
        } else {
            $cut = pa_money(abs($adj));
            $bal = pa_money($bal - $cut);
            $rows[] = [
                'date' => $month['bounds']['to'],
                'description' => 'ব্যালেন্স সমন্বয়',
                'type' => 'adjust',
                'debit' => $cut,
                'credit' => 0.0,
                'balance' => $bal,
            ];
        }
    }
    return [
        'opening' => $open,
        'gross' => $gross,
        'expense' => $expense,
        'share' => $share,
        'paid' => pa_payments_in_month($db, (int)$partner['id'], $ym),
        'rows' => $rows,
        'closing' => $bal,
        'capital' => $cap,
        'month' => $month,
    ];
}

/**
 * Oldest-first plus/minus lines. Total = opening + plus − minus.
 *
 * @param list<array{date?:string,description?:string,plus?:float,minus?:float}> $events
 * @return array{opening:float,lines:list<array{date:string,description:string,plus:float,minus:float,previous:float,running:float}>,plus:float,minus:float,total:float}
 */
/** মাইনাস লাইনের স্টেটমেন্টে দেখানোর কারণ (ক্যাটাগরি + বিবরণ/নোট) */
function pa_stmt_minus_reason(string $kind, string $categoryLabel, string $desc, string $note, string $typeLabel = ''): string
{
    $detail = trim($desc) !== '' ? trim($desc) : trim($note);
    if ($kind === 'expense') {
        if ($categoryLabel !== '' && $detail !== '') {
            return $categoryLabel . ' · ' . $detail;
        }
        if ($detail !== '') {
            return $detail;
        }

        return $categoryLabel !== '' ? $categoryLabel : 'পার্টনারশিপ খরচ';
    }
    if ($kind === 'payment') {
        return $detail !== '' ? ('পরিশোধ · ' . $detail) : 'পার্টনার পরিশোধ / উত্তোলন';
    }
    if ($kind === 'capital') {
        $base = $typeLabel !== '' ? $typeLabel : 'মূলধন লেনদেন';
        return $detail !== '' ? ($base . ' · ' . $detail) : $base;
    }
    if ($kind === 'adjust') {
        return 'ব্যালেন্স সমন্বয় (মাইনাস)';
    }

    return $detail !== '' ? $detail : ($categoryLabel !== '' ? $categoryLabel : 'মাইনাস');
}

function pa_book_apply(float $opening, array $events): array
{
    $opening = pa_money($opening);
    $running = $opening;
    $plus = 0.0;
    $minus = 0.0;
    $lines = [];
    foreach ($events as $event) {
        $p = pa_money($event['plus'] ?? 0);
        $m = pa_money($event['minus'] ?? 0);
        $previous = $running;
        $running = pa_money($running + $p - $m);
        $plus = pa_money($plus + $p);
        $minus = pa_money($minus + $m);
        $lines[] = [
            'date' => (string)($event['date'] ?? ''),
            'description' => (string)($event['description'] ?? ''),
            'minus_reason' => $m > 0.009 ? (string)($event['minus_reason'] ?? '') : '',
            'plus' => $p,
            'minus' => $m,
            'previous' => $previous,
            'running' => $running,
            'kind' => (string)($event['kind'] ?? ''),
            'sub' => (string)($event['sub'] ?? ''),
        ];
    }
    return [
        'opening' => $opening,
        'lines' => $lines,
        'plus' => $plus,
        'minus' => $minus,
        'total' => pa_money($opening + $plus - $minus),
    ];
}

/**
 * শুধু পড়ার জন্য: স্টেটমেন্টে দেখানোর জন্য মাসের লাইনগুলো থেকে উত্তোলন/পরিশোধ আলাদা করে।
 * কোনো ব্যালেন্স বদলায় না; withdrawn = payment + capital_withdrawal লাইনের minus, rest = বাকি অন্যান্য (মূলধন জমা/সমন্বয়) নেট।
 *
 * @param list<array<string,mixed>> $lines pa_partner_book()['lines']
 * @return array{withdrawn:float,items:list<array{date:string,description:string,amount:float}>}
 */
function pa_book_withdrawals(array $lines): array
{
    $sum = 0.0;
    $items = [];
    foreach ($lines as $line) {
        if (($line['sub'] ?? '') !== 'withdrawal') {
            continue;
        }
        $amt = pa_money($line['minus'] ?? 0);
        if ($amt < 0.009) {
            continue;
        }
        $sum = pa_money($sum + $amt);
        $items[] = [
            'date' => (string)($line['date'] ?? ''),
            'description' => (string)($line['description'] ?? ''),
            'amount' => $amt,
        ];
    }
    return ['withdrawn' => $sum, 'items' => $items];
}

function pa_book_fit(array $events, string $kind, string $field, float $target): array
{
    $target = pa_money($target);
    $indexes = [];
    $sum = 0.0;
    foreach ($events as $i => $event) {
        if (($event['kind'] ?? '') !== $kind) {
            continue;
        }
        $indexes[] = $i;
        $sum = pa_money($sum + (float)($event[$field] ?? 0));
    }
    if ($indexes === []) {
        if (abs($target) < 0.009) {
            return $events;
        }
        $events[] = [
            'date' => '',
            'kind' => $kind,
            'sort' => $kind === 'profit' ? 1 : 2,
            'description' => $kind === 'profit' ? 'লাভের অংশ' : 'খরচ কাটা',
            'plus' => $field === 'plus' ? $target : 0.0,
            'minus' => $field === 'minus' ? $target : 0.0,
        ];
        return $events;
    }
    $gap = pa_money($target - $sum);
    if (abs($gap) > 0.009) {
        $i = $indexes[count($indexes) - 1];
        $events[$i][$field] = pa_money((float)$events[$i][$field] + $gap);
    }
    return $events;
}

function pa_partner_book($db, array $partner, string $ym): array
{
    $month = pa_month_totals($db, $ym);
    $open = pa_opening($db, $partner, $ym);
    $cut = pa_partner_month_cut($db, $month, $partner);
    $pcts = pa_active_share_pcts($db);
    $id = (int)($partner['id'] ?? 0);
    if (!isset($pcts[$id])) {
        $pcts[$id] = pa_money($partner['share_percentage'] ?? 0);
    }
    $events = [];
    foreach ($month['invoices'] as $inv) {
        $share = pa_share_cuts((float)($inv['profit_amount'] ?? 0), 0, $pcts);
        $plus = (float)($share[$id]['gross'] ?? 0);
        if (abs($plus) < 0.009) {
            continue;
        }
        $who = trim((string)($inv['customer_name'] ?? ''));
        $no = trim((string)($inv['invoice_no'] ?? ''));
        $events[] = [
            'date' => (string)($inv['invoice_date'] ?? ''),
            'kind' => 'profit',
            'sort' => 1,
            'description' => 'লাভ' . ($no !== '' ? ' · ' . $no : '') . ($who !== '' ? ' · ' . $who : ''),
            'plus' => $plus,
            'minus' => 0.0,
        ];
    }
    $cats = pa_expense_category_labels($db);
    foreach ($month['expenses'] as $ex) {
        $share = pa_share_cuts(0, (float)($ex['amount'] ?? 0), $pcts);
        $minus = (float)($share[$id]['expense'] ?? 0);
        if (abs($minus) < 0.009) {
            continue;
        }
        $label = (string)($cats[$ex['category']] ?? ($ex['category'] ?? 'খরচ'));
        $desc = trim((string)($ex['description'] ?? ''));
        $note = trim((string)($ex['note'] ?? ''));
        $userText = $desc !== '' ? $desc : $note;
        if ($userText === '') {
            $userText = $label;
        }
        $events[] = [
            'date' => (string)($ex['expense_date'] ?? ''),
            'kind' => 'expense',
            'sort' => 2,
            'description' => $userText,
            'minus_reason' => pa_stmt_minus_reason('expense', $label, $desc, $note),
            'plus' => 0.0,
            'minus' => $minus,
        ];
    }
    $events = pa_book_fit($events, 'profit', 'plus', (float)$cut['gross']);
    $events = pa_book_fit($events, 'expense', 'minus', (float)$cut['expense']);
    $startDate = pa_intl100_start($db);
    foreach (pa_month_payments($db, $ym, $id) as $pay) {
        if (!pa_date_counts((string)($pay['payment_date'] ?? ''), $startDate)) {
            continue;
        }
        $amt = pa_money($pay['amount'] ?? 0);
        if ($amt < 0.009) {
            continue;
        }
        $note = trim((string)($pay['note'] ?? ''));
        $events[] = [
            'date' => (string)($pay['payment_date'] ?? ''),
            'kind' => 'payment',
            'sub' => 'withdrawal',
            'sort' => 3,
            'description' => $note !== '' ? $note : 'পরিশোধ',
            'minus_reason' => pa_stmt_minus_reason('payment', '', '', $note),
            'plus' => 0.0,
            'minus' => $amt,
        ];
    }
    $bounds = $month['bounds'];
    foreach (pa_capital_history($db, $bounds['from'], $bounds['to']) as $row) {
        if ((int)($row['partner_id'] ?? 0) !== $id) {
            continue;
        }
        if (!pa_date_counts((string)($row['transaction_date'] ?? ''), $startDate)) {
            continue;
        }
        $amt = pa_money($row['amount'] ?? 0);
        if ($amt < 0.009) {
            continue;
        }
        $type = (string)($row['type'] ?? '');
        $plus = 0.0;
        $minus = 0.0;
        $label = 'মূলধন জমা';
        if ($type === 'capital_withdrawal') {
            $minus = $amt;
            $label = 'মূলধন উত্তোলন';
        } elseif ($type === 'loan_to_business') {
            $plus = $amt;
            $label = 'ব্যবসাকে জমা';
        } else {
            $plus = $amt;
        }
        $note = trim((string)($row['note'] ?? ''));
        $events[] = [
            'date' => (string)($row['transaction_date'] ?? ''),
            'kind' => 'capital',
            'sub' => $type === 'capital_withdrawal' ? 'withdrawal' : '',
            'sort' => $minus > 0 ? 4 : 0,
            'description' => $note !== '' ? $note : $label,
            'minus_reason' => $minus > 0.009 ? pa_stmt_minus_reason('capital', '', $note, '', $label) : '',
            'plus' => $plus,
            'minus' => $minus,
        ];
    }
    $adj = pa_balance_edit_amount($db, $id, $ym);
    if (abs($adj) > 0.009 && pa_date_counts((string)$bounds['to'], $startDate)) {
        $adjMinus = $adj < 0 ? pa_money(abs($adj)) : 0.0;
        $events[] = [
            'date' => (string)$bounds['to'],
            'kind' => 'adjust',
            'sort' => 5,
            'description' => 'ব্যালেন্স সমন্বয়',
            'minus_reason' => $adjMinus > 0.009 ? pa_stmt_minus_reason('adjust', '', '', '') : '',
            'plus' => $adj > 0 ? $adj : 0.0,
            'minus' => $adjMinus,
        ];
    }
    usort($events, static function ($a, $b) {
        $date = strcmp((string)($a['date'] ?? ''), (string)($b['date'] ?? ''));
        if ($date !== 0) {
            return $date;
        }
        return ((int)($a['sort'] ?? 0)) <=> ((int)($b['sort'] ?? 0));
    });
    $book = pa_book_apply((float)$open['opening'], $events);
    $book['name'] = (string)($partner['name'] ?? '');
    $book['share_pct'] = pa_money($partner['share_percentage'] ?? 0);
    $book['partner_id'] = $id;
    return $book;
}

function pa_book_signed(float $amount, string $sign): string
{
    if (function_exists('ame_statement_signed_amount')) {
        return ame_statement_signed_amount($amount, $sign);
    }
    if (abs($amount) < 0.009) {
        return '—';
    }
    $body = number_format(abs($amount), 2);
    return $sign === '-' ? '−' . $body : '+' . $body;
}

function pa_partner_edit_href(string $ym, int $id): string
{
    $ym = pa_month($ym)['ym'];
    return '?month=' . rawurlencode($ym) . '&tab=capital&edit=' . $id . '#paPartnerEdit';
}

function pa_find_partner($db, $id)
{
    $id = (int)$id;
    foreach (pa_partners($db, false) as $p) {
        if ((int)$p['id'] === $id) {
            return $p;
        }
    }
    return null;
}

function pa_find_invoice($db, $id, $ym)
{
    $id = (int)$id;
    $bounds = pa_month($ym);
    foreach (pa_month_invoices($db, $bounds['from'], $bounds['to']) as $inv) {
        if ((int)$inv['id'] === $id) {
            return $inv;
        }
    }
    return null;
}

/**
 * Report date range inside one accounting month (read-only filter; amounts never from POST).
 *
 * @return array{ym:string,from:string,to:string,month_from:string,month_to:string,full_month:bool,clamped:bool,invalid:bool}
 */
function pa_resolve_report_range($db, string $ym, string $rf, string $rt): array
{
    $bounds = pa_month($ym);
    $month_from = $bounds['from'];
    $month_to = $bounds['to'];
    $books = trim((string)(pa_books_start($db)['date'] ?? ''));
    if ($books !== '' && $month_to < $books) {
        return [
            'ym' => $ym,
            'from' => $month_from,
            'to' => $month_to,
            'month_from' => $month_from,
            'month_to' => $month_to,
            'full_month' => true,
            'clamped' => false,
            'invalid' => true,
        ];
    }
    if ($books !== '' && $month_from < $books) {
        $month_from = $books;
    }
    $from = $month_from;
    $to = $month_to;
    $clamped = false;
    $rf_ok = preg_match('/^\d{4}-\d{2}-\d{2}$/', $rf) === 1 && strtotime($rf) !== false;
    $rt_ok = preg_match('/^\d{4}-\d{2}-\d{2}$/', $rt) === 1 && strtotime($rt) !== false;
    if ($rf_ok || $rt_ok) {
        $from = $rf_ok ? $rf : ($rt_ok ? $rt : $month_from);
        $to = $rt_ok ? $rt : $from;
        if ($to < $from) {
            [$from, $to] = [$to, $from];
        }
        if (substr($from, 0, 7) !== $ym || substr($to, 0, 7) !== $ym) {
            $from = $month_from;
            $to = $month_to;
            $clamped = true;
        } else {
            if ($from < $month_from) {
                $from = $month_from;
                $clamped = true;
            }
            if ($to > $month_to) {
                $to = $month_to;
                $clamped = true;
            }
            if ($books !== '' && $from < $books) {
                $from = $books;
                $clamped = true;
            }
        }
    }
    $full = ($from === $month_from && $to === $month_to);
    return [
        'ym' => $ym,
        'from' => $from,
        'to' => $to,
        'month_from' => $bounds['from'],
        'month_to' => $bounds['to'],
        'full_month' => $full,
        'clamped' => $clamped,
        'invalid' => false,
    ];
}

/** @return array<string,mixed> Server-side period totals — client cannot override amounts. */
function pa_period_totals($db, string $from, string $to, string $only_category = ''): array
{
    $clamp = pa_intl100_clamp_range($db, $from, $to);
    if ($clamp['dead']) {
        return [
            'from' => $from,
            'to' => $to,
            'invoice_count' => 0,
            'sales' => 0.0,
            'cost' => 0.0,
            'invoice_profit' => 0.0,
            'expense_total' => 0.0,
            'purchase_total' => 0.0,
            'purchase_count' => 0,
            'net_profit' => 0.0,
        ];
    }
    $from = $clamp['from'];
    $to = $clamp['to'];
    $invoices = pa_month_invoices($db, $from, $to, $only_category);
    $sales = 0.0;
    $cost = 0.0;
    $profit = 0.0;
    foreach ($invoices as $inv) {
        $sales += pa_money($inv['sales_amount'] ?? 0);
        $cost += pa_money($inv['cost_amount'] ?? 0);
        $profit += pa_money($inv['profit_amount'] ?? 0);
    }
    $exp_pack = pa_expense_lines($db, $from, $to, 5000);
    $expense_total = pa_money($exp_pack['total'] ?? 0);
    $pur_pack = pa_ledger_purchase_lines($db, $from, $to, 5000);
    $purchase_total = 0.0;
    foreach ($pur_pack['lines'] ?? [] as $pl) {
        $purchase_total += pa_money($pl['total_cost'] ?? 0);
    }
    $net = pa_money($profit - $expense_total);
    return [
        'from' => $from,
        'to' => $to,
        'invoice_count' => count($invoices),
        'sales' => pa_money($sales),
        'cost' => pa_money($cost),
        'invoice_profit' => pa_money($profit),
        'expense_total' => $expense_total,
        'purchase_total' => pa_money($purchase_total),
        'purchase_count' => count($pur_pack['lines'] ?? []),
        'net_profit' => $net,
    ];
}

/**
 * Build shareable query string for partner accounting report range.
 */
function pa_report_qs(string $ym, string $from, string $to, array $extra = []): string
{
    $q = ['month' => $ym, 'rf' => $from, 'rt' => $to];
    foreach ($extra as $k => $v) {
        if ($v === '' || $v === null) {
            continue;
        }
        $q[$k] = $v;
    }
    $parts = [];
    foreach ($q as $k => $v) {
        $parts[] = rawurlencode((string)$k) . '=' . rawurlencode((string)$v);
    }
    return '?' . implode('&', $parts);
}

/**
 * Canonical expense total for statement UI (voucher sum vs partner ledger vs period).
 * Prefers period total when sources agree within one paisa tolerance.
 */
function pa_statement_expense_grand(float $line_total, float $partner_split_sum, ?float $period_total = null): float
{
    $line = pa_money($line_total);
    $split = pa_money($partner_split_sum);
    $period = $period_total !== null ? pa_money($period_total) : null;
    if ($period !== null && abs($line - $period) <= 0.02 && abs($split - $period) <= 0.02) {
        return $period;
    }
    if (abs($line - $split) <= 0.02) {
        return $line;
    }
    if ($period !== null) {
        error_log(sprintf(
            'pa_statement_expense_grand: drift line=%.2f split=%.2f period=%.2f — using period',
            $line,
            $split,
            $period
        ));
        return $period;
    }
    error_log(sprintf('pa_statement_expense_grand: drift line=%.2f split=%.2f — using split', $line, $split));
    return $split;
}

/**
 * Summary arithmetic derived from server totals (single source for carry / net display).
 *
 * @param array{open:float,profit:float,exp:float,draw?:float,other?:float,total:float} $sums
 * @return array{carry:float,expense_grand:float,carry_net:float,fund_net:float,period_net:float,grand:float,ledger_balance:float,grand_path:float,draw:float,other:float}
 */
function pa_statement_derived_totals(array $sums, float $expense_grand): array
{
    $carry = pa_money((float)$sums['open'] + (float)$sums['profit']);
    $exp = pa_money($expense_grand);
    $draw = pa_money((float)($sums['draw'] ?? 0));
    $other = pa_money((float)($sums['other'] ?? 0));
    $carry_net = pa_money($carry - $exp);
    $ledger = pa_money((float)$sums['total']);
    return [
        'carry' => $carry,
        'expense_grand' => $exp,
        'carry_net' => $carry_net,
        'fund_net' => $carry_net,
        'period_net' => pa_money((float)$sums['profit'] - (float)$sums['exp']),
        'grand' => $ledger,
        'ledger_balance' => $ledger,
        'grand_path' => pa_money($carry_net - $draw + $other),
        'draw' => $draw,
        'other' => $other,
    ];
}

/**
 * Partner fund share after opening + profit − expense (statement month; read-only).
 *
 * @param array<int,array<string,mixed>> $book_rows
 * @return array{rows:list<array{pid:int,name:string,fund:float}>,total:float}
 */
function pa_statement_partner_fund_shares(array $book_rows): array
{
    $rows = [];
    $total = 0.0;
    foreach ($book_rows as $br) {
        $fund = pa_money((float)$br['open'] + (float)$br['profit'] - (float)$br['exp']);
        $rows[] = [
            'pid' => (int)($br['p']['id'] ?? 0),
            'name' => (string)($br['p']['name'] ?? ''),
            'fund' => $fund,
        ];
        $total = pa_money($total + $fund);
    }
    return ['rows' => $rows, 'total' => pa_money($total)];
}

/**
 * Six-step fund ladder for statement UI boxes.
 *
 * @return list<array{key:string,label:string,value:float,op:string,hi?:bool}>
 */
function pa_statement_fund_ladder(
    array $derived,
    float $open,
    float $profit,
    string $profit_lbl,
    string $expense_lbl
): array {
    return [
        ['key' => 'sabek', 'label' => 'সাবেক ব্যালেন্স', 'value' => pa_money($open), 'op' => ''],
        ['key' => 'profit', 'label' => $profit_lbl, 'value' => pa_money($profit), 'op' => '+'],
        ['key' => 'carry', 'label' => 'মুখ্য যোগফল', 'value' => $derived['carry'], 'op' => '='],
        ['key' => 'expense', 'label' => $expense_lbl, 'value' => $derived['expense_grand'], 'op' => '−'],
        ['key' => 'fund', 'label' => 'নিট ফান্ড মোট', 'value' => $derived['fund_net'], 'op' => '=', 'hi' => true],
    ];
}

/**
 * Grand balance formula parts — every term shown so displayed math equals ledger total.
 *
 * @return array{parts:list<array{op:string,amount:float}>,computed:float,total:float,ok:bool}
 */
function pa_statement_grand_formula_parts(
    float $open,
    float $profit,
    float $expense,
    float $draw,
    float $other,
    float $total
): array {
    $open = pa_money($open);
    $profit = pa_money($profit);
    $expense = pa_money($expense);
    $draw = pa_money($draw);
    $other = pa_money($other);
    $total = pa_money($total);
    $computed = pa_money($open + $profit - $expense - $draw + $other);
    $parts = [
        ['op' => '', 'amount' => $open],
        ['op' => '+', 'amount' => $profit],
    ];
    if ($expense > 0.009) {
        $parts[] = ['op' => '−', 'amount' => $expense];
    }
    if ($draw > 0.009) {
        $parts[] = ['op' => '−', 'amount' => $draw];
    }
    if (abs($other) > 0.009) {
        $parts[] = ['op' => $other < 0 ? '−' : '+', 'amount' => abs($other)];
    }
    return [
        'parts' => $parts,
        'computed' => $computed,
        'total' => $total,
        'ok' => abs($computed - $total) <= 0.03,
    ];
}

/**
 * Read-only sanity checks for partner statement (log when false; never changes ledger).
 *
 * @param array<int,array<string,mixed>> $book_rows
 * @return array{ok:bool,warnings:list<string>}
 */
function pa_statement_integrity_report(
    array $book_rows,
    array $sums,
    float $expense_grand,
    float $sales_tab_profit,
    array $exp_share_sum,
    array $sales_share_sum
): array {
    $warnings = [];
    $tolerance = 0.03;
    $expG = pa_money($expense_grand);
    $expS = pa_money((float)$sums['exp']);
    if (abs($expG - $expS) > $tolerance) {
        $warnings[] = 'expense_grand≠ledger_exp';
    }
    $shareExp = 0.0;
    foreach ($exp_share_sum as $v) {
        $shareExp = pa_money($shareExp + (float)$v);
    }
    if ($expG > 0.009 && abs($shareExp - $expG) > $tolerance) {
        $warnings[] = 'expense_tab_columns≠grand';
    }
    $shareSales = 0.0;
    foreach ($sales_share_sum as $v) {
        $shareSales = pa_money($shareSales + (float)$v);
    }
    $profitSum = pa_money((float)$sums['profit']);
    if (abs($shareSales - $profitSum) > $tolerance && abs($sales_tab_profit - $profitSum) > $tolerance) {
        $warnings[] = 'sales_partner_cols≠ledger_profit';
    }
    foreach ($book_rows as $br) {
        $pid = (int)($br['p']['id'] ?? 0);
        $lhs = pa_money(
            (float)$br['open'] + (float)$br['profit'] - (float)$br['exp'] - (float)$br['draw'] + (float)$br['other']
        );
        $rhs = pa_money((float)$br['total']);
        if (abs($lhs - $rhs) > $tolerance) {
            $warnings[] = 'partner_balance_mismatch:' . $pid;
        }
        if (abs(((float)$br['profit'] - (float)$br['exp']) - (float)($br['net'] ?? 0)) > $tolerance) {
            $warnings[] = 'partner_net_mismatch:' . $pid;
        }
    }
    $grandFx = pa_statement_grand_formula_parts(
        (float)$sums['open'],
        (float)$sums['profit'],
        $expG,
        (float)$sums['draw'],
        (float)$sums['other'],
        (float)$sums['total']
    );
    if (!$grandFx['ok']) {
        $warnings[] = 'grand_formula_display≠total';
    }
    $approxGrand = pa_money((float)$sums['open'] + (float)$sums['profit'] - (float)$sums['exp'] - (float)$sums['draw'] + (float)$sums['other']);
    if (abs($approxGrand - (float)$sums['total']) > 0.05 + abs((float)$sums['other']) * 0.01) {
        $warnings[] = 'grand_formula_drift';
    }
    $carry = pa_money((float)$sums['open'] + (float)$sums['profit']);
    $pathGrand = pa_money($carry - $expG - (float)$sums['draw'] + (float)$sums['other']);
    if (abs($pathGrand - (float)$sums['total']) > $tolerance) {
        $warnings[] = 'carry_net_path≠total';
    }
    $fundShares = pa_statement_partner_fund_shares($book_rows);
    $fundExpected = pa_money($carry - $expG);
    if (abs($fundShares['total'] - $fundExpected) > $tolerance) {
        $warnings[] = 'partner_fund_sum≠fund_net';
    }
    return ['ok' => $warnings === [], 'warnings' => $warnings];
}

/**
 * WhatsApp-friendly month summary (সাবেক ইতিহাস কার্ড).
 *
 * @param array<string,mixed> $row keys: label, open, profit, expense, fund_net, ledger, partners
 */
function pa_statement_month_share_text(array $row, string $shop = '', string $stmt_href = ''): string
{
    $lines = [];
    $shop = trim($shop);
    if ($shop !== '') {
        $lines[] = $shop;
    }
    $lines[] = 'মাসিক সাবেক ও যোগফল · ' . (string)($row['label'] ?? '');
    $lines[] = 'সাবেক: ' . pa_taka($row['open'] ?? 0);
    $lines[] = '+ লাভ: ' . pa_taka($row['profit'] ?? 0);
    $lines[] = '− খরচ: ' . pa_taka($row['expense'] ?? 0);
    $lines[] = 'নিট ফান্ড: ' . pa_taka($row['fund_net'] ?? 0);
    if (isset($row['ledger'])) {
        $lines[] = 'বইয়ের ব্যালেন্স: ' . pa_taka($row['ledger']);
    }
    foreach ($row['partners'] ?? [] as $pp) {
        $lines[] = (string)($pp['name'] ?? 'পার্টনার') . ': ' . pa_taka($pp['fund'] ?? 0);
    }
    if ($stmt_href !== '') {
        $lines[] = 'পূর্ণ স্টেটমেন্ট: ' . $stmt_href;
    }
    return implode("\n", $lines);
}

/** Full partner statement (print/share) — read-only dates in query string. */
function pa_statement_share_href(string $ym, string $from, string $to, string $doc = 'all'): string
{
    $doc = in_array($doc, ['all', 'sales', 'purchase', 'expense'], true) ? $doc : 'all';
    $q = ['month' => $ym, 'doc' => $doc, 'rf' => $from, 'rt' => $to];
    $parts = [];
    foreach ($q as $k => $v) {
        $parts[] = rawurlencode((string)$k) . '=' . rawurlencode((string)$v);
    }
    return 'partner_sales_share.php?' . implode('&', $parts);
}

/**
 * Statement partner summary for a sub-month range — same cuts as dashboard period report.
 *
 * @param array<int,array<string,mixed>> $partners
 * @param array<int,float> $pcts
 * @return array{rows:array<int,array<string,mixed>>,sums:array<string,float>}
 */
function pa_statement_period_summary($db, string $ym, string $from, string $to, array $partners, array $pcts): array
{
    $period = pa_period_totals($db, $from, $to, '');
    $cuts = $pcts !== [] ? pa_share_cuts((float)$period['invoice_profit'], (float)$period['expense_total'], $pcts) : [];
    $cap_hist = pa_capital_history($db, $from, $to);
    $rows = [];
    $sum_open = $sum_profit = $sum_exp = $sum_draw = $sum_other = $sum_total = 0.0;
    foreach ($partners as $pp) {
        $pid = (int)$pp['id'];
        $slice = $cuts[$pid] ?? ['gross' => 0.0, 'expense' => 0.0, 'net' => 0.0];
        $open_pack = pa_opening($db, $pp, $ym);
        $open = (float)($open_pack['opening'] ?? 0);
        $cap_total = (float)($open_pack['capital']['total'] ?? 0);
        $open_earned = (float)($open_pack['earned'] ?? 0);
        $open_paid = (float)($open_pack['paid'] ?? 0);
        $open_initial = (float)($open_pack['capital']['initial'] ?? 0);
        $open_edit = round($open - $cap_total - $open_earned + $open_paid, 2);
        $tot = (float)(pa_partner_book($db, $pp, $ym)['total'] ?? 0);
        $gross = (float)$slice['gross'];
        $ecut = (float)$slice['expense'];
        $draw = 0.0;
        foreach ($cap_hist as $cr) {
            if ((int)($cr['partner_id'] ?? 0) !== $pid) {
                continue;
            }
            if ((string)($cr['type'] ?? '') === 'capital_withdrawal') {
                $draw = round($draw + pa_money($cr['amount'] ?? 0), 2);
            }
        }
        $other = round($tot - $open - $gross + $ecut + $draw, 2);
        $seed = (float)($open_pack['seed'] ?? pa_partner_seed_baseline($db, $pp));
        $carried = (float)($open_pack['carried'] ?? max(0.0, round($open - $seed, 2)));
        $rows[] = [
            'p' => $pp,
            'open' => $open,
            'open_seed' => $seed,
            'open_carried' => $carried,
            'open_as_of' => (string)($open_pack['as_of'] ?? ''),
            'open_initial' => $open_initial,
            'open_capital' => $cap_total,
            'open_earned' => $open_earned,
            'open_paid' => $open_paid,
            'open_edit' => $open_edit,
            'profit' => $gross,
            'exp' => $ecut,
            'net' => (float)$slice['net'],
            'draw' => $draw,
            'other' => $other,
            'total' => $tot,
        ];
        $sum_open += $open;
        $sum_profit += $gross;
        $sum_exp += $ecut;
        $sum_draw += $draw;
        $sum_other += $other;
        $sum_total += $tot;
    }
    return [
        'rows' => $rows,
        'sums' => [
            'open' => round($sum_open, 2),
            'profit' => round($sum_profit, 2),
            'exp' => round($sum_exp, 2),
            'draw' => round($sum_draw, 2),
            'other' => round($sum_other, 2),
            'total' => round($sum_total, 2),
        ],
    ];
}

/**
 * Monthly সাবেক + লাভ − খরচ = নিট ফান্ড history (statement-derived; one row per calendar month).
 *
 * @param array<int,array<string,mixed>> $partners active partners
 * @param array<int,float> $pcts share map partner_id → %
 * @return array{months:list<array<string,mixed>>,from_ym:string,to_ym:string}
 */
function pa_statement_month_history($db, string $through_ym, int $max_months = 24, array $partners = [], array $pcts = []): array
{
    if (!$db instanceof mysqli || $partners === []) {
        return ['months' => [], 'from_ym' => '', 'to_ym' => ''];
    }
    $through_ym = pa_month($through_ym)['ym'];
    $start_ym = pa_month(substr(pa_intl100_start($db), 0, 7))['ym'];
    if (!preg_match('/^\d{4}-\d{2}$/', $start_ym)) {
        $start_ym = $through_ym;
    }
    if ($start_ym > $through_ym) {
        $start_ym = $through_ym;
    }
    $list = [];
    $cur = $through_ym;
    while ($cur >= $start_ym && count($list) < max(1, min(36, $max_months))) {
        $list[] = $cur;
        $cur = date('Y-m', strtotime($cur . '-01 -1 month'));
    }
    $rows = [];
    foreach ($list as $m) {
        $bounds = pa_month($m);
        $stmt = pa_statement_period_summary($db, $m, $bounds['from'], $bounds['to'], $partners, $pcts);
        $period = pa_period_totals($db, $bounds['from'], $bounds['to'], '');
        $sums = $stmt['sums'];
        $exp_grand = pa_statement_expense_grand(
            (float)$sums['exp'],
            (float)$sums['exp'],
            (float)($period['expense_total'] ?? 0)
        );
        $derived = pa_statement_derived_totals($sums, $exp_grand);
        $fund = pa_statement_partner_fund_shares($stmt['rows']);
        $partners_out = [];
        foreach ($fund['rows'] as $pf) {
            $partners_out[] = [
                'name' => (string)$pf['name'],
                'fund' => (float)$pf['fund'],
            ];
        }
        $stmt_href = pa_statement_share_href($m, $bounds['from'], $bounds['to'], 'all');
        $row_pack = [
            'ym' => $m,
            'label' => (string)$bounds['label'],
            'open' => (float)$sums['open'],
            'profit' => (float)$sums['profit'],
            'expense' => $exp_grand,
            'carry' => (float)$derived['carry'],
            'fund_net' => (float)$derived['fund_net'],
            'ledger' => (float)$derived['ledger_balance'],
            'locked' => pa_month_locked($db, $m),
            'partners' => $partners_out,
            'stmt_href' => $stmt_href,
            'print_href' => $stmt_href . '&print=1',
            'share_text' => pa_statement_month_share_text(
                [
                    'label' => (string)$bounds['label'],
                    'open' => (float)$sums['open'],
                    'profit' => (float)$sums['profit'],
                    'expense' => $exp_grand,
                    'fund_net' => (float)$derived['fund_net'],
                    'ledger' => (float)$derived['ledger_balance'],
                    'partners' => $partners_out,
                ],
                function_exists('shop_name') ? shop_name() : '',
                $stmt_href
            ),
        ];
        $rows[] = $row_pack;
    }
    return [
        'months' => $rows,
        'from_ym' => $start_ym,
        'to_ym' => $through_ym,
    ];
}

function pa_nestle_view($db, $ym, $category = '', $month = null)
{
    if (!is_array($month)) {
        $month = pa_month_totals($db, $ym);
    }
    $category = trim((string)$category);
    if ($category === '') {
        return [
            'category' => '',
            'label' => 'সব অ্যাক্টিভ খাত',
            'sales' => pa_money($month['sales'] ?? 0),
            'cost' => pa_money($month['cost'] ?? 0),
            'profit' => pa_money($month['invoice_profit'] ?? 0),
            'expense' => pa_money($month['expense_total'] ?? 0),
            'net' => pa_money($month['net_profit'] ?? 0),
        ];
    }
    $bounds = $month['bounds'];
    $rows = pa_month_invoices($db, $bounds['from'], $bounds['to'], $category);
    $sales = 0.0;
    $cost = 0.0;
    $profit = 0.0;
    foreach ($rows as $inv) {
        $sales += pa_money($inv['sales_amount']);
        $cost += pa_money($inv['cost_amount']);
        $profit += pa_money($inv['profit_amount']);
    }
    $base = pa_money($month['invoice_profit'] ?? 0);
    $expense = 0.0;
    if (abs($base) > 0.009) {
        $expense = pa_money($month['expense_total'] ?? 0) * ($profit / $base);
    }
    return [
        'category' => $category,
        'label' => $category,
        'sales' => $sales,
        'cost' => $cost,
        'profit' => $profit,
        'expense' => $expense,
        'net' => $profit - $expense,
    ];
}

function pa_reserve_accounts($db)
{
    $empty = ['cash' => 0.0, 'bank' => 0.0, 'mobile' => 0.0, 'other' => 0.0, 'total' => 0.0, 'all' => 0.0, 'rows' => []];
    if (!function_exists('ame_active_accounts')) {
        $lib = __DIR__ . '/account_functions.php';
        if (is_file($lib)) {
            require_once $lib;
        }
    }
    if (!function_exists('ame_active_accounts') || !function_exists('ame_account_payment_method')) {
        return $empty;
    }
    try {
        $accounts = ame_active_accounts($db);
    } catch (Throwable $e) {
        return $empty;
    }
    $cash = 0.0;
    $bank = 0.0;
    $mobile = 0.0;
    $other = 0.0;
    $rows = [];
    foreach ($accounts as $account) {
        $kind = ame_account_payment_method($account);
        if (!isset(pa_payment_methods()[$kind])) {
            $kind = 'other';
        }
        $bal = function_exists('ame_account_spendable_amount')
            ? (float)ame_account_spendable_amount($account)
            : (float)($account['balance'] ?? 0);
        if ($kind === 'cash') {
            $cash += $bal;
        } elseif ($kind === 'bank') {
            $bank += $bal;
        } elseif ($kind === 'mobile') {
            $mobile += $bal;
        } else {
            $other += $bal;
        }
        $rows[] = [
            'id' => (int)($account['id'] ?? 0),
            'name' => (string)($account['account_name'] ?? ''),
            'kind' => $kind,
            'balance' => $bal,
        ];
    }
    return [
        'cash' => $cash,
        'bank' => $bank,
        'mobile' => $mobile,
        'other' => $other,
        'total' => $cash + $bank,
        'all' => $cash + $bank + $mobile + $other,
        'rows' => $rows,
    ];
}

function pa_capital_history($db, $from, $to)
{
    if (!pa_table_exists($db, 'partner_capital_transactions')) {
        return [];
    }
    try {
        $stmt = $db->prepare(
            "SELECT t.*, p.name AS partner_name
             FROM partner_capital_transactions t
             LEFT JOIN partners p ON p.id = t.partner_id
             WHERE t.transaction_date BETWEEN ? AND ?
             ORDER BY t.transaction_date DESC, t.id DESC"
        );
        if (!$stmt) {
            return [];
        }
        $stmt->bind_param('ss', $from, $to);
        $stmt->execute();
        $res = $stmt->get_result();
        $rows = $res ? $res->fetch_all(MYSQLI_ASSOC) : [];
        $stmt->close();
        return $rows;
    } catch (Throwable $e) {
        return [];
    }
}

function pa_nestle_ref($ym, $category)
{
    $category = trim((string)$category);
    $slug = $category === '' ? 'all' : substr(md5($category), 0, 12);
    return 'nestle:' . $ym . ':' . $slug;
}

/** Statement UI money label (matches partner_sales_share $mny). */
function pa_statement_money_label($v): string
{
    $v = round((float)$v, 2);
    return ($v < -0.004 ? '−' : '') . '৳' . number_format(abs($v), 2);
}

function pa_statement_bn_digits(string $s): string
{
    return strtr($s, ['0' => '০', '1' => '১', '2' => '২', '3' => '৩', '4' => '৪', '5' => '৫', '6' => '৬', '7' => '৭', '8' => '৮', '9' => '৯']);
}

/** Statement signed magnitude (matches partner_sales_share $sgn). */
function pa_statement_sgn_label($v, string $sign): string
{
    $v = round(abs((float)$v), 2);
    if ($v < 0.005) {
        return '৳0.00';
    }
    return ($sign === '-' ? '−' : '+') . '৳' . number_format($v, 2);
}

/**
 * Recompute expense row + fund ladder after inline statement edit (single open month).
 *
 * @return array{row:array<string,mixed>,totals:array<string,mixed>,flow:array<string,string>,partners:list<int>}
 */
function pa_statement_expense_edit_payload($db, string $ym, int $expense_id = 0): array
{
    $bounds = pa_month($ym);
    $from = (string)$bounds['from'];
    $to = (string)$bounds['to'];
    $dash = pa_dashboard($db, $ym);
    $partners = [];
    foreach ($dash['active'] as $a) {
        $partners[] = $a['partner'];
    }
    $pcts = pa_active_share_pcts($db);
    $stmt_sum = pa_statement_period_summary($db, $ym, $from, $to, $partners, $pcts);
    $book_rows = $stmt_sum['rows'];

    $exp_pack = pa_expense_lines($db, $from, $to, 2000);
    $expenses = [];
    foreach ($exp_pack['lines'] as $row) {
        $sh = [];
        foreach ($row['by_partner'] ?? [] as $pid => $v) {
            $sh[(int)$pid] = pa_money($v);
        }
        $expenses[] = [
            'id' => (int)($row['id'] ?? 0),
            'description' => trim((string)($row['description'] ?? '')),
            'amount' => pa_money($row['amount'] ?? 0),
            'shares' => $sh,
        ];
    }
    $line_total_exp = pa_money($exp_pack['total'] ?? 0);

    $exp_targets = [];
    foreach ($book_rows as $br) {
        $exp_targets[(int)$br['p']['id']] = (float)$br['exp'];
    }
    $exp_amts = array_map(static fn (array $r): float => (float)$r['amount'], $expenses);
    $exp_split = pa_split_rows($exp_amts, $pcts, 'expense', $exp_targets);
    foreach ($expenses as $ei => &$exp_row) {
        $exp_row['shares'] = $exp_split[$ei] ?? ($exp_row['shares'] ?? []);
    }
    unset($exp_row);

    $exp_share_sum = [];
    foreach ($expenses as $r) {
        foreach ($r['shares'] as $pid => $v) {
            $exp_share_sum[$pid] = pa_money(($exp_share_sum[$pid] ?? 0) + $v);
        }
    }

    $stmt_period_led = pa_period_totals($db, $from, $to, '');
    $sum_exp = (float)$stmt_sum['sums']['exp'];
    $stmt_exp_grand = pa_statement_expense_grand(
        $line_total_exp,
        $sum_exp,
        $stmt_period_led ? (float)($stmt_period_led['expense_total'] ?? $line_total_exp) : null
    );
    $stmt_derived = pa_statement_derived_totals($stmt_sum['sums'], $stmt_exp_grand);
    $stmt_partner_fund = pa_statement_partner_fund_shares($book_rows);

    $sum_open = (float)$stmt_sum['sums']['open'];
    $sum_profit = (float)$stmt_sum['sums']['profit'];
    $sum_carry = (float)$stmt_derived['carry'];

    $flow = [
        'open' => pa_statement_money_label($sum_open),
        'profit' => pa_statement_sgn_label($sum_profit, '+'),
        'carry' => pa_statement_money_label($sum_carry),
        'expense' => pa_statement_sgn_label($stmt_exp_grand, '-'),
        'fund' => pa_statement_money_label($stmt_derived['fund_net'] ?? 0),
    ];
    $partner_ids = [];
    $pi = 0;
    foreach ($stmt_partner_fund['rows'] as $pf) {
        $pi++;
        $key = 'partner' . (5 + $pi);
        $flow[$key] = pa_statement_money_label($pf['fund'] ?? 0);
        $partner_ids[] = (int)($pf['pid'] ?? 0);
    }

    $row_patch = null;
    foreach ($expenses as $r) {
        if ($expense_id > 0 && (int)$r['id'] !== $expense_id) {
            continue;
        }
        if ($expense_id > 0) {
            $share_labels = [];
            foreach ($book_rows as $br) {
                $pid = (int)$br['p']['id'];
                $share_labels[(string)$pid] = pa_statement_sgn_label($r['shares'][$pid] ?? 0, '-');
            }
            $desc = (string)$r['description'];
            $row_patch = [
                'id' => (int)$r['id'],
                'description' => $desc,
                'amount' => (float)$r['amount'],
                'amount_label' => pa_statement_money_label($r['amount']),
                'shares' => $share_labels,
            ];
            break;
        }
    }

    $totals = [
        'total_exp' => $stmt_exp_grand,
        'total_exp_label' => pa_statement_money_label($stmt_exp_grand),
        'total_exp_label_bn' => pa_statement_bn_digits(pa_statement_money_label($stmt_exp_grand)),
        'exp_share_sum' => [],
        'exp_share_labels' => [],
        'exp_share_labels_bn' => [],
    ];
    foreach ($book_rows as $br) {
        $pid = (int)$br['p']['id'];
        $lbl = pa_statement_money_label($exp_share_sum[$pid] ?? 0);
        $totals['exp_share_sum'][(string)$pid] = (float)($exp_share_sum[$pid] ?? 0);
        $totals['exp_share_labels'][(string)$pid] = $lbl;
        $totals['exp_share_labels_bn'][(string)$pid] = pa_statement_bn_digits($lbl);
    }

    return [
        'row' => $row_patch,
        'totals' => $totals,
        'flow' => $flow,
        'partners' => $partner_ids,
    ];
}
