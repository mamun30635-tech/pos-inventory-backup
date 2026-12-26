<?php
/* 10.98.711 */
/**
 * Aponshop Complete Sidebar Menu (Accordion)
 * Path: public_html/partials/sidebar-menu.php
 */
include_once __DIR__ . '/../includes/permission_functions.php';
include_once __DIR__ . '/sidebar-icons.php';

if (is_file(__DIR__ . '/../includes/super_admin.php')) {
    require_once __DIR__ . '/../includes/super_admin.php';
    $ame_db_now = $GLOBALS['db'] ?? (isset($db) && $db instanceof mysqli ? $db : null);
    if ($ame_db_now instanceof mysqli && function_exists('ame_super_admin_boot')) {
        ame_super_admin_boot($ame_db_now);
    }
}
$is_admin = function_exists('ame_is_admin_like')
    ? ame_is_admin_like()
    : (isset($_SESSION['role']) && strtolower((string) $_SESSION['role']) === 'admin');
$script_now = (string)($_SERVER['SCRIPT_NAME'] ?? '');
$englishAtlas = function_exists('current_lang') && current_lang() === 'en';
?>

<?php include __DIR__ . '/sidebar-shortcuts.php'; ?>

<div class="sb-divider" role="separator"></div>
<p class="sb-quick-label"><?php echo $englishAtlas ? 'Navigation' : 'মূল মেনু'; ?></p>

<a href="/index.php" class="direct-link <?php echo (basename($_SERVER['PHP_SELF']) == 'index.php') ? 'active' : ''; ?>">
    <?php echo ame_sb_icon('home'); ?>
    <span class="sb-label"><?php echo te('nav_home'); ?></span>
</a>

<?php if (!empty($_SESSION['user_id'])): ?>
<a href="/modules/clipboard/index.php" class="direct-link <?php echo str_contains($script_now, '/modules/clipboard/') ? 'active' : ''; ?>">
    <?php echo ame_sb_icon('clipboard'); ?>
    <span class="sb-label">কপি-পোস্ট</span>
</a>
<?php endif; ?>

<?php if ($is_admin || has_permission($db, 'm-hrm')): ?>
<a href="/modules/hrm/index.php" class="direct-link <?php echo str_contains($script_now, '/modules/hrm/') ? 'active' : ''; ?>">
    <?php echo ame_sb_icon('hrm'); ?>
    <span class="sb-label"><?php echo htmlspecialchars(t('nav_hrm') === 'nav_hrm' ? 'কর্মী' : t('nav_hrm'), ENT_QUOTES, 'UTF-8'); ?></span>
</a>
<?php endif; ?>

<?php if ($is_admin || has_permission($db, 'm-sales')): ?>
<a href="/modules/sales/pos.php" class="direct-link <?php echo str_contains($script_now, '/modules/sales/pos.php') ? 'active' : ''; ?>">
    <?php echo ame_sb_icon('pos'); ?>
    <span class="sb-label"><?php echo te('nav_smart_sales'); ?></span>
</a>
<?php endif; ?>

<?php if ($is_admin || has_permission($db, 'm-workshop')): ?>
<a href="/modules/workshop/index.php" class="direct-link <?php echo str_contains($script_now, '/modules/workshop/index.php') ? 'active' : ''; ?>">
    <?php echo ame_sb_icon('workshop'); ?>
    <span class="sb-label"><?php echo te('nav_workshop'); ?></span>
</a>
<?php endif; ?>

<?php if ($is_admin || has_permission($db, 'm-inv')): ?>
<a href="/modules/inventory/list.php" class="direct-link <?php echo str_contains($script_now, '/modules/inventory/list.php') ? 'active' : ''; ?>">
    <?php echo ame_sb_icon('inventory'); ?>
    <span class="sb-label"><?php echo te('nav_inventory'); ?></span>
</a>
<?php endif; ?>

<?php if ($is_admin || has_permission($db, 'm-purchase')): ?>
<a href="/modules/purchase/add.php" class="direct-link <?php echo str_contains($script_now, '/modules/purchase/add.php') ? 'active' : ''; ?>">
    <?php echo ame_sb_icon('purchase'); ?>
    <span class="sb-label"><?php echo te('nav_stock_buy'); ?></span>
</a>
<?php endif; ?>

<?php if ($is_admin || has_permission($db, 'm-pulse')): ?>
<a href="/modules/pulse/index.php" class="direct-link <?php echo (str_contains($script_now, '/modules/pulse/') ? 'active' : ''); ?>">
    <?php echo ame_sb_icon('pulse'); ?>
    <span class="sb-label"><?php echo te('nav_pulse'); ?></span>
</a>
<?php endif; ?>

<?php if ($is_admin || has_permission($db, 'm-acc') || has_permission($db, 'm-sales-report')): ?>
<a href="/modules/reports/live_work.php" class="direct-link <?php echo str_contains($script_now, '/modules/reports/live_work.php') ? 'active' : ''; ?>">
    <?php echo ame_sb_icon('live_dash'); ?>
    <span class="sb-label">লাইভ ড্যাশবোর্ড</span>
</a>
<?php endif; ?>

<?php if ($is_admin || has_permission($db, 'm-agents')): ?>
<a href="/modules/agents/index.php" class="direct-link <?php echo (str_contains((string)($_SERVER['SCRIPT_NAME'] ?? ''), '/modules/agents/') ? 'active' : ''); ?>">
    <?php echo ame_sb_icon('agents'); ?>
    <span class="sb-label"><?php echo te('nav_agents'); ?></span>
</a>
<?php endif; ?>

<div class="sb-divider" role="separator"></div>
<p class="sb-quick-label"><?php echo $englishAtlas ? 'Modules' : 'মডিউলসমূহ'; ?></p>

