<?php
require_once __DIR__ . '/../../../includes/config.php';
require_once __DIR__ . '/../sales_return_module.php';

$workspaceTabs = ['quick', 'invoice', 'manual', 'exchange'];
$rawRequestedTab = $_GET['tab'] ?? '';
$requestedTab = is_string($rawRequestedTab) ? $rawRequestedTab : '';
$workspaceInitialTab = in_array($requestedTab, $workspaceTabs, true) ? $requestedTab : 'quick';
$workspaceInitiallyHidden = false;

include __DIR__ . '/../../../partials/header.php';
ame_sales_return_include_nav($workspaceInitialTab);
include __DIR__ . '/partials/tabbed_workspace.php';
include __DIR__ . '/../../../partials/footer.php';
