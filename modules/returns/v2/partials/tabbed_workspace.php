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
$workspaceFrameVer = (defined('AME_SALES_RETURN_MODULE_REV') ? AME_SALES_RETURN_MODULE_REV : '1') . '-rv2-20261221-modal-center';
?>
<section id="returnWorkspace" class="rvw-workspace rv2-workspace" aria-label="বিক্রয় ফেরত workspace" <?php echo $workspaceInitiallyHidden ? 'hidden' : ''; ?>>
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
        <?php $frameUrl = $workspaceFramePaths[$tabId] . '?workspace_embed=1&v=' . rawurlencode($workspaceFrameVer); ?>
        <section class="rvw-panel" id="return-panel-<?php echo htmlspecialchars($tabId, ENT_QUOTES, 'UTF-8'); ?>"
                 role="tabpanel" aria-labelledby="return-tab-<?php echo htmlspecialchars($tabId, ENT_QUOTES, 'UTF-8'); ?>"
                 <?php echo $isActive ? '' : 'hidden'; ?>>
            <iframe class="rvw-frame" title="<?php echo htmlspecialchars($tab['title'], ENT_QUOTES, 'UTF-8'); ?>"
                    data-workspace-frame="<?php echo htmlspecialchars($tabId, ENT_QUOTES, 'UTF-8'); ?>"
                    <?php if ($isActive && !$workspaceInitiallyHidden): ?>
                        src="<?php echo htmlspecialchars($frameUrl, ENT_QUOTES, 'UTF-8'); ?>"
                    <?php else: ?>
                        data-src="<?php echo htmlspecialchars($frameUrl, ENT_QUOTES, 'UTF-8'); ?>"
                    <?php endif; ?>></iframe>
        </section>
    <?php endforeach; ?>
</section>

<script>
(function () {
    var workspace = document.getElementById('returnWorkspace');
    if (!workspace) return;
    var dashboard = document.getElementById('rd-dashboard');
    var tabs = Array.prototype.slice.call(workspace.querySelectorAll('[data-workspace-tab]'));
    var panels = Array.prototype.slice.call(workspace.querySelectorAll('.rvw-panel'));
    var tabIds = tabs.map(function (tab) { return tab.getAttribute('data-workspace-tab'); });

    function closeFrameDropdowns() {
        if (window.__rv2ConfirmModal && !window.__rv2ConfirmModal.busy && typeof window.__rv2ConfirmModal.onCancel === 'function') {
            window.__rv2ConfirmModal.onCancel(false);
        }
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
        var lastHeight = 0;
        var rafPending = false;
        var resize = function () {
            rafPending = false;
            var body = frameDocument.body;
            var docEl = frameDocument.documentElement;
            var nextHeight = Math.max(
                body ? body.offsetHeight : 0,
                body ? body.scrollHeight : 0,
                docEl ? docEl.offsetHeight : 0,
                480
            );
            if (Math.abs(nextHeight - lastHeight) >= 2) {
                lastHeight = nextHeight;
                frame.style.height = nextHeight + 'px';
            }
        };
        var scheduleResize = function () {
            if (rafPending) return;
            rafPending = true;
            window.requestAnimationFrame(resize);
        };
        resize();
        if (typeof ResizeObserver === 'function' && frameDocument.body) {
            frame._workspaceResizeObserver = new ResizeObserver(scheduleResize);
            frame._workspaceResizeObserver.observe(frameDocument.body);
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
