<?php
$workspaceTabs = [
    'quick' => ['label' => 'দ্রুত ফেরত', 'title' => 'দ্রুত ফেরত'],
    'invoice' => ['label' => 'ইনভয়েস', 'title' => 'ইনভয়েস থেকে ফেরত'],
    'manual' => ['label' => 'হাতে লেখা', 'title' => 'হাতে লেখা ফেরত'],
    'exchange' => ['label' => 'পণ্য বদল', 'title' => 'পণ্য বদল (এক্সচেঞ্জ)'],
];
$workspaceInitialTab = isset($workspaceTabs[$workspaceInitialTab ?? '']) ? $workspaceInitialTab : 'quick';
$workspaceInitiallyHidden = (bool)($workspaceInitiallyHidden ?? false);
$workspaceFramePaths = [
    'quick' => 'quick_return.php',
    'invoice' => 'create_invoice_return.php',
    'manual' => 'create_manual_return.php',
    'exchange' => 'create_exchange.php',
];
?>
<section id="returnWorkspace" class="rvw-workspace" aria-label="বিক্রয় ফেরত workspace" <?php echo $workspaceInitiallyHidden ? 'hidden' : ''; ?>>
    <div class="rvw-heading">
        <h1>বিক্রয় ফেরত</h1>
        <p>একই workspace-এ দ্রুত ফেরত, ইনভয়েস, হাতে লেখা ও পণ্য বদলের ফর্ম ব্যবহার করুন।</p>
    </div>
    <div class="rvw-tablist" role="tablist" aria-label="ফেরতের ধরন">
        <?php foreach ($workspaceTabs as $tabId => $tab): ?>
            <?php $isActive = $tabId === $workspaceInitialTab; ?>
            <button type="button" class="rvw-tab<?php echo $isActive ? ' is-active' : ''; ?>"
                    id="return-tab-<?php echo htmlspecialchars($tabId, ENT_QUOTES, 'UTF-8'); ?>"
                    role="tab" aria-controls="return-panel-<?php echo htmlspecialchars($tabId, ENT_QUOTES, 'UTF-8'); ?>"
                    aria-selected="<?php echo $isActive ? 'true' : 'false'; ?>" tabindex="<?php echo $isActive ? '0' : '-1'; ?>"
                    data-workspace-tab="<?php echo htmlspecialchars($tabId, ENT_QUOTES, 'UTF-8'); ?>">
                <?php echo htmlspecialchars($tab['label'], ENT_QUOTES, 'UTF-8'); ?>
            </button>
        <?php endforeach; ?>
    </div>
    <?php foreach ($workspaceTabs as $tabId => $tab): ?>
        <?php $isActive = $tabId === $workspaceInitialTab; ?>
        <section class="rvw-panel" id="return-panel-<?php echo htmlspecialchars($tabId, ENT_QUOTES, 'UTF-8'); ?>"
                 role="tabpanel" aria-labelledby="return-tab-<?php echo htmlspecialchars($tabId, ENT_QUOTES, 'UTF-8'); ?>"
                 <?php echo $isActive ? '' : 'hidden'; ?>>
            <iframe class="rvw-frame" title="<?php echo htmlspecialchars($tab['title'], ENT_QUOTES, 'UTF-8'); ?>"
                    data-workspace-frame="<?php echo htmlspecialchars($tabId, ENT_QUOTES, 'UTF-8'); ?>"
                    <?php if ($isActive && !$workspaceInitiallyHidden): ?>
                        src="<?php echo htmlspecialchars($workspaceFramePaths[$tabId] . '?workspace_embed=1', ENT_QUOTES, 'UTF-8'); ?>"
                    <?php else: ?>
                        data-src="<?php echo htmlspecialchars($workspaceFramePaths[$tabId] . '?workspace_embed=1', ENT_QUOTES, 'UTF-8'); ?>"
                    <?php endif; ?>></iframe>
        </section>
    <?php endforeach; ?>
</section>