<?php if ($is_admin || has_permission($db, 'm-smart')): ?>
<div class="menu-section">
    <div class="menu-head" onclick="toggleAccordion('m-smart')">
        <span class="sb-head-left"><?php echo ame_sb_icon('smart'); ?> <span class="sb-label"><?php echo te('nav_smart'); ?></span></span>
        <?php echo ame_sb_chevron(); ?>
    </div>
    <div id="m-smart" class="menu-list hidden">
        <a href="/modules/smart/index.php"><?php echo ame_sb_dot('smart', 'nav_smart_dash'); ?> <span class="sb-label"><?php echo te('nav_smart_dash'); ?></span></a>
        <a href="/modules/smart/assistant.php"><?php echo ame_sb_dot('smart', 'nav_smart_assistant'); ?> <span class="sb-label"><?php echo te('nav_smart_assistant'); ?></span></a>
        <a href="/modules/smart/stock.php"><?php echo ame_sb_dot('smart', 'nav_smart_stock'); ?> <span class="sb-label"><?php echo te('nav_smart_stock'); ?></span></a>
        <a href="/modules/smart/purchase.php"><?php echo ame_sb_dot('smart', 'nav_smart_purchase'); ?> <span class="sb-label"><?php echo te('nav_smart_purchase'); ?></span></a>
        <a href="/modules/smart/customers.php"><?php echo ame_sb_dot('smart', 'nav_smart_customers'); ?> <span class="sb-label"><?php echo te('nav_smart_customers'); ?></span></a>
        <a href="/modules/smart/profit.php"><?php echo ame_sb_dot('smart', 'nav_smart_profit'); ?> <span class="sb-label"><?php echo te('nav_smart_profit'); ?></span></a>
        <a href="/modules/smart/calendar.php"><?php echo ame_sb_dot('smart', 'nav_smart_calendar'); ?> <span class="sb-label"><?php echo te('nav_smart_calendar'); ?></span></a>
        <a href="/modules/smart/map.php"><?php echo ame_sb_dot('smart', 'nav_smart_map'); ?> <span class="sb-label"><?php echo te('nav_smart_map'); ?></span></a>
        <a href="/modules/smart/privacy.php"><?php echo ame_sb_dot('smart', 'nav_smart_privacy'); ?> <span class="sb-label"><?php echo te('nav_smart_privacy'); ?></span></a>
    </div>
</div>
<?php endif; ?>

<?php if ($is_admin || has_permission($db, 'm-sales')): ?>
<div class="menu-section">
    <div class="menu-head" onclick="toggleAccordion('m-sales')">
        <span class="sb-head-left"><?php echo ame_sb_icon('sales'); ?> <span class="sb-label"><?php echo te('nav_sales'); ?></span></span>
        <?php echo ame_sb_chevron(); ?>
    </div>
    <div id="m-sales" class="menu-list hidden">
        <a href="/modules/sales/pos.php"><?php echo ame_sb_dot('sales', 'pos_sale'); ?> <span class="sb-label"><?php echo te('nav_pos') ?? 'বিক্রয় কাউন্টার'; ?></span></a>
        <a href="/modules/sales/history.php"><?php echo ame_sb_dot('sales', 'nav_sales_history'); ?> <span class="sb-label"><?php echo te('nav_sales_history'); ?></span></a>
        <?php if ($is_admin || has_permission($db, 'm-sales-report')): ?>
        <a href="/modules/reports/sales_report.php"><?php echo ame_sb_dot('sales', 'nav_sales_report_pro'); ?> <span class="sb-label"><?php echo te('nav_sales_report_pro'); ?></span></a>
        <a href="/modules/reports/live_work.php"><?php echo ame_sb_dot('sales', 'live_dash'); ?> <span class="sb-label">লাইভ ড্যাশবোর্ড</span></a>
        <a href="/modules/reports/day_closing.php"><?php echo ame_sb_dot('sales', 'nav_day_closing'); ?> <span class="sb-label"><?php echo te('nav_day_closing'); ?></span></a>
        <a href="/modules/reports/sales_detailed.php"><?php echo ame_sb_dot('sales', 'nav_sales_detailed'); ?> <span class="sb-label"><?php echo te('nav_sales_detailed'); ?></span></a>
        <a href="/modules/reports/items_report.php"><?php echo ame_sb_dot('sales', 'nav_items_report'); ?> <span class="sb-label"><?php echo te('nav_items_report'); ?></span></a>
        <?php endif; ?>
    </div>
</div>
<?php endif; ?>

<?php if ($is_admin || has_permission($db, 'm-sales-returns')): ?>
<a href="/modules/returns/index.php" class="direct-link <?php echo str_contains($script_now, '/modules/returns/') ? 'active' : ''; ?>">
    <?php echo ame_sb_icon('sale_return'); ?>
    <span class="sb-label"><?php echo te('nav_sale_return'); ?></span>
</a>
<?php endif; ?>

<?php if ($is_admin || has_permission($db, 'm-purchase')): ?>
<div class="menu-section">
    <div class="menu-head" onclick="toggleAccordion('m-purchase')">
        <span class="sb-head-left"><?php echo ame_sb_icon('purchase'); ?> <span class="sb-label"><?php echo te('nav_purchase'); ?></span></span>
        <?php echo ame_sb_chevron(); ?>
    </div>
    <div id="m-purchase" class="menu-list hidden">
        <a href="/modules/purchase/add.php"><?php echo ame_sb_dot('purchase', 'nav_stock_buy'); ?> <span class="sb-label"><?php echo te('nav_stock_buy'); ?></span></a>
        <a href="/modules/inventory/restock_invoice.php"><?php echo ame_sb_dot('purchase', 'nav_restock_invoice'); ?> <span class="sb-label"><?php echo te('nav_product_short_list'); ?></span></a>
        <a href="/modules/inventory/product_stock_list.php"><?php echo ame_sb_dot('purchase', 'nav_product_stock_list'); ?> <span class="sb-label"><?php echo te('nav_product_stock_list'); ?></span></a>
        <a href="/modules/purchase/history.php"><?php echo ame_sb_dot('purchase', 'nav_purchase_hist'); ?> <span class="sb-label"><?php echo te('nav_purchase_hist'); ?></span></a>
        <a href="/modules/reports/purchase_summary.php"><?php echo ame_sb_dot('purchase', 'nav_purchase_report'); ?> <span class="sb-label"><?php echo te('nav_purchase_report'); ?></span></a>
    </div>
</div>
<?php endif; ?>

