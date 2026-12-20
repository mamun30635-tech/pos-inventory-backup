<?php
define('AME_PUBLIC_SITE', true);
header('Content-Type: application/xml; charset=UTF-8');
header('X-Robots-Tag: noindex');
$xml = __DIR__ . '/sitemap.xml';
if (is_file($xml)) {
    readfile($xml);
    exit;
}
echo '<?xml version="1.0" encoding="UTF-8"?>';
echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"></urlset>';
