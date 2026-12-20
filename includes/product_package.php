<?php
/**
 * Sellable complete project ZIP: full code + database table structure.
 * No live shop data, no .env, no customer photos.
 */

if (!function_exists('ame_zip_should_skip') && is_file(__DIR__ . '/pack_zip.php')) {
    require_once __DIR__ . '/pack_zip.php';
}

function ame_product_package_dir(): string
{
    $dir = dirname(__DIR__) . '/storage/product_packages';
    if (!is_dir($dir)) {
        @mkdir($dir, 0750, true);
    }
    $deny = $dir . '/.htaccess';
    if (!is_file($deny)) {
        @file_put_contents($deny, "Require all denied\n");
    }
    return $dir;
}

function ame_product_package_filename(): string
{
    $ver = defined('AME_APP_VERSION') ? AME_APP_VERSION : '10.98';
    return 'Aponshop_Complete_v' . preg_replace('/[^0-9.]+/', '', $ver) . '.zip';
}

function ame_product_schema_from_disk(): string
{
    $root = dirname(__DIR__);
    foreach ([
        $root . '/database/schema.sql',
        $root . '/sql/aponshop_empty_tables.sql',
    ] as $path) {
        if (is_readable($path) && (int) filesize($path) > 1000) {
            $sql = (string) file_get_contents($path);
            return str_replace('utf8mb4_uca1400_ai_ci', 'utf8mb4_unicode_ci', $sql);
        }
    }
    return '';
}

function ame_product_schema_sql(?mysqli $db): string
{
    $head = "-- Shop Management complete schema (tables only — no shop data)\n"
        . '-- Generated ' . gmdate('Y-m-d H:i:s') . " UTC\n"
        . "-- Import in phpMyAdmin on a NEW empty database, or skip this file and use /install.php\n"
        . "SET NAMES utf8mb4;\nSET SQL_MODE='NO_AUTO_VALUE_ON_ZERO';\nSET FOREIGN_KEY_CHECKS=0;\n\n";
    $disk = ame_product_schema_from_disk();
    // Live SHOW CREATE of every table times out on Hostinger phone downloads.
    // Disk schema is the sellable empty-shop package (no customer rows).
    if ($disk !== '') {
        return $disk;
    }
    if (!($db instanceof mysqli)) {
        return $head;
    }
    @$db->set_charset('utf8mb4');
    $tables = [];
    $views = [];
    $res = @$db->query('SHOW FULL TABLES');
    if ($res) {
        while ($row = $res->fetch_row()) {
            $name = (string) ($row[0] ?? '');
            $type = strtoupper((string) ($row[1] ?? 'BASE TABLE'));
            if ($name === '') {
                continue;
            }
            if ($type === 'VIEW') {
                $views[] = $name;
            } else {
                $tables[] = $name;
            }
        }
        $res->close();
    }
    $out = $head;
    foreach ($tables as $table) {
        $q = @$db->query('SHOW CREATE TABLE `' . $db->real_escape_string($table) . '`');
        if (!$q) {
            continue;
        }
        $row = $q->fetch_row();
        $q->close();
        $ddl = (string) ($row[1] ?? '');
        if ($ddl === '') {
            continue;
        }
        $ddl = preg_replace('/^CREATE TABLE /i', 'CREATE TABLE IF NOT EXISTS ', $ddl) ?? $ddl;
        $ddl = preg_replace('/AUTO_INCREMENT=\d+\s*/i', '', $ddl) ?? $ddl;
        $out .= $ddl . ";\n\n";
    }
    foreach ($views as $view) {
        $q = @$db->query('SHOW CREATE VIEW `' . $db->real_escape_string($view) . '`');
        if (!$q) {
            continue;
        }
        $row = $q->fetch_row();
        $q->close();
        $ddl = (string) ($row[1] ?? '');
        if ($ddl === '') {
            continue;
        }
        $ddl = preg_replace('/DEFINER=`[^`]+`@`[^`]+`\s*/', '', $ddl) ?? $ddl;
        $ddl = preg_replace('/^CREATE /i', 'CREATE OR REPLACE ', $ddl) ?? $ddl;
        $out .= $ddl . ";\n\n";
    }
    $out .= "SET FOREIGN_KEY_CHECKS=1;\n";
    return $out;
}

