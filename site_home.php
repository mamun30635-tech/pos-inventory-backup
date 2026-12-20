<?php
if (!defined('AME_PUBLIC_SITE')) {
    define('AME_PUBLIC_SITE', true);
}
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/site_view.php';
ame_site_render('home');
