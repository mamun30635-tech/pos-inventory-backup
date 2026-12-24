<?php
require_once __DIR__ . '/../../../includes/config.php';
require_once __DIR__ . '/../../../includes/return_v2_functions.php';
require_once __DIR__ . '/../sales_return_module.php';
ensure_return_v2_schema($db);
require __DIR__ . '/unified_dashboard.php';
exit;
$workspaceTabs = ['quick', 'invoice', 'manual', 'exchange'];
$requestedTab = $_GET['tab'] ?? '';
$requestedWorkspaceTab = is_string($requestedTab) ? $requestedTab : '';
$showWorkspace = in_array($requestedWorkspaceTab, $workspaceTabs, true);
include __DIR__ . '/../../../partials/header.php';
ame_sales_return_include_nav($showWorkspace ? $requestedWorkspaceTab : 'dashboard');
?>
<?php

$today = date('Y-m-d');

function safe_count($db, $sql, $params = [], $types = '') {
    try {
        if ($types) {
            $stmt = $db->prepare($sql);
            $stmt->bind_param($types, ...$params);
            $stmt->execute();
            $row = $stmt->get_result()->fetch_assoc();
        } else {
            $row = $db->query($sql)->fetch_assoc();
        }
        return $row;
    } catch (Throwable $e) {
        error_log('Return dashboard query failed: ' . $e->getMessage());
        return [];
    }
}

$today_returns = safe_count($db, "SELECT COUNT(*) c FROM sale_returns_v2 WHERE DATE(created_at) = ?", [$today], 's')['c'] ?? 0;
$wholesale_returns = safe_count($db, "SELECT COUNT(*) c FROM sale_returns_v2 WHERE sales_type = 'wholesale' AND DATE(created_at) = ?", [$today], 's')['c'] ?? 0;
$retail_returns = safe_count($db, "SELECT COUNT(*) c FROM sale_returns_v2 WHERE sales_type = 'retail' AND DATE(created_at) = ?", [$today], 's')['c'] ?? 0;
$exchanges_today = safe_count($db, "SELECT COUNT(*) c FROM sale_returns_v2 WHERE return_type = 'exchange' AND DATE(created_at) = ?", [$today], 's')['c'] ?? 0;

$total_return_amount = safe_count($db, "SELECT COALESCE(SUM(return_amount),0) c FROM sale_returns_v2 WHERE status IN ('approved','completed') AND DATE(created_at) = ?", [$today], 's')['c'] ?? 0;
$total_refund = safe_count($db, "SELECT COALESCE(SUM(ABS(customer_adjustment)),0) c FROM sale_returns_v2 WHERE customer_adjustment < 0 AND status IN ('approved','completed')")['c'] ?? 0;
$receivable_adjustment = safe_count($db, "SELECT COALESCE(SUM(return_amount),0) c FROM sale_returns_v2 WHERE status = 'completed' AND customer_id IS NOT NULL")['c'] ?? 0;
$pending_approvals = safe_count($db, "SELECT COUNT(*) c FROM sale_returns_v2 WHERE status = 'pending_approval'")['c'] ?? 0;

$recent_result = $db->query(
    "SELECT * FROM sale_returns_v2 ORDER BY id DESC LIMIT 8"
);
$recent = $recent_result ? $recent_result->fetch_all(MYSQLI_ASSOC) : [];

