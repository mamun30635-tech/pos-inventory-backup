<?php
/**
 * AME_IDENTITY_GUARD 1377
 * 10.98.1377 — মুছে ফেলা সাপ্লায়ার আর মোবাইল আটকাবে না।
 * এক মোবাইল নম্বরে কাস্টমার বা সাপ্লায়ার মাত্র একজন।
 * লিংকড/ডুয়াল-রোল একই ব্যক্তিকে ডুপ্লিকেট ধরা বন্ধ।
 * party_purge-এর ame_customer_live_sql থাকলে সেটাই — redeclare নয়।
 */

$__amePartyPurge = dirname(__DIR__, 2) . '/includes/party_purge.php';
if (!function_exists('ame_customer_live_sql') && is_file($__amePartyPurge)) {
    require_once $__amePartyPurge;
}
unset($__amePartyPurge);

/** লাইভ কাস্টমার (পার্জ বাদে) — আইডেন্টিটি চেকে পুরনো মুছা রো আটকাবে না। */
if (!function_exists('ame_customer_live_sql')) {
    function ame_customer_live_sql(mysqli $db, string $alias = ''): string
    {
        $p = $alias !== '' ? rtrim($alias, '.') . '.' : '';
        static $hasPurge = null;
        if ($hasPurge === null) {
            $col = @$db->query("SHOW COLUMNS FROM customers LIKE 'purged_at'");
            $hasPurge = $col && $col->num_rows > 0;
            if ($col) {
                $col->free();
            }
        }
        if (!$hasPurge) {
            return '1=1';
        }
        return '(' . $p . "purged_at IS NULL OR " . $p . "purged_at = '' OR " . $p . "purged_at = '0000-00-00 00:00:00')";
    }
}

/** সাপ্লায়ারের লিংকড কাস্টমার আইডি। */
if (!function_exists('ame_supplier_linked_customer_id')) {
    function ame_supplier_linked_customer_id(mysqli $db, int $supplierId): int
    {
        if ($supplierId <= 0) {
            return 0;
        }
        $st = @$db->prepare(
            'SELECT id FROM customers WHERE linked_supplier_id = ? AND ' . ame_customer_live_sql($db) . ' ORDER BY id ASC LIMIT 1'
        );
        if (!$st) {
            $st = @$db->prepare('SELECT id FROM customers WHERE linked_supplier_id = ? ORDER BY id ASC LIMIT 1');
        }
        if (!$st) {
            return 0;
        }
        $st->bind_param('i', $supplierId);
        $st->execute();
        $row = $st->get_result()->fetch_assoc();
        $st->close();
        return (int)($row['id'] ?? 0);
    }
}

/**
 * সাপ্লায়ার সেভের সময় যে কাস্টমারকে বাদ দেবে — লিংকড বা ডুয়াল-রোল একই মোবাইল।
 * শুধু সাধারণ ক্রেতা (is_supplier=0) হলে ০ — তখন আসল কনফ্লিক্ট।
 */
if (!function_exists('ame_customer_except_for_supplier_phone')) {
    function ame_customer_except_for_supplier_phone(mysqli $db, string $phone, int $supplierId = 0): int
    {
        if ($supplierId > 0) {
            $linked = ame_supplier_linked_customer_id($db, $supplierId);
            if ($linked > 0) {
                return $linked;
            }
        }
        $phoneKey = ame_customer_phone_key($phone);
        if ($phoneKey === '') {
            return 0;
        }
        $sql = 'SELECT id, phone, alt_phone, is_customer, is_supplier, linked_supplier_id FROM customers WHERE ' . ame_customer_live_sql($db);
        $res = @$db->query($sql);
        if (!$res) {
            $res = @$db->query('SELECT id, phone, is_customer, is_supplier, linked_supplier_id FROM customers');
        }
        if (!$res) {
            return 0;
        }
        $match = 0;
        $count = 0;
        while ($row = $res->fetch_assoc()) {
            $own = ame_customer_phone_key((string)($row['phone'] ?? ''));
            $alt = ame_customer_phone_key((string)($row['alt_phone'] ?? ''));
            if (($own === '' || $own !== $phoneKey) && ($alt === '' || $alt !== $phoneKey)) {
                continue;
            }
            $link = (int)($row['linked_supplier_id'] ?? 0);
            // অন্য সাপ্লায়ারের সাথে ইতিমধ্যে বাঁধা — বাদ নয়
            if ($link > 0 && $supplierId > 0 && $link !== $supplierId) {
                continue;
            }
            if ($link > 0 && $supplierId <= 0) {
                continue;
            }
            $count++;
            $match = (int)($row['id'] ?? 0);
        }
        $res->free();
        // এক মোবাইলে একজন লাইভ কাস্টমার = একই ব্যক্তি; সাপ্লায়ার সেভ/লিংক চলবে
        return $count === 1 ? $match : 0;
    }
}

