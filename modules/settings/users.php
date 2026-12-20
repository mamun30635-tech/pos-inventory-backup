<?php
require_once '../../includes/config.php';
require_once '../../includes/user_functions.php';
require_once '../../includes/hrm_functions.php';
require_once '../../includes/employee_hub.php';
if (is_file('../../includes/super_admin.php')) {
    require_once '../../includes/super_admin.php';
}
if (is_file('../../includes/user_profile.php')) {
    require_once '../../includes/user_profile.php';
}
if (is_file('../../includes/staff_rename.php')) {
    require_once '../../includes/staff_rename.php';
}
if (is_file('../../includes/staff_duty.php')) {
    require_once '../../includes/staff_duty.php';
}
admin_only();
ensure_user_schema($db);
if (isset($db) && $db instanceof mysqli && function_exists('ensure_hrm_schema')) {
    ensure_hrm_schema($db);
}
if (isset($db) && $db instanceof mysqli && function_exists('ame_emp_hub_schema')) {
    ame_emp_hub_schema($db);
}
if (isset($db) && $db instanceof mysqli && function_exists('ame_super_admin_boot')) {
    ame_super_admin_boot($db);
}

$GLOBALS['ame_body_class'] = trim((string) ($GLOBALS['ame_body_class'] ?? '') . ' ame-users-page');
include '../../partials/header.php';