<?php if ($is_admin || has_permission($db, 'm-purchase-returns')): ?>
<div class="menu-section">
    <div class="menu-head" onclick="toggleAccordion('m-purchase-returns')">
        <span class="sb-head-left"><?php echo ame_sb_icon('purchase_return'); ?> <span class="sb-label"><?php echo te('nav_purchase_return'); ?></span></span>
        <?php echo ame_sb_chevron(); ?>
    </div>
    <div id="m-purchase-returns" class="menu-list hidden">
        <a href="/modules/purchase/returns/dashboard.php"><?php echo ame_sb_dot('purchase_return', 'nav_pr_dash'); ?> <span class="sb-label"><?php echo te('nav_pr_dash'); ?></span></a>
        <a href="/modules/purchase/returns/register.php"><?php echo ame_sb_dot('purchase_return', 'nav_pr_register'); ?> <span class="sb-label"><?php echo te('nav_pr_register'); ?></span></a>
        <a href="/modules/purchase/returns/create.php"><?php echo ame_sb_dot('purchase_return', 'nav_pr_new'); ?> <span class="sb-label"><?php echo te('nav_pr_new'); ?></span></a>
        <a href="/modules/purchase/returns/analytics.php"><?php echo ame_sb_dot('purchase_return', 'nav_pr_report'); ?> <span class="sb-label"><?php echo te('nav_pr_report'); ?></span></a>
    </div>
</div>
<?php endif; ?>

<?php if ($is_admin || has_permission($db, 'm-inv')): ?>
<div class="menu-section">
    <div class="menu-head" onclick="toggleAccordion('m-inv')">
        <span class="sb-head-left"><?php echo ame_sb_icon('inventory'); ?> <span class="sb-label"><?php echo te('nav_inventory'); ?></span></span>
        <?php echo ame_sb_chevron(); ?>
    </div>
    <div id="m-inv" class="menu-list hidden">
        <a href="/modules/inventory/list.php"><?php echo ame_sb_dot('inventory', 'nav_stock_list'); ?> <span class="sb-label"><?php echo te('nav_stock_list'); ?></span></a>
        <a href="/modules/inventory/unit_setup.php"><?php echo ame_sb_dot('inventory', 'unit_setup'); ?> <span class="sb-label"><?php echo ame_l('ইউনিট ও রূপান্তর', 'Units and conversion'); ?></span></a>
        <a href="/modules/inventory/unit_stock.php"><?php echo ame_sb_dot('inventory', 'unit_stock'); ?> <span class="sb-label"><?php echo ame_l('ইউনিট স্টক', 'Unit stock'); ?></span></a>
        <a href="/modules/inventory/restock_invoice.php"><?php echo ame_sb_dot('inventory', 'nav_restock_invoice'); ?> <span class="sb-label"><?php echo te('nav_product_short_list'); ?></span></a>
        <a href="/modules/inventory/product_stock_list.php"><?php echo ame_sb_dot('inventory', 'nav_product_stock_list'); ?> <span class="sb-label"><?php echo te('nav_product_stock_list'); ?></span></a>
        <a href="/modules/inventory/old_battery.php"><?php echo ame_sb_dot('inventory', 'nav_old_battery'); ?> <span class="sb-label"><?php echo te('nav_old_battery'); ?></span></a>
        <a href="/modules/inventory/add_product.php"><?php echo ame_sb_dot('inventory', 'nav_new_product'); ?> <span class="sb-label"><?php echo te('nav_new_product'); ?></span></a>
        <a href="/modules/inventory/categories.php"><?php echo ame_sb_dot('inventory', 'nav_category'); ?> <span class="sb-label"><?php echo te('nav_category'); ?></span></a>
        <a href="/modules/inventory/brands.php"><?php echo ame_sb_dot('inventory', 'nav_brand'); ?> <span class="sb-label"><?php echo te('nav_brand'); ?></span></a>
        <a href="/modules/inventory/barcode.php"><?php echo ame_sb_dot('inventory', 'nav_barcode'); ?> <span class="sb-label"><?php echo te('nav_barcode'); ?></span></a>
        <a href="/modules/inventory/damage.php"><?php echo ame_sb_dot('inventory', 'nav_damaged'); ?> <span class="sb-label"><?php echo te('nav_damaged'); ?></span></a>
        <a href="/modules/inventory/stock_report.php"><?php echo ame_sb_dot('inventory', 'nav_stock_now'); ?> <span class="sb-label"><?php echo te('nav_stock_now'); ?></span></a>
        <a href="/modules/reports/valuation.php"><?php echo ame_sb_dot('inventory', 'nav_stock_value'); ?> <span class="sb-label"><?php echo te('nav_stock_value'); ?></span></a>
        <a href="/modules/reports/stock_ledger.php"><?php echo ame_sb_dot('inventory', 'nav_stock_ledger'); ?> <span class="sb-label"><?php echo te('nav_stock_ledger'); ?></span></a>
        <a href="/modules/reports/stock_movement_analysis.php"><?php echo ame_sb_dot('inventory', 'nav_stock_move'); ?> <span class="sb-label"><?php echo te('nav_stock_move'); ?></span></a>
        <a href="/modules/reports/product_performance.php"><?php echo ame_sb_dot('inventory', 'nav_product_perf'); ?> <span class="sb-label"><?php echo te('nav_product_perf'); ?></span></a>
        <a href="/modules/inventory/transfer.php"><?php echo ame_sb_dot('inventory', 'nav_stock_transfer'); ?> <span class="sb-label"><?php echo te('nav_stock_transfer'); ?></span></a>
        <a href="/modules/inventory/stock_count.php"><?php echo ame_sb_dot('inventory', 'nav_stock_count'); ?> <span class="sb-label"><?php echo te('nav_stock_count'); ?></span></a>
    </div>
</div>
<?php endif; ?>