if (!function_exists('ame_customer_ascii_digits')) {
    function ame_customer_ascii_digits(string $raw): string
    {
        $raw = strtr($raw, [
            '০' => '0', '১' => '1', '২' => '2', '৩' => '3', '৪' => '4',
            '৫' => '5', '৬' => '6', '৭' => '7', '৮' => '8', '৯' => '9',
        ]);
        $digits = preg_replace('/\D+/', '', $raw);
        return is_string($digits) ? $digits : '';
    }
}

if (!function_exists('ame_customer_phone_key')) {
    function ame_customer_phone_key(string $raw): string
    {
        $digits = ame_customer_ascii_digits($raw);
        if ($digits === '') {
            return '';
        }
        if (str_starts_with($digits, '880') && strlen($digits) > 11) {
            $digits = substr($digits, 3);
            if ($digits !== '' && $digits[0] !== '0') {
                $digits = '0' . $digits;
            }
        }
        if (strlen($digits) === 10 && $digits[0] === '1') {
            $digits = '0' . $digits;
        }
        return $digits;
    }
}

if (!function_exists('ame_customer_phone_store')) {
    function ame_customer_phone_store(string $raw): ?string
    {
        if (trim($raw) === '') {
            return null;
        }
        $key = ame_customer_phone_key($raw);
        if (strlen($key) >= 10 && strlen($key) <= 20) {
            return $key;
        }
        $trim = trim($raw);
        $trim = function_exists('mb_substr') ? mb_substr($trim, 0, 20, 'UTF-8') : substr($trim, 0, 20);
        return $trim === '' ? null : $trim;
    }
}

if (!function_exists('ame_customer_code_key')) {
    function ame_customer_code_key(string $raw): string
    {
        $raw = preg_replace('/\s+/u', '', trim($raw));
        $raw = is_string($raw) ? $raw : '';
        if ($raw === '') {
            return '';
        }
        return function_exists('mb_strtolower') ? mb_strtolower($raw, 'UTF-8') : strtolower($raw);
    }
}

if (!function_exists('ame_customer_nid_key')) {
    function ame_customer_nid_key(string $raw): string
    {
        $raw = strtr(trim($raw), [
            '০' => '0', '১' => '1', '২' => '2', '৩' => '3', '৪' => '4',
            '৫' => '5', '৬' => '6', '৭' => '7', '৮' => '8', '৯' => '9',
        ]);
        $raw = preg_replace('/[\s\-]+/u', '', $raw);
        return is_string($raw) ? $raw : '';
    }
}

if (!function_exists('ame_customer_nid_store')) {
    function ame_customer_nid_store(string $raw): string
    {
        $key = ame_customer_nid_key($raw);
        if ($key === '') {
            return '';
        }
        return function_exists('mb_substr') ? mb_substr($key, 0, 30, 'UTF-8') : substr($key, 0, 30);
    }
}