<style>
    .rvw-workspace { padding: 14px; }
    .rvw-workspace[hidden], .rvw-panel[hidden] { display:none; }
    .rvw-heading { margin: 0 0 14px; }
    .rvw-heading h1 { margin:0; color:#0B1E4D; font-size:20px; }
    .rvw-heading p { margin:5px 0 0; color:#64748B; font-size:13px; }
    .rvw-tablist { display:flex; gap:8px; overflow-x:auto; padding:2px 2px 10px; }
    .rvw-tab { flex:1 0 auto; min-height:44px; padding:9px 14px; border:1.5px solid #CBD5E1; border-radius:10px; background:#fff; color:#0B1E4D; font:inherit; font-weight:800; cursor:pointer; }
    .rvw-tab.is-active { border-color:#0B8043; background:#0B8043; color:#fff; }
    .rvw-tab:focus-visible { outline:3px solid #93C5FD; outline-offset:2px; }
    .rvw-panel { min-width:0; }
    .rvw-frame { display:block; width:100%; min-height:480px; border:0; background:transparent; }
</style>

<script>
(function () {
    var workspace = document.getElementById('returnWorkspace');
    if (!workspace) return;
    var dashboard = document.getElementById('rd-dashboard');
    var tabs = Array.prototype.slice.call(workspace.querySelectorAll('[data-workspace-tab]'));
    var panels = Array.prototype.slice.call(workspace.querySelectorAll('.rvw-panel'));
    var tabIds = tabs.map(function (tab) { return tab.getAttribute('data-workspace-tab'); });

    function closeFrameDropdowns() {
        workspace.querySelectorAll('iframe[data-workspace-frame]').forEach(function (frame) {
            var frameDocument = frame.contentDocument;
            if (frameDocument && frameDocument.body && frame.contentWindow) {
                frameDocument.body.dispatchEvent(new frame.contentWindow.MouseEvent('click', { bubbles: true }));
            }
        });
    }

    function fitFrame(frame) {
        var frameDocument = frame.contentDocument;
        if (!frameDocument || !frameDocument.documentElement) return;
        if (frame._workspaceResizeObserver) frame._workspaceResizeObserver.disconnect();
        var resize = function () {
            var bodyHeight = frameDocument.body ? frameDocument.body.scrollHeight : 0;
            frame.style.height = Math.max(frameDocument.documentElement.scrollHeight, bodyHeight, 480) + 'px';
        };
        resize();
        if (typeof ResizeObserver === 'function') {
            frame._workspaceResizeObserver = new ResizeObserver(resize);
            frame._workspaceResizeObserver.observe(frameDocument.documentElement);
            if (frameDocument.body) frame._workspaceResizeObserver.observe(frameDocument.body);
        }
    }

    workspace.querySelectorAll('iframe[data-workspace-frame]').forEach(function (frame) {
        frame.addEventListener('load', function () { fitFrame(frame); });
    });

    function activate(tabId, historyMode) {
        if (tabIds.indexOf(tabId) === -1) return false;
        closeFrameDropdowns();
        tabs.forEach(function (tab) {
            var selected = tab.getAttribute('data-workspace-tab') === tabId;
            tab.classList.toggle('is-active', selected);
            tab.setAttribute('aria-selected', selected ? 'true' : 'false');
            tab.setAttribute('tabindex', selected ? '0' : '-1');
        });
        panels.forEach(function (panel) {
            panel.hidden = panel.id !== 'return-panel-' + tabId;
        });
        var panel = document.getElementById('return-panel-' + tabId);
        var frame = panel ? panel.querySelector('iframe[data-workspace-frame]') : null;
        if (frame && !frame.getAttribute('src')) {
            frame.setAttribute('src', frame.getAttribute('data-src'));
            frame.removeAttribute('data-src');
        }
        workspace.hidden = false;
        if (dashboard) dashboard.hidden = true;
        if (historyMode) {
            var nextUrl = new URL(window.location.href);
            nextUrl.search = '?tab=' + encodeURIComponent(tabId);
            if (historyMode === 'push') {
                window.history.pushState({ returnWorkspace: true, tab: tabId }, '', nextUrl);
            } else {
                window.history.replaceState({ returnWorkspace: true, tab: tabId }, '', nextUrl);
            }
        }
        return true;
    }

    tabs.forEach(function (tab, index) {
        tab.addEventListener('click', function () {
            var fromDashboard = dashboard && dashboard.hidden === false;
            activate(tab.getAttribute('data-workspace-tab'), fromDashboard ? 'push' : 'replace');
        });
        tab.addEventListener('keydown', function (event) {
            var nextIndex = index;
            if (event.key === 'ArrowRight') nextIndex = (index + 1) % tabs.length;
            else if (event.key === 'ArrowLeft') nextIndex = (index + tabs.length - 1) % tabs.length;
            else if (event.key === 'Home') nextIndex = 0;
            else if (event.key === 'End') nextIndex = tabs.length - 1;
            else return;
            event.preventDefault();
            tabs[nextIndex].focus();
            activate(tabs[nextIndex].getAttribute('data-workspace-tab'), dashboard && dashboard.hidden === false ? 'push' : 'replace');
        });
    });

    document.addEventListener('click', function (event) {
        var link = event.target.closest('[data-workspace-tab-link]');
        if (!link || !document.contains(link)) return;
        var fromDashboard = dashboard && dashboard.hidden === false;
        event.preventDefault();
        activate(link.getAttribute('data-workspace-tab-link'), fromDashboard ? 'push' : 'replace');
    });

    window.addEventListener('popstate', function () {
        var tabId = new URLSearchParams(window.location.search).get('tab');
        if (tabIds.indexOf(tabId) === -1 && dashboard) {
            closeFrameDropdowns();
            workspace.hidden = true;
            dashboard.hidden = false;
            return;
        }
        activate(tabId || tabIds[0], false);
    });
})();
</script>
