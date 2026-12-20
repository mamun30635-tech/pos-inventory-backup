<?php
if (!empty($_SERVER['DOCUMENT_ROOT']) && is_file($_SERVER['DOCUMENT_ROOT'] . '/ame_if_boot.php')) {
    require_once $_SERVER['DOCUMENT_ROOT'] . '/ame_if_boot.php';
}
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/customer_schema.php';
ensure_customer_tables($db);
if (function_exists('ame_customer_status_boot')) {
    ame_customer_status_boot($db);
}

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) {
    header('Location: index.php');
    exit;
}

$stmt = $db->prepare('SELECT * FROM customers WHERE id = ?');
$stmt->bind_param('i', $id);
$stmt->execute();
$c = $stmt->get_result()->fetch_assoc();
$stmt->close();
if (!$c) {
    header('Location: index.php');
    exit;
}

$groups = get_customer_groups($db);
$areas = get_customer_areas($db);
$h = static function ($v): string {
    return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
};

$bal = (float)($c['receivable_balance'] ?? 0);
if ($bal > 0.0001) {
    $bal_kind = 'due';
    $bal_label = 'বর্তমান বকেয়া';
} elseif ($bal < -0.0001) {
    $bal_kind = 'deposit';
    $bal_label = 'বর্তমান জমা';
} else {
    $bal_kind = 'even';
    $bal_label = 'হিসাব সমান';
}
$limit = (float)($c['credit_limit'] ?? 0);
$photo = trim((string)($c['photo'] ?? ''));
$name_raw = trim((string)($c['name'] ?? ''));
if ($name_raw !== '' && function_exists('mb_substr')) {
    $initial = mb_substr($name_raw, 0, 1, 'UTF-8');
} elseif ($name_raw !== '') {
    $initial = substr($name_raw, 0, 1);
} else {
    $initial = 'ক';
}
$asset_v = defined('AME_ASSET_VERSION') ? AME_ASSET_VERSION : '10.98.1370';
$enabled_now = function_exists('ame_customer_status_enabled')
    ? ame_customer_status_enabled($c['status'] ?? 1)
    : ((int)($c['status'] ?? 1) === 1);
