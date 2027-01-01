<?php
declare(strict_types=1);

if (!isset($db) || !($db instanceof mysqli)) {
    require_once __DIR__ . '/../../../includes/config.php';
}
require_once __DIR__ . '/../../../includes/return_v2_functions.php';
require_once __DIR__ . '/../../../includes/account_functions.php';
require_once __DIR__ . '/../sales_return_module.php';
ensure_return_v2_schema($db);

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$today = date('Y-m-d');
$fetchValue = static function (mysqli $db, string $sql, string $types = '', array $params = []): float {
    try {
        if ($types !== '') {
            $stmt = $db->prepare($sql);
            $stmt->bind_param($types, ...$params);
            $stmt->execute();
            $row = $stmt->get_result()->fetch_row();
            $stmt->close();
        } else {
            $result = $db->query($sql);
            $row = $result ? $result->fetch_row() : [0];
        }
        return (float)($row[0] ?? 0);
    } catch (Throwable $e) {
        error_log('Unified return summary: ' . $e->getMessage());
        return 0;
    }
};

$summary = [
    'today' => $fetchValue($db, 'SELECT COUNT(*) FROM sale_returns_v2 WHERE DATE(created_at) = ?', 's', [$today]),
    'wholesale' => $fetchValue($db, "SELECT COUNT(*) FROM sale_returns_v2 WHERE sales_type='wholesale' AND DATE(created_at)=?", 's', [$today]),
    'retail' => $fetchValue($db, "SELECT COUNT(*) FROM sale_returns_v2 WHERE sales_type='retail' AND DATE(created_at)=?", 's', [$today]),
    'exchange' => $fetchValue($db, "SELECT COUNT(*) FROM sale_returns_v2 WHERE return_type='exchange' AND DATE(created_at)=?", 's', [$today]),
    'refund' => $fetchValue(
        $db,
        "SELECT COALESCE(SUM(CASE WHEN return_type='exchange' AND customer_adjustment < 0
            THEN ABS(customer_adjustment) WHEN return_type <> 'exchange' THEN return_amount ELSE 0 END),0)
         FROM sale_returns_v2 WHERE status IN ('approved','completed') AND DATE(created_at)=?",
        's',
        [$today]
    ),
    'receivable' => $fetchValue($db, "SELECT COALESCE(SUM(return_amount),0) FROM sale_returns_v2 WHERE status='completed' AND customer_id IS NOT NULL"),
    'pending' => $fetchValue($db, "SELECT COUNT(*) FROM sale_returns_v2 WHERE status='pending_approval'"),
];

$rows = [];
try {
    $result = $db->query(
        "SELECT r.*, a.account_name
         FROM sale_returns_v2 r
         LEFT JOIN accounts a ON a.id = r.account_id
         ORDER BY r.id DESC LIMIT 300"
    );
    $rows = $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
} catch (Throwable $e) {
    error_log('Unified return register: ' . $e->getMessage());
}
$legacyRows = [];
try {
    $legacy = $db->query('SELECT * FROM sale_returns ORDER BY id DESC LIMIT 100');
    $legacyRows = $legacy ? $legacy->fetch_all(MYSQLI_ASSOC) : [];
} catch (Throwable $e) {
    error_log('Unified legacy return register: ' . $e->getMessage());
}

$accounts = ame_active_accounts($db);
$statusLabels = [
    'draft' => 'খসড়া',
    'pending_approval' => 'অপেক্ষমাণ',
    'approved' => 'অনুমোদিত',
    'completed' => 'সম্পন্ন',
    'cancelled' => 'বাতিল',
];
$typeLabels = [
    'invoice_based' => 'ইনভয়েস ফেরত',
    'manual' => 'হাতে লেখা',
    'exchange' => 'পণ্য বদল',
];

include __DIR__ . '/../../../partials/header.php';
$cssVersion = (string)(@filemtime(__DIR__ . '/unified-return.css') ?: time());
$jsVersion = (string)(@filemtime(__DIR__ . '/unified-return.js') ?: time());
$accountAssetVersion = defined('AME_ASSET_VERSION') ? AME_ASSET_VERSION : AME_SALES_RETURN_MODULE_REV;
?>
<style id="ur-hide-legacy-tabs">
html body #ame-ret-bar, html body .ame-ret-bar, html body .sr-mod, html body .sr-mod-tabs { display:none !important; visibility:hidden !important; height:0 !important; overflow:hidden !important; }
</style>
<link rel="stylesheet" href="/assets/css/ame-account-select.css?v=<?php echo htmlspecialchars((string)$accountAssetVersion, ENT_QUOTES, 'UTF-8'); ?>">
<link rel="stylesheet" href="/modules/returns/v2/unified-return.css?v=<?php echo htmlspecialchars($cssVersion, ENT_QUOTES, 'UTF-8'); ?>">
<script src="/assets/js/ame-account-select.js?v=<?php echo htmlspecialchars((string)$accountAssetVersion, ENT_QUOTES, 'UTF-8'); ?>" defer></script>

