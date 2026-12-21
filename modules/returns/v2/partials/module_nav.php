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
$designCssVersion = $rev . '-returns-v2-performance-20261221';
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
<script>
(function () {
    var allowedSalesReturnPaths = {
        '/modules/returns/v2/dashboard.php': true,
        '/modules/returns/v2/register.php': true,
        '/modules/returns/return_report.php': true,
        '/modules/returns/history.php': true
    };

    function cleanSalesReturnNavigation() {
        var bar = document.getElementById('ame-ret-bar');
        if (!bar) return;
        bar.querySelectorAll('a').forEach(function (link) {
            var href = link.getAttribute('data-href') || link.getAttribute('href') || '';
            var path;
            try {
                path = new URL(href, window.location.href).pathname;
            } catch (error) {
                return;
            }
            if (path.indexOf('/modules/returns/') === 0 && !allowedSalesReturnPaths[path]) {
                link.remove();
            }
        });
    }

    function setImportantStyles(element, styles) {
        Object.keys(styles).forEach(function (property) {
            var value = styles[property];
            if (element.style.getPropertyValue(property) !== value ||
                element.style.getPropertyPriority(property) !== 'important') {
                element.style.setProperty(property, value, 'important');
            }
        });
    }

    function applySalesReturnDesign() {
        var pane = document.getElementById('ameReturnPane');
        if (!pane) return;
        pane.querySelectorAll('.rv2-design, .rv2-dashboard').forEach(function (root) {
            var surfaceStyles = {
                background: 'var(--rv2-surface)',
                color: 'var(--rv2-ink)',
                '-webkit-text-fill-color': 'var(--rv2-ink)',
                border: '1px solid var(--rv2-line)'
            };
            root.querySelectorAll('.mr-card, .sr-card, .sr-summary-card, .ex-panel, .qr-card, .rd-kpi-box')
                .forEach(function (element) {
                    setImportantStyles(element, surfaceStyles);
                });
            root.querySelectorAll('.rd-kpi-box').forEach(function (element) {
                setImportantStyles(element, { 'border-left': '4px solid var(--rv2-kpi-accent)' });
            });
            root.querySelectorAll('.mr-header, .ex-panel-head').forEach(function (element) {
                setImportantStyles(element, {
                    background: 'linear-gradient(120deg, #0f2942 0%, #1e40af 100%)',
                    color: '#ffffff',
                    '-webkit-text-fill-color': '#ffffff',
                    border: '1px solid #1e40af'
                });
            });
            root.querySelectorAll('.mr-header h2, .ex-panel-head h1, .ex-panel-head p').forEach(function (element) {
                setImportantStyles(element, { color: '#ffffff', '-webkit-text-fill-color': '#ffffff' });
            });
            root.querySelectorAll('.mr-total-box').forEach(function (element) {
                setImportantStyles(element, {
                    background: '#f8fafc',
                    color: 'var(--rv2-ink)',
                    '-webkit-text-fill-color': 'var(--rv2-ink)',
                    border: '1px solid var(--rv2-line)'
                });
            });
            root.querySelectorAll('.mr-total-box .amt').forEach(function (element) {
                setImportantStyles(element, { color: 'var(--rv2-success)', '-webkit-text-fill-color': 'var(--rv2-success)' });
            });
            root.querySelectorAll('input, select, textarea').forEach(function (element) {
                setImportantStyles(element, {
                    background: 'var(--rv2-surface)',
                    color: 'var(--rv2-ink)',
                    '-webkit-text-fill-color': 'var(--rv2-ink)',
                    border: '1px solid var(--rv2-line)'
                });
            });
            root.querySelectorAll('.mr-result-item, .sr-result-item, .qr-result-item, .ex-drop button')
                .forEach(function (element) {
                    setImportantStyles(element, {
                        background: 'var(--rv2-surface)',
                        color: 'var(--rv2-ink)',
                        '-webkit-text-fill-color': 'var(--rv2-ink)'
                    });
                });
            root.querySelectorAll('.qr-submit, .mr-submit-btn, .sr-btn-submit, .ex-submit, button[type="submit"]')
                .forEach(function (element) {
                    var buttonColor = element.classList.contains('rv-btn-approve') ? 'var(--rv2-action)' : 'var(--rv2-success)';
                    var buttonTextColor = '#ffffff';
                    if (element.classList.contains('rv-btn-cancel')) {
                        buttonColor = '#fee2e2';
                        buttonTextColor = '#b91c1c';
                    }
                    setImportantStyles(element, {
                        background: buttonColor,
                        color: buttonTextColor,
                        '-webkit-text-fill-color': buttonTextColor,
                        border: '1px solid ' + buttonColor
                    });
                });
        });
    }

    function observeSalesReturnDesign() {
        var pane = document.getElementById('ameReturnPane');
        if (!pane || typeof MutationObserver !== 'function') return;
        if (window.__ameSalesReturnDesignObserver) {
            window.__ameSalesReturnDesignObserver.disconnect();
        }
        var designObserver = new MutationObserver(function () {
            designObserver.disconnect();
            applySalesReturnDesign();
            designObserver.observe(pane, {
                attributes: true,
                attributeFilter: ['style'],
                subtree: true
            });
        });
        window.__ameSalesReturnDesignObserver = designObserver;
        applySalesReturnDesign();
        designObserver.observe(pane, {
            attributes: true,
            attributeFilter: ['style'],
            subtree: true
        });
    }

    var observer = null;
    function syncSalesReturnNavigation() {
        cleanSalesReturnNavigation();
        observeSalesReturnDesign();
        if (observer && document.getElementById('ame-ret-bar')) {
            observer.disconnect();
        }
    }

    syncSalesReturnNavigation();
    if (!document.getElementById('ame-ret-bar') && document.documentElement && typeof MutationObserver === 'function') {
        observer = new MutationObserver(syncSalesReturnNavigation);
        observer.observe(document.documentElement, { childList: true, subtree: true });
    }
})();
</script>