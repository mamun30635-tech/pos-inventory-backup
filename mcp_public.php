<?php
define('AME_PUBLIC_SITE', true);
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/site_view.php';

$method = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
if (!in_array($method, ['GET', 'HEAD'], true)) {
    http_response_code(405);
    header('Allow: GET, HEAD');
    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode([
        'error' => 'method_not_allowed',
        'message' => 'Public MCP HTTP is read-only. Use GET.',
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

$id = ame_site_identity();
$tool = strtolower((string) ($_GET['tool'] ?? 'shop_profile'));
if ($tool === 'public_pages') {
    $payload = [
        'tool' => 'public_pages',
        'pages' => ame_site_pages(),
        'sitemap' => $id['origin'] . '/sitemap.xml',
        'llms' => $id['origin'] . '/llms.txt',
        'card' => $id['origin'] . '/.well-known/mcp/server-card.json',
    ];
} else {
    $payload = [
        'tool' => 'shop_profile',
        'name' => $id['name'],
        'description' => $id['desc'],
        'tagline' => $id['tag'],
        'url' => $id['origin'] . '/',
        'telephone' => $id['tel'] !== '' ? $id['tel'] : $id['phone'],
        'phoneDisplay' => $id['phone'],
        'address' => $id['address'],
        'addressCountry' => 'BD',
    ];
}

ame_site_send_link_headers('home');
header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: public, max-age=300');
header('X-Content-Type-Options: nosniff');
header('X-Robots-Tag: index, follow');
if ($method === 'HEAD') {
    exit;
}
echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