<main class="ur-page" id="sales-return-all-in-one">
    <header class="ur-hero">
        <div>
            <span class="ur-eyebrow">ALL-IN-ONE SALES RETURN</span>
            <h1>বিক্রয় ফেরত ও পণ্য বদল</h1>
            <p>ফেরত, বদল, বকেয়া সমন্বয়, সারাংশ ও সম্পূর্ণ ইতিহাস—একটি পেজে।</p>
        </div>
        <a class="ur-hero-link" href="#transaction-register">লেনদেন রেজিস্টার ↓</a>
    </header>

    <?php if (!empty($_SESSION['error'])): ?>
        <div class="ur-alert ur-alert-error"><?php echo htmlspecialchars((string)$_SESSION['error'], ENT_QUOTES, 'UTF-8'); unset($_SESSION['error']); ?></div>
    <?php endif; ?>

    <section class="ur-section ur-form-section" id="return-form" aria-labelledby="return-form-title">
        <div class="ur-section-head">
            <div><span class="ur-step">০১</span><h2 id="return-form-title">ইউনিফাইড রিটার্ন ফর্ম</h2></div>
            <p>কাস্টমার ঐচ্ছিক। খালি রাখলে <strong>রিটেইল কাস্টমার</strong> হিসেবে সংরক্ষণ হবে।</p>
        </div>

        <form action="/modules/returns/v2/actions/save_unified_return.php" method="post" id="unifiedReturnForm" data-ame-allow-resubmit="1">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">
            <input type="hidden" name="customer_id" id="urCustomerId" value="">
            <input type="hidden" name="customer_name" id="urCustomerName" value="রিটেইল কাস্টমার">
            <input type="hidden" name="return_items_json" id="urReturnJson" value="[]">
            <input type="hidden" name="exchange_items_json" id="urExchangeJson" value="[]">

            <div class="ur-context-grid">
                <div class="ur-field ur-search-field">
                    <label for="urCustomerSearch">কাস্টমার <span>ঐচ্ছিক</span></label>
                    <div class="ur-search-box">
                        <input id="urCustomerSearch" type="search" autocomplete="off" placeholder="নাম, ফোন বা কাস্টমার কোড">
                        <div class="ur-results" id="urCustomerResults"></div>
                    </div>
                    <div class="ur-selected" id="urCustomerSelected">
                        <span id="urCustomerSelectedText"></span>
                        <button type="button" id="urCustomerClear">সরান</button>
                    </div>
                    <div class="ur-field-actions">
                        <small>ডিফল্ট: রিটেইল কাস্টমার</small>
                        <a href="/modules/customers/add_customer.php" target="_blank" rel="noopener">+ নতুন কাস্টমার</a>
                    </div>
                </div>
                <div class="ur-field">
                    <label for="urInvoice">ইনভয়েস/মেমো <span>ঐচ্ছিক</span></label>
                    <div class="ur-inline-control">
                        <input id="urInvoice" name="invoice_reference" type="text" placeholder="যেমন: INV-1024 বা বিক্রয় ID">
                        <button type="button" id="urInvoiceLoad">মেমো লোড</button>
                    </div>
                    <div class="ur-invoice-items" id="urInvoiceItems" hidden></div>
                    <small>দিলে ফেরতযোগ্য পরিমাণ মূল ইনভয়েসের সাথে যাচাই হবে।</small>
                </div>
                <div class="ur-field">
                    <label for="urSalesType">মূল্যের ধরন</label>
                    <select id="urSalesType" name="sales_type">
                        <option value="retail">Retail (খুচরা)</option>
                        <option value="wholesale">Wholesale (পাইকারি)</option>
                        <option value="dealer">Dealer (ডিলার)</option>
                    </select>
                </div>
            </div>

            <div class="ur-product-grid">
                <section class="ur-product-panel is-return">
                    <div class="ur-panel-title">
                        <div><span>ফেরত</span><h3>কাস্টমার ফেরত দিচ্ছেন</h3></div>
                        <strong id="urReturnCount">০ লাইন</strong>
                    </div>
                    <div class="ur-field ur-search-field">
                        <label for="urReturnSearch">ফেরত পণ্য সার্চ</label>
                        <div class="ur-search-box">
                            <input id="urReturnSearch" type="search" autocomplete="off" placeholder="নাম, বারকোড, SKU বা ID">
                            <div class="ur-results" id="urReturnResults"></div>
                        </div>
                    </div>
                    <div class="ur-table-wrap">
                        <table class="ur-items-table">
                            <thead><tr><th>পণ্য</th><th>পরিমাণ</th><th>দর</th><th>স্টকে ফেরত</th><th>মোট</th><th></th></tr></thead>
                            <tbody id="urReturnBody"><tr class="ur-empty"><td colspan="6">সার্চ করে ফেরত পণ্য যোগ করুন</td></tr></tbody>
                        </table>
                    </div>
                </section>

                <section class="ur-product-panel is-exchange">
                    <div class="ur-panel-title">
                        <div><span>বদল</span><h3>কাস্টমারকে দেওয়া হবে</h3></div>
                        <strong id="urExchangeCount">০ লাইন</strong>
                    </div>
                    <div class="ur-field ur-search-field">
                        <label for="urExchangeSearch">বদলি পণ্য সার্চ</label>
                        <div class="ur-search-box">
                            <input id="urExchangeSearch" type="search" autocomplete="off" placeholder="নাম, বারকোড, SKU বা ID">
                            <div class="ur-results" id="urExchangeResults"></div>
                        </div>
                    </div>
                    <div class="ur-table-wrap">
                        <table class="ur-items-table">
                            <thead><tr><th>পণ্য</th><th>পরিমাণ</th><th>দর</th><th>স্টক সমন্বয়</th><th>মোট</th><th></th></tr></thead>
                            <tbody id="urExchangeBody"><tr class="ur-empty"><td colspan="6">সার্চ করে বদলি পণ্য যোগ করুন</td></tr></tbody>
                        </table>
                    </div>
                </section>
            </div>

            <div class="ur-settlement-grid">
                <div class="ur-fields-card">
                    <div class="ur-field ur-pay-box" id="urPayBox">
                        <label for="urAccount" id="urAccountLabel">পেমেন্ট অ্যাকাউন্ট</label>
                        <select class="ame-account-select" data-ame-account-select="1" data-ame-direction="receive" name="account_id" id="urAccount">
                            <option value="">অ্যাকাউন্ট নির্বাচন করুন</option>
                            <?php foreach ($accounts as $account):
                                $accountId = (int)($account['id'] ?? 0);
                                if ($accountId < 1) continue;
                                $accType = ame_account_payment_method($account);
                                $accMethod = $accType === 'bank' ? 'bank_transfer' : ($accType === 'mobile' ? 'mobile_banking' : 'cash_refund');
                            ?>
                                <option value="<?php echo $accountId; ?>"
                                        data-type="<?php echo htmlspecialchars((string)($account['account_type'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>"
                                        data-method="<?php echo htmlspecialchars($accMethod, ENT_QUOTES, 'UTF-8'); ?>">
                                    <?php echo htmlspecialchars(ame_account_option_label($account), ENT_QUOTES, 'UTF-8'); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <small id="urAccountHelp">বদলি বেশি হলে এই অ্যাকাউন্টে জমা হবে; ফেরত বেশি হলে এখান থেকে রিফান্ড যাবে। বাকি টাকা বকেয়ায় সমন্বয় হবে।</small>
                    </div>
                    <div class="ur-field">
                        <label for="urPaidAmount" id="urPaidLabel">পেমেন্ট/রিফান্ড পরিমাণ</label>
                        <input id="urPaidAmount" name="paid_amount" type="number" min="0" step="0.01" value="0" inputmode="decimal">
                        <small id="urPaidHelp">০ রাখলে পুরো পার্থক্য বকেয়া/Receivable-এ সমন্বয় হবে।</small>
                    </div>
                    <div class="ur-field">
                        <label for="urReason">কারণ</label>
                        <input id="urReason" name="reason" maxlength="255" placeholder="যেমন: ত্রুটিপূর্ণ, সাইজ পরিবর্তন">
                    </div>
                    <div class="ur-field">
                        <label for="urNotes">নোট <span>ঐচ্ছিক</span></label>
                        <textarea id="urNotes" name="notes" rows="2" maxlength="500" placeholder="অতিরিক্ত তথ্য"></textarea>
                    </div>
                </div>

                <aside class="ur-total-card" aria-live="polite">
                    <h3>লেনদেন সারাংশ</h3>
                    <div><span>মোট ফেরত</span><strong id="urReturnTotal">৳0.00</strong></div>
                    <div><span>মোট বদলি</span><strong id="urExchangeTotal">৳0.00</strong></div>
                    <div><span>পূর্বের বকেয়া</span><strong id="urPreviousDue">৳0.00</strong></div>
                    <div><span id="urCashLineLabel">নগদ জমা/রিফান্ড</span><strong id="urCashLine">৳0.00</strong></div>
                    <div class="ur-net"><span id="urNetLabel">লেনদেনের পর বকেয়া</span><strong id="urNetTotal">৳0.00</strong></div>
                    <p id="urNetNote">মোট ফেরত − মোট বদলি − নগদ সমন্বয় = বকেয়া</p>
                    <button type="submit" class="ur-submit">লেনদেন সম্পন্ন করুন</button>
                </aside>
            </div>
        </form>
    </section>

    <section class="ur-section" id="return-summary" aria-labelledby="return-summary-title">
        <div class="ur-section-head compact">
            <div><span class="ur-step">০২</span><h2 id="return-summary-title">আজকের ড্যাশবোর্ড</h2></div>
        </div>
        <div class="ur-kpi-grid">
            <button type="button" data-register-filter="today"><span>আজকের রিটার্ন</span><strong><?php echo (int)$summary['today']; ?></strong><small>লেনদেন</small></button>
            <button type="button" data-register-filter="wholesale"><span>Wholesale</span><strong><?php echo (int)$summary['wholesale']; ?></strong><small>আজ</small></button>
            <button type="button" data-register-filter="retail"><span>Retail</span><strong><?php echo (int)$summary['retail']; ?></strong><small>আজ</small></button>
            <button type="button" data-register-filter="exchange"><span>এক্সচেঞ্জ</span><strong><?php echo (int)$summary['exchange']; ?></strong><small>আজ</small></button>
            <button type="button" data-register-filter="today"><span>মোট রিফান্ড</span><strong>৳<?php echo number_format($summary['refund'], 0); ?></strong><small>আজ</small></button>
            <button type="button" data-register-filter="all"><span>Receivable</span><strong>৳<?php echo number_format($summary['receivable'], 0); ?></strong><small>সমন্বয়</small></button>
            <button type="button" data-register-filter="pending"><span>অপেক্ষমাণ</span><strong><?php echo (int)$summary['pending']; ?></strong><small>অনুমোদন</small></button>
        </div>
    </section>

    <section class="ur-section" id="transaction-register" aria-labelledby="transaction-register-title">
        <div class="ur-section-head">
            <div><span class="ur-step">০৩</span><h2 id="transaction-register-title">লেনদেন রেজিস্টার ও ইতিহাস</h2></div>
            <div class="ur-report-actions">
                <button type="button" id="urPrint">প্রিন্ট</button>
                <a href="/modules/returns/return_report.php">রিপোর্ট</a>
            </div>
        </div>
        <div class="ur-register-tools">
            <div class="ur-filter-pills" role="group" aria-label="রেজিস্টার ফিল্টার">
                <button type="button" class="is-active" data-filter="all">সব</button>
                <button type="button" data-filter="pending">অপেক্ষমাণ</button>
                <button type="button" data-filter="exchange">পণ্য বদল</button>
                <button type="button" data-filter="legacy">পুরনো ইতিহাস</button>
            </div>
            <input type="search" id="urRegisterSearch" placeholder="রিটার্ন নং, কাস্টমার বা ইনভয়েস">
            <input type="date" id="urRegisterDate" aria-label="তারিখ">
        </div>
        <div class="ur-register-table-wrap">
            <table class="ur-register-table" id="urRegisterTable">
                <thead><tr><th>রিটার্ন নং</th><th>তারিখ</th><th>কাস্টমার</th><th>ধরন</th><th>ফেরত</th><th>বদলি</th><th>নিট</th><th>পেমেন্ট</th><th>স্ট্যাটাস</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($rows as $row):
                    $date = (string)($row['return_date'] ?: substr((string)$row['created_at'], 0, 10));
                    $search = strtolower(implode(' ', [$row['return_no'], $row['customer_name'], $row['sale_id'], $row['return_type']]));
                ?>
                    <tr data-source="current" data-status="<?php echo htmlspecialchars((string)$row['status'], ENT_QUOTES, 'UTF-8'); ?>"
                        data-kind="<?php echo htmlspecialchars((string)$row['return_type'], ENT_QUOTES, 'UTF-8'); ?>"
                        data-sales="<?php echo htmlspecialchars((string)$row['sales_type'], ENT_QUOTES, 'UTF-8'); ?>"
                        data-date="<?php echo htmlspecialchars($date, ENT_QUOTES, 'UTF-8'); ?>"
                        data-search="<?php echo htmlspecialchars($search, ENT_QUOTES, 'UTF-8'); ?>">
                        <td><strong><?php echo htmlspecialchars((string)$row['return_no'], ENT_QUOTES, 'UTF-8'); ?></strong><?php if ($row['sale_id']): ?><small>INV #<?php echo (int)$row['sale_id']; ?></small><?php endif; ?></td>
                        <td><?php echo htmlspecialchars(date('d-m-Y', strtotime($date)), ENT_QUOTES, 'UTF-8'); ?></td>
                        <td><?php echo htmlspecialchars((string)($row['customer_name'] ?: 'রিটেইল কাস্টমার'), ENT_QUOTES, 'UTF-8'); ?><small><?php echo htmlspecialchars(ucfirst((string)$row['sales_type']), ENT_QUOTES, 'UTF-8'); ?></small></td>
                        <td><?php echo htmlspecialchars($typeLabels[$row['return_type']] ?? (string)$row['return_type'], ENT_QUOTES, 'UTF-8'); ?></td>
                        <td>৳<?php echo number_format((float)$row['return_amount'], 2); ?></td>
                        <td>৳<?php echo number_format((float)$row['exchange_amount'], 2); ?></td>
                        <td class="<?php echo (float)$row['customer_adjustment'] > 0 ? 'is-payable' : 'is-credit'; ?>"><?php echo ((float)$row['customer_adjustment'] > 0 ? '+' : '') . '৳' . number_format((float)$row['customer_adjustment'], 2); ?></td>
                        <td><?php echo htmlspecialchars((string)($row['account_name'] ?: ($row['refund_method'] === 'customer_balance' ? 'Receivable' : $row['payment_status'])), ENT_QUOTES, 'UTF-8'); ?></td>
                        <td><span class="ur-status status-<?php echo htmlspecialchars((string)$row['status'], ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($statusLabels[$row['status']] ?? (string)$row['status'], ENT_QUOTES, 'UTF-8'); ?></span></td>
                        <td><a href="view.php?id=<?php echo (int)$row['id']; ?>">দেখুন</a></td>
                    </tr>
                <?php endforeach; ?>
                <?php foreach ($legacyRows as $row):
                    $date = substr((string)($row['return_date'] ?? ''), 0, 10);
                    $search = strtolower(implode(' ', [$row['id'], $row['customer_name'] ?? '', $row['sale_id'] ?? '', $row['return_type'] ?? '']));
                ?>
                    <tr data-source="legacy" data-status="legacy" data-kind="<?php echo htmlspecialchars((string)($row['return_type'] ?? 'legacy'), ENT_QUOTES, 'UTF-8'); ?>"
                        data-date="<?php echo htmlspecialchars($date, ENT_QUOTES, 'UTF-8'); ?>" data-search="<?php echo htmlspecialchars($search, ENT_QUOTES, 'UTF-8'); ?>">
                        <td><strong>OLD-<?php echo (int)$row['id']; ?></strong><?php if (!empty($row['sale_id'])): ?><small>INV #<?php echo (int)$row['sale_id']; ?></small><?php endif; ?></td>
                        <td><?php echo $date ? htmlspecialchars(date('d-m-Y', strtotime($date)), ENT_QUOTES, 'UTF-8') : '—'; ?></td>
                        <td><?php echo htmlspecialchars((string)($row['customer_name'] ?? 'রিটেইল কাস্টমার'), ENT_QUOTES, 'UTF-8'); ?></td>
                        <td>পুরনো ইতিহাস</td>
                        <td>৳<?php echo number_format((float)($row['total_return_amount'] ?? 0), 2); ?></td>
                        <td>—</td><td>—</td><td>পুরনো লেজার</td><td><span class="ur-status status-legacy">Legacy</span></td><td>—</td>
                    </tr>
                <?php endforeach; ?>
                    <tr id="urNoRows" hidden><td colspan="10" class="ur-empty">এই ফিল্টারে কোনো লেনদেন পাওয়া যায়নি।</td></tr>
                </tbody>
            </table>
        </div>
    </section>
</main>
<script src="/modules/returns/v2/unified-return.js?v=<?php echo htmlspecialchars($jsVersion, ENT_QUOTES, 'UTF-8'); ?>"></script>
<?php include __DIR__ . '/../../../partials/footer.php'; ?>
<link rel="stylesheet" href="/modules/returns/v2/unified-return.css?v=<?php echo htmlspecialchars($cssVersion, ENT_QUOTES, 'UTF-8'); ?>">
