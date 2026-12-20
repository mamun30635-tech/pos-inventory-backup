<?php
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/contacts_ui.php';
admin_only();
ame_contacts_ensure_schema($db);

$method = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
if ($method === 'POST') {
    $site = (string) ($_SERVER['HTTP_SEC_FETCH_SITE'] ?? '');
    if ($site !== '' && $site !== 'same-origin' && $site !== 'none') {
        ame_contacts_json(['ok' => false, 'message' => 'অনুরোধ বাতিল।'], 403);
    }
    csrf_verify();
}

$action = (string) ($_POST['action'] ?? $_GET['action'] ?? '');

function ame_contacts_group_row(mysqli $db, int $id): ?array
{
    $stmt = $db->prepare('SELECT id, group_name FROM contact_groups WHERE id = ? LIMIT 1');
    if (!$stmt) {
        return null;
    }
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    return $row ?: null;
}

function ame_contacts_group_total(mysqli $db, int $id): int
{
    $stmt = $db->prepare('SELECT COUNT(*) c FROM contacts WHERE group_id = ?');
    if (!$stmt) {
        return 0;
    }
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $n = (int) ($stmt->get_result()->fetch_assoc()['c'] ?? 0);
    $stmt->close();
    return $n;
}

if ($action === 'counts' && $method === 'GET') {
    $rows = [];
    $res = $db->query('SELECT g.id, (SELECT COUNT(*) FROM contacts c WHERE c.group_id = g.id) AS total FROM contact_groups g');
    if ($res) {
        while ($row = $res->fetch_assoc()) {
            $rows[] = ['id' => (int) $row['id'], 'total' => (int) $row['total']];
        }
    }
    ame_contacts_json(['ok' => true, 'groups' => $rows]);
}

if ($action === 'members' && $method === 'GET') {
    $gid = (int) ($_GET['group_id'] ?? 0);
    $group = ame_contacts_group_row($db, $gid);
    if (!$group) {
        ame_contacts_json(['ok' => false, 'message' => 'গ্রুপ খুঁজে পাওয়া যায়নি।'], 404);
    }
    $members = [];
    $stmt = $db->prepare('SELECT id, name, phone FROM contacts WHERE group_id = ? ORDER BY name ASC');
    if ($stmt) {
        $stmt->bind_param('i', $gid);
        $stmt->execute();
        $res = $stmt->get_result();
        while ($row = $res->fetch_assoc()) {
            $members[] = ['id' => (int) $row['id'], 'name' => (string) $row['name'], 'phone' => (string) $row['phone']];
        }
        $stmt->close();
    }
    $others = [];
    $stmt = $db->prepare('SELECT id, name, phone FROM contacts WHERE group_id IS NULL OR group_id <> ? ORDER BY name ASC LIMIT 500');
    if ($stmt) {
        $stmt->bind_param('i', $gid);
        $stmt->execute();
        $res = $stmt->get_result();
        while ($row = $res->fetch_assoc()) {
            $others[] = ['id' => (int) $row['id'], 'name' => (string) $row['name'], 'phone' => (string) $row['phone']];
        }
        $stmt->close();
    }
    ame_contacts_json([
        'ok' => true,
        'id' => $gid,
        'name' => (string) $group['group_name'],
        'total' => count($members),
        'members' => $members,
        'others' => $others,
    ]);
}

if ($method !== 'POST') {
    ame_contacts_json(['ok' => false, 'message' => 'এই কাজ শুধু ফর্ম থেকে করা যায়।'], 405);
}

if ($action === 'update') {
    $id = (int) ($_POST['id'] ?? 0);
    $name = clean_input($_POST['group_name'] ?? '');
    if ($id <= 0 || !ame_contacts_group_row($db, $id)) {
        ame_contacts_json(['ok' => false, 'message' => 'গ্রুপ খুঁজে পাওয়া যায়নি।'], 404);
    }
    if ($name === '') {
        ame_contacts_json(['ok' => false, 'message' => 'গ্রুপের নাম লিখুন।'], 422);
    }
    if (ame_contacts_group_name_taken($db, $name, $id)) {
        ame_contacts_json(['ok' => false, 'message' => 'এই নামের গ্রুপ আগে থেকেই আছে।'], 409);
    }
    $stmt = $db->prepare('UPDATE contact_groups SET group_name = ? WHERE id = ? LIMIT 1');
    if (!$stmt || !$stmt->bind_param('si', $name, $id) || !$stmt->execute()) {
        if ($stmt) {
            $stmt->close();
        }
        ame_contacts_json(['ok' => false, 'message' => 'নাম আপডেট করা যায়নি।'], 500);
    }
    $stmt->close();
    ame_contacts_json([
        'ok' => true,
        'message' => 'গ্রুপের নাম আপডেট হয়েছে।',
        'id' => $id,
        'name' => $name,
        'total' => ame_contacts_group_total($db, $id),
    ]);
}

