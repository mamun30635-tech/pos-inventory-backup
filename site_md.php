<?php
define('AME_PUBLIC_SITE', true);
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/site_view.php';
$map = [
    'about' => 'about',
    'contact' => 'contact',
    'services' => 'services',
    'privacy' => 'privacy',
    'terms' => 'terms',
    'faq' => 'faq',
    'home' => 'home',
    'index' => 'home',
];
$key = strtolower((string) ($_GET['p'] ?? 'home'));
$page = $map[$key] ?? 'home';
if ($key === 'index') {
    $page = 'home';
}
ame_site_send_link_headers($page);
header('Content-Type: text/markdown; charset=UTF-8');
header('X-Robots-Tag: index, follow');
echo ame_site_markdown($page);
