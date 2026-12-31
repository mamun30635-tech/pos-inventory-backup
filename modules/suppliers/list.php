<?php
require_once '../../includes/config.php';
require_once '../../includes/supplier_functions.php';
require_once '../../includes/purchase_functions.php';
require_once '../../includes/party_purge.php';
if (isset($db) && $db instanceof mysqli && function_exists('ame_super_admin_boot')) {
    ame_super_admin_boot($db);
}
$can_party_purge = function_exists('ame_party_purge_can') && ame_party_purge_can();

ame_supplier_schema_boot($db);

$q      = trim((string)($_GET['q'] ?? ''));
$status = (string)($_GET['status'] ?? '');
$btype  = (string)($_GET['btype'] ?? '');
$show_purged = $status === 'purged';

$where  = [];
$params = [];
$types  = '';
$where[] = $show_purged ? 'purged_at IS NOT NULL' : ame_supplier_live_sql($db);

if ($q !== '') {
    $where[] = '(name LIKE ? OR phone LIKE ? OR alt_phone LIKE ? OR business_name LIKE ? OR party_code LIKE ?)';
    $like = '%' . $q . '%';
    array_push($params, $like, $like, $like, $like, $like);
    $types .= 'sssss';
}
if ($status === '1') {
    $where[] = ame_supplier_status_active_sql();
} elseif ($status === '0') {
    $where[] = ame_supplier_status_inactive_sql();
}
if ($btype !== '') {
    $where[] = 'business_type = ?';
    $params[] = $btype;
    $types .= 's';
}

$sql = 'SELECT * FROM suppliers' . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . ' ORDER BY id DESC LIMIT 500';
if ($params) {
    $stmt = $db->prepare($sql);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $suppliers = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
} else {
    $suppliers = $db->query($sql)->fetch_all(MYSQLI_ASSOC);
}