<?php if ($is_admin || has_permission($db, 'm-workshop')): ?>
<div class="menu-section">
    <div class="menu-head" onclick="toggleAccordion('m-workshop')">
        <span class="sb-head-left"><?php echo ame_sb_icon('workshop'); ?> <span class="sb-label"><?php echo te('nav_workshop'); ?></span></span>
        <?php echo ame_sb_chevron(); ?>
    </div>
    <div id="m-workshop" class="menu-list hidden">
        <a href="/modules/workshop/index.php"><?php echo ame_sb_dot('workshop', 'nav_ws_dash'); ?> <span class="sb-label"><?php echo te('nav_ws_dash'); ?></span></a>
        <a href="/modules/workshop/job_new.php"><?php echo ame_sb_dot('workshop', 'nav_ws_new'); ?> <span class="sb-label"><?php echo te('nav_ws_new'); ?></span></a>
        <a href="/modules/workshop/machines.php"><?php echo ame_sb_dot('workshop', 'nav_ws_machines'); ?> <span class="sb-label"><?php echo te('nav_ws_machines'); ?></span></a>
        <a href="/modules/workshop/parts_finder.php"><?php echo ame_sb_dot('workshop', 'nav_ws_finder'); ?> <span class="sb-label"><?php echo te('nav_ws_finder'); ?></span></a>
        <a href="/modules/workshop/needs.php"><?php echo ame_sb_dot('workshop', 'nav_ws_needs'); ?> <span class="sb-label"><?php echo te('nav_ws_needs'); ?></span></a>
        <a href="/modules/workshop/dues.php"><?php echo ame_sb_dot('workshop', 'nav_ws_dues'); ?> <span class="sb-label"><?php echo te('nav_ws_dues'); ?></span></a>
        <a href="/modules/workshop/quotes.php"><?php echo ame_sb_dot('workshop', 'nav_ws_quotes'); ?> <span class="sb-label"><?php echo te('nav_ws_quotes'); ?></span></a>
        <a href="/modules/workshop/serials.php"><?php echo ame_sb_dot('workshop', 'nav_ws_serials'); ?> <span class="sb-label"><?php echo te('nav_ws_serials'); ?></span></a>
    </div>
</div>
<?php endif; ?>

<?php if ($is_admin || has_permission($db, 'm-customers')): ?>
<div class="menu-section">
    <div class="menu-head" onclick="toggleAccordion('m-customers')">
        <span class="sb-head-left"><?php echo ame_sb_icon('customers'); ?> <span class="sb-label"><?php echo te('nav_customers'); ?></span></span>
        <?php echo ame_sb_chevron(); ?>
    </div>
    <div id="m-customers" class="menu-list hidden">
        <a href="/modules/customers/index.php"><?php echo ame_sb_dot('customers', 'nav_cust_list'); ?> <span class="sb-label"><?php echo te('nav_cust_list'); ?></span></a>
        <a href="/modules/customers/add_customer.php"><?php echo ame_sb_dot('customers', 'nav_cust_new'); ?> <span class="sb-label"><?php echo te('nav_cust_new'); ?></span></a>
        <a href="/modules/customers/payment-receive.php"><?php echo ame_sb_dot('customers', 'nav_cust_pay'); ?> <span class="sb-label"><?php echo te('nav_cust_pay'); ?></span></a>
        <a href="/modules/customers/withdraw.php"><?php echo ame_sb_dot('customers', 'nav_cust_withdraw'); ?> <span class="sb-label"><?php echo te('nav_cust_withdraw'); ?></span></a>
        <a href="/modules/customers/actions/payments-list.php"><?php echo ame_sb_dot('customers', 'nav_cust_pay_list'); ?> <span class="sb-label"><?php echo te('nav_cust_pay_list'); ?></span></a>
        <a href="/modules/customers/ledger.php"><?php echo ame_sb_dot('customers', 'nav_cust_ledger'); ?> <span class="sb-label"><?php echo te('nav_cust_ledger'); ?></span></a>
        <a href="/modules/customers/hire/index.php"><?php echo ame_sb_dot('customers', 'nav_cust_hire'); ?> <span class="sb-label"><?php echo te('nav_cust_hire'); ?></span></a>
        <a href="/modules/customers/due-reminder.php"><?php echo ame_sb_dot('customers', 'nav_cust_due'); ?> <span class="sb-label">বকেয়া নোটিফিকেশন · অন/অফ</span></a>
        <a href="/modules/customers/actions/payment-status.php"><?php echo ame_sb_dot('customers', 'nav_cust_status'); ?> <span class="sb-label"><?php echo te('nav_cust_status'); ?></span></a>
        <a href="/modules/customers/customer-areas.php"><?php echo ame_sb_dot('customers', 'nav_cust_area'); ?> <span class="sb-label"><?php echo te('nav_cust_area'); ?></span></a>
        <a href="/modules/customers/customer-groups.php"><?php echo ame_sb_dot('customers', 'nav_cust_group'); ?> <span class="sb-label"><?php echo te('nav_cust_group'); ?></span></a>
        <a href="/modules/reports/receivable_ageing.php"><?php echo ame_sb_dot('customers', 'nav_cust_ageing'); ?> <span class="sb-label"><?php echo te('nav_cust_ageing'); ?></span></a>
    </div>
</div>
<?php endif; ?>

<?php if ($is_admin || has_permission($db, 'm-shop-rent')): ?>
<div class="menu-section">
    <div class="menu-head" onclick="toggleAccordion('m-shop-rent')">
        <span class="sb-head-left"><?php echo ame_sb_icon('shop_rent'); ?> <span class="sb-label"><?php echo te('nav_shop_rent'); ?></span></span>
        <?php echo ame_sb_chevron(); ?>
    </div>
    <div id="m-shop-rent" class="menu-list hidden">
        <a href="/modules/shop_rent/index.php"><?php echo ame_sb_dot('shop_rent', 'nav_shop_rent_desk'); ?> <span class="sb-label"><?php echo te('nav_shop_rent_desk'); ?></span></a>
        <a href="/modules/shop_rent/shop.php"><?php echo ame_sb_dot('shop_rent', 'nav_shop_rent_new'); ?> <span class="sb-label"><?php echo te('nav_shop_rent_new'); ?></span></a>
        <a href="/modules/shop_rent/pay.php"><?php echo ame_sb_dot('shop_rent', 'nav_shop_rent_pay'); ?> <span class="sb-label"><?php echo te('nav_shop_rent_pay'); ?></span></a>
        <a href="/modules/shop_rent/locker.php"><?php echo ame_sb_dot('shop_rent', 'nav_shop_rent_docs'); ?> <span class="sb-label"><?php echo te('nav_shop_rent_docs'); ?></span></a>
        <a href="/modules/shop_rent/statement.php"><?php echo ame_sb_dot('shop_rent', 'nav_shop_rent_statement'); ?> <span class="sb-label"><?php echo te('nav_shop_rent_statement'); ?></span></a>
    </div>
</div>
<?php endif; ?>

