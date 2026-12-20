<?php
declare(strict_types=1);

/**
 * সব মেমো/ইনভয়েসের লোগোর উপরের লেখা — সেটিংস থেকে বন্ধ/এডিট।
 */

function ame_memo_header_defaults(): array
{
    return [
        'eid_enabled' => true,
        'eid_text' => "সাইয়্যিদু সাইয়্যিদিল আ'ইয়াদ শরীফ, মোবারক হো",
        'offer_enabled' => true,
        'offer_text_bn' => 'প্রতি আরবি মাসের ১২ তারিখ মাগরিব থেকে ২৪ ঘন্টা ১২% বিশেষ ডিসকাউন্ট সমস্ত পণ্য ও সেবার উপর',
        'offer_text_en' => '12% special discount on every product and service for 24 hours from Maghrib on the 12th of each Arabic month',
    ];
}

function ame_memo_header_ensure(?mysqli $db): void
{
    if (!$db instanceof mysqli) {
        return;
    }
    static $done = false;
    if ($done) {
        return;
    }
    $done = true;
    $ok = @$db->query("SHOW COLUMNS FROM settings LIKE 'memo_header_json'");
    if ($ok instanceof mysqli_result && $ok->num_rows === 0) {
        @$db->query('ALTER TABLE settings ADD COLUMN memo_header_json TEXT NULL');
    }
    if ($ok instanceof mysqli_result) {
        $ok->free();
    }
}

function ame_memo_header_get(?mysqli $db): array
{
    $defaults = ame_memo_header_defaults();
    if (!$db instanceof mysqli) {
        return $defaults;
    }
    ame_memo_header_ensure($db);
    $res = @$db->query('SELECT memo_header_json FROM settings LIMIT 1');
    $row = $res instanceof mysqli_result ? $res->fetch_assoc() : null;
    if ($res instanceof mysqli_result) {
        $res->free();
    }
    if (!is_array($row)) {
        return $defaults;
    }
    $raw = (string)($row['memo_header_json'] ?? '');
    $data = $raw !== '' ? json_decode($raw, true) : null;
    if (!is_array($data)) {
        return $defaults;
    }
    return array_merge($defaults, $data);
}

function ame_memo_header_from_shop(): array
{
    global $shop;
    if (is_array($shop) && isset($shop['memo_header_json'])) {
        $data = json_decode((string) $shop['memo_header_json'], true);
        if (is_array($data)) {
            return array_merge(ame_memo_header_defaults(), $data);
        }
    }
    return ame_memo_header_defaults();
}

function ame_memo_header_save(mysqli $db, array $post): void
{
    ame_memo_header_ensure($db);
    $d = ame_memo_header_defaults();
    $d['eid_enabled'] = !empty($post['memo_eid_enabled']);
    $d['offer_enabled'] = !empty($post['memo_offer_enabled']);
    $d['eid_text'] = trim((string)($post['memo_eid_text'] ?? ''));
    $d['offer_text_bn'] = trim((string)($post['memo_offer_text_bn'] ?? ''));
    $d['offer_text_en'] = trim((string)($post['memo_offer_text_en'] ?? ''));
    $json = json_encode($d, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    $res = @$db->query('SELECT id FROM settings LIMIT 1');
    $row = $res instanceof mysqli_result ? $res->fetch_assoc() : null;
    if ($res instanceof mysqli_result) {
        $res->free();
    }
    if (!is_array($row) || !isset($row['id'])) {
        $stmt = $db->prepare('INSERT INTO settings (shop_name, memo_header_json) VALUES (?, ?)');
        if ($stmt) {
            $name = 'আমার ব্যবসা প্রতিষ্ঠান';
            $stmt->bind_param('ss', $name, $json);
            $stmt->execute();
            $stmt->close();
        }
        return;
    }
    $sid = (int) $row['id'];
    $stmt = $db->prepare('UPDATE settings SET memo_header_json = ? WHERE id = ?');
    if ($stmt) {
        $stmt->bind_param('si', $json, $sid);
        $stmt->execute();
        $stmt->close();
    }
}

/** মেমো JS (ame-memo-file.js) — সেটিংস অনুযায়ী হার্ডকোড জোর বন্ধ। */
function ame_memo_header_js_inline(): string
{
    $c = function_exists('ame_memo_header_cfg')
        ? ame_memo_header_cfg()
        : ame_memo_header_from_shop();
    $payload = [
        'eid_enabled' => !empty($c['eid_enabled']),
        'eid_text' => function_exists('ame_logo_eid_text') ? ame_logo_eid_text() : '',
        'offer_enabled' => !empty($c['offer_enabled']),
        'offer_text_bn' => trim((string)($c['offer_text_bn'] ?? '')),
        'offer_text_en' => trim((string)($c['offer_text_en'] ?? '')),
        'offer_text' => function_exists('ame_memo_showroom_offer_text') ? ame_memo_showroom_offer_text() : '',
    ];
    $json = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if ($json === false) {
        return '';
    }
    return '<script>window.AME_MEMO_HEADER=' . $json . ';</script>';
}

function ame_memo_header_print_js(): void
{
    echo ame_memo_header_js_inline();
}