if ($action === 'delete') {
    $id = (int) ($_POST['id'] ?? 0);
    if ($id <= 0 || !ame_contacts_group_row($db, $id)) {
        ame_contacts_json(['ok' => false, 'message' => 'গ্রুপ খুঁজে পাওয়া যায়নি।'], 404);
    }
    $db->begin_transaction();
    $ok = false;
    $unmap = $db->prepare('UPDATE contacts SET group_id = NULL WHERE group_id = ?');
    $drop = $db->prepare('DELETE FROM contact_groups WHERE id = ? LIMIT 1');
    if ($unmap && $drop && $unmap->bind_param('i', $id) && $unmap->execute() && $drop->bind_param('i', $id) && $drop->execute()) {
        $ok = true;
    }
    if ($unmap) {
        $unmap->close();
    }
    if ($drop) {
        $drop->close();
    }
    if (!$ok) {
        $db->rollback();
        ame_contacts_json(['ok' => false, 'message' => 'গ্রুপ মুছে ফেলা যায়নি।'], 500);
    }
    $db->commit();
    ame_contacts_json(['ok' => true, 'message' => 'গ্রুপ মুছে দেওয়া হয়েছে। যোগাযোগের রেকর্ড আগের মতো আছে।', 'id' => $id]);
}

if ($action === 'add_existing') {
    $gid = (int) ($_POST['group_id'] ?? 0);
    $cid = (int) ($_POST['contact_id'] ?? 0);
    if (!ame_contacts_group_row($db, $gid) || $cid <= 0) {
        ame_contacts_json(['ok' => false, 'message' => 'সদস্য বা গ্রুপ খুঁজে পাওয়া যায়নি।'], 404);
    }
    $stmt = $db->prepare('UPDATE contacts SET group_id = ? WHERE id = ? LIMIT 1');
    if (!$stmt || !$stmt->bind_param('ii', $gid, $cid) || !$stmt->execute() || $stmt->affected_rows < 0) {
        if ($stmt) {
            $stmt->close();
        }
        ame_contacts_json(['ok' => false, 'message' => 'সদস্য যোগ করা যায়নি।'], 500);
    }
    $changed = $stmt->affected_rows;
    $stmt->close();
    if ($changed === 0) {
        $check = $db->prepare('SELECT id FROM contacts WHERE id = ? AND group_id = ? LIMIT 1');
        $already = false;
        if ($check) {
            $check->bind_param('ii', $cid, $gid);
            $check->execute();
            $already = (bool) $check->get_result()->fetch_assoc();
            $check->close();
        }
        if ($already) {
            ame_contacts_json(['ok' => false, 'message' => 'এই সদস্য আগে থেকেই এই গ্রুপে আছেন।', 'total' => ame_contacts_group_total($db, $gid)], 409);
        }
        ame_contacts_json(['ok' => false, 'message' => 'সদস্য খুঁজে পাওয়া যায়নি।'], 404);
    }
    ame_contacts_json(['ok' => true, 'message' => 'সদস্য গ্রুপে যোগ হয়েছে।', 'id' => $gid, 'total' => ame_contacts_group_total($db, $gid)]);
}

if ($action === 'add_new') {
    $gid = (int) ($_POST['group_id'] ?? 0);
    $name = clean_input($_POST['name'] ?? '');
    $phone = clean_input($_POST['phone'] ?? '');
    if (!ame_contacts_group_row($db, $gid)) {
        ame_contacts_json(['ok' => false, 'message' => 'গ্রুপ খুঁজে পাওয়া যায়নি।'], 404);
    }
    if ($name === '' || $phone === '') {
        ame_contacts_json(['ok' => false, 'message' => 'সদস্যের নাম ও মোবাইল লিখুন।'], 422);
    }
    $stmt = $db->prepare('INSERT INTO contacts (group_id, name, phone) VALUES (?, ?, ?)');
    if (!$stmt || !$stmt->bind_param('iss', $gid, $name, $phone) || !$stmt->execute()) {
        if ($stmt) {
            $stmt->close();
        }
        ame_contacts_json(['ok' => false, 'message' => 'সদস্য যোগ করা যায়নি।'], 500);
    }
    $newId = (int) $stmt->insert_id;
    $stmt->close();
    ame_contacts_json([
        'ok' => true,
        'message' => 'নতুন সদস্য গ্রুপে যোগ হয়েছে।',
        'id' => $gid,
        'contact_id' => $newId,
        'name' => $name,
        'phone' => $phone,
        'total' => ame_contacts_group_total($db, $gid),
    ]);
}

if ($action === 'remove_member') {
    $gid = (int) ($_POST['group_id'] ?? 0);
    $cid = (int) ($_POST['contact_id'] ?? 0);
    if (!ame_contacts_group_row($db, $gid) || $cid <= 0) {
        ame_contacts_json(['ok' => false, 'message' => 'সদস্য বা গ্রুপ খুঁজে পাওয়া যায়নি।'], 404);
    }
    $stmt = $db->prepare('UPDATE contacts SET group_id = NULL WHERE id = ? AND group_id = ? LIMIT 1');
    if (!$stmt || !$stmt->bind_param('ii', $cid, $gid) || !$stmt->execute()) {
        if ($stmt) {
            $stmt->close();
        }
        ame_contacts_json(['ok' => false, 'message' => 'সদস্য সরানো যায়নি।'], 500);
    }
    $changed = $stmt->affected_rows;
    $stmt->close();
    if ($changed < 1) {
        ame_contacts_json(['ok' => false, 'message' => 'এই সদস্য এই গ্রুপে নেই।'], 404);
    }
    ame_contacts_json(['ok' => true, 'message' => 'সদস্য গ্রুপ থেকে সরানো হয়েছে। যোগাযোগ মুছে ফেলা হয়নি।', 'id' => $gid, 'contact_id' => $cid, 'total' => ame_contacts_group_total($db, $gid)]);
}

ame_contacts_json(['ok' => false, 'message' => 'এই কাজ চেনা যায়নি।'], 400);
