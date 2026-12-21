<?php
/**
 * @var string $ame_sales_return_nav_active
 */
if (!function_exists('ame_sales_return_sections')) {
    require_once dirname(__DIR__, 2) . '/sales_return_module.php';
}
$active = (string)($GLOBALS['ame_sales_return_nav_active'] ?? 'dashboard');
$isEn = function_exists('current_lang') && current_lang() === 'en';
$moduleTitle = function_exists('te') ? te('nav_sale_return') : 'বিক্রয় ফেরত';
$rev = AME_SALES_RETURN_MODULE_REV;
$designCssVersion = $rev . '-returns-v2';
$navItems = [
    ['id' => 'dashboard', 'href' => '/modules/returns/v2/dashboard.php', 'label_key' => 'nav_return_dash', 'label' => 'ড্যাশবোর্ড'],
    ['id' => 'register', 'href' => '/modules/returns/v2/register.php', 'label_key' => 'nav_return_register', 'label' => 'রেজিস্টার'],
    ['id' => 'report', 'href' => '/modules/returns/return_report.php', 'label_key' => 'nav_return_report', 'label' => 'রিপোর্ট'],
    ['id' => 'history', 'href' => '/modules/returns/history.php', 'label_key' => 'nav_return_old_hist', 'label' => 'পুরনো ইতিহাস'],
];
?>
<link rel="stylesheet" href="/modules/returns/v2/return-design.css?v=<?php echo htmlspecialchars($designCssVersion, ENT_QUOTES, 'UTF-8'); ?>">
<nav class="sr-mod" aria-label="<?php echo htmlspecialchars($moduleTitle, ENT_QUOTES, 'UTF-8'); ?>">
    <h2 class="sr-mod-title">
        <span class="sr-mod-badge">v<?php echo htmlspecialchars($rev, ENT_QUOTES, 'UTF-8'); ?></span>
        <?php echo htmlspecialchars($moduleTitle, ENT_QUOTES, 'UTF-8'); ?>
    </h2>
    <p class="sr-mod-sub"><?php echo $isEn
        ? 'Sales return, exchange, register, and reports — one module.'
        : 'ফেরত, বদল, রেজিস্টার ও রিপোর্ট — এক মডিউলের ভিতরে।'; ?></p>
    <ul class="sr-mod-tabs">
        <?php foreach ($navItems as $item): ?>
            <?php
            $id = $item['id'];
            $labelKey = $item['label_key'];
            $label = function_exists('te') ? te($labelKey) : $labelKey;
            if ($label === $labelKey && function_exists('t')) {
                $label = t($labelKey);
            }
            if ($label === $labelKey) {
                $label = $item['label'];
            }
            $on = $id === $active || ($id === 'history' && $active === 'legacy');
            ?>
            <li>
                <a href="<?php echo htmlspecialchars($item['href'], ENT_QUOTES, 'UTF-8'); ?>"
                   class="sr-mod-tab<?php echo $on ? ' is-active' : ''; ?>"
                   <?php echo $on ? ' aria-current="page"' : ''; ?>>
                    <span class="sr-mod-tab-ico" aria-hidden="true"><?php echo htmlspecialchars(['dashboard' => '⊞', 'register' => '↩', 'report' => '↩', 'history' => '↩'][$id], ENT_QUOTES, 'UTF-8'); ?></span>
                    <span class="sr-mod-tab-txt"><?php echo htmlspecialchars($label, ENT_QUOTES, 'UTF-8'); ?></span>
                </a>
            </li>
        <?php endforeach; ?>
    </ul>
</nav>