/** ক্রেতার লিংকড সাপ্লায়ার আইডি — এডিটে নিজের মোবাইলকে ডুপ্লিকেট ধরা বন্ধ। */
if (!function_exists('ame_customer_linked_supplier_id')) {
    function ame_customer_linked_supplier_id(mysqli $db, int $customerId): int
    {
        if ($customerId <= 0) {
            return 0;
        }
        $sid = 0;
        $st = @$db->prepare('SELECT linked_supplier_id FROM customers WHERE id = ? LIMIT 1');
        if ($st) {
            $st->bind_param('i', $customerId);
            $st->execute();
            $row = $st->get_result()->fetch_assoc();
            $st->close();
            $sid = (int)($row['linked_supplier_id'] ?? 0);
        }
        if ($sid > 0) {
            return $sid;
        }
        // কিছু দোকানে লিংক কলাম খালি — একই মোবাইলের সাপ্লায়ার রো খুঁজে বাদ দিন
        $phone = '';
        $ps = @$db->prepare('SELECT phone FROM customers WHERE id = ? LIMIT 1');
        if ($ps) {
            $ps->bind_param('i', $customerId);
            $ps->execute();
            $prow = $ps->get_result()->fetch_assoc();
            $ps->close();
            $phone = (string)($prow['phone'] ?? '');
        }
        $key = ame_customer_phone_key($phone);
        if ($key === '') {
            return 0;
        }
        $res = @$db->query('SELECT id, phone, alt_phone, purged_at FROM suppliers');
        if (!$res) {
            $res = @$db->query('SELECT id, phone, alt_phone FROM suppliers');
        }
        if (!$res) {
            return 0;
        }
        $match = 0;
        $count = 0;
        while ($row = $res->fetch_assoc()) {
            if (ame_supplier_row_is_gone($row)) {
                continue;
            }
            $own = ame_customer_phone_key((string)($row['phone'] ?? ''));
            $alt = ame_customer_phone_key((string)($row['alt_phone'] ?? ''));
            if (($own !== '' && $own === $key) || ($alt !== '' && $alt === $key)) {
                $count++;
                $match = (int)($row['id'] ?? 0);
            }
        }
        $res->free();
        return $count === 1 ? $match : 0;
    }
}

/** পার্জ করা সাপ্লায়ার তালিকায় নেই — মোবাইল খালি ধরা হবে। */
if (!function_exists('ame_supplier_row_is_gone')) {
    function ame_supplier_row_is_gone(array $row): bool
    {
        if (!array_key_exists('purged_at', $row)) {
            return false;
        }
        $at = trim((string) $row['purged_at']);
        return $at !== '' && $at !== '0000-00-00 00:00:00';
    }
}

/** সাপ্লায়ার রো এখনো তালিকায় আছে কিনা। মুছে ফেলা বা না-থাকা = নাই। */
if (!function_exists('ame_supplier_id_is_live')) {
    function ame_supplier_id_is_live(mysqli $db, int $id): bool
    {
        if ($id <= 0) {
            return false;
        }
        $st = @$db->prepare('SELECT purged_at FROM suppliers WHERE id = ? LIMIT 1');
        if ($st) {
            $st->bind_param('i', $id);
            $st->execute();
            $row = $st->get_result()->fetch_assoc();
            $st->close();
            return is_array($row) && !ame_supplier_row_is_gone($row);
        }
        $st = @$db->prepare('SELECT id FROM suppliers WHERE id = ? LIMIT 1');
        if (!$st) {
            return false;
        }
        $st->bind_param('i', $id);
        $st->execute();
        $row = $st->get_result()->fetch_assoc();
        $st->close();
        return is_array($row);
    }
}

/** সাপ্লায়ার টেবিলে একই মোবাইল আছে কিনা (পার্জ বাদে)। */
if (!function_exists('ame_supplier_phone_taken')) {
    function ame_supplier_phone_taken(mysqli $db, string $phone, int $exceptSupplierId = 0): bool
    {
        $phoneKey = ame_customer_phone_key($phone);
        if ($phoneKey === '') {
            return false;
        }
        $sql = 'SELECT id, phone, alt_phone, purged_at FROM suppliers';
        if (function_exists('ame_supplier_live_sql')) {
            $sql .= ' WHERE ' . ame_supplier_live_sql($db);
        }
        $res = @$db->query($sql);
        if (!$res) {
            $res = @$db->query('SELECT id, phone, purged_at FROM suppliers');
        }
        if (!$res) {
            $res = @$db->query('SELECT id, phone FROM suppliers');
        }
        if (!$res) {
            return false;
        }
        while ($row = $res->fetch_assoc()) {
            if (ame_supplier_row_is_gone($row)) {
                continue;
            }
            $id = (int)($row['id'] ?? 0);
            if ($exceptSupplierId > 0 && $id === $exceptSupplierId) {
                continue;
            }
            $own = ame_customer_phone_key((string)($row['phone'] ?? ''));
            $alt = ame_customer_phone_key((string)($row['alt_phone'] ?? ''));
            if (($own !== '' && $own === $phoneKey) || ($alt !== '' && $alt === $phoneKey)) {
                $res->free();
                return true;
            }
        }
        $res->free();
        return false;
    }
}

