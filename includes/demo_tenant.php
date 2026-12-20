<?php
declare(strict_types=1);

/**
 * ডেমো/টেস্টিং টেন্যান্ট — ZIP-এর manifest থেকে দোকান ব্র্যান্ডিং।
 * যেকোনো ডোমেনে install.php → sql/aponshop_empty_tables.sql টেবিল বসায়।
 * লাইভে গেলে আবার নতুন ডোমেন + .env; ডাটাবেজ হলে যা আছে তা থাকে।
 */

function ame_demo_tenant_root(): string
{
    return dirname(__DIR__) . '/data/tenant';
}

function ame_demo_tenant_id(): string
{
    static $id = null;
    if ($id !== null) {
        return $id;
    }
    $active = ame_demo_tenant_root() . '/ACTIVE.txt';
    if (!is_file($active)) {
        $id = '';
        return $id;
    }
    $try = trim((string) file_get_contents($active));
    $id = preg_match('/^[a-z0-9][a-z0-9-]{0,48}$/', $try) ? $try : '';
    return $id;
}

function ame_demo_tenant_active(): bool
{
    return ame_demo_tenant_id() !== '';
}

/** @return array<string,mixed>|null */
function ame_demo_tenant_manifest(): ?array
{
    static $cache = null;
    if ($cache !== null) {
        return $cache === [] ? null : $cache;
    }
    $id = ame_demo_tenant_id();
    if ($id === '') {
        $cache = [];
        return null;
    }
    $path = ame_demo_tenant_root() . '/' . $id . '.json';
    if (!is_file($path)) {
        $cache = [];
        return null;
    }
    $raw = file_get_contents($path);
    $data = is_string($raw) ? json_decode($raw, true) : null;
    if (!is_array($data)) {
        $cache = [];
        return null;
    }
    $cache = $data;
    return $data;
}

function ame_demo_tenant_skips_super_bootstrap(): bool
{
    if (!ame_demo_tenant_active()) {
        return false;
    }
    $m = ame_demo_tenant_manifest();
    return is_array($m) && !empty($m['skip_auto_super_bootstrap']);
}

function ame_owner_platform_tools_allowed(): bool
{
    $m = ame_demo_tenant_manifest();
    if ($m === null || empty($m['hide_platform_tools_for_non_super'])) {
        return true;
    }
    if (!function_exists('ame_is_super_admin')) {
        $f = __DIR__ . '/super_admin.php';
        if (is_file($f)) {
            require_once $f;
        }
    }
    return function_exists('ame_is_super_admin') && ame_is_super_admin();
}

function ame_require_owner_platform_tools(): void
{
    if (ame_owner_platform_tools_allowed()) {
        return;
    }
    if (session_status() === PHP_SESSION_ACTIVE) {
        $_SESSION['flash_error'] = 'এই অংশ শুধু মালিক (সুপার অ্যাডমিন) দেখতে পারবেন।';
    }
    header('Location: /index.php');
    exit;
}

function ame_demo_tenant_logo_path(string $filename): string
{
    $base = dirname(__DIR__) . '/assets/img/';
    $name = basename($filename);
    return is_file($base . $name) ? $name : '';
}

/** ডেমো প্যাকে লগইন/মেমোতে দেখানোর লোগো ফাইলনেম (assets/img এর ভিতর)। */
function ame_demo_tenant_desired_logo_filename(): string
{
    if (!ame_demo_tenant_active()) {
        return '';
    }
    $m = ame_demo_tenant_manifest();
    if ($m === null) {
        return '';
    }
    return ame_demo_tenant_logo_path((string)($m['shop_logo'] ?? ''));
}