$updated = isset($_GET['updated']);
$flash = trim((string)($_GET['err'] ?? ''));
?>
<!DOCTYPE html>
<html lang="bn">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
<title>ক্রেতা সম্পাদনা — <?php echo $h($c['name']); ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Hind+Siliguri:wght@500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="/assets/css/fulldisplay-fix.css">
<link rel="stylesheet" href="/assets/css/customer-edit.css?v=<?php echo $h($asset_v); ?>">
<link rel="stylesheet" href="/assets/css/customer-sign.css?v=<?php echo $h($asset_v); ?>">
</head>
<body class="ced-body">
<div class="ced">
    <nav class="ced-nav" aria-label="পেইজ নেভিগেশন">
        <a class="ced-nav-btn" href="javascript:history.back()">← পেছনে</a>
        <p class="ced-nav-title"><?php echo $h($name_raw !== '' ? $name_raw : 'ক্রেতা সম্পাদনা'); ?></p>
        <a class="ced-nav-btn" href="/index.php">হোম</a>
    </nav>

    <header class="ced-hero">
        <div class="ced-who">
            <div class="ced-face" id="cedFace">
                <?php if ($photo !== ''): ?>
                    <img src="/<?php echo $h($photo); ?>" alt="">
                <?php else: ?>
                    <?php echo $h($initial); ?>
                <?php endif; ?>
            </div>
            <div class="ced-who-copy">
                <p class="ced-kicker">ক্রেতা সম্পাদনা</p>
                <h1><?php echo $h($name_raw !== '' ? $name_raw : 'নাম নেই'); ?></h1>
                <div class="ced-chips">
                    <span class="ced-code">কোড <?php echo $h($c['customer_code'] ?? '—'); ?></span>
                    <span class="ced-mode <?php echo $enabled_now ? 'is-on' : 'is-off'; ?>" id="cedModeNow"><?php echo $enabled_now ? 'এখন চালু (Enable)' : 'এখন বন্ধ (Disable)'; ?></span>
                </div>
            </div>
        </div>
        <div class="ced-money">
            <div class="ced-tile <?php echo $h($bal_kind); ?>">
                <span><?php echo $h($bal_label); ?></span>
                <b>৳<?php echo number_format(abs($bal), 2); ?></b>
            </div>
            <div class="ced-tile limit">
                <span>ক্রেডিট লিমিট</span>
                <b>৳<?php echo number_format($limit, 2); ?></b>
                <small><?php echo $limit <= 0 ? 'সীমা নেই' : 'সর্বোচ্চ বাকি'; ?></small>
            </div>
        </div>
    </header>

    <?php if ($updated): ?>
    <p class="ced-banner is-ok" role="status">পরিবর্তন সংরক্ষণ হয়েছে।</p>
    <?php endif; ?>
    <?php if ($flash !== ''): ?>
    <p class="ced-banner is-err" role="alert"><?php echo $h($flash); ?></p>
    <?php endif; ?>
    <p class="ced-banner is-err" id="cedFormErr" hidden role="alert"></p>

    <form id="cedForm" action="actions/process_customer_update.php" method="POST" enctype="multipart/form-data" data-ame-hold="1" novalidate>
        <?php echo csrf_field(); ?>
        <input type="hidden" name="id" value="<?php echo (int)$c['id']; ?>">

        <section class="ced-block ced-state">
            <h2>এনাবেল / ডিজেবল</h2>
            <p class="ced-state-now <?php echo $enabled_now ? 'is-on' : 'is-off'; ?>" id="cedStateNow"><?php echo $enabled_now ? 'এই কাস্টমার এখন চালু' : 'এই কাস্টমার এখন বন্ধ'; ?></p>
            <div class="ced-roles">
                <label class="ced-role ced-state-on">
                    <input type="radio" name="customer_status" value="1" <?php echo $enabled_now ? 'checked' : ''; ?>>
                    <span>Enable — চালু</span>
                </label>
                <label class="ced-role ced-state-off">
                    <input type="radio" name="customer_status" value="0" <?php echo $enabled_now ? '' : 'checked'; ?>>
                    <span>Disable — বন্ধ</span>
                </label>
            </div>
        </section>

        <section class="ced-block ced-id">
            <h2>পরিচয়</h2>
            <div class="ced-pair">
                <div class="ced-field">
                    <label for="cedCode">আইডি / কাস্টমার কোড <span class="ced-star">*</span></label>
                    <input id="cedCode" type="text" name="customer_code" required autocomplete="off" value="<?php echo $h($c['customer_code'] ?? ''); ?>">
                </div>
                <div class="ced-field">
                    <label for="cedName">গ্রাহকের নাম <span class="ced-star">*</span></label>
                    <input id="cedName" type="text" name="name" required autocomplete="name" value="<?php echo $h($c['name'] ?? ''); ?>">
                </div>
            </div>
        </section>

        <section class="ced-block ced-contact">
            <h2>যোগাযোগ ও পরিচয়</h2>
            <div class="ced-pair">
                <div class="ced-field">
                    <label for="cedPhone">মোবাইল নম্বর</label>
                    <input id="cedPhone" type="text" name="phone" inputmode="tel" autocomplete="tel" value="<?php echo $h($c['phone'] ?? ''); ?>">
                </div>
                <div class="ced-field">
                    <label for="cedNid">জাতীয় পরিচয়পত্র (NID)</label>
                    <input id="cedNid" type="text" name="nid" value="<?php echo $h($c['nid'] ?? ''); ?>">
                </div>
            </div>
            <div class="ced-field">
                <label for="cedFather">পিতার নাম</label>
                <input id="cedFather" type="text" name="father_name" value="<?php echo $h($c['father_name'] ?? ''); ?>">
            </div>
            <div class="ced-field">
                <label for="cedAddress">ঠিকানা</label>
                <textarea id="cedAddress" name="address" rows="2"><?php echo $h($c['address'] ?? ''); ?></textarea>
            </div>
        </section>

        <section class="ced-block ced-place">
            <h2>গ্রুপ ও এরিয়া</h2>
            <div class="ced-pair">
                <div class="ced-field">
                    <label for="cedGroup">গ্রুপ</label>
                    <select id="cedGroup" name="group_id">
                        <option value="">গ্রুপ নির্বাচন করুন</option>
                        <?php foreach ($groups as $g): ?>
                            <option value="<?php echo (int)$g['id']; ?>" <?php echo (int)($c['group_id'] ?? 0) === (int)$g['id'] ? 'selected' : ''; ?>>
                                <?php echo $h($g['name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="ced-field">
                    <label for="cedArea">এরিয়া</label>
                    <select id="cedArea" name="area_id">
                        <option value="">এরিয়া নির্বাচন করুন</option>
                        <?php foreach ($areas as $a): ?>
                            <option value="<?php echo (int)$a['id']; ?>" <?php echo (int)($c['area_id'] ?? 0) === (int)$a['id'] ? 'selected' : ''; ?>>
                                <?php echo $h($a['name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
        </section>

        <section class="ced-block ced-guard">
            <h2>গ্যারান্টার</h2>
            <div class="ced-pair">
                <div class="ced-field">
                    <label for="cedGuarName">গ্যারান্টারের নাম</label>
                    <input id="cedGuarName" type="text" name="guarantor_name" value="<?php echo $h($c['guarantor_name'] ?? ''); ?>">
                </div>
                <div class="ced-field">
                    <label for="cedGuarPhone">গ্যারান্টারের মোবাইল</label>
                    <input id="cedGuarPhone" type="text" name="guarantor_phone" inputmode="tel" value="<?php echo $h($c['guarantor_phone'] ?? ''); ?>">
                </div>
            </div>
        </section>

        <section class="ced-block ced-rolesec">
            <h2>রোল ও ক্রেডিট</h2>
            <div class="ced-roles">
                <label class="ced-role ced-role-cust">
                    <input type="checkbox" name="is_customer" value="1" <?php echo !empty($c['is_customer']) ? 'checked' : ''; ?>>
                    <span>সাধারণ ক্রেতা</span>
                </label>
                <label class="ced-role ced-role-sup">
                    <input type="checkbox" name="is_supplier" value="1" <?php echo !empty($c['is_supplier']) ? 'checked' : ''; ?>>
                    <span>সাপ্লায়ার</span>
                </label>
                <label class="ced-role ced-role-ins">
                    <input type="checkbox" name="is_installment" value="1" <?php echo !empty($c['is_installment']) ? 'checked' : ''; ?>>
                    <span>কিস্তি</span>
                </label>
                <label class="ced-role ced-role-rent">
                    <input type="checkbox" name="is_rental" value="1" <?php echo !empty($c['is_rental']) ? 'checked' : ''; ?>>
                    <span>ভাড়া</span>
                </label>
            </div>
            <div class="ced-field">
                <label for="cedCredit">ক্রেডিট লিমিট (৳) — ০ মানে সীমা নেই</label>
                <input id="cedCredit" type="number" step="0.01" min="0" name="credit_limit" value="<?php echo $h($c['credit_limit'] ?? 0); ?>">
            </div>
        </section>

        <?php
        $watch_on = (string)($c['due_watch_on'] ?? '');
        $watch_fire = function_exists('ame_due_watch_fire_date') ? ame_due_watch_fire_date($watch_on) : '';
        $watch_hint = '';
        if (!empty($c['due_watch']) && $watch_fire) {
            $watch_hint = 'ওয়াচ চালু আছে। নোটিফিকেশন তারিখ: ' . $watch_fire . '। টিক খুলে সেভ করলে বন্ধ হয়ে যাবে।';
        }
        ?>
        <section class="ced-block ced-watch">
            <h2>১৫ দিনের বাকি</h2>
            <label class="ced-watchbox">
                <input type="checkbox" name="due_watch" value="1" <?php echo !empty($c['due_watch']) ? 'checked' : ''; ?>>
                <span>
                    <strong>টিক দিন — ১৫ দিন পর বাকি থাকলে উপরের ঘণ্টায় দেখাবে</strong>
                    <em>এই বক্স টিক করে রাখলে ১৫ দিন পরেও যদি এই কাস্টমারের কাছে বাকি টাকা থাকে, উপরের নোটিফিকেশন বারের ঘণ্টায় সংখ্যা উঠবে।</em>
                    <?php if ($watch_hint !== ''): ?>
                    <em><?php echo $h($watch_hint); ?></em>
                    <?php endif; ?>
                </span>
            </label>
        </section>

        <section class="ced-block ced-ledger">
            <h2>লেজার সমন্বয়</h2>
            <p class="ced-hint">শুধু নতুন বকেয়া বা জমা যোগ করতে চাইলে লিখুন। খালি রাখলে ব্যালেন্স অপরিবর্তিত।</p>
            <div class="ced-pair">
                <div class="ced-field">
                    <label for="cedAddDue">অতিরিক্ত বকেয়া যোগ (৳)</label>
                    <input id="cedAddDue" type="number" step="0.01" min="0" name="add_due" value="0">
                </div>
                <div class="ced-field">
                    <label for="cedAddDep">অতিরিক্ত জমা যোগ (৳)</label>
                    <input id="cedAddDep" type="number" step="0.01" min="0" name="add_deposit" value="0">
                </div>
            </div>
        </section>

        <?php
        $sign_existing = (string)($c['agreement_signature'] ?? '');
        $sign_raw_when = trim((string)($c['agreement_signed_at'] ?? ''));
        $sign_when = ($sign_raw_when !== '' && strtotime($sign_raw_when)) ? date('d/m/Y H:i', strtotime($sign_raw_when)) : '';
        $sign_mode = 'edit';
        $sign_customer_id = (int)($c['id'] ?? 0);
        include __DIR__ . '/signature_pad.php';
        ?>

        <section class="ced-block ced-photo">
            <h2>ছবি ও নোট</h2>
            <?php if ($photo !== ''): ?>
                <img class="ced-shot" id="cedShot" src="/<?php echo $h($photo); ?>" alt="">
            <?php else: ?>
                <img class="ced-shot" id="cedShot" alt="" hidden>
            <?php endif; ?>
            <label class="ced-file">
                <input type="file" name="photo" accept="image/*" id="cedPhoto">
                <span id="cedPhotoLabel">নতুন প্রোফাইল ছবি</span>
            </label>
            <div class="ced-field">
                <label for="cedCustom">কাস্টম শর্ত</label>
                <textarea id="cedCustom" name="custom_requirement" rows="2"><?php echo $h($c['custom_requirement'] ?? ''); ?></textarea>
            </div>
            <div class="ced-field">
                <label for="cedNotes">অতিরিক্ত নোট</label>
                <textarea id="cedNotes" name="additional_notes" rows="2"><?php echo $h($c['additional_notes'] ?? $c['notes'] ?? ''); ?></textarea>
            </div>
        </section>

        <div class="ced-savebar">
            <button type="submit" id="cedSaveBtn">পরিবর্তন সংরক্ষণ</button>
            <div class="ced-jumps">
                <a href="profile.php?id=<?php echo (int)$c['id']; ?>">প্রোফাইল</a>
                <a href="index.php">ক্রেতা তালিকা</a>
            </div>
        </div>
    </form>

    <form class="ced-hide" method="post" action="actions/hide_customer.php" onsubmit="return confirm('চিরতরে মুছুন। তালিকা থেকে সরান। আগের বিক্রয়, পেমেন্ট, লেজার ও টাকা মুছবে না।');">
        <?php echo csrf_field(); ?>
        <input type="hidden" name="id" value="<?php echo (int) $c['id']; ?>">
        <button type="submit">চিরতরে মুছুন</button>
        <p>সরালে পুরনো বিক্রয়, পেমেন্ট, লেজার ও টাকা থাকবে। এই মোবাইল ও আইডি নতুন কাস্টমারে আর লাগবে না।</p>
    </form>
</div>
<script>
(function () {
    var input = document.getElementById('cedPhoto');
    if (input) input.addEventListener('change', function () {
        var file = input.files && input.files[0];
        var label = document.getElementById('cedPhotoLabel');
        if (label) label.textContent = file ? file.name : 'নতুন প্রোফাইল ছবি';
        if (!file || !/^image\//.test(file.type)) return;
        var shot = document.getElementById('cedShot');
        var face = document.getElementById('cedFace');
        var url = URL.createObjectURL(file);
        if (shot) {
            shot.hidden = false;
            shot.src = url;
        }
        if (face) {
            face.textContent = '';
            var img = face.querySelector('img') || document.createElement('img');
            img.alt = '';
            img.src = url;
            face.appendChild(img);
        }
    });

    function paintCustomerStatus() {
        var picked = document.querySelector('input[name="customer_status"]:checked');
        var on = picked && picked.value === '1';
        document.querySelectorAll('.ced-state-on, .ced-state-off').forEach(function (el) {
            el.classList.toggle('is-picked', !!el.querySelector('input:checked'));
        });
        var mode = document.getElementById('cedModeNow');
        var state = document.getElementById('cedStateNow');
        if (mode) {
            mode.textContent = on ? 'এখন চালু (Enable)' : 'এখন বন্ধ (Disable)';
            mode.className = 'ced-mode ' + (on ? 'is-on' : 'is-off');
        }
        if (state) {
            state.textContent = on ? 'এই কাস্টমার এখন চালু' : 'এই কাস্টমার এখন বন্ধ';
            state.className = 'ced-state-now ' + (on ? 'is-on' : 'is-off');
        }
    }
    document.querySelectorAll('input[name="customer_status"]').forEach(function (radio) {
        radio.addEventListener('change', paintCustomerStatus);
    });
    paintCustomerStatus();

    var form = document.getElementById('cedForm');
    var errBox = document.getElementById('cedFormErr');
    var saveBtn = document.getElementById('cedSaveBtn');
    var saving = false;

    function showErr(msg) {
        if (!errBox) {
            alert(msg);
            return;
        }
        errBox.hidden = !msg;
        errBox.textContent = msg || '';
        if (msg) {
            try { errBox.scrollIntoView({ behavior: 'smooth', block: 'nearest' }); } catch (e) {}
        }
    }

    function doSubmit() {
        form.dataset.ready = '1';
        if (typeof form.reportValidity === 'function' && !form.reportValidity()) {
            form.dataset.ready = '';
            saving = false;
            if (saveBtn) saveBtn.disabled = false;
            showErr('আইডি ও নাম পূরণ করুন।');
            return;
        }
        if (typeof form.requestSubmit === 'function') form.requestSubmit();
        else form.submit();
    }

    if (form) {
        form.addEventListener('submit', function (ev) {
            if (form.dataset.ready === '1') {
                return;
            }
            ev.preventDefault();
            if (saving) return;
            saving = true;
            if (saveBtn) saveBtn.disabled = true;
            showErr('');
            var code = (form.querySelector('[name="customer_code"]') || {}).value || '';
            var phone = (form.querySelector('[name="phone"]') || {}).value || '';
            var nid = (form.querySelector('[name="nid"]') || {}).value || '';
            var id = (form.querySelector('[name="id"]') || {}).value || '';
            var q = 'actions/check_duplicate.php?exclude_id=' + encodeURIComponent(id)
                + '&code=' + encodeURIComponent(code.trim())
                + '&phone=' + encodeURIComponent(phone.trim())
                + '&nid=' + encodeURIComponent(nid.trim());
            fetch(q, { credentials: 'same-origin', headers: { 'Accept': 'application/json' } })
                .then(function (r) { return r.json(); })
                .then(function (data) {
                    if (data && (data.code_exists || data.phone_exists || data.nid_exists)) {
                        saving = false;
                        if (saveBtn) saveBtn.disabled = false;
                        showErr(data.message || 'এই আইডি/মোবাইল/এনআইডি অন্য কাস্টমারে আছে।');
                        return;
                    }
                    doSubmit();
                })
                .catch(function () {
                    doSubmit();
                });
        });
    }
})();
</script>
<script src="/assets/js/customer-sign-pad.js?v=<?php echo $h($asset_v); ?>"></script>
</body>
</html>