/**
 * @param int $exceptCustomerId কাস্টমার এডিট
 * @param int $exceptSupplierId সাপ্লায়ার এডিট (কাস্টমার চেক এড়িয়ে)
 */
if (!function_exists('ame_customer_identity_flags')) {
    function ame_customer_identity_flags(
        mysqli $db,
        string $code,
        string $phone,
        string $nid,
        int $exceptCustomerId = 0,
        int $exceptSupplierId = 0
    ): array {
        $flags = ['code' => false, 'phone' => false, 'nid' => false, 'error' => false, 'phone_party' => ''];
        $codeKey = ame_customer_code_key($code);
        $phoneKey = ame_customer_phone_key($phone);
        $nidKey = ame_customer_nid_key($nid);
        if ($codeKey === '' && $phoneKey === '' && $nidKey === '') {
            return $flags;
        }

        if ($exceptCustomerId <= 0 && $exceptSupplierId > 0) {
            $exceptCustomerId = ame_supplier_linked_customer_id($db, $exceptSupplierId);
            if ($exceptCustomerId <= 0 && $phoneKey !== '') {
                $exceptCustomerId = ame_customer_except_for_supplier_phone($db, $phone, $exceptSupplierId);
            }
        }

        $custSql = 'SELECT id, customer_code, phone, alt_phone, nid, is_customer, is_supplier, linked_supplier_id FROM customers';
        if (function_exists('ame_customer_live_sql')) {
            $custSql .= ' WHERE ' . ame_customer_live_sql($db);
        }
        $res = @$db->query($custSql);
        if (!$res) {
            $res = @$db->query('SELECT id, customer_code, phone, is_customer, is_supplier, linked_supplier_id FROM customers');
        }
        if (!$res) {
            $flags['error'] = true;
            return $flags;
        }
        while ($row = $res->fetch_assoc()) {
            $id = (int)($row['id'] ?? 0);
            if ($exceptCustomerId > 0 && $id === $exceptCustomerId) {
                continue;
            }
            $linkedSup = (int)($row['linked_supplier_id'] ?? 0);
            if ($exceptSupplierId > 0 && $linkedSup === $exceptSupplierId) {
                continue;
            }
            /* সাপ্লায়ার মুছে ফেলার পর পড়ে থাকা ব্রিজ রো আর আটকাবে না। টাকা স্পর্শ নয়। */
            $bridgeOnly = !empty($row['is_supplier']) && (string)($row['is_customer'] ?? '1') === '0';
            if ($bridgeOnly && ($linkedSup <= 0 || !ame_supplier_id_is_live($db, $linkedSup))) {
                continue;
            }
            if ($codeKey !== '' && ame_customer_code_key((string)($row['customer_code'] ?? '')) === $codeKey) {
                $flags['code'] = true;
            }
            if ($phoneKey !== '') {
                $own = ame_customer_phone_key((string)($row['phone'] ?? ''));
                $alt = ame_customer_phone_key((string)($row['alt_phone'] ?? ''));
                if (($own !== '' && $own === $phoneKey) || ($alt !== '' && $alt === $phoneKey)) {
                    $flags['phone'] = true;
                    $flags['phone_party'] = !empty($row['is_supplier']) && (string)($row['is_customer'] ?? '1') === '0'
                        ? 'supplier'
                        : 'customer';
                }
            }
            if ($nidKey !== '' && ame_customer_nid_key((string)($row['nid'] ?? '')) === $nidKey) {
                $flags['nid'] = true;
            }
        }
        $res->free();

        if ($exceptSupplierId <= 0 && $exceptCustomerId > 0) {
            $exceptSupplierId = ame_customer_linked_supplier_id($db, $exceptCustomerId);
        }
        if ($phoneKey !== '' && !$flags['phone'] && ame_supplier_phone_taken($db, $phone, $exceptSupplierId)) {
            $flags['phone'] = true;
            $flags['phone_party'] = 'supplier';
        }

        return $flags;
    }
}

