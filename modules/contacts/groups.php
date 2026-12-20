<?php
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/contacts_ui.php';
admin_only();
ame_contacts_ensure_schema($db);
if (!headers_sent()) {
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
}
include __DIR__ . '/../../partials/header.php';
echo ame_contacts_styles();
ame_contacts_page_open('যোগাযোগ গ্রুপ', 'Organize contacts by area, type, or team');
$csrf = csrf_token();
?>
<div id="ameCtLive" class="ame-ct-flash ok" hidden></div>
<div class="ame-ct-card">
    <form action="process_group.php" method="post" class="ame-ct-toolbar">
        <?php echo csrf_field(); ?>
        <input type="text" name="group_name" class="ame-ct-input grow" placeholder="গ্রুপের নাম" required maxlength="100">
        <button type="submit" class="ame-ct-btn primary">তৈরি করুন</button>
    </form>
</div>
<div class="ame-ct-card ame-ct-table-wrap" style="padding:0;border:none;box-shadow:none">
    <table class="ame-ct-table ame-ct-groups">
        <thead><tr><th>গ্রুপ</th><th style="text-align:center">সদস্য</th><th>তালিকা</th><th>কাজ</th></tr></thead>
        <tbody id="ameCtGroups">
        <?php
        $groups = $db->query('SELECT g.id, g.group_name, (SELECT COUNT(*) FROM contacts c WHERE c.group_id = g.id) AS total FROM contact_groups g ORDER BY g.group_name');
        if (!$groups || $groups->num_rows === 0):
        ?>
            <tr class="ame-ct-none"><td colspan="4" class="ame-ct-empty">কোনো গ্রুপ নেই।</td></tr>
        <?php else: while ($g = $groups->fetch_assoc()): $gid = (int) $g['id']; ?>
            <tr data-group-id="<?php echo $gid; ?>">
                <td><strong class="ame-ct-gname"><?php echo htmlspecialchars($g['group_name'], ENT_QUOTES, 'UTF-8'); ?></strong></td>
                <td class="ame-ct-gtotal" style="text-align:center;font-weight:800"><?php echo (int) $g['total']; ?></td>
                <td><a class="ame-ct-link" href="list.php?group_id=<?php echo $gid; ?>">তালিকা</a></td>
                <td>
                    <div class="ame-ct-row-actions">
                        <button type="button" class="ame-ct-act" data-edit>সম্পাদনা</button>
                        <button type="button" class="ame-ct-act danger" data-del>মুছুন</button>
                    </div>
                </td>
            </tr>
        <?php endwhile; endif; ?>
        </tbody>
    </table>
</div>
<p style="text-align:center"><a href="list.php">← যোগাযোগ তালিকা</a></p>

<div id="ameCtEdit" class="ame-ct-modal" hidden>
    <form class="ame-ct-dialog" id="ameCtEditForm">
        <h2>গ্রুপ সম্পাদনা</h2>
        <label class="ame-ct-label" for="ameCtEditName">গ্রুপের নাম</label>
        <input id="ameCtEditName" class="ame-ct-input" type="text" maxlength="100" required autocomplete="off">
        <p id="ameCtEditErr" class="ame-ct-err" hidden></p>
        <div class="ame-ct-row-actions" style="margin-top:14px">
            <button type="submit" class="ame-ct-act">সংরক্ষণ</button>
            <button type="button" class="ame-ct-act" id="ameCtEditCancel">বাতিল</button>
        </div>
    </form>
</div>
<div id="ameCtDel" class="ame-ct-modal" hidden>
    <div class="ame-ct-dialog">
        <h2>গ্রুপ মুছবেন?</h2>
        <p id="ameCtDelText" style="margin:0 0 8px;font-weight:700"></p>
        <p style="margin:0;color:#334155">কন্টাক্ট, ক্রেতা বা সরবরাহকারী মুছবে না। শুধু এই গ্রুপের যোগসূত্র সরবে।</p>
        <p id="ameCtDelErr" class="ame-ct-err" hidden></p>
        <div class="ame-ct-row-actions" style="margin-top:14px">
            <button type="button" class="ame-ct-act danger" id="ameCtDelYes">মুছে ফেলুন</button>
            <button type="button" class="ame-ct-act" id="ameCtDelNo">বাতিল</button>
        </div>
    </div>