include '../../partials/header.php';
?>
<link rel="stylesheet" href="/assets/css/ame-logo-spinner.css">
<style>
.sup-page-wrap { width: 100%; max-width: none; padding: 12px; box-sizing: border-box; }
.sup-page-wrap > .card {
    width: 100%; max-width: none; border: 1px solid #e2e8f0; border-radius: 12px;
    background: #fff; box-shadow: 0 4px 16px rgba(15, 23, 42, .06);
}
.sup-page-head { padding: 16px 16px 0 !important; }
.sup-page-head h3 { margin: 0 0 12px; color: #0f172a !important; }
.sup-page-links { display: flex; gap: 8px; flex-wrap: wrap; align-items: center; }
.sup-page-links a {
    display: inline-flex; align-items: center; padding: 7px 11px; border: 1px solid #15803d;
    border-radius: 999px; color: #15803d !important; text-decoration: none; font-size: 12.5px;
    font-weight: 700; white-space: nowrap;
}
.sup-page-links a:hover { background: #f0fdf4; color: #166534 !important; border-color: #166534; }
.sup-page-note { margin: 0 0 12px; font-size: 13px; color: #475569; }
.sup-toolbar {
    display: grid; grid-template-columns: minmax(200px, 2fr) minmax(135px, .9fr) minmax(160px, 1fr) auto auto;
    gap: 8px; align-items: center; margin: 0 0 14px;
}
.sup-toolbar input, .sup-toolbar select {
    width: 100%; min-width: 0; box-sizing: border-box; padding: 9px 11px;
    border: 1px solid #cbd5e1; border-radius: 8px; font-size: 13px;
    color: #0f172a; background: #fff;
}
.sup-toolbar input[type="text"] { min-width: 0; }
.sup-front { grid-column: 1 / -1; }
.sup-add-btn {
    display: inline-flex; align-items: center; gap: 6px;
    justify-content: center; background: #15803d; color: #fff !important;
    padding: 9px 13px; border: 1px solid #15803d; border-radius: 8px; text-decoration: none;
    font-weight: 700; font-size: 12.5px; white-space: nowrap; cursor: pointer;
}
.sup-add-btn:hover { background: #166534; border-color: #166534; }
.sup-toolbar .sup-search-btn {
    background: #fff !important; color: #15803d !important; border: 1px solid #15803d !important;
}
.sup-toolbar .sup-search-btn:hover { background: #f0fdf4 !important; color: #166534 !important; }
.sup-table-wrap { width: 100%; overflow-x: auto; overflow-y: visible; }
.sup-table { width: 100%; border-collapse: collapse; text-align: left; }
.sup-table thead tr { background: #15803d; color: #fff; }
.sup-table th { padding: 10px 11px; font-size: 12px; white-space: nowrap; }
.sup-table td { padding: 9px 11px; border-bottom: 1px solid #e2e8f0; font-size: 13px; color: #0f172a; }
.sup-table tbody tr:nth-child(even) { background: #f8fafc; }
.sup-table tbody tr:hover { background: #f0fdf4; }
.sup-table td:first-child, .sup-table td:nth-child(4) { font-weight: 700; color: #0f172a; }
.sup-name { font-weight: 700; color: #0f172a !important; }
.sup-sub { color: #475569; font-size: 11.5px; }
.sup-due { color: #b91c1c; font-weight: 800; text-align: right; white-space: nowrap; font-variant-numeric: tabular-nums; }
.sup-due.sup-due-credit { color: #15803d; }
.sup-status { display: inline-block; padding: 3px 9px; border-radius: 999px; font-size: 10.5px; font-weight: 700; white-space: nowrap; }
.sup-status.on { background: #dcfce7; color: #15803d; }
.sup-status.off { background: #f1f5f9; color: #64748b; }
.sup-actions {
    display: flex; flex-wrap: wrap; gap: 4px; justify-content: center; align-items: center;
    white-space: normal !important; min-width: 210px;
}
.sup-actions a {
    display: inline-flex; align-items: center; justify-content: center; text-decoration: none;
    border: 1px solid #cbd5e1; padding: 4px 8px; border-radius: 999px; font-size: 11px;
    line-height: 1.25; color: #334155; background: #fff; white-space: nowrap;
}
.sup-actions a.sup-act-pay, .sup-actions a.sup-act-ledger {
    color: #15803d; border-color: #bbf7d0; background: #f0fdf4;
}
.sup-actions a.sup-act-view { color: #166534; border-color: #bbf7d0; background: #fff; }
.sup-actions a.sup-act-stmt { color: #334155; }
.sup-actions button.sup-act-del {
    display: inline-flex; align-items: center; justify-content: center; border: 1px solid #b91c1c;
    background: #fff; padding: 4px 8px; border-radius: 999px; font-size: 11px; margin: 0;
    color: #b91c1c; cursor: pointer; font-weight: 700; line-height: 1.25; white-space: nowrap;
}
.sup-empty { text-align: center; padding: 30px 0; color: #64748b; }

@media (max-width: 900px) {
    .sup-toolbar { grid-template-columns: minmax(160px, 1fr) minmax(125px, 1fr) minmax(150px, 1fr); }
    .sup-toolbar .sup-search-btn, .sup-toolbar > .sup-add-btn { grid-column: auto; }
}
@media (max-width: 600px) {
    .sup-page-wrap { padding: 8px; }
    .sup-page-head { padding: 13px 12px 0 !important; }
    .sup-toolbar { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 7px; }
    .sup-toolbar input[type="text"] { grid-column: 1 / -1; }
    .sup-toolbar .sup-search-btn, .sup-toolbar > .sup-add-btn { width: 100%; }
    .sup-table { min-width: 760px; }
    .sup-actions { min-width: 190px; }
}

/* স্মরণিকা নীতি ২: এই পেজের লোডিং/স্পিনার এখন সাধারণ ঘোরানো রিং নয়,
   দোকানের লোগো ঘুরিয়ে দেখানো হয় — সাইটজুড়ে ফর্ম সাবমিটে অটো-লাগা
   .ame-wait-spin রিংকে এই পেজের ভেতরেই লোগোতে বদলে দেওয়া হলো। */
.sup-page-wrap .ame-wait-spin i {
    width: 28px !important; height: 28px !important;
    border: none !important; border-radius: 50% !important;
    background-image: url('/assets/img/ma-logo.png') !important;
    background-size: contain !important; background-repeat: no-repeat !important; background-position: center !important;
    animation: ameLogoSpin 1s linear infinite !important;
}
</style>
<div class="sup-page-wrap">
    <div class="card" style="padding:0; overflow:visible;">
        <div class="sup-page-head">
            <h3 style="display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:10px;">
                <span>📋 সাপ্লায়ার তালিকা</span>
                <span class="sup-page-links">
                    <a href="statement.php">🏦 স্টেটমেন্ট →</a>
                    <a href="dashboard.php">📊 ড্যাশবোর্ড দেখুন →</a>
                </span>
            </h3>
            <p class="sup-page-note">মোট বকেয়া = সাবেক + ক্রয় − পরিশোধ। চিরতরে মুছলে ক্রয়-লেজার থাকে; পরে নতুন নাম্বার দিয়ে আবার যোগ করা যায়।</p>
            <?php if ((string)($_GET['purged'] ?? '') === '1'): ?>
            <p style="padding:10px 14px;border-radius:8px;background:var(--brand-success-soft);color:var(--brand-success);font-weight:700;">সাপ্লায়ার তালিকা থেকে সরানো হয়েছে। পুরনো ক্রয় ও লেজার আছে।</p>
            <?php endif; ?>
            <form method="GET" class="sup-toolbar" id="supSearchForm">
                <input type="text" name="q" id="supQ" value="<?php echo htmlspecialchars($q, ENT_QUOTES, 'UTF-8'); ?>" placeholder="নাম বা মোবাইল নম্বর লিখুন..." autocomplete="off">
                <div id="supFront" class="sup-front" hidden></div>
                <select name="status">
                    <option value="">— চালু তালিকা —</option>
                    <option value="1" <?php echo $status === '1' ? 'selected' : ''; ?>>সক্রিয়</option>
                    <option value="0" <?php echo $status === '0' ? 'selected' : ''; ?>>নিষ্ক্রিয়</option>
                    <option value="purged" <?php echo $show_purged ? 'selected' : ''; ?>>মুছে যাওয়া</option>
                </select>
                <select name="btype">
                    <option value="">— সব ব্যবসার ধরন —</option>
                    <?php foreach (ame_supplier_business_types() as $k => $label): ?>
                    <option value="<?php echo htmlspecialchars($k, ENT_QUOTES, 'UTF-8'); ?>" <?php echo $btype === $k ? 'selected' : ''; ?>><?php echo htmlspecialchars($label, ENT_QUOTES, 'UTF-8'); ?></option>
                    <?php endforeach; ?>
                </select>
                <button type="submit" class="sup-add-btn sup-search-btn">🔍 খুঁজুন</button>
                <a href="profile.php?id=0" class="sup-add-btn">➕ নতুন সাপ্লায়ার</a>
            </form>
        </div>
        <div class="sup-table-wrap">
            <table class="sup-table">
                <thead>
                    <tr>
                        <th>নাম্বার</th>
                        <th>সাপ্লায়ারের নাম</th>
                        <th>ব্যবসার ধরন</th>
                        <th>ফোন</th>
                        <th style="text-align:right;">মোট বকেয়া</th>
                        <th style="text-align:center;">স্ট্যাটাস</th>
                        <th style="text-align:center;">অ্যাকশন</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!$suppliers): ?>
                    <tr><td colspan="7" class="sup-empty"><?php echo $show_purged ? 'মুছে যাওয়া সাপ্লায়ার নেই।' : 'কোনো সাপ্লায়ার পাওয়া যায়নি।'; ?></td></tr>
                    <?php endif; ?>
                    <?php foreach ($suppliers as $s):
                        $purged = ame_supplier_is_purged($s);
                        $code = trim((string)($s['party_code'] ?? ''));
                        if ($code === '') {
                            $code = '#' . (int)$s['id'];
                        }
                    ?>
                    <tr
                        data-id="<?php echo (int)$s['id']; ?>"
                        data-name="<?php echo htmlspecialchars((string)($s['name'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>"
                        data-phone="<?php echo htmlspecialchars((string)($s['phone'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>"
                        data-alt="<?php echo htmlspecialchars((string)($s['alt_phone'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>"
                    >
                        <td><b><?php echo htmlspecialchars($code, ENT_QUOTES, 'UTF-8'); ?></b></td>
                        <td>
                            <a href="profile.php?id=<?php echo (int)$s['id']; ?>" class="sup-name" style="text-decoration:none;"><?php echo htmlspecialchars($s['name'] ?? ''); ?></a>
                            <?php if (!empty($s['business_name'])): ?><div class="sup-sub"><?php echo htmlspecialchars($s['business_name']); ?></div><?php endif; ?>
                        </td>
                        <td><?php echo htmlspecialchars(ame_supplier_business_type_label($s['business_type'] ?? null)); ?></td>
                        <td><?php echo htmlspecialchars($s['phone'] ?? ''); ?></td>
                        <td class="sup-due<?php echo (float)($s['total_due'] ?? 0) < 0 ? ' sup-due-credit' : ''; ?>"><?php echo number_format((float)($s['total_due'] ?? 0), 2); ?> ৳</td>
                        <td style="text-align:center;">
                            <?php if ($purged): ?>
                            <span class="sup-status off">মুছে যাওয়া</span>
                            <?php else: ?>
                            <?php $row_active = ame_supplier_status_enabled($s['status'] ?? null); ?>
                            <span class="sup-status <?php echo $row_active ? 'on' : 'off'; ?>">
                                <?php echo $row_active ? 'সক্রিয়' : 'নিষ্ক্রিয়'; ?>
                            </span>
                            <?php endif; ?>
                        </td>
                        <td class="sup-actions">
                            <a href="profile.php?id=<?php echo (int)$s['id']; ?>" class="sup-act-view">প্রোফাইল</a>
                            <a href="pay.php?id=<?php echo (int)$s['id']; ?>" class="sup-act-pay">পেমেন্ট</a>
                            <a href="ledger.php?id=<?php echo (int)$s['id']; ?>" class="sup-act-ledger">লেজার</a>
                            <a href="statement.php?id=<?php echo (int)$s['id']; ?>" class="sup-act-stmt">স্টেটমেন্ট</a>
                            <?php if (!$purged && $can_party_purge): ?>
                            <button type="button" class="sup-act-del" data-ame-party-purge="supplier" data-id="<?php echo (int)$s['id']; ?>" data-name="<?php echo htmlspecialchars((string)($s['name'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>" data-action="process_purge.php">চিরতরে মুছুন</button>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<script>
(function () {
    var input = document.getElementById('supQ');
    var front = document.getElementById('supFront');
    var tbody = document.querySelector('.sup-table tbody');
    if (!input || !front || !tbody) return;
    var timer = 0;

    function digits(value) {
        return String(value || '').replace(/\D+/g, '');
    }

    function paint(list) {
        front.innerHTML = '';
        if (!list.length) {
            front.hidden = true;
            return;
        }
        front.hidden = false;
        list.forEach(function (person) {
            var link = document.createElement('a');
            link.href = 'profile.php?id=' + person.id;
            var name = document.createElement('span');
            name.className = 'sup-front-name';
            name.textContent = person.name || '';
            var phone = document.createElement('span');
            phone.className = 'sup-front-phone';
            phone.textContent = person.phone || person.alt || '';
            link.appendChild(name);
            link.appendChild(phone);
            front.appendChild(link);
        });
    }

    function filterRows(q) {
        var needle = q.toLowerCase();
        var needleDigits = digits(q);
        var rows = Array.prototype.slice.call(tbody.querySelectorAll('tr[data-name]'));
        var hits = [];
        rows.forEach(function (row) {
            var name = (row.getAttribute('data-name') || '').toLowerCase();
            var phone = row.getAttribute('data-phone') || '';
            var alt = row.getAttribute('data-alt') || '';
            var ok = !needle
                || name.indexOf(needle) !== -1
                || phone.toLowerCase().indexOf(needle) !== -1
                || alt.toLowerCase().indexOf(needle) !== -1
                || (needleDigits && (digits(phone).indexOf(needleDigits) !== -1 || digits(alt).indexOf(needleDigits) !== -1));
            row.hidden = !ok;
            if (ok && needle) hits.push(row);
        });
        hits.sort(function (a, b) {
            function rank(row) {
                var name = (row.getAttribute('data-name') || '').toLowerCase();
                var phone = digits(row.getAttribute('data-phone') || '');
                if (name.indexOf(needle) === 0 || (needleDigits && phone.indexOf(needleDigits) === 0)) return 0;
                return 1;
            }
            return rank(a) - rank(b);
        });
        hits.forEach(function (row) { tbody.appendChild(row); });
    }

    input.addEventListener('input', function () {
        var q = input.value.trim();
        filterRows(q);
        clearTimeout(timer);
        if (q.length < 1) {
            paint([]);
            return;
        }
        timer = setTimeout(function () {
            fetch('search_json.php?q=' + encodeURIComponent(q), { credentials: 'same-origin', cache: 'no-store' })
                .then(function (res) { return res.json(); })
                .then(function (list) { paint(Array.isArray(list) ? list : []); })
                .catch(function () { paint([]); });
        }, 160);
    });
})();
</script>
<?php
if (function_exists('ame_party_purge_assets')) {
    ame_party_purge_assets();
}
include '../../partials/footer.php';
?>