/** ডেমো ম্যানিফেস্টে memo_eid_enabled / memo_offer_enabled থাকলে DB-র সাথে মিলিয়ে নেয়। */
function ame_demo_tenant_sync_memo_header(mysqli $db, array &$shop): void
{
    if (!ame_demo_tenant_active()) {
        return;
    }
    $m = ame_demo_tenant_manifest();
    if ($m === null || !array_key_exists('memo_eid_enabled', $m)) {
        return;
    }
    if (!function_exists('ame_memo_header_ensure') || !function_exists('ame_memo_header_from_shop')) {
        return;
    }
    ame_memo_header_ensure($db);
    $cur = ame_memo_header_from_shop();
    $wantEid = !empty($m['memo_eid_enabled']);
    $wantOffer = !empty($m['memo_offer_enabled']);
    $hasEid = !empty($cur['eid_enabled']);
    $hasOffer = !empty($cur['offer_enabled']);
    if ($hasEid === $wantEid && $hasOffer === $wantOffer) {
        return;
    }
    $mh = ame_memo_header_defaults();
    $mh['eid_enabled'] = $wantEid;
    $mh['offer_enabled'] = $wantOffer;
    $json = json_encode($mh, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    $sid = (int)($shop['id'] ?? 0);
    if ($sid <= 0) {
        return;
    }
    $stmt = $db->prepare('UPDATE settings SET memo_header_json = ? WHERE id = ?');
    if ($stmt) {
        $stmt->bind_param('si', $json, $sid);
        $stmt->execute();
        $stmt->close();
        $shop['memo_header_json'] = $json;
    }
}

/** ইনস্টলের পরেও DB-তে পুরনো ma-logo থাকলে manifest অনুযায়ী ঠিক করে। */
function ame_demo_tenant_sync_shop_settings(mysqli $db, array &$shop): void
{
    if (!ame_demo_tenant_active()) {
        return;
    }
    $m = ame_demo_tenant_manifest();
    if ($m === null) {
        return;
    }
    $name = trim((string)($m['shop_name'] ?? ''));
    $tag = trim((string)($m['shop_tagline'] ?? ''));
    $addr = trim((string)($m['shop_address'] ?? ''));
    $phone = trim((string)($m['shop_phone'] ?? ''));
    $logoFile = ame_demo_tenant_desired_logo_filename();
    $curLogo = trim((string)($shop['shop_logo'] ?? ''));
    $curName = trim((string)($shop['shop_name'] ?? ''));
    $curTag = trim((string)($shop['shop_tagline'] ?? ''));
    $needLogo = $logoFile !== '' && ($curLogo === '' || $curLogo === 'ma-logo.png' || $curLogo !== $logoFile);
    $needName = $name !== '' && $curName !== $name;
    $needTag = $tag !== '' && $curTag !== $tag;
    if (!$needLogo && !$needName && !$needTag) {
        return;
    }
    $sid = (int)($shop['id'] ?? 0);
    if ($sid <= 0) {
        return;
    }
    if ($needLogo && $logoFile !== '') {
        $shop['shop_logo'] = $logoFile;
    }
    if ($needName) {
        $shop['shop_name'] = $name;
    }
    if ($needTag) {
        $shop['shop_tagline'] = $tag;
    }
    $stmt = $db->prepare(
        'UPDATE settings SET shop_name = ?, shop_tagline = ?, shop_address = ?, shop_phone = ?'
        . ($logoFile !== '' ? ', shop_logo = ?' : '') . ' WHERE id = ?'
    );
    if ($stmt && $logoFile !== '') {
        $fn = $needName ? $name : $curName;
        $ft = $needTag ? $tag : $curTag;
        $fa = $addr !== '' ? $addr : trim((string)($shop['shop_address'] ?? ''));
        $fp = $phone !== '' ? $phone : trim((string)($shop['shop_phone'] ?? ''));
        $stmt->bind_param('sssssi', $fn, $ft, $fa, $fp, $logoFile, $sid);
        $stmt->execute();
        $stmt->close();
    } elseif ($stmt) {
        $fn = $needName ? $name : $curName;
        $ft = $needTag ? $tag : $curTag;
        $fa = $addr !== '' ? $addr : trim((string)($shop['shop_address'] ?? ''));
        $fp = $phone !== '' ? $phone : trim((string)($shop['shop_phone'] ?? ''));
        $stmt->bind_param('ssssi', $fn, $ft, $fa, $fp, $sid);
        $stmt->execute();
        $stmt->close();
    }
}

function ame_demo_tenant_apply_after_install(mysqli $db): void
{
    $m = ame_demo_tenant_manifest();
    if ($m === null) {
        return;
    }
    $name = trim((string)($m['shop_name'] ?? ''));
    $tag = trim((string)($m['shop_tagline'] ?? ''));
    $addr = trim((string)($m['shop_address'] ?? ''));
    $phone = trim((string)($m['shop_phone'] ?? ''));
    $logoFile = ame_demo_tenant_logo_path((string)($m['shop_logo'] ?? ''));
    $r = @$db->query('SELECT id FROM settings ORDER BY id ASC LIMIT 1');
    $row = $r instanceof mysqli_result ? $r->fetch_assoc() : null;
    if ($r instanceof mysqli_result) {
        $r->free();
    }
    if (is_array($row) && isset($row['id'])) {
        $sid = (int)$row['id'];
        $stmt = $db->prepare(
            'UPDATE settings SET shop_name = ?, shop_tagline = ?, shop_address = ?, shop_phone = ?'
            . ($logoFile !== '' ? ', shop_logo = ?' : '') . ' WHERE id = ?'
        );
        if ($stmt && $logoFile !== '') {
            $stmt->bind_param('sssssi', $name, $tag, $addr, $phone, $logoFile, $sid);
            $stmt->execute();
            $stmt->close();
        } elseif ($stmt) {
            $stmt->bind_param('ssssi', $name, $tag, $addr, $phone, $sid);
            $stmt->execute();
            $stmt->close();
        }
    } else {
        $stmt = $db->prepare(
            'INSERT INTO settings (shop_name, shop_tagline, shop_address, shop_phone, shop_logo) VALUES (?, ?, ?, ?, ?)'
        );
        if ($stmt) {
            $logo = $logoFile !== '' ? $logoFile : null;
            $stmt->bind_param('sssss', $name, $tag, $addr, $phone, $logo);
            $stmt->execute();
            $stmt->close();
        }
    }

    $demoUser = trim((string)($m['demo_admin_user'] ?? 'admin'));
    $demoPass = (string)($m['demo_admin_pass'] ?? '');
    if ($demoUser !== '' && $demoPass !== '') {
        $hash = password_hash($demoPass, PASSWORD_DEFAULT);
        $stmt = $db->prepare('SELECT id FROM users WHERE username = ? LIMIT 1');
        if ($stmt) {
            $stmt->bind_param('s', $demoUser);
            $stmt->execute();
            $res = $stmt->get_result();
            $has = $res instanceof mysqli_result && $res->num_rows > 0;
            $stmt->close();
            if ($has) {
                $ustmt = $db->prepare(
                    'UPDATE users SET password = ?, role = ?, status = 1, is_super_admin = 0, must_change_password = 0 WHERE username = ?'
                );
                if ($ustmt) {
                    $role = 'admin';
                    $ustmt->bind_param('sss', $hash, $role, $demoUser);
                    $ustmt->execute();
                    $ustmt->close();
                }
            } else {
                $istmt = $db->prepare(
                    'INSERT INTO users (username, password, role, status, must_change_password, is_super_admin) VALUES (?, ?, ?, 1, 0, 0)'
                );
                if ($istmt) {
                    $role = 'admin';
                    $istmt->bind_param('sss', $demoUser, $hash, $role);
                    $istmt->execute();
                    $istmt->close();
                }
            }
        }
    } else {
        @$db->query("UPDATE users SET is_super_admin = 0 WHERE username = 'admin' AND IFNULL(is_super_admin,0) = 1");
    }

    $ownerUser = trim((string)($m['owner_super_user'] ?? ''));
    $ownerPass = (string)($m['owner_super_pass'] ?? '');
    if ($ownerUser !== '' && $ownerPass !== '') {
        $ohash = password_hash($ownerPass, PASSWORD_DEFAULT);
        $stmt = $db->prepare('SELECT id FROM users WHERE username = ? LIMIT 1');
        if ($stmt) {
            $stmt->bind_param('s', $ownerUser);
            $stmt->execute();
            $res = $stmt->get_result();
            $hasOwner = $res instanceof mysqli_result && $res->num_rows > 0;
            $stmt->close();
            if ($hasOwner) {
                $ustmt = $db->prepare(
                    'UPDATE users SET password = ?, role = ?, status = 1, is_super_admin = 1, must_change_password = 0 WHERE username = ?'
                );
                if ($ustmt) {
                    $role = 'admin';
                    $ustmt->bind_param('sss', $ohash, $role, $ownerUser);
                    $ustmt->execute();
                    $ustmt->close();
                }
            } else {
                $istmt = $db->prepare(
                    'INSERT INTO users (username, password, role, status, must_change_password, is_super_admin) VALUES (?, ?, ?, 1, 0, 1)'
                );
                if ($istmt) {
                    $role = 'admin';
                    $istmt->bind_param('sss', $ownerUser, $ohash, $role);
                    $istmt->execute();
                    $istmt->close();
                }
            }
        }
        if ($demoUser !== '' && $demoUser !== $ownerUser) {
            $dstmt = $db->prepare('UPDATE users SET is_super_admin = 0 WHERE username = ?');
            if ($dstmt) {
                $dstmt->bind_param('s', $demoUser);
                $dstmt->execute();
                $dstmt->close();
            }
        }
    }

    if (is_file(__DIR__ . '/memo_header.php')) {
        require_once __DIR__ . '/memo_header.php';
        ame_memo_header_ensure($db);
        $mh = ame_memo_header_defaults();
        if (array_key_exists('memo_eid_enabled', $m)) {
            $mh['eid_enabled'] = !empty($m['memo_eid_enabled']);
        }
        if (array_key_exists('memo_offer_enabled', $m)) {
            $mh['offer_enabled'] = !empty($m['memo_offer_enabled']);
        }
        $json = json_encode($mh, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        @$db->query('UPDATE settings SET memo_header_json = ' . "'" . $db->real_escape_string($json) . "'" . ' LIMIT 1');
    }

    $stamp = ame_demo_tenant_root() . '/.applied-' . ame_demo_tenant_id() . '.stamp';
    @file_put_contents($stamp, date('c') . "\n");
}

/** চলতি ডেমো সাইটে ডেভেলপার ও কাস্টমার অ্যাকাউন্ট মিলিয়ে রাখে। */
function ame_demo_tenant_ensure_users(mysqli $db): void
{
    if (!ame_demo_tenant_active()) {
        return;
    }
    $m = ame_demo_tenant_manifest();
    if ($m === null) {
        return;
    }
    $ownerUser = trim((string)($m['owner_super_user'] ?? ''));
    $ownerPass = (string)($m['owner_super_pass'] ?? '');
    $demoUser = trim((string)($m['demo_admin_user'] ?? 'admin'));
    if ($ownerUser === '' || $ownerPass === '') {
        return;
    }
    $stmt = $db->prepare('SELECT id, is_super_admin FROM users WHERE username = ? LIMIT 1');
    if (!$stmt) {
        return;
    }
    $stmt->bind_param('s', $ownerUser);
    $stmt->execute();
    $res = $stmt->get_result();
    $ownerRow = $res instanceof mysqli_result ? $res->fetch_assoc() : null;
    $stmt->close();
    if (!is_array($ownerRow)) {
        ame_demo_tenant_apply_after_install($db);
        return;
    }
    if (empty($ownerRow['is_super_admin'])) {
        $oid = (int) $ownerRow['id'];
        @$db->query('UPDATE users SET is_super_admin = 1 WHERE id = ' . $oid . ' LIMIT 1');
    }
    if ($demoUser !== '' && $demoUser !== $ownerUser) {
        $dstmt = $db->prepare('UPDATE users SET is_super_admin = 0 WHERE username = ?');
        if ($dstmt) {
            $dstmt->bind_param('s', $demoUser);
            $dstmt->execute();
            $dstmt->close();
        }
    }
}

function ame_demo_install_credentials(): array
{
    $m = ame_demo_tenant_manifest();
    if ($m === null) {
        return [
            'user' => function_exists('ame_default_admin_username') ? ame_default_admin_username() : 'admin',
            'pass' => function_exists('ame_default_admin_password') ? ame_default_admin_password() : '',
        ];
    }
    return [
        'user' => trim((string)($m['demo_admin_user'] ?? 'admin')),
        'pass' => (string)($m['demo_admin_pass'] ?? ''),
    ];
}