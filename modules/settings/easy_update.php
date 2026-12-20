<?php
if (!headers_sent()) {
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Pragma: no-cache');
}
require_once '../../includes/config.php';
require_once '../../includes/easy_update_functions.php';
require_once '../../includes/update_backup_functions.php';
admin_only();

$verFile = dirname(__DIR__, 2) . '/VERSION.txt';
$fromFile = is_file($verFile) ? trim((string) file_get_contents($verFile)) : '';
$current = $fromFile !== '' ? $fromFile : (defined('AME_APP_VERSION') ? AME_APP_VERSION : '?');
$zip_ok = ame_easy_update_zip_available();
$backups = ame_update_backup_list();
ame_easy_update_read_hint_url();
$ame_sales_root = dirname(__DIR__, 2);
$ame_sales_locked = is_file($ame_sales_root . '/POS_LAYOUT_SEAL.txt') && !is_file($ame_sales_root . '/POS_LAYOUT_UNLOCK.txt');
$ame_sales_unlocked = is_file($ame_sales_root . '/POS_LAYOUT_UNLOCK.txt');
$ame_memo_thermal_locked = is_file($ame_sales_root . '/MEMO_THERMAL_SEAL.txt') && !is_file($ame_sales_root . '/MEMO_THERMAL_UNLOCK.txt');
$ame_memo_thermal_unlocked = is_file($ame_sales_root . '/MEMO_THERMAL_UNLOCK.txt');
$asset = defined('AME_ASSET_VERSION') ? AME_ASSET_VERSION : $current;
include '../../partials/header.php';
?>
<link rel="stylesheet" href="/assets/css/ame-logo-spinner.css">
<link rel="stylesheet" href="/assets/css/software-update.css?v=<?php echo htmlspecialchars((string) $asset, ENT_QUOTES, 'UTF-8'); ?>">
<style>
.eu-page { max-width: 560px; margin: 12px auto 32px; padding: 0 14px 20px; }
.eu-hero {
    background: linear-gradient(160deg, #0f4c81 0%, #1565c0 48%, #1d9bf0 100%);
    color: #fff; border-radius: 18px; padding: 22px 18px 20px; text-align: center;
    box-shadow: 0 12px 28px rgba(15,76,129,.28);
}
.eu-hero p { margin: 0; font-size: 12px; letter-spacing: .12em; font-weight: 800; opacity: .85; text-transform: uppercase; }
.eu-hero h1 { margin: 8px 0 6px; font-size: 26px; }
.eu-hero span { display: inline-block; background: rgba(255,255,255,.16); border-radius: 999px; padding: 5px 14px; font-weight: 800; font-size: 13px; }
.eu-card {
    background: #fff; border: 1px solid #d7dee8; border-radius: 16px; padding: 16px;
    margin-top: 14px; box-shadow: 0 4px 14px rgba(15,23,42,.05); color: #0b1e4d;
}
.eu-card h2 { margin: 0 0 8px; font-size: 16px; color: #0f4c81; }
.eu-card p { margin: 0 0 12px; font-size: 14px; line-height: 1.55; color: #45607e; }
.eu-dl {
    display: flex; align-items: center; justify-content: center; width: 100%; min-height: 54px;
    border: 0; border-radius: 12px; background: linear-gradient(135deg, #0e8f52, #35c26e);
    color: #fff !important; font-weight: 900; font-size: 17px; text-decoration: none; text-align: center;
    box-shadow: 0 6px 16px rgba(14,143,82,.35);
}
.eu-dl:active { transform: translateY(1px); }
.eu-sec {
    display: block; margin-top: 8px; text-align: center; padding: 12px; border-radius: 10px;
    background: #fff; color: #0f4c81 !important; border: 2px solid #0f4c81; font-weight: 800; text-decoration: none;
}
.eu-file { width: 100%; box-sizing: border-box; padding: 12px; border: 2px dashed #0f4c81; border-radius: 10px; background: #f4f7fb; margin: 8px 0; }
.eu-ok { background: #ecfdf5; border: 1px solid #10b981; color: #065f46; border-radius: 12px; padding: 12px; margin-top: 12px; }
.eu-err { background: #fef2f2; border: 1px solid #ef4444; color: #991b1b; border-radius: 12px; padding: 12px; margin-top: 12px; }
.eu-meta { text-align: center; font-size: 13px; color: #64748b; margin-top: 12px; }
.eu-row { display: flex; align-items: center; gap: 8px; background: #f4f7fb; border: 1px solid #d7dee8; border-radius: 10px; padding: 8px 10px; margin-top: 8px; }
.eu-btn { width: 100%; padding: 14px; border: 0; border-radius: 12px; background: linear-gradient(135deg, #0f4c81, #1d9bf0); color: #fff; font-weight: 900; font-size: 16px; cursor: pointer; }
.eu-btn:disabled { opacity: .6; }
</style>

<div class="eu-page">
    <div class="eu-hero">
        <p><?php echo htmlspecialchars(function_exists('shop_name') ? shop_name() : 'Shop Management', ENT_QUOTES, 'UTF-8'); ?> · সেটিংস</p>
        <h1>সহজ আপডেট</h1>
        <span>v<?php echo htmlspecialchars($current, ENT_QUOTES, 'UTF-8'); ?></span>
    </div>

    <?php if (isset($_GET['done'])): ?>
    <div class="eu-ok"><?php echo htmlspecialchars((string) ($_SESSION['easy_update_message'] ?? 'আপডেট সম্পন্ন'), ENT_QUOTES, 'UTF-8'); unset($_SESSION['easy_update_message']); ?></div>
    <?php endif; ?>
    <?php if (isset($_GET['error'])): ?>
    <div class="eu-err"><?php echo htmlspecialchars((string) $_GET['error'], ENT_QUOTES, 'UTF-8'); ?></div>
    <?php endif; ?>

    <div class="eu-card">
        <h2>বিক্রয় মডিউল লক</h2>
        <?php if ($ame_sales_unlocked): ?>
        <p style="color:#9a3412;">এখন খোলা আছে — সহজ আপডেট বিক্রয় ফাইল বদলাতে পারে। ম্যানুয়াল কাজ শেষে সার্ভার থেকে <code>POS_LAYOUT_UNLOCK.txt</code> মুছে দিন।</p>
        <?php elseif ($ame_sales_locked): ?>
        <p>বিক্রয় পেজ চিরস্থায়ীভাবে আটকানো। পরের আপডেটে এই মডিউল যাবে না। বদলাতে হলে সার্ভার রুটে <code>POS_LAYOUT_UNLOCK.txt</code> রাখুন, কাজ শেষে সেই ফাইল মুছুন।</p>
        <?php else: ?>
        <p>এই আপডেট বসার পর বিক্রয় মডিউল আটকে যাবে।</p>
        <?php endif; ?>
    </div>

    <div class="eu-card">
        <h2>৩ ইঞ্চি মেমো হেডার লক</h2>
        <?php if ($ame_memo_thermal_unlocked): ?>
        <p style="color:#9a3412;">এখন খোলা — সহজ আপডেট ছোট হেডার ফাইল বদলাতে পারে। কাজ শেষে <code>MEMO_THERMAL_UNLOCK.txt</code> মুছে দিন।</p>
        <?php elseif ($ame_memo_thermal_locked): ?>
        <p>৮০মিমি মেমোর উপরের লেখা চিরস্থায়ীভাবে ছোট। পরের আপডেট এই হেডার আর বড় করবে না।</p>
        <?php else: ?>
        <p>এই আপডেট বসার পর ৩ ইঞ্চি মেমো হেডার আটকে যাবে।</p>
        <?php endif; ?>
    </div>

    <div class="eu-card">
        <h2>সর্বশেষ ক্লিন ফাইল</h2>
        <p>পুরনো ZIP তালিকা নেই। নিচের লেখায় ক্লিক করলেই লেটেস্ট সম্পূর্ণ প্রজেক্ট নামবে — কোড + ডাটাবেজ টেবিল। লাইভ কাস্টমার ডাটা যায় না।</p>
        <a class="eu-dl" href="/one_click.php?go=update">সর্বশেষ ক্লিন ফাইল ডাউনলোড করুন</a>
    </div>

    <div class="eu-card">
        <h2>ব্যাকআপ</h2>
        <p>ইমপোর্টের আগে সেফটি কপি রাখা হয়। আলাদা করেও নামানো যায়।</p>
        <a class="eu-sec" href="backup.php">ব্যাকআপ ডাউনলোড</a>
    </div>

    <div class="eu-card">
        <h2>জিপ ইমপোর্ট</h2>
        <p>লিংক দিন, অথবা ছোট ZIP ফাইল বাছুন।</p>
        <form autocomplete="off" onsubmit="return false;" style="margin:0;">
        <input type="url" id="eupZipUrl" class="eu-file" placeholder="https://…" value="" autocomplete="off" autocapitalize="off" spellcheck="false" readonly data-lpignore="true" data-1p-ignore="true">
        </form>
        <button type="button" class="eu-btn" id="eupUrlBtn" disabled>লিংক থেকে ইমপোর্ট</button>
        <p id="eupUrlWarn" class="eu-meta" hidden>লিংক খালি। ইমপোর্ট পাঠানো হয়নি।</p>
        <form action="process_easy_update.php" method="POST" enctype="multipart/form-data" id="eupForm">
            <?php echo csrf_field(); ?>
            <input type="file" name="update_zip" id="eupFile" class="eu-file" accept=".zip,application/zip" <?php echo $zip_ok ? '' : 'disabled'; ?>>
            <button type="submit" class="eu-btn" id="eupBtn" data-idle="ইমপোর্ট করুন" <?php echo $zip_ok ? '' : 'disabled'; ?> style="margin-top:8px;background:linear-gradient(135deg,#0e8f52,#35c26e);">ইমপোর্ট করুন</button>
        </form>
        <p id="eupProg" class="eu-meta" hidden></p>
        <?php if (!$zip_ok): ?>
        <div class="eu-err">সার্ভারে ZIP চালু নেই।</div>
        <?php endif; ?>
    </div>

    <?php if (isset($_GET['rolled_back'])): ?>
    <div class="eu-ok"><?php echo htmlspecialchars((string) ($_SESSION['rollback_message'] ?? 'আগের অবস্থায় ফিরে যাওয়া সম্পন্ন।'), ENT_QUOTES, 'UTF-8'); unset($_SESSION['rollback_message']); ?></div>
    <?php endif; ?>

    <div class="eu-card">
        <h2>ফিরে যাওয়া</h2>
        <?php if (!$backups): ?>
        <p>এখনো স্বয়ংক্রিয় ব্যাকআপ নেই।</p>
        <?php else: ?>
        <p>সমস্যা হলে নিচের সময় থেকে ফিরতে পারবেন।</p>
        <?php foreach ($backups as $b):
            $ts = (int) ($b['created_at'] ?? 0);
            $when = $ts ? date('d M Y, h:i A', $ts) : '?';
            $kb = round(((int) ($b['bytes'] ?? 0)) / 1024);
            $fv = (string) ($b['from_version'] ?? '');
            $hasDb = !empty($b['db_file']);
        ?>
        <form action="process_update_rollback.php" method="POST" onsubmit="return confirm('এই ব্যাকআপে ফিরে যাবেন?');" class="eu-row">
            <?php echo csrf_field(); ?>
            <input type="hidden" name="id" value="<?php echo htmlspecialchars((string) $b['id'], ENT_QUOTES, 'UTF-8'); ?>">
            <div style="flex:1;font-size:12.5px;line-height:1.5;">
                <b><?php echo htmlspecialchars($when, ENT_QUOTES, 'UTF-8'); ?></b>
                <?php echo $fv !== '' ? (' · v' . htmlspecialchars($fv, ENT_QUOTES, 'UTF-8')) : ''; ?>
                · <?php echo $kb; ?> KB
            </div>
            <?php if ($hasDb): ?>
            <label style="font-size:11px;white-space:nowrap;"><input type="checkbox" name="restore_db" value="1"> DB</label>
            <?php endif; ?>
            <button type="submit" class="eu-sec" style="margin:0;padding:8px 10px;width:auto;">ফিরে যান</button>
        </form>
        <?php endforeach; ?>
        <?php endif; ?>
    </div>
    <p class="eu-meta"><a href="tools.php">টুলসে ফিরুন</a></p>
</div>
<script src="/assets/js/ame-logo-spinner.js"></script>
<script>
(function () {
    var form = document.getElementById('eupForm');
    var btn = document.getElementById('eupBtn');
    var urlBtn = document.getElementById('eupUrlBtn');
    var urlBox = document.getElementById('eupZipUrl');
    var urlWarn = document.getElementById('eupUrlWarn');
    var fileBox = document.getElementById('eupFile');
    var prog = document.getElementById('eupProg');
    var zipReady = <?php echo $zip_ok ? 'true' : 'false'; ?>;
    var userTyped = false;
    var csrfInput = form ? form.querySelector('input[name="csrf_token"]') : null;
    var csrf = csrfInput ? csrfInput.value : (window.AME_CSRF_TOKEN || '');
    if (!form || !btn) return;

    function note(text) {
        if (!prog) return;
        prog.hidden = false;
        prog.textContent = text;
    }
    function spin(on, label) {
        btn.disabled = on;
        if (urlBtn) urlBtn.disabled = on;
        btn.textContent = on ? (label || 'চলছে…') : (btn.getAttribute('data-idle') || 'ইমপোর্ট করুন');
    }
    function postForm(fields, file) {
        var fd = new FormData();
        fd.append('csrf_token', csrf);
        Object.keys(fields).forEach(function (k) { fd.append(k, fields[k]); });
        if (file) fd.append('chunk', file, 'part.bin');
        return fetch('process_easy_update_put.php', {
            method: 'POST',
            body: fd,
            credentials: 'same-origin',
            headers: { 'X-CSRF-Token': csrf }
        }).then(function (res) {
            return res.text().then(function (text) {
                var json;
                try { json = JSON.parse(text); } catch (e) {
                    throw new Error('সার্ভার JSON দেয়নি। পেজ রিফ্রেশ করে আবার চেষ্টা করুন।');
                }
                if (json && json.confirm) return json;
                if (!res.ok || !json.ok) {
                    var extra = json.error_id ? (' [' + json.error_id + ']') : '';
                    throw new Error((json.message || 'আপডেট ব্যর্থ।') + extra);
                }
                return json;
            });
        });
    }
    function clearUrlBox() {
        if (!urlBox) return;
        urlBox.value = '';
        urlBox.defaultValue = '';
        syncUrlBtn();
    }
    function syncUrlBtn() {
        if (!urlBtn) return;
        var empty = !urlBox || urlBox.value.trim() === '';
        urlBtn.disabled = !zipReady || empty;
        if (urlWarn && !empty) urlWarn.hidden = true;
    }
    function done(json) {
        spin(false);
        clearUrlBox();
        note(json.message || 'আপডেট সম্পন্ন।');
        window.location = 'easy_update.php?done=1';
    }
    function fail(err) {
        spin(false);
        clearUrlBox();
        note('');
        alert(err && err.message ? err.message : 'আপডেট হয়নি।');
    }
    function sendUrl(confirmed) {
        var url = (urlBox && urlBox.value ? urlBox.value : '').trim();
        if (!url) {
            if (urlWarn) {
                urlWarn.hidden = false;
                urlWarn.textContent = 'লিংক খালি। ইমপোর্ট পাঠানো হয়নি।';
            }
            syncUrlBtn();
            return;
        }
        spin(true, 'নামাচ্ছে…');
        postForm({ action: 'from_url', zip_url: url, confirm: confirmed ? '1' : '0' }).then(function (json) {
            if (json && json.confirm) {
                spin(false);
                if (window.confirm(json.message || 'এই লিংক আগে ব্যবহার হয়েছে। আবার ইমপোর্ট করবেন?')) {
                    sendUrl(true);
                    return;
                }
                clearUrlBox();
                note('ইমপোর্ট বাতিল।');
                return;
            }
            done(json);
        }).catch(fail);
    }
    if (urlBox) {
        urlBox.addEventListener('focus', function () {
            urlBox.removeAttribute('readonly');
        });
        urlBox.addEventListener('input', function () {
            userTyped = true;
            syncUrlBtn();
        });
        urlBox.addEventListener('paste', function () {
            userTyped = true;
        });
    }
    window.addEventListener('pageshow', function () {
        userTyped = false;
        clearUrlBox();
    });
    [0, 400].forEach(function (wait) {
        window.setTimeout(function () {
            if (!userTyped) clearUrlBox();
        }, wait);
    });
    syncUrlBtn();
    urlBtn && urlBtn.addEventListener('click', function () {
        sendUrl(false);
    });
    form.addEventListener('submit', function (ev) {
        ev.preventDefault();
        var file = fileBox && fileBox.files && fileBox.files[0];
        if (!file) { alert('একটা .zip ফাইল বাছুন।'); return; }
        if (!/\.zip$/i.test(file.name)) { alert('শুধু .zip ফাইল চলবে।'); return; }
        var chunkSize = 256 * 1024;
        var total = Math.max(1, Math.ceil(file.size / chunkSize));
        var uploadId = 'u' + Date.now().toString(36) + Math.random().toString(36).slice(2, 10);
        spin(true, 'আপলোড…');
        note('০/' + total);
        var i = 0;
        function next() {
            if (i >= total) {
                note('ইমপোর্ট হচ্ছে…');
                return postForm({ action: 'apply', upload_id: uploadId }).then(done);
            }
            var blob = file.slice(i * chunkSize, (i + 1) * chunkSize);
            return postForm({ action: 'chunk', upload_id: uploadId, index: String(i), total: String(total) }, blob).then(function () {
                i += 1;
                note(i + '/' + total);
                return next();
            });
        }
        next().catch(fail);
    });
})();
</script>
<?php include '../../partials/footer.php'; ?>