$status_meta = [
    'draft' => ['label' => 'খসড়া', 'bg' => '#E2E8F0', 'color' => '#1E293B'],
    'pending_approval' => ['label' => 'অনুমোদনের অপেক্ষায়', 'bg' => '#FFEDD5', 'color' => '#9A3412'],
    'approved' => ['label' => 'অনুমোদিত', 'bg' => '#DBEAFE', 'color' => '#1E40AF'],
    'completed' => ['label' => 'সম্পন্ন', 'bg' => '#DCFCE7', 'color' => '#166534'],
    'cancelled' => ['label' => 'বাতিল', 'bg' => '#FEE2E2', 'color' => '#991B1B'],
];
?>
<div id="rd-dashboard" class="rv2-dashboard" <?php echo $showWorkspace ? 'hidden' : ''; ?>>
<div class="rd-wrap">
    <a href="/modules/returns/v2/workspace.php?tab=quick" data-workspace-tab-link="quick" class="rd-header rd-header-link" role="button" aria-label="বিক্রয় ফেরত ওয়ার্কস্পেস চালু করুন">
        <div class="rd-header-text">
            <h2><?php echo htmlspecialchars(function_exists('te') ? te('nav_sale_return') : 'বিক্রয় ফেরত', ENT_QUOTES, 'UTF-8'); ?> — <?php echo htmlspecialchars(function_exists('te') ? te('nav_return_dash') : 'ড্যাশবোর্ড', ENT_QUOTES, 'UTF-8'); ?></h2>
            <p>আজকের কার্যক্রম ও সাম্প্রতিক ফেরতের সারসংক্ষেপ (যেকোনো জায়গায় ক্লিক করে ফেরত শুরু করুন)</p>
        </div>
        <span class="rd-add-btn">দ্রুত ফেরত →</span>
    </a>

    <?php if ($pending_approvals > 0): ?>
        <div class="rd-alert"><strong><?php echo (int)$pending_approvals; ?> টি</strong> রিটার্ন অনুমোদনের অপেক্ষায় আছে। <a href="register.php?status=pending_approval">এখনই দেখুন</a></div>
    <?php endif; ?>

    <div class="rd-kpi-grid">
        <a href="register.php?kpi=today" class="rd-kpi-box tone-blue"><div class="lbl">আজকের রিটার্ন</div><div class="val"><?php echo (int)$today_returns; ?> টি</div><div class="hint">বিস্তারিত তালিকা</div></a>
        <a href="register.php?kpi=wholesale_today" class="rd-kpi-box tone-slate"><div class="lbl">Wholesale রিটার্ন</div><div class="val"><?php echo (int)$wholesale_returns; ?> টি</div><div class="hint">বিস্তারিত তালিকা</div></a>
        <a href="register.php?kpi=retail_today" class="rd-kpi-box tone-blue"><div class="lbl">Retail রিটার্ন</div><div class="val"><?php echo (int)$retail_returns; ?> টি</div><div class="hint">বিস্তারিত তালিকা</div></a>
        <a href="register.php?kpi=exchange_today" class="rd-kpi-box tone-emerald"><div class="lbl">প্রোডাক্ট এক্সচেঞ্জ</div><div class="val"><?php echo (int)$exchanges_today; ?> টি</div><div class="hint">বিস্তারিত তালিকা</div></a>
        <a href="register.php?kpi=amount_today" class="rd-kpi-box tone-emerald"><div class="lbl">মোট রিটার্ন পরিমাণ (আজ)</div><div class="val">৳<?php echo number_format($total_return_amount, 0); ?></div><div class="hint">বিস্তারিত তালিকা</div></a>
        <a href="register.php?kpi=refund_credit" class="rd-kpi-box tone-slate"><div class="lbl">মোট রিফান্ড/ক্রেডিট</div><div class="val">৳<?php echo number_format($total_refund, 0); ?></div><div class="hint">বিস্তারিত তালিকা</div></a>
        <a href="register.php?kpi=receivable_adj" class="rd-kpi-box tone-slate"><div class="lbl">Receivable সমন্বয়</div><div class="val">৳<?php echo number_format($receivable_adjustment, 0); ?></div><div class="hint">বিস্তারিত তালিকা</div></a>
        <a href="register.php?kpi=pending" class="rd-kpi-box tone-blue"><div class="lbl">অপেক্ষমাণ অনুমোদন</div><div class="val"><?php echo (int)$pending_approvals; ?> টি</div><div class="hint">বিস্তারিত তালিকা</div></a>
    </div>

    <div class="rd-nav-grid">
        <?php foreach (ame_sales_return_sections() as $sec):
            if (($sec['id'] ?? '') === 'dashboard') {
                continue;
            }
            $isEn = function_exists('current_lang') && current_lang() === 'en';
            $desc = $isEn ? ($sec['desc_en'] ?? '') : ($sec['desc_bn'] ?? '');
            $sectionId = (string)($sec['id'] ?? '');
            $workspaceLink = in_array($sectionId, $workspaceTabs, true);
            $sectionHref = $workspaceLink
                ? '/modules/returns/v2/workspace.php?tab=' . rawurlencode($sectionId)
                : (string)$sec['href'];
            ?>
        <a href="<?php echo htmlspecialchars($sectionHref, ENT_QUOTES, 'UTF-8'); ?>" class="rd-nav-card"
           <?php if ($workspaceLink): ?>data-workspace-tab-link="<?php echo htmlspecialchars($sectionId, ENT_QUOTES, 'UTF-8'); ?>"<?php endif; ?>>
            <div class="icon"><?php echo htmlspecialchars((string)($sec['icon'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></div>
            <div class="title"><?php echo htmlspecialchars(ame_sales_return_label($sec), ENT_QUOTES, 'UTF-8'); ?></div>
            <?php if ($desc !== ''): ?>
                <div class="description"><?php echo htmlspecialchars($desc, ENT_QUOTES, 'UTF-8'); ?></div>
            <?php endif; ?>
        </a>
        <?php endforeach; ?>
    </div>

    <div class="rd-recent">
        <h3>সাম্প্রতিক লেনদেন <span>(মেমো ও শেয়ার দেখতে নির্বাচন করুন)</span></h3>
        <?php if (empty($recent)): ?>
            <div class="rd-empty">এখনো কোনো রিটার্ন এন্ট্রি নেই।</div>
        <?php else: foreach ($recent as $r):
            $meta = $status_meta[$r['status']] ?? $status_meta['draft'];
            $viewUrl = 'view.php?id=' . (int)$r['id'];
        ?>
            <a href="<?php echo htmlspecialchars($viewUrl, ENT_QUOTES, 'UTF-8'); ?>" class="rd-row">
                <span class="rd-row-main">
                    <strong><?php echo htmlspecialchars((string)$r['return_no'], ENT_QUOTES, 'UTF-8'); ?></strong>
                    <small><?php echo htmlspecialchars((string)($r['customer_name'] ?: 'গ্রাহকের নাম নেই'), ENT_QUOTES, 'UTF-8'); ?></small>
                </span>
                <span class="rd-row-meta">
                    <strong class="rd-amount">৳<?php echo number_format((float)$r['return_amount'], 2); ?></strong>
                    <span class="rd-badge" style="background:<?php echo $meta['bg']; ?>; color:<?php echo $meta['color']; ?>;"><?php echo $meta['label']; ?></span>
                </span>
            </a>
        <?php endforeach; endif; ?>
    </div>
</div>
</div>
<?php
$workspaceInitialTab = $showWorkspace ? $requestedWorkspaceTab : 'quick';
$workspaceInitiallyHidden = !$showWorkspace;
include __DIR__ . '/partials/tabbed_workspace.php';
?>
<?php include __DIR__ . '/../../../partials/footer.php'; ?>