<?php if ($is_admin || has_permission($db, 'm-suppliers')): ?>
<div class="menu-section">
    <div class="menu-head" onclick="toggleAccordion('m-suppliers')">
        <span class="sb-head-left"><?php echo ame_sb_icon('suppliers'); ?> <span class="sb-label"><?php echo te('nav_suppliers'); ?></span></span>
        <?php echo ame_sb_chevron(); ?>
    </div>
    <div id="m-suppliers" class="menu-list hidden">
        <a href="/modules/suppliers/dashboard.php"><?php echo ame_sb_dot('suppliers', 'nav_sup_dashboard'); ?> <span class="sb-label"><?php echo te('nav_sup_dashboard'); ?></span></a>
        <a href="/modules/suppliers/list.php"><?php echo ame_sb_dot('suppliers', 'nav_sup_list'); ?> <span class="sb-label"><?php echo te('nav_sup_list'); ?></span></a>
        <a href="/modules/suppliers/profile.php?id=0"><?php echo ame_sb_dot('suppliers', 'nav_sup_new'); ?> <span class="sb-label"><?php echo te('nav_sup_new'); ?></span></a>
        <a href="/modules/suppliers/pay.php"><?php echo ame_sb_dot('suppliers', 'nav_sup_pay'); ?> <span class="sb-label"><?php echo te('nav_sup_pay'); ?></span></a>
        <a href="/modules/suppliers/payments-list.php"><?php echo ame_sb_dot('suppliers', 'nav_sup_pay_list'); ?> <span class="sb-label"><?php echo te('nav_sup_pay_list'); ?></span></a>
        <a href="/modules/suppliers/ledger.php"><?php echo ame_sb_dot('suppliers', 'nav_sup_ledger'); ?> <span class="sb-label"><?php echo te('nav_sup_ledger'); ?></span></a>
        <a href="/modules/suppliers/statement.php"><?php echo ame_sb_dot('suppliers', 'nav_sup_statement'); ?> <span class="sb-label"><?php echo te('nav_sup_statement'); ?></span></a>
        <a href="/modules/reports/payable_ageing.php"><?php echo ame_sb_dot('suppliers', 'nav_sup_ageing'); ?> <span class="sb-label"><?php echo te('nav_sup_ageing'); ?></span></a>
        <?php if ($is_admin): ?>
        <a href="/modules/suppliers/sign_check.php"><?php echo ame_sb_dot('suppliers', 'verify_sign'); ?> <span class="sb-label">সাপ্লায়ার চিহ্ন যাচাই</span></a>
        <a href="/modules/suppliers/balance_guard.php"><?php echo ame_sb_dot('suppliers', 'lock_guard'); ?> <span class="sb-label">ব্যালেন্স পাহারা (লক)</span></a>
        <?php endif; ?>
    </div>
</div>
<?php endif; ?>

<?php if ($is_admin || has_permission($db, 'm-transactions')): ?>
<div class="menu-section">
    <div class="menu-head" onclick="toggleAccordion('m-transactions')">
        <span class="sb-head-left"><?php echo ame_sb_icon('transactions'); ?> <span class="sb-label"><?php echo te('nav_transactions'); ?></span></span>
        <?php echo ame_sb_chevron(); ?>
    </div>
    <div id="m-transactions" class="menu-list hidden">
        <a href="/modules/accounts/daily_audit.php"><?php echo ame_sb_dot('transactions', 'nav_daily_audit'); ?> <span class="sb-label"><?php echo te('nav_daily_audit'); ?></span></a>
        <a href="/modules/accounts/categories.php"><?php echo ame_sb_dot('transactions', 'nav_txn_type'); ?> <span class="sb-label"><?php echo te('nav_txn_type'); ?></span></a>
        <a href="/modules/accounts/finance_dashboard.php"><?php echo ame_sb_dot('transactions', 'nav_my_finance'); ?> <span class="sb-label"><?php echo te('nav_my_finance'); ?></span></a>
        <a href="/modules/accounts/add_transaction.php"><?php echo ame_sb_dot('transactions', 'nav_txn_general'); ?> <span class="sb-label"><?php echo te('nav_txn_general'); ?></span></a>
        <a href="/modules/accounts/receive.php"><?php echo ame_sb_dot('transactions', 'nav_txn_receive'); ?> <span class="sb-label"><?php echo te('nav_txn_receive'); ?></span></a>
        <a href="/modules/accounts/family_members.php"><?php echo ame_sb_dot('transactions', 'nav_txn_family'); ?> <span class="sb-label"><?php echo te('nav_txn_family'); ?></span></a>
        <a href="/modules/accounts/list.php"><?php echo ame_sb_dot('transactions', 'nav_txn_accounts'); ?> <span class="sb-label"><?php echo te('nav_txn_accounts'); ?></span></a>
        <a href="/modules/accounts/transfer.php"><?php echo ame_sb_dot('transactions', 'nav_txn_transfer'); ?> <span class="sb-label"><?php echo te('nav_txn_transfer'); ?></span></a>
        <a href="/modules/accounts/cash_book.php"><?php echo ame_sb_dot('transactions', 'nav_txn_all'); ?> <span class="sb-label"><?php echo te('nav_txn_all'); ?></span></a>
        <a href="/modules/reports/cash_bank_summary.php"><?php echo ame_sb_dot('transactions', 'nav_cash_bank'); ?> <span class="sb-label"><?php echo te('nav_cash_bank'); ?></span></a>
        <a href="/modules/reports/finance_summary.php"><?php echo ame_sb_dot('transactions', 'nav_income_exp'); ?> <span class="sb-label"><?php echo te('nav_income_exp'); ?></span></a>
    </div>
</div>
<?php endif; ?>

<?php if ($is_admin || has_permission($db, 'm-acc')): ?>
<div class="menu-section">
    <div class="menu-head" onclick="toggleAccordion('m-acc')">
        <span class="sb-head-left"><?php echo ame_sb_icon('accounts'); ?> <span class="sb-label"><?php echo te('nav_accounts'); ?></span></span>
        <?php echo ame_sb_chevron(); ?>
    </div>
    <div id="m-acc" class="menu-list hidden">
        <a href="/modules/accounts/daily_audit.php"><?php echo ame_sb_dot('accounts', 'nav_daily_audit'); ?> <span class="sb-label"><?php echo te('nav_daily_audit'); ?></span></a>
        <a href="/modules/accounts/bank_statement.php"><?php echo ame_sb_dot('accounts', 'nav_bank_statement'); ?> <span class="sb-label"><?php echo te('nav_bank_statement'); ?></span></a>
        <a href="/modules/accounts/net_profit_report.php"><?php echo ame_sb_dot('accounts', 'nav_net_pl'); ?> <span class="sb-label"><?php echo te('nav_net_pl'); ?></span></a>
        <a href="/modules/accounts/vat_tax_summary.php"><?php echo ame_sb_dot('accounts', 'nav_vat'); ?> <span class="sb-label"><?php echo te('nav_vat'); ?></span></a>
    </div>