if (!function_exists('ame_customer_identity_taken')) {
    function ame_customer_identity_taken(
        mysqli $db,
        string $code,
        string $phone,
        string $nid,
        int $exceptCustomerId = 0,
        int $exceptSupplierId = 0
    ): ?string {
        $flags = ame_customer_identity_flags($db, $code, $phone, $nid, $exceptCustomerId, $exceptSupplierId);
        if ($flags['error']) {
            return 'কাস্টমার/সাপ্লায়ার মিলিয়ে দেখা যায়নি। আবার চেষ্টা করুন।';
        }
        $parts = [];
        if ($flags['code']) {
            $parts[] = 'এই আইডি নম্বরে আগে থেকে একজন কাস্টমার আছে। অন্য আইডি দিন।';
        }
        if ($flags['phone']) {
            $who = ($flags['phone_party'] ?? '') === 'supplier' ? 'সাপ্লায়ার' : 'কাস্টমার';
            $parts[] = "এই মোবাইল নম্বরে আগে থেকে একজন {$who} আছে। এক নম্বরে কাস্টমার বা সাপ্লায়ার মাত্র একজনই থাকবে।";
        }
        if ($flags['nid']) {
            $parts[] = 'এই এনআইডি নম্বরে আগে থেকে একজন কাস্টমার আছে। এক এনআইডিতে একাধিক কাস্টমার সেভ হবে না।';
        }
        return $parts === [] ? null : implode(' ', $parts);
    }
}

/**
 * স্ট্যাটাস শুধু বদলায় — ব্যালেন্স/অ্যামাউন্ট স্পর্শ করে না।
 * লিংকড সাপ্লায়ার↔কাস্টমার স্ট্যাটাস মিলিয়ে রাখে।
 */
if (!function_exists('ame_party_set_active_status')) {
    function ame_party_set_active_status(mysqli $db, string $party, int $id, bool $enabled): bool
    {
        if ($id <= 0) {
            return false;
        }
        if ($party === 'customer') {
            if (!function_exists('ame_customer_status_store')) {
                return false;
            }
            $status = ame_customer_status_store($db, $enabled);
            $upd = $db->prepare('UPDATE customers SET status = ? WHERE id = ?');
            if (!$upd) {
                return false;
            }
            $upd->bind_param('si', $status, $id);
            $ok = $upd->execute();
            $upd->close();
            if (!$ok) {
                return false;
            }
            $link = @$db->prepare('SELECT linked_supplier_id FROM customers WHERE id = ? LIMIT 1');
            if ($link) {
                $link->bind_param('i', $id);
                $link->execute();
                $row = $link->get_result()->fetch_assoc();
                $link->close();
                $sid = (int)($row['linked_supplier_id'] ?? 0);
                if ($sid > 0 && function_exists('ame_supplier_status_store')) {
                    $sStatus = ame_supplier_status_store($db, $enabled);
                    $su = $db->prepare('UPDATE suppliers SET status = ?, updated_at = NOW() WHERE id = ?');
                    if ($su) {
                        $su->bind_param('si', $sStatus, $sid);
                        $su->execute();
                        $su->close();
                    }
                }
            }
            return true;
        }

        if ($party === 'supplier') {
            if (!function_exists('ame_supplier_status_store')) {
                return false;
            }
            $status = ame_supplier_status_store($db, $enabled);
            $upd = $db->prepare('UPDATE suppliers SET status = ?, updated_at = NOW() WHERE id = ?');
            if (!$upd) {
                return false;
            }
            $upd->bind_param('si', $status, $id);
            $ok = $upd->execute();
            $upd->close();
            if (!$ok) {
                return false;
            }
            if (function_exists('ame_customer_status_store')) {
                $cStatus = ame_customer_status_store($db, $enabled);
                /* শুধু সাপ্লায়ার-ব্রিজ (is_customer=0) — আসল কাস্টমার নিষ্ক্রিয় হবে না */
                if ($enabled) {
                    $cu = $db->prepare('UPDATE customers SET status = ? WHERE linked_supplier_id = ?');
                    if ($cu) {
                        $cu->bind_param('si', $cStatus, $id);
                        $cu->execute();
                        $cu->close();
                    }
                } else {
                    $cu = $db->prepare(
                        'UPDATE customers SET status = ? WHERE linked_supplier_id = ?
                         AND (is_customer = 0 OR is_customer IS NULL AND is_supplier = 1)'
                    );
                    if (!$cu) {
                        $cu = $db->prepare(
                            'UPDATE customers SET status = ? WHERE linked_supplier_id = ? AND is_customer = 0'
                        );
                    }
                    if ($cu) {
                        $cu->bind_param('si', $cStatus, $id);
                        $cu->execute();
                        $cu->close();
                    }
                }
            }
            return true;
        }

        return false;
    }
}