$h = static function ($s): string {
    return htmlspecialchars((string) $s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
};
$initial = static function (string $name): string {
    $name = trim($name);
    if ($name === '') {
        return 'উ';
    }
    return function_exists('mb_substr')
        ? mb_strtoupper(mb_substr($name, 0, 1, 'UTF-8'), 'UTF-8')
        : strtoupper(substr($name, 0, 1));
};

$rows = function_exists('ame_user_roster_load') ? ame_user_roster_load($db) : [];
$empNone = (isset($db) && $db instanceof mysqli && function_exists('ame_user_roster_employees_without_login'))
    ? ame_user_roster_employees_without_login($db)
    : [];
if (isset($db) && $db instanceof mysqli && function_exists('ame_user_roster_orphan_engineers')) {
    $seenEmpNames = [];
    foreach ($empNone as $e) {
        $seenEmpNames[mb_strtolower(trim((string) ($e['name'] ?? '')), 'UTF-8')] = true;
    }
    foreach (ame_user_roster_orphan_engineers($db) as $engStaff) {
        $key = mb_strtolower(trim((string) ($engStaff['name'] ?? '')), 'UTF-8');
        if ($key !== '' && isset($seenEmpNames[$key])) {
            continue;
        }
        $empNone[] = $engStaff;
        $seenEmpNames[$key] = true;
    }
}
$q = trim((string) ($_GET['q'] ?? ''));
$filter = strtolower(trim((string) ($_GET['status'] ?? 'all')));
if (!in_array($filter, ['all', 'active', 'inactive'], true)) {
    $filter = 'all';
}
$flash = (string) ($_SESSION['user_flash'] ?? '');
$flashOk = !empty($_SESSION['user_flash_ok']);
unset($_SESSION['user_flash'], $_SESSION['user_flash_ok']);
$saIds = (isset($db) && $db instanceof mysqli && function_exists('ame_super_admin_user_ids'))
    ? ame_super_admin_user_ids($db)
    : [];
$me = (int) ($_SESSION['user_id'] ?? 0);
$adminN = function_exists('ame_count_active_admins') ? ame_count_active_admins($db, 0) : 1;
$csrf = function_exists('csrf_field') ? csrf_field() : '';

$loginActive = 0;
$loginInactive = 0;
$people = [];
foreach ($rows as $u) {
    if (!is_array($u) || (function_exists('ame_user_is_purged') && ame_user_is_purged($u))) {
        continue;
    }
    if (function_exists('ame_user_is_removed') && ame_user_is_removed($u)) {
        continue;
    }
    $life = function_exists('ame_user_life') ? ame_user_life($u) : (ame_user_row_active($u) ? 'active' : 'inactive');
    if ($life === 'active') {
        $loginActive++;
    } elseif ($life === 'inactive') {
        $loginInactive++;
    } else {
        continue;
    }
    $name = trim((string) ($u['emp_name'] ?? ''));
    if ($name === '') {
        $name = function_exists('ame_user_display_name') ? ame_user_display_name($u) : (string) ($u['username'] ?? '');
    }
    $uname = trim((string) ($u['username'] ?? ''));
    $phone = trim((string) ($u['phone'] ?? $u['emp_phone'] ?? ''));
    $code = trim((string) ($u['emp_code'] ?? ''));
    $hay = mb_strtolower($name . ' ' . $uname . ' ' . $phone . ' ' . $code . ' #' . (int) ($u['id'] ?? 0), 'UTF-8');
    if ($q !== '' && mb_strpos($hay, mb_strtolower($q, 'UTF-8')) === false) {
        continue;
    }
    if ($filter === 'active' && $life !== 'active') {
        continue;
    }
    if ($filter === 'inactive' && $life !== 'inactive') {
        continue;
    }
    $people[] = ['kind' => 'login', 'life' => $life, 'row' => $u, 'name' => $name];
}
$noneActive = 0;
$noneInactive = 0;
foreach ($empNone as $e) {
    if (!is_array($e)) {
        continue;
    }
    $life = function_exists('ame_employee_life') ? ame_employee_life($e) : ((($e['status'] ?? 'active') === 'active') ? 'active' : 'inactive');
    if ($life === 'purged' || $life === 'removed') {
        continue;
    }
    if ($life === 'active') {
        $noneActive++;
    } else {
        $noneInactive++;
        $life = 'inactive';
    }
    $name = trim((string) ($e['name'] ?? 'কর্মী'));
    $phone = trim((string) ($e['phone'] ?? ''));
    $code = trim((string) ($e['employee_code'] ?? ''));
    $hay = mb_strtolower($name . ' ' . $phone . ' ' . $code, 'UTF-8');
    if ($q !== '' && mb_strpos($hay, mb_strtolower($q, 'UTF-8')) === false) {
        continue;
    }
    if ($filter === 'active' && $life !== 'active') {
        continue;
    }
    if ($filter === 'inactive' && $life !== 'inactive') {
        continue;
    }
    $people[] = ['kind' => 'staff', 'life' => $life, 'row' => $e, 'name' => $name];
}

$allN = $loginActive + $loginInactive + $noneActive + $noneInactive;
$activeN = $loginActive + $noneActive;
$inactiveN = $loginInactive + $noneInactive;
$qs = static function (array $extra) use ($q): string {
    $p = $extra;
    if ($q !== '') {
        $p['q'] = $q;
    }
    return 'users.php' . ($p !== [] ? ('?' . http_build_query($p)) : '');
};
?>
<link rel="stylesheet" href="/assets/css/users-desk.css?v=<?php echo $h(defined('AME_ASSET_VERSION') ? AME_ASSET_VERSION : '10.98'); ?>">
<div class="ud">
  <header class="ud-hero">
    <h1>ব্যবহারকারী</h1>
    <p>লগইন ইউজার ও কর্মী — সক্রিয় মানে চালু, নিষ্ক্রিয় মানে বন্ধ। অ্যাডমিন অন্য ইউজারের ইউজারনেম ও পাসওয়ার্ড বদলাতে পারেন। অ্যাডমিন বাদে সবার প্রদর্শন নামও বদলানো যায়। হিস্টরি ও টাকা সেই ব্যক্তির আইডিতেই থাকে।</p>
  </header>

  <div class="ud-stats">
    <div class="ud-stat"><span>মোট</span><b><?php echo (int) $allN; ?></b></div>
    <div class="ud-stat is-ok"><span>সক্রিয়</span><b><?php echo (int) $activeN; ?></b></div>
    <div class="ud-stat is-off"><span>নিষ্ক্রিয়</span><b><?php echo (int) $inactiveN; ?></b></div>
    <div class="ud-stat"><span>লগইন নেই</span><b><?php echo (int) ($noneActive + $noneInactive); ?></b></div>
  </div>

  <div class="ud-tools">
    <a class="ud-btn primary" href="user_add.php">নতুন ইউজার</a>
    <a class="ud-btn" href="role_control.php">রোল</a>
    <a class="ud-btn" href="role_permissions.php">পারমিশন</a>
    <a class="ud-btn" href="../hrm/employee_list.php">কর্মী ডেস্ক</a>
    <form method="post" action="process_user_activate_all.php" style="display:inline;">
      <?php echo $csrf; ?>
      <button class="ud-btn primary" type="submit">সবাইকে সক্রিয় করুন</button>
    </form>
  </div>

  <?php if ($flash !== ''): ?>
  <div class="ud-flash <?php echo $flashOk ? 'ok' : 'err'; ?>"><?php echo $h(preg_replace('/\s*\/\s*.*$/u', '', $flash)); ?></div>
  <?php endif; ?>

  <nav class="ud-tabs">
    <a class="ud-tab<?php echo $filter === 'all' ? ' on' : ''; ?>" href="<?php echo $h($qs([])); ?>">সব <span class="n"><?php echo (int) $allN; ?></span></a>
    <a class="ud-tab<?php echo $filter === 'active' ? ' on' : ''; ?>" href="<?php echo $h($qs(['status' => 'active'])); ?>">সক্রিয় <span class="n"><?php echo (int) $activeN; ?></span></a>
    <a class="ud-tab<?php echo $filter === 'inactive' ? ' on' : ''; ?>" href="<?php echo $h($qs(['status' => 'inactive'])); ?>">নিষ্ক্রিয় <span class="n"><?php echo (int) $inactiveN; ?></span></a>
  </nav>

  <form class="ud-search" method="get" action="users.php">
    <?php if ($filter !== 'all'): ?><input type="hidden" name="status" value="<?php echo $h($filter); ?>"><?php endif; ?>
    <input type="search" name="q" value="<?php echo $h($q); ?>" placeholder="নাম, মোবাইল, ইউজারনেম, আইডি" autocomplete="off">
    <button class="ud-btn" type="submit">খুঁজুন</button>
  </form>

  <div class="ud-list">
    <?php if ($people === []): ?>
      <p class="ud-empty">এই ফিল্টারে কেউ নেই।</p>
    <?php endif; ?>
    <?php foreach ($people as $item):
        $life = $item['life'];
        $on = $life === 'active';
        $name = $item['name'];
        if ($item['kind'] === 'login') {
            $u = $item['row'];
            $id = (int) ($u['id'] ?? 0);
            $uname = trim((string) ($u['username'] ?? ''));
            $role = (string) ($u['role_label'] ?? $u['role'] ?? '');
            $phone = trim((string) ($u['phone'] ?? $u['emp_phone'] ?? ''));
            $code = trim((string) ($u['emp_code'] ?? ''));
            $payMode = function_exists('ame_staff_pay_mode')
                ? ame_staff_pay_mode([
                    'payment_type' => (string) ($u['emp_payment_type'] ?? ''),
                    'salary_type' => (string) ($u['emp_salary_type'] ?? ''),
                    'salary' => (float) ($u['emp_salary'] ?? 0),
                    'service_share_percent' => (float) ($u['emp_share'] ?? 50),
                ])
                : 'percentage';
            $payShare = (float) ($u['emp_share'] ?? 50);
            $payRate = (float) ($u['emp_salary'] ?? 0);
            $empId = (int) ($u['emp_id'] ?? $u['employee_id'] ?? 0);
            $photo = trim((string) ($u['emp_photo'] ?? $u['photo'] ?? ''));
            $isSelf = $me === $id;
            $isSa = in_array($id, $saIds, true);
            $isLastAdmin = strtolower((string) ($u['role'] ?? '')) === 'admin' && $on && $adminN < 2;
            $nameLocked = $isSa || (function_exists('ame_staff_rename_role_locked') && ame_staff_rename_role_locked((string) ($u['role'] ?? '')));
        } else {
            $e = $item['row'];
            $id = 0;
            $uname = '';
            $role = trim((string) ($e['user_role'] ?? 'কর্মী'));
            $phone = trim((string) ($e['phone'] ?? ''));
            $code = trim((string) ($e['employee_code'] ?? ''));
            $payMode = function_exists('ame_staff_pay_mode') ? ame_staff_pay_mode($e) : 'percentage';
            $payShare = (float) ($e['service_share_percent'] ?? 50);
            $payRate = (float) ($e['salary'] ?? 0);
            $empId = (int) ($e['id'] ?? 0);
            $photo = trim((string) ($e['photo'] ?? ''));
            $isSelf = false;
            $isSa = false;
            $isLastAdmin = false;
            $nameLocked = function_exists('ame_staff_rename_role_locked') && ame_staff_rename_role_locked((string) ($e['user_role'] ?? ''));
        }
        $photoUrl = '';
        if ($photo !== '') {
            $photoUrl = (str_starts_with($photo, '/') || str_starts_with($photo, 'http'))
                ? $photo
                : ((str_starts_with($photo, 'emp_') || $item['kind'] === 'staff')
                    ? '/uploads/employees/' . rawurlencode($photo)
                    : '/assets/img/' . rawurlencode($photo));
        }
        ?>
    <div class="ud-card<?php echo $on ? '' : ' is-off'; ?><?php echo $item['kind'] === 'staff' ? ' is-none' : ''; ?>">
      <div class="ud-top">
        <?php if ($photoUrl !== ''): ?>
          <img class="ud-ava" src="<?php echo $h($photoUrl); ?>" alt="" onerror="this.style.display='none'">
        <?php else: ?>
          <div class="ud-ava-ph"><?php echo $h($initial($name)); ?></div>
        <?php endif; ?>
        <div>
          <div class="ud-name"><?php echo $h($name); ?><?php echo $isSa ? ' · সুপার অ্যাডমিন' : ''; ?></div>
          <div class="ud-meta"><?php
            $bits = [];
            if ($item['kind'] === 'login') {
                $bits[] = 'ইউজার #' . $id;
            }
            if ($code !== '') {
                $bits[] = $code;
            }
            $bits[] = $phone !== '' ? $phone : 'মোবাইল নেই';
            echo $h(implode(' · ', $bits));
          ?></div>
        </div>
        <span class="ud-pill <?php echo $on ? 'on' : 'off'; ?>"><span class="dot"></span><?php echo $on ? 'সক্রিয়' : 'নিষ্ক্রিয়'; ?></span>
      </div>
      <div class="ud-grid">
        <div class="ud-cell"><span>লগইন নাম</span><?php echo $uname !== '' ? ('<code>' . $h($uname) . '</code>') : '<b>নেই</b>'; ?></div>
        <div class="ud-cell"><span>রোল</span><b><?php echo $h($role !== '' ? $role : '—'); ?></b></div>
        <div class="ud-cell"><span>বেতন</span><b><?php
            if (($payMode ?? 'percentage') === 'daily') {
                echo 'দৈনিক · ৳ ' . number_format((float)($payRate ?? 0), 2) . '/দিন';
            } elseif (($payMode ?? '') === 'monthly') {
                echo 'মাসিক · ৳ ' . number_format((float)($payRate ?? 0), 2) . '/মাস';
            } else {
                echo 'পার্সেন্ট · ' . rtrim(rtrim(number_format((float)($payShare ?? 50), 2), '0'), '.') . '%';
            }
        ?></b></div>
        <div class="ud-cell"><span>অবস্থা</span><b><?php echo $on ? 'সক্রিয় — লগইন/কাজ চালু' : 'নিষ্ক্রিয় — লগইন/কাজ বন্ধ'; ?></b></div>
      </div>
      <div class="ud-ops">
        <?php if ($item['kind'] === 'login'): ?>
          <?php if (!$isSelf && !$isLastAdmin && !$isSa): ?>
          <form method="post" action="process_user_status.php" style="display:inline;">
            <?php echo $csrf; ?>
            <input type="hidden" name="id" value="<?php echo $id; ?>">
            <input type="hidden" name="back" value="<?php echo $h($filter); ?>">
            <input type="hidden" name="status" value="<?php echo $on ? '0' : '1'; ?>">
            <button class="ud-act <?php echo $on ? 'off' : 'ok'; ?>" type="submit"><?php echo $on ? 'নিষ্ক্রিয় করুন' : 'সক্রিয় করুন'; ?></button>
          </form>
          <?php endif; ?>
          <a class="ud-act" href="user_profile.php?id=<?php echo $id; ?>">প্রোফাইল</a>
          <?php if ($empId > 0): ?>
          <a class="ud-act ghost" href="../hrm/pay_salary.php?id=<?php echo (int)$empId; ?>">বেতন</a>
          <?php endif; ?>
          <a class="ud-act" href="reset_password.php?id=<?php echo $id; ?>">ইউজারনেম / পাসওয়ার্ড</a>
        <?php else: ?>
          <form method="post" action="process_user_status.php" style="display:inline;">
            <?php echo $csrf; ?>
            <input type="hidden" name="emp_id" value="<?php echo $empId; ?>">
            <input type="hidden" name="back" value="<?php echo $h($filter); ?>">
            <input type="hidden" name="status" value="<?php echo $on ? '0' : '1'; ?>">
            <button class="ud-act <?php echo $on ? 'off' : 'ok'; ?>" type="submit"><?php echo $on ? 'নিষ্ক্রিয় করুন' : 'সক্রিয় করুন'; ?></button>
          </form>
          <a class="ud-act" href="user_profile.php?emp=<?php echo $empId; ?>">লগইন বসান</a>
          <a class="ud-act ghost" href="../hrm/employee_list.php?emp=<?php echo $empId; ?>">কর্মী পেজ</a>
        <?php endif; ?>
      </div>
      <?php if (empty($nameLocked)): ?>
      <form class="ud-rename" method="post" action="process_user_rename.php">
        <?php echo $csrf; ?>
        <?php if ($item['kind'] === 'login'): ?>
          <input type="hidden" name="id" value="<?php echo (int) $id; ?>">
        <?php endif; ?>
        <?php if ($empId > 0): ?>
          <input type="hidden" name="emp_id" value="<?php echo (int) $empId; ?>">
        <?php endif; ?>
        <input type="hidden" name="back" value="<?php echo $h($filter); ?>">
        <label>
          <span>প্রদর্শন নাম</span>
          <input type="text" name="full_name" value="<?php echo $h($name); ?>" maxlength="150" required>
        </label>
        <button class="ud-act ok" type="submit">নাম সেভ</button>
      </form>
      <?php else: ?>
      <p class="ud-lock">অ্যাডমিনের নাম বদলানো যায় না।</p>
      <?php endif; ?>
    </div>
    <?php endforeach; ?>
  </div>
  <p class="ud-quiet">সক্রিয় = চালু। নিষ্ক্রিয় = বন্ধ। ইউজারনেম ও পাসওয়ার্ড বদলাতে সেই বাটন চাপুন — কাস্টমার/সাপ্লায়ারের টাকা এখানে বদলায় না।</p>
</div>
<?php include '../../partials/footer.php'; ?>