</div>
<a href="/modules/accounts/partner_central_dashboard.php" class="direct-link <?php echo str_contains($script_now, '/modules/accounts/partner_central_dashboard.php') ? 'active' : ''; ?>">
    <?php echo ame_sb_icon('partnership'); ?>
    <span class="sb-label"><?php echo ame_l('পার্টনারশিপ ড্যাশবোর্ড', 'Partnership dashboard'); ?></span>
</a>
<?php endif; ?>

<?php if ($is_admin || has_permission($db, 'm-bloan')): ?>
<a href="/modules/bloan/desk.php" class="direct-link <?php echo str_contains($script_now, '/modules/bloan/desk.php') ? 'active' : ''; ?>">
    <?php echo ame_sb_icon('loans'); ?>
    <span class="sb-label"><?php echo ame_l('ব্যবসার ঋণ', 'Business Loan'); ?></span>
</a>
<?php endif; ?>

<?php if ($is_admin || has_permission($db, 'm-warranty')): ?>
<div class="menu-section">
    <div class="menu-head" onclick="toggleAccordion('m-warranty')">
        <span class="sb-head-left"><?php echo ame_sb_icon('warranty'); ?> <span class="sb-label"><?php echo te('nav_warranty'); ?></span></span>
        <?php echo ame_sb_chevron(); ?>
    </div>
    <div id="m-warranty" class="menu-list hidden">
        <a href="/modules/reports/warranty.php"><?php echo ame_sb_dot('warranty', 'nav_warranty_search'); ?> <span class="sb-label"><?php echo te('nav_warranty_search'); ?></span></a>
        <a href="/modules/reports/warranty_report.php"><?php echo ame_sb_dot('warranty', 'nav_warranty_report'); ?> <span class="sb-label"><?php echo te('nav_warranty_report'); ?></span></a>
    </div>
</div>
<?php endif; ?>

<?php if ($is_admin || has_permission($db, 'm-reports')): ?>
<div class="menu-section">
    <div class="menu-head" onclick="toggleAccordion('m-reports')">
        <span class="sb-head-left"><?php echo ame_sb_icon('reports'); ?> <span class="sb-label"><?php echo te('nav_reports'); ?></span></span>
        <?php echo ame_sb_chevron(); ?>
    </div>
    <div id="m-reports" class="menu-list hidden">
        <a href="/modules/reports/live_work.php"><?php echo ame_sb_dot('reports', 'live_dash'); ?> <span class="sb-label">লাইভ ড্যাশবোর্ড</span></a>
        <a href="/modules/reports/index.php"><?php echo ame_sb_dot('reports', 'nav_report_dash'); ?> <span class="sb-label"><?php echo te('nav_report_dash'); ?></span></a>
    </div>
</div>
<?php endif; ?>

<?php if ($is_admin || has_permission($db, 'm-family')): ?>
<div class="menu-section">
    <div class="menu-head" onclick="toggleAccordion('m-family')">
        <span class="sb-head-left"><?php echo ame_sb_icon('family'); ?> <span class="sb-label"><?php echo te('nav_family'); ?></span></span>
        <?php echo ame_sb_chevron(); ?>
    </div>
    <div id="m-family" class="menu-list hidden">
        <a href="/modules/family/index.php"><?php echo ame_sb_family_icon('dash'); ?> <span class="sb-label"><?php echo te('nav_family_dash'); ?></span></a>
        <a href="/modules/family/members.php"><?php echo ame_sb_family_icon('members'); ?> <span class="sb-label"><?php echo te('nav_family_members'); ?></span></a>
        <a href="/modules/family/contacts.php"><?php echo ame_sb_family_icon('contacts'); ?> <span class="sb-label"><?php echo te('nav_family_contacts'); ?></span></a>
        <a href="/modules/family/doctors.php"><?php echo ame_sb_family_icon('health'); ?> <span class="sb-label"><?php echo te('nav_family_health'); ?></span></a>
        <a href="/modules/family/shopping.php"><?php echo ame_sb_family_icon('shop'); ?> <span class="sb-label"><?php echo te('nav_family_shop'); ?></span></a>
        <a href="/modules/family/calendar.php"><?php echo ame_sb_family_icon('cal'); ?> <span class="sb-label"><?php echo te('nav_family_cal'); ?></span></a>
    </div>
</div>
<?php endif; ?>

<?php if ($is_admin || has_permission($db, 'm-others')): ?>
<div class="menu-section">
    <div class="menu-head" onclick="toggleAccordion('m-others')">
        <span class="sb-head-left"><?php echo ame_sb_icon('others'); ?> <span class="sb-label"><?php echo te('nav_others'); ?></span></span>
        <?php echo ame_sb_chevron(); ?>
    </div>
    <div id="m-others" class="menu-list hidden">
        <a href="/modules/contacts/list.php"><?php echo ame_sb_dot('others', 'nav_contacts'); ?> <span class="sb-label"><?php echo te('nav_contacts'); ?></span></a>
    </div>
</div>
<?php endif; ?>

<?php if ($is_admin || has_permission($db, 'm-ticker') || has_permission($db, 'm-settings')): ?>
<div class="menu-section">
    <div class="menu-head" onclick="toggleAccordion('m-ticker')">
        <span class="sb-head-left"><?php echo ame_sb_icon('ticker'); ?> <span class="sb-label"><?php echo te('nav_ticker'); ?></span></span>
        <?php echo ame_sb_chevron(); ?>
    </div>
    <div id="m-ticker" class="menu-list hidden">
        <a href="/modules/settings/scrolling_text.php"><?php echo ame_sb_dot('ticker', 'nav_ticker_edit'); ?> <span class="sb-label"><?php echo te('nav_ticker_edit'); ?></span></a>
        <a href="/modules/settings/scrolling_text.php"><?php echo ame_sb_dot('ticker', 'nav_icon_pack'); ?> <span class="sb-label"><?php echo te('nav_icon_pack'); ?></span></a>
    </div>