function ame_product_env_template(): string
{
    return <<<'ENV'
# Shop Management — নতুন দোকানের কনফিগ। install.php এই ফাইল লিখে দেয়।
# লাইভ দোকানের পাসওয়ার্ড এতে নেই। নিজের Hostinger DB দিন।

APP_ENV=production
APP_URL=https://your-domain.com
LIVE_DOMAIN=https://your-domain.com
DB_HOST=localhost
DB_PORT=3306
DB_NAME=
DB_USER=
DB_PASS=
FORCE_HTTPS=1
APP_KEY=
ENV;
}

function ame_product_install_readme(string $ver): array
{
    $bn = "Shop Management সম্পূর্ণ প্রজেক্ট v{$ver}\n\n"
        . "পেশাদার বিক্রির প্যাকেজ: পুরো কোড, খালি ডাটাবেজ স্কিমা, ইনস্টলার, .env টেমপ্লেট।\n"
        . "লাইভ দোকানের কাস্টমার, বিক্রয়, SMS বা ডাটাবেজ পাসওয়ার্ড এতে নেই।\n\n"
        . "ইনস্টল (Hostinger):\n"
        . "1. খালি ডোমেইন নিন। ZIP অ্যাকাউন্ট রুটে এক্সট্রাক্ট করুন (রুটে public_html/ থাকবে)।\n"
        . "2. hPanel-এ খালি MySQL ডাটাবেজ + ইউজার তৈরি করুন।\n"
        . "3. https://নতুন-ডোমেইন/install.php খুলুন। ডোমেইন ও DB দিন।\n"
        . "   install.php নিজেই public_html/.env লেখে (chmod 0600) এবং টেবিল বসায়।\n"
        . "4. চাইলে আগে phpMyAdmin-এ database/schema.sql ইমপোর্ট, তারপর install.php।\n"
        . "5. লগইন: install যে অ্যাডমিন বসায়। সঙ্গে সঙ্গে পাসওয়ার্ড বদলান।\n"
        . "6. সেটিংস থেকে দোকানের নাম, লোগো, ফোন দিন।\n\n"
        . "ফাইল ম্যানেজারে .env না দেখলে env.example.txt দেখুন — একই টেমপ্লেট।\n"
        . "এই ZIP অন্য দোকানের লাইভ সাইটের উপর এক্সট্রাক্ট করবেন না।\n";
    $en = "Shop Management complete project v{$ver}\n\n"
        . "Professional sale package: full code, empty schema, installer, .env template.\n"
        . "Live customer/sales rows and live database passwords are not included.\n\n"
        . "Install:\n"
        . "1. Extract the ZIP at the hosting account root (public_html/ at ZIP root).\n"
        . "2. Create an empty MySQL database.\n"
        . "3. Open /install.php and enter this domain plus database details.\n"
        . "   install.php writes public_html/.env (mode 0600) and creates tables.\n"
        . "4. Optional: import database/schema.sql first, then install.php.\n"
        . "5. Sign in with the admin created by install. Change the password immediately.\n"
        . "6. Set shop name, logo and phone in Settings.\n\n"
        . "If File Manager hides .env, use env.example.txt. Do not extract over a live shop.\n";
    return ['bn' => $bn, 'en' => $en];
}

/**
 * @return array{ok:bool,path?:string,filename?:string,bytes?:int,tables?:int,message:string,reused?:bool}
 */
