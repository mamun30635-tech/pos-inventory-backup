<?php
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/contacts_ui.php';
ame_contacts_ensure_schema($db);

$filter_group = (int) ($_GET['group_id'] ?? 0);
$q = trim((string) ($_GET['q'] ?? ''));

$total = (int) ($db->query('SELECT COUNT(*) c FROM contacts')->fetch_assoc()['c'] ?? 0);
$groups_count = (int) ($db->query('SELECT COUNT(*) c FROM contact_groups')->fetch_assoc()['c'] ?? 0);

$sql = 'SELECT c.*, g.group_name FROM contacts c LEFT JOIN contact_groups g ON g.id = c.group_id WHERE 1=1';
$types = '';
$params = [];
if ($filter_group > 0) {
    $sql .= ' AND c.group_id = ?';
    $types .= 'i';
    $params[] = $filter_group;
}
if ($q !== '') {
    $sql .= ' AND (c.name LIKE ? OR c.phone LIKE ? OR IFNULL(c.address,"") LIKE ? OR IFNULL(c.email,"") LIKE ? OR IFNULL(g.group_name,"") LIKE ?)';
    $like = '%' . $q . '%';
    $types .= 'sssss';
    array_push($params, $like, $like, $like, $like, $like);
}
$sql .= ' ORDER BY c.name ASC LIMIT 500';
$stmt = $db->prepare($sql);
$rows = [];
if ($stmt) {
    if ($types !== '') {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $res = $stmt->get_result();
    while ($row = $res->fetch_assoc()) {
        $rows[] = $row;
    }
    $stmt->close();
}

$focus_group = null;
$outside = [];
if ($filter_group > 0) {
    $gst = $db->prepare('SELECT id, group_name FROM contact_groups WHERE id = ? LIMIT 1');
    if ($gst) {
        $gst->bind_param('i', $filter_group);
        $gst->execute();
        $focus_group = $gst->get_result()->fetch_assoc() ?: null;
        $gst->close();
    }
    $ost = $db->prepare('SELECT id, name, phone FROM contacts WHERE group_id IS NULL OR group_id <> ? ORDER BY name ASC LIMIT 500');
    if ($ost) {
        $ost->bind_param('i', $filter_group);
        $ost->execute();
        $ores = $ost->get_result();
        while ($orow = $ores->fetch_assoc()) {
            $outside[] = $orow;
        }
        $ost->close();
    }
}

if (!headers_sent()) {
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
}
include __DIR__ . '/../../partials/header.php';
echo ame_contacts_styles();
ame_contacts_page_open('যোগাযোগ তালিকা', 'নাম, ফোন, গ্রুপ — দ্রুত খুঁজুন ও যোগাযোগ করুন');
$csrf = csrf_token();
?>
<?php if ($focus_group): ?>
<div class="ame-ct-card" id="ameCtMembers" data-group-id="<?php echo (int) $focus_group['id']; ?>">
    <h2 style="margin:0 0 8px;font-size:18px"><?php echo htmlspecialchars($focus_group['group_name'], ENT_QUOTES, 'UTF-8'); ?></h2>
    <p style="margin:0 0 12px">এই গ্রুপের সদস্য: <b id="ameCtHere"><?php echo count($rows); ?></b>। সদস্য সরালে কন্টাক্ট মুছে যায় না।</p>
    <div id="ameCtMemNote" class="ame-ct-flash ok" hidden></div>
    <form id="ameCtAddOld" class="ame-ct-member-box">
        <select id="ameCtPick" class="ame-ct-select" <?php echo $outside === [] ? 'disabled' : ''; ?>>
            <?php if ($outside === []): ?>
            <option value="">যোগ করার মতো আলাদা কন্টাক্ট নেই</option>
            <?php else: foreach ($outside as $orow): ?>
            <option value="<?php echo (int) $orow['id']; ?>"><?php echo htmlspecialchars($orow['name'] . ' · ' . $orow['phone'], ENT_QUOTES, 'UTF-8'); ?></option>
            <?php endforeach; endif; ?>
        </select>
        <button type="submit" class="ame-ct-act" <?php echo $outside === [] ? 'disabled' : ''; ?>>গ্রুপে যোগ করুন</button>
    </form>
    <form id="ameCtAddNew" class="ame-ct-member-box" style="margin-top:10px">
        <input id="ameCtNewName" class="ame-ct-input" type="text" maxlength="100" placeholder="নতুন সদস্যের নাম" autocomplete="name">
        <input id="ameCtNewPhone" class="ame-ct-input" type="tel" maxlength="20" placeholder="মোবাইল" inputmode="tel">
        <button type="submit" class="ame-ct-act">নতুন সদস্য যোগ</button>
    </form>
</div>
<?php endif; ?>
<div class="ame-ct-grid">
    <div class="ame-ct-stat"><span>মোট যোগাযোগ</span><b><?php echo (int) $total; ?></b></div>
    <div class="ame-ct-stat"><span>গ্রুপ</span><b><?php echo (int) $groups_count; ?></b></div>
    <div class="ame-ct-stat"><span>ফলাফল</span><b><?php echo count($rows); ?></b></div>
</div>
<div class="ame-ct-card">
    <div class="ame-ct-toolbar">
        <form method="get" class="grow" style="display:flex;flex-wrap:wrap;gap:8px;margin:0;align-items:center">
            <input class="ame-ct-input" type="search" name="q" value="<?php echo htmlspecialchars($q, ENT_QUOTES, 'UTF-8'); ?>" placeholder="নাম, ফোন, ইমেইল, ঠিকানা…" autocomplete="off">
            <select class="ame-ct-select" name="group_id" style="max-width:220px;flex:1">
                <option value="0">সব গ্রুপ</option>
                <?php
                $gs = $db->query('SELECT id, group_name FROM contact_groups ORDER BY group_name ASC');
                while ($g = $gs->fetch_assoc()):
                    $gid = (int) $g['id'];
                ?>
                <option value="<?php echo $gid; ?>" <?php echo $filter_group === $gid ? 'selected' : ''; ?>><?php echo htmlspecialchars($g['group_name'], ENT_QUOTES, 'UTF-8'); ?></option>
                <?php endwhile; ?>
            </select>
            <button type="submit" class="ame-ct-btn ghost">খুঁজুন</button>
        </form>
        <a href="add.php" class="ame-ct-btn primary">+ নতুন যোগাযোগ</a>
        <a href="groups.php" class="ame-ct-btn ghost">গ্রুপ পরিচালনা</a>
    </div>
    <div class="ame-ct-table-wrap">
        <table class="ame-ct-table">
            <thead>
                <tr>
                    <th>নাম</th>
                    <th>যোগাযোগ</th>
                    <th>গ্রুপ</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                <?php if ($rows === []): ?>
                <tr><td colspan="4" class="ame-ct-empty">কোনো যোগাযোগ নেই। «নতুন যোগাযোগ» দিয়ে শুরু করুন।</td></tr>
                <?php else: foreach ($rows as $row):
                    $id = (int) $row['id'];
                    $phone = trim((string) ($row['phone'] ?? ''));
                    $email = trim((string) ($row['email'] ?? ''));
                    $wa = ($phone !== '' && function_exists('ame_whatsapp_url')) ? ame_whatsapp_url($phone) : '';
                ?>
                <tr>
                    <td><strong><?php echo htmlspecialchars($row['name'] ?? '', ENT_QUOTES, 'UTF-8'); ?></strong>
                        <?php $addr = trim((string) ($row['address'] ?? '')); if ($addr !== ''): ?>
                        <br><small style="color:#64748b"><?php echo htmlspecialchars($addr, ENT_QUOTES, 'UTF-8'); ?></small>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if ($phone !== ''): ?>
                        <a class="ame-ct-link" href="tel:<?php echo htmlspecialchars(preg_replace('/\s+/', '', $phone), ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($phone, ENT_QUOTES, 'UTF-8'); ?></a>
                        <?php if ($wa !== ''): ?> · <a class="ame-ct-wa" href="<?php echo htmlspecialchars($wa, ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener">WA</a><?php endif; ?>
                        <?php else: ?>—<?php endif; ?>
                        <?php if ($email !== ''): ?><br><a class="ame-ct-mail" href="mailto:<?php echo htmlspecialchars($email, ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($email, ENT_QUOTES, 'UTF-8'); ?></a><?php endif; ?>
                    </td>
                    <td><span class="ame-ct-pill"><?php echo htmlspecialchars($row['group_name'] ?? '—', ENT_QUOTES, 'UTF-8'); ?></span></td>
                    <td>
                        <div class="ame-ct-row-actions">
                            <a class="ame-ct-link" href="edit.php?id=<?php echo $id; ?>">সম্পাদনা</a>
                            <?php if ($focus_group): ?>
                            <button type="button" class="ame-ct-act danger" data-remove="<?php echo $id; ?>">গ্রুপ থেকে সরান</button>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php if ($focus_group): ?>
<div id="ameCtRm" class="ame-ct-modal" hidden>
    <div class="ame-ct-dialog">
        <h2>গ্রুপ থেকে সরাবেন?</h2>
        <p style="margin:0">কন্টাক্ট মুছবে না। শুধু এই গ্রুপের যোগসূত্র সরবে।</p>
        <div class="ame-ct-row-actions" style="margin-top:14px">
            <button type="button" class="ame-ct-act danger" id="ameCtRmYes">সরিয়ে দিন</button>
            <button type="button" class="ame-ct-act" id="ameCtRmNo">বাতিল</button>
        </div>
    </div>
</div>
<script>
(function () {
    var csrf = <?php echo json_encode($csrf, JSON_UNESCAPED_UNICODE); ?>;
    var gid = <?php echo (int) $focus_group['id']; ?>;
    var note = document.getElementById('ameCtMemNote');
    var countEl = document.getElementById('ameCtHere');
    var removing = 0;
    var box = document.getElementById('ameCtRm');
    function say(text, ok) {
        note.hidden = false;
        note.textContent = text;
        note.className = 'ame-ct-flash ' + (ok ? 'ok' : 'err');
    }
    function post(fields) {
        var body = new URLSearchParams(fields);
        body.set('csrf_token', csrf);
        body.set('group_id', String(gid));
        return fetch('group_api.php', {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
                'X-Requested-With': 'fetch',
                'Accept': 'application/json'
            },
            body: body
        }).then(function (res) { return res.json(); });
    }
    function publish(total) {
        countEl.textContent = String(total);
        try {
            var channel = new BroadcastChannel('ame-ct-groups');
            channel.postMessage({ id: gid, total: total });
        } catch (e) {}
    }
    function addRow(id, name, phone) {
        var tbody = document.querySelector('.ame-ct-table tbody');
        var empty = tbody.querySelector('.ame-ct-empty');
        if (empty) empty.closest('tr').remove();
        var tr = document.createElement('tr');
        tr.innerHTML = '<td><strong></strong></td><td></td><td><span class="ame-ct-pill"></span></td><td><div class="ame-ct-row-actions"><button type="button" class="ame-ct-act danger" data-remove="">গ্রুপ থেকে সরান</button></div></td>';
        tr.querySelector('strong').textContent = name;
        tr.querySelector('td:nth-child(2)').textContent = phone;
        tr.querySelector('.ame-ct-pill').textContent = document.querySelector('#ameCtMembers h2').textContent;
        tr.querySelector('[data-remove]').setAttribute('data-remove', String(id));
        tbody.appendChild(tr);
    }
    document.getElementById('ameCtAddOld').addEventListener('submit', function (ev) {
        ev.preventDefault();
        var pick = document.getElementById('ameCtPick');
        if (!pick.value) {
            say('যোগ করার মতো কন্টাক্ট নেই। নতুন সদস্যের নাম ও মোবাইল দিন।', false);
            return;
        }
        var label = pick.options[pick.selectedIndex].text;
        post({ action: 'add_existing', contact_id: pick.value }).then(function (data) {
            if (!data.ok) { say(data.message || 'সদস্য যোগ করা যায়নি।', false); return; }
            var parts = label.split(' · ');
            addRow(pick.value, parts[0] || label, parts.slice(1).join(' · '));
            pick.remove(pick.selectedIndex);
            if (!pick.options.length) {
                var opt = document.createElement('option');
                opt.value = '';
                opt.textContent = 'যোগ করার মতো আলাদা কন্টাক্ট নেই';
                pick.appendChild(opt);
                pick.disabled = true;
                ev.target.querySelector('button').disabled = true;
            }
            publish(data.total);
            say(data.message, true);
        }).catch(function () { say('সদস্য যোগ করা যায়নি।', false); });
    });
    document.getElementById('ameCtAddNew').addEventListener('submit', function (ev) {
        ev.preventDefault();
        var name = document.getElementById('ameCtNewName').value.trim();
        var phone = document.getElementById('ameCtNewPhone').value.trim();
        post({ action: 'add_new', name: name, phone: phone }).then(function (data) {
            if (!data.ok) { say(data.message || 'সদস্য যোগ করা যায়নি।', false); return; }
            addRow(data.contact_id, data.name, data.phone);
            document.getElementById('ameCtNewName').value = '';
            document.getElementById('ameCtNewPhone').value = '';
            publish(data.total);
            say(data.message, true);
        }).catch(function () { say('সদস্য যোগ করা যায়নি।', false); });
    });
    document.querySelector('.ame-ct-table').addEventListener('click', function (ev) {
        var btn = ev.target.closest('[data-remove]');
        if (!btn) return;
        removing = btn.getAttribute('data-remove');
        box.hidden = false;
    });
    document.getElementById('ameCtRmNo').addEventListener('click', function () {
        box.hidden = true;
        removing = 0;
    });
    document.getElementById('ameCtRmYes').addEventListener('click', function () {
        if (!removing) return;
        var id = removing;
        post({ action: 'remove_member', contact_id: id }).then(function (data) {
            if (!data.ok) { say(data.message || 'সদস্য সরানো যায়নি।', false); box.hidden = true; return; }
            var btn = document.querySelector('[data-remove="' + id + '"]');
            if (btn) btn.closest('tr').remove();
            var tbody = document.querySelector('.ame-ct-table tbody');
            if (!tbody.querySelector('tr')) {
                var tr = document.createElement('tr');
                tr.innerHTML = '<td colspan="4" class="ame-ct-empty">কোনো যোগাযোগ নেই। «নতুন যোগাযোগ» দিয়ে শুরু করুন।</td>';
                tbody.appendChild(tr);
            }
            publish(data.total);
            box.hidden = true;
            removing = 0;
            say(data.message, true);
        }).catch(function () { say('সদস্য সরানো যায়নি।', false); });
    });
})();
</script>
<?php endif; ?>
<?php
ame_contacts_page_close();
include __DIR__ . '/../../partials/footer.php';