</div>
<?php endif; ?>

<?php if ($is_admin || has_permission($db, 'm-countdown') || has_permission($db, 'm-settings')): ?>
<div class="menu-section">
    <div class="menu-head" onclick="toggleAccordion('m-countdown')">
        <span class="sb-head-left"><?php echo ame_sb_icon('countdown'); ?> <span class="sb-label"><?php echo te('nav_countdown'); ?></span></span>
        <?php echo ame_sb_chevron(); ?>
    </div>
    <div id="m-countdown" class="menu-list hidden">
        <a href="/modules/settings/countdown.php"><?php echo ame_sb_dot('countdown', 'nav_countdown_edit'); ?> <span class="sb-label"><?php echo te('nav_countdown_edit'); ?></span></a>
        <a href="/modules/settings/countdown.php"><?php echo ame_sb_dot('countdown', 'nav_icon_pack'); ?> <span class="sb-label"><?php echo te('nav_icon_pack'); ?></span></a>
    </div>
</div>
<?php endif; ?>

<?php if ($is_admin || has_permission($db, 'm-settings')): ?>
<div class="sb-divider" role="separator"></div>
<p class="sb-quick-label"><?php echo $englishAtlas ? 'System' : 'সিস্টেম ও সেটিংস'; ?></p>

<div class="menu-section">
    <div class="menu-head" onclick="toggleAccordion('m-settings')">
        <span class="sb-head-left"><?php echo ame_sb_icon('settings'); ?> <span class="sb-label"><?php echo te('nav_settings'); ?></span></span>
        <?php echo ame_sb_chevron(); ?>
    </div>
    <div id="m-settings" class="menu-list hidden">
        <?php
        $ame_pct_on = 0;
        if (isset($db) && $db instanceof mysqli) {
            if (!function_exists('get_invoice_settings') && is_file(__DIR__ . '/../includes/invoice_functions.php')) {
                require_once __DIR__ . '/../includes/invoice_functions.php';
            }
            if (function_exists('get_invoice_settings')) {
                try {
                    $ame_pct_set = get_invoice_settings($db);
                    $ame_pct_on = !empty($ame_pct_set['pos_discount_auto']) ? 1 : 0;
                } catch (Throwable $e) {
                    $ame_pct_on = 0;
                }
            }
        }
        ?>
        <div class="sb-pct-card<?php echo $ame_pct_on ? ' is-on' : ' is-off'; ?>">
            <span class="sb-sub-icon sb-sub-icon-chip sb-sub-icon-chip-lg" aria-hidden="true" style="--chip-color:#2563EB;--chip-bg:rgba(37,99,235,0.10);--chip-border:rgba(37,99,235,0.18);">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"><circle cx="7" cy="7" r="2.2"/><circle cx="17" cy="17" r="2.2"/><path d="M18 6L6 18"/></svg>
            </span>
            <span class="sb-pct-copy">
                <strong>ছাড় পার্সেন্ট</strong>
                <small><?php echo $ame_pct_on ? 'চালু — প্রতি বিক্রয়ে ১২% অটো মাইনাস' : 'বন্ধ — চালু করলে প্রতি বিক্রয়ে ১২% অটো মাইনাস'; ?></small>
            </span>
            <span class="sb-pct-actions" role="group" aria-label="ছাড় পার্সেন্ট চালু বা বন্ধ">
                <form method="post" action="/modules/settings/discount_switch.php">
                    <?php echo function_exists('csrf_field') ? csrf_field() : ''; ?>
                    <input type="hidden" name="pos_discount_auto" value="1">
                    <button type="submit" class="sb-pct-pill<?php echo $ame_pct_on ? ' is-pick' : ''; ?>" aria-pressed="<?php echo $ame_pct_on ? 'true' : 'false'; ?>" title="চালু করলে প্রতি বিক্রয়ে শতকরা ১২% অটো মাইনাস হয়, যতক্ষণ না এখান থেকে বন্ধ করা হয়">চালু</button>
                </form>
                <form method="post" action="/modules/settings/discount_switch.php">
                    <?php echo function_exists('csrf_field') ? csrf_field() : ''; ?>
                    <input type="hidden" name="pos_discount_auto" value="0">
                    <button type="submit" class="sb-pct-pill<?php echo $ame_pct_on ? '' : ' is-pick'; ?>" aria-pressed="<?php echo $ame_pct_on ? 'false' : 'true'; ?>" title="বন্ধ করলে বিক্রয় থেকে লক পার্সেন্ট চলে যাবে">বন্ধ</button>
                </form>
            </span>
        </div>
        <a href="/modules/settings/file_atlas.php" class="sb-atlas-open" title="<?php echo htmlspecialchars($englishAtlas ? 'File atlas — what each file does' : 'ফাইল খাতা — কোন ফাইলে কী কাজ', ENT_QUOTES, 'UTF-8'); ?>">
            <?php echo ame_sb_settings_icon('atlas', true); ?>
            <span class="sb-theme-copy">
                <strong><?php echo $englishAtlas ? 'File atlas' : 'ফাইল খাতা'; ?></strong>
                <small><?php echo $englishAtlas ? 'What every folder and file does' : 'কোন ফোল্ডারে কী কাজ, কোন ফাইলে কী কাজ'; ?></small>
            </span>
        </a>
        <a href="/modules/settings/theme.php" class="sb-theme-open" title="<?php echo te('vd_menu_hint'); ?>">
            <?php echo ame_sb_settings_icon('theme', true); ?>
            <span class="sb-theme-copy">
                <strong><?php echo te('nav_theme_color'); ?></strong>
                <small><?php echo te('vd_menu_hint'); ?></small>
            </span>
        </a>
        <a href="/modules/settings/dashboard_settings.php"><?php echo ame_sb_settings_icon('shop_info'); ?> <span class="sb-label"><?php echo te('nav_shop_info'); ?></span></a>
        <a href="/modules/settings/international_standards.php"><?php echo ame_sb_settings_icon('standards'); ?> <span class="sb-label">আন্তর্জাতিক মান</span></a>
        <a href="/modules/settings/pos_title.php"><?php echo ame_sb_settings_icon('pos_title'); ?> <span class="sb-label"><?php echo te('nav_pos_title'); ?></span></a>
        <a href="/modules/settings/layout_designer.php" class="sb-accent-link"><?php echo ame_sb_settings_icon('layout'); ?> <span class="sb-label"><?php echo current_lang() === 'en' ? 'Layout Design' : 'লেআউট ডিজাইন'; ?></span></a>
        <a href="/modules/settings/text_style.php" class="sb-accent-link"><?php echo ame_sb_settings_icon('typography'); ?> <span class="sb-label"><?php echo current_lang() === 'en' ? 'Page text size & color' : 'লেখা বড় ছোট ও রঙ'; ?></span></a>
        <a href="/modules/settings/stores.php"><?php echo ame_sb_settings_icon('stores'); ?> <span class="sb-label"><?php echo te('nav_stores'); ?></span></a>
        <a href="/modules/settings/scrolling_text.php"><?php echo ame_sb_settings_icon('ticker'); ?> <span class="sb-label"><?php echo te('nav_ticker'); ?></span></a>
        <a href="/modules/settings/countdown.php"><?php echo ame_sb_settings_icon('countdown'); ?> <span class="sb-label"><?php echo te('nav_countdown'); ?></span></a>
        <a href="/modules/settings/banners.php"><?php echo ame_sb_settings_icon('banners'); ?> <span class="sb-label"><?php echo te('nav_home_banner'); ?></span></a>
        <a href="/modules/settings/trust.php"><?php echo ame_sb_settings_icon('trust'); ?> <span class="sb-label"><?php echo te('nav_trust'); ?></span></a>
        <a href="/modules/provenance/index.php"><?php echo ame_sb_settings_icon('provenance'); ?> <span class="sb-label"><?php echo te('nav_provenance'); ?></span></a>
        <a href="/modules/settings/invoice_template.php"><?php echo ame_sb_settings_icon('invoice'); ?> <span class="sb-label"><?php echo te('nav_invoice_tpl'); ?></span></a>
        <a href="/modules/settings/super_admin.php" class="sb-accent-link"><?php echo ame_sb_settings_icon('super_admin'); ?> <span class="sb-label">সুপার অ্যাডমিন</span></a>
        <a href="/modules/settings/role_control.php" class="sb-accent-link"><?php echo ame_sb_settings_icon('role_control'); ?> <span class="sb-label">রোল কন্ট্রোল</span></a>
        <a href="/modules/settings/users.php"><?php echo ame_sb_settings_icon('user_list'); ?> <span class="sb-label"><?php echo te('nav_user_list'); ?></span></a>
        <a href="/modules/settings/user_add.php"><?php echo ame_sb_settings_icon('user_new'); ?> <span class="sb-label"><?php echo te('nav_user_new'); ?></span></a>
        <a href="/modules/settings/role_permissions.php"><?php echo ame_sb_settings_icon('user_perm'); ?> <span class="sb-label"><?php echo te('nav_user_perm'); ?></span></a>
        <a href="/modules/settings/sms_config.php"><?php echo ame_sb_settings_icon('sms_setup'); ?> <span class="sb-label"><?php echo te('nav_sms_setup'); ?></span></a>
        <a href="/modules/settings/sms_log.php"><?php echo ame_sb_settings_icon('sms_log'); ?> <span class="sb-label"><?php echo te('nav_sms_log'); ?></span></a>
        <a href="/modules/reports/live_work.php"><?php echo ame_sb_settings_icon('activity'); ?> <span class="sb-label">লাইভ ড্যাশবোর্ড</span></a>
        <a href="/modules/settings/activity_logs.php"><?php echo ame_sb_settings_icon('activity'); ?> <span class="sb-label"><?php echo te('nav_activity'); ?></span></a>
        <a href="/modules/reports/audit_trail.php"><?php echo ame_sb_settings_icon('audit'); ?> <span class="sb-label"><?php echo te('nav_audit'); ?></span></a>
        <a href="/modules/settings/speed_system.php"><?php echo ame_sb_settings_icon('health'); ?> <span class="sb-label">স্পিড সিস্টেম</span></a>
        <a href="/modules/settings/project_care.php"><?php echo ame_sb_settings_icon('project_care'); ?> <span class="sb-label">প্রজেক্ট রক্ষা</span></a>
        <a href="/modules/settings/money_guard.php"><?php echo ame_sb_settings_icon('money_guard'); ?> <span class="sb-label">টাকা মিল</span></a>
        <a href="/modules/settings/system_health.php"><?php echo ame_sb_settings_icon('health'); ?> <span class="sb-label"><?php echo te('nav_health'); ?></span></a>
        <a href="/modules/settings/backup.php"><?php echo ame_sb_settings_icon('backup'); ?> <span class="sb-label"><?php echo te('nav_backup'); ?></span></a>
        <a href="/modules/settings/lang_settings.php"><?php echo ame_sb_settings_icon('lang'); ?> <span class="sb-label"><?php echo te('nav_lang'); ?></span></a>
        <?php if (env_flag_enabled('AME_ENABLE_MIGRATION_TOOLS')): ?>
        <a href="/import.php"><?php echo ame_sb_settings_icon('db_import'); ?> <span class="sb-label">ডাটাবেজ ইনপুট</span></a>
        <?php endif; ?>
        <a href="/modules/settings/tools.php"><?php echo ame_sb_settings_icon('tools'); ?> <span class="sb-label"><?php echo te('nav_tools'); ?></span></a>
        <a href="/modules/settings/change_password.php"><?php echo ame_sb_settings_icon('password'); ?> <span class="sb-label"><?php echo te('nav_password'); ?></span></a>
        <a href="/modules/settings/profile.php"><?php echo ame_sb_settings_icon('profile'); ?> <span class="sb-label"><?php echo te('nav_profile'); ?></span></a>
        <a href="/modules/settings/about.php"><?php echo ame_sb_settings_icon('about'); ?> <span class="sb-label"><?php echo te('nav_about'); ?></span></a>
    </div>
</div>
<?php endif; ?>

<div class="sb-divider" role="separator"></div>
<a href="/logout.php" class="direct-link sb-logout-link">
    <?php echo ame_sb_icon('logout'); ?>
    <span class="sb-label"><?php echo te('nav_logout'); ?></span>
</a>