</div>
<script>
(function () {
    var csrf = <?php echo json_encode($csrf, JSON_UNESCAPED_UNICODE); ?>;
    var live = document.getElementById('ameCtLive');
    var editBox = document.getElementById('ameCtEdit');
    var editForm = document.getElementById('ameCtEditForm');
    var editName = document.getElementById('ameCtEditName');
    var editErr = document.getElementById('ameCtEditErr');
    var delBox = document.getElementById('ameCtDel');
    var delText = document.getElementById('ameCtDelText');
    var delErr = document.getElementById('ameCtDelErr');
    var editing = null;
    var deleting = null;

    function note(text, ok) {
        live.hidden = false;
        live.textContent = text;
        live.className = 'ame-ct-flash ' + (ok ? 'ok' : 'err');
    }
    function post(fields) {
        var body = new URLSearchParams(fields);
        body.set('csrf_token', csrf);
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
    function rowOf(id) {
        return document.querySelector('#ameCtGroups tr[data-group-id="' + id + '"]');
    }
    document.getElementById('ameCtGroups').addEventListener('click', function (ev) {
        var editBtn = ev.target.closest('[data-edit]');
        var delBtn = ev.target.closest('[data-del]');
        var tr = ev.target.closest('tr[data-group-id]');
        if (!tr) return;
        if (editBtn) {
            editing = tr.getAttribute('data-group-id');
            editName.value = tr.querySelector('.ame-ct-gname').textContent.trim();
            editErr.hidden = true;
            editBox.hidden = false;
            editName.focus();
        }
        if (delBtn) {
            deleting = tr.getAttribute('data-group-id');
            delText.textContent = '«' + tr.querySelector('.ame-ct-gname').textContent.trim() + '» মুছে ফেলবেন?';
            delErr.hidden = true;
            delBox.hidden = false;
        }
    });
    document.getElementById('ameCtEditCancel').addEventListener('click', function () {
        editBox.hidden = true;
        editing = null;
    });
    document.getElementById('ameCtDelNo').addEventListener('click', function () {
        delBox.hidden = true;
        deleting = null;
    });
    editForm.addEventListener('submit', function (ev) {
        ev.preventDefault();
        if (!editing) return;
        var keep = editing;
        var before = rowOf(keep).querySelector('.ame-ct-gname').textContent;
        var countBefore = rowOf(keep).querySelector('.ame-ct-gtotal').textContent;
        post({ action: 'update', id: keep, group_name: editName.value }).then(function (data) {
            if (!data.ok) {
                editErr.hidden = false;
                editErr.textContent = data.message || 'নাম আপডেট করা যায়নি।';
                rowOf(keep).querySelector('.ame-ct-gname').textContent = before;
                rowOf(keep).querySelector('.ame-ct-gtotal').textContent = countBefore;
                return;
            }
            rowOf(keep).querySelector('.ame-ct-gname').textContent = data.name;
            editBox.hidden = true;
            editing = null;
            note(data.message || 'গ্রুপের নাম আপডেট হয়েছে।', true);
        }).catch(function () {
            editErr.hidden = false;
            editErr.textContent = 'নাম আপডেট করা যায়নি।';
        });
    });
    document.getElementById('ameCtDelYes').addEventListener('click', function () {
        if (!deleting) return;
        var id = deleting;
        post({ action: 'delete', id: id }).then(function (data) {
            if (!data.ok) {
                delErr.hidden = false;
                delErr.textContent = data.message || 'গ্রুপ মুছে ফেলা যায়নি।';
                return;
            }
            var tr = rowOf(id);
            if (tr) tr.remove();
            if (!document.querySelector('#ameCtGroups tr[data-group-id]')) {
                var empty = document.createElement('tr');
                empty.className = 'ame-ct-none';
                empty.innerHTML = '<td colspan="4" class="ame-ct-empty">কোনো গ্রুপ নেই।</td>';
                document.getElementById('ameCtGroups').appendChild(empty);
            }
            delBox.hidden = true;
            deleting = null;
            note(data.message || 'গ্রুপ মুছে দেওয়া হয়েছে।', true);
        }).catch(function () {
            delErr.hidden = false;
            delErr.textContent = 'গ্রুপ মুছে ফেলা যায়নি।';
        });
    });
    function refreshCounts() {
        fetch('group_api.php?action=counts', { credentials: 'same-origin', headers: { 'Accept': 'application/json' } })
            .then(function (res) { return res.json(); })
            .then(function (data) {
                if (!data.ok || !data.groups) return;
                data.groups.forEach(function (g) {
                    var tr = rowOf(g.id);
                    if (tr) tr.querySelector('.ame-ct-gtotal').textContent = String(g.total);
                });
            }).catch(function () {});
    }
    window.addEventListener('pageshow', refreshCounts);
    window.addEventListener('focus', refreshCounts);
    try {
        var channel = new BroadcastChannel('ame-ct-groups');
        channel.onmessage = function (ev) {
            if (!ev.data || !ev.data.id) return;
            var tr = rowOf(ev.data.id);
            if (tr && typeof ev.data.total === 'number') {
                tr.querySelector('.ame-ct-gtotal').textContent = String(ev.data.total);
            }
        };
    } catch (e) {}
})();
</script>
<?php
ame_contacts_page_close();
include __DIR__ . '/../../partials/footer.php';