function ame_product_package_build(?mysqli $db, bool $force = false): array
{
    @set_time_limit(300);
    if (function_exists('ini_set')) {
        @ini_set('max_execution_time', '300');
        @ini_set('memory_limit', '512M');
    }
    if (!class_exists('ZipArchive')) {
        return ['ok' => false, 'message' => 'ZipArchive is not available on this server.'];
    }
    $dir = ame_product_package_dir();
    if (!is_dir($dir) || !is_writable($dir)) {
        return ['ok' => false, 'message' => 'প্যাকেজ ফোল্ডার লেখার অনুমতি নেই। storage/product_packages চেক করুন।'];
    }
    $filename = ame_product_package_filename();
    $dest = $dir . '/' . $filename;
    if (!$force && is_file($dest) && filesize($dest) > 500000) {
        if (function_exists('ame_public_zip_copy')) {
            ame_public_zip_copy($dest, 'Aponshop_POS_STACK_UPDATE.zip');
        }
        return [
            'ok' => true,
            'path' => $dest,
            'filename' => $filename,
            'bytes' => (int) filesize($dest),
            'message' => 'Package is ready.',
            'reused' => true,
        ];
    }
    $webroot = dirname(__DIR__);
    $webrootReal = realpath($webroot);
    if ($webrootReal === false) {
        return ['ok' => false, 'message' => 'Project root was not found.'];
    }
    try {
        $schema = ame_product_schema_sql($db);
    } catch (Throwable $e) {
        $schema = ame_product_schema_from_disk();
        if ($schema === '') {
            return ['ok' => false, 'message' => 'টেবিল স্ট্রাকচার পড়া যায়নি: ' . $e->getMessage()];
        }
    }
    $tableCount = preg_match_all('/CREATE TABLE/i', $schema);
    $ver = defined('AME_APP_VERSION') ? (string) AME_APP_VERSION : '';
    $readme = ame_product_install_readme($ver);
    $tmp = $dest . '.tmp.' . getmypid();
    $zip = new ZipArchive();
    if ($zip->open($tmp, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
        return ['ok' => false, 'message' => 'Could not create the ZIP file.'];
    }
    $iterator = function_exists('ame_zip_project_iterator')
        ? ame_zip_project_iterator($webrootReal)
        : new RecursiveIteratorIterator(new RecursiveDirectoryIterator($webrootReal, FilesystemIterator::SKIP_DOTS));
    foreach ($iterator as $fileinfo) {
        /** @var SplFileInfo $fileinfo */
        if (!$fileinfo->isFile()) {
            continue;
        }
        $full = $fileinfo->getPathname();
        $rel = ltrim(str_replace('\\', '/', substr($full, strlen($webrootReal))), '/');
        if ($rel === '' || (function_exists('ame_zip_should_skip') && ame_zip_should_skip($rel))) {
            continue;
        }
        $zip->addFile($full, 'public_html/' . $rel);
    }
    if (function_exists('ame_zip_add_upload_guards')) {
        ame_zip_add_upload_guards($zip, $webrootReal);
    }
    $env = ame_product_env_template();
    $zip->addFromString('database/schema.sql', $schema);
    $zip->addFromString('public_html/sql/aponshop_empty_tables.sql', $schema);
    $zip->addFromString('public_html/database/schema.sql', $schema);
    $zip->addFromString('INSTALL.txt', $readme['en']);
    $zip->addFromString('INSTALL_BN.txt', $readme['bn']);
    $zip->addFromString('public_html/INSTALL.txt', $readme['en']);
    $zip->addFromString('public_html/INSTALL_BN.txt', $readme['bn']);
    $zip->addFromString('public_html/.env.example', $env);
    $zip->addFromString('public_html/env.example.txt', $env);
    $zip->addFromString('public_html/LIVE_DOMAIN.txt', "https://your-domain.com\n");
    $zip->close();
    if (!is_file($tmp) || filesize($tmp) < 1000) {
        @unlink($tmp);
        return ['ok' => false, 'message' => 'The ZIP was empty.'];
    }
    if (is_file($dest)) {
        @unlink($dest);
    }
    if (!@rename($tmp, $dest)) {
        @copy($tmp, $dest);
        @unlink($tmp);
    }
    if (function_exists('ame_public_zip_copy')) {
        ame_public_zip_copy($dest, 'Aponshop_POS_STACK_UPDATE.zip');
    }
    return [
        'ok' => true,
        'path' => $dest,
        'filename' => $filename,
        'bytes' => (int) filesize($dest),
        'tables' => (int) $tableCount,
        'message' => 'Complete project package is ready.',
        'reused' => false,
    ];
}
