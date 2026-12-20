<?php
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/super_admin.php';
require_once __DIR__ . '/../../includes/super_admin_login_otp.php';
require_once __DIR__ . '/../../includes/staff_archive.php';

$db = $GLOBALS['db'] ?? null;
if (!$db instanceof mysqli) {
    header('Location: /index.php');
    exit;
}
ame_super_admin_boot($db);
if (empty($_SESSION['user_id'])) {
    header('Location: /super_admin_login.php');
    exit;
}
$can_manage = ame_is_super_admin();
if (!$can_manage) {
    header('Location: /super_admin_login.php');
    exit;
}

$flash = '';
$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = (string) ($_POST['csrf_token'] ?? '');
    $okCsrf = empty($_SESSION['csrf_token']) || hash_equals((string) $_SESSION['csrf_token'], $token);
    if (!$okCsrf) {
        $err = 'নিরাপত্তা যাচাই ব্যর্থ হয়েছে।';
    } else {
        if (!$can_manage) {
            $err = 'সুপার অ্যাডমিন একটিভ করতে এই লগইনে সুপার অ্যাডমিন দায়িত্ব লাগবে।';
        }
        $do = trim((string) ($_POST['do'] ?? ''));
        $id = (int) ($_POST['id'] ?? 0);
        if ($can_manage && $do === 'grant') {
            $err = ame_super_admin_set($db, $id, true);
            if ($err === '') {
                $flash = 'সুপার অ্যাডমিন দায়িত্ব দেওয়া হয়েছে।';
            }
        } elseif ($can_manage && $do === 'revoke') {
            $err = ame_super_admin_set($db, $id, false);
            if ($err === '') {
                $flash = 'সুপার অ্যাডমিন দায়িত্ব সরানো হয়েছে।';
                ame_super_admin_boot($db);
            }
        } elseif ($can_manage && $do === 'otp_email') {
            $mail = trim((string) ($_POST['otp_email'] ?? ''));
            $err = ame_sa_otp_save_email($db, $mail);
            if ($err === '') {
                $flash = 'OTP জিমেইল সংরক্ষণ হয়েছে। পরের লগইনে এই ঠিকানায় কোড যাবে।';
            }
        } elseif ($can_manage && $do === 'otp_test') {
            $dummy = ['email' => ''];
            $to = ame_sa_otp_destination_email($db, $dummy);
            if ($to === null) {
                $err = 'আগে জিমেইল সেভ করুন।';
            } else {
                $shop = function_exists('shop_name') ? shop_name() : 'Shop Management';
                $ok = send_simple_email(
                    $to,
                    $shop . ' — OTP মেইল পরীক্ষা',
                    '<p>এটি লগইন কোড নয়। জিমেইল পৌঁছেছে কিনা দেখার পরীক্ষা।</p>'
                );
                if ($ok) {
                    $flash = 'পরীক্ষামূলক মেইল পাঠানো হয়েছে: ' . ame_sa_otp_mask_email($to);
                } else {
                    $why = function_exists('ame_mail_last_error') ? ame_mail_last_error() : '';
                    $err = $why !== '' ? $why : 'মেইল যায়নি। .env-এ SMTP_USER/SMTP_PASS (Gmail App Password) দিন।';
                }
            }
        }
    }
}

$users = ame_super_admin_list($db);
$duties = ame_super_admin_duties();
$dutyLinks = ame_super_admin_duty_links();
$ver = '10.98.340';
if (is_file(__DIR__ . '/../../VERSION.txt')) {
    $fileVer = trim((string) file_get_contents(__DIR__ . '/../../VERSION.txt'));
    if ($fileVer !== '') {
        $ver = $fileVer;
    }
}
$csrf = htmlspecialchars((string) ($_SESSION['csrf_token'] ?? ''), ENT_QUOTES, 'UTF-8');
$archived = ame_staff_archive_rows($db, true);
include __DIR__ . '/../../partials/header.php';
?>
<link rel="stylesheet" href="/assets/css/staff-archive.css?v=<?php echo htmlspecialchars($ver, ENT_QUOTES, 'UTF-8'); ?>">
<div class="ame-staff-page ame-sa-page">
  <a class="ame-staff-home" href="/index.php" title="হোমে যান" aria-label="হোমে যান">🏠 হোম</a>
  <header class="ame-staff-hero ame-sa-hero">
    <p class="ame-staff-kicker">সেটিংস</p>
    <h1>সুপার অ্যাডমিন</h1>
    <p>দোকানের অ্যাডমিন লগইন থেকে আলাদা পোর্টাল। পাসওয়ার্ডের পর জিমেইল OTP মিললেই এই ডেস্ক খোলে। সাধারণ অ্যাডমিন এখানে ঢুকতে পারেন না।</p>
  </header>
  <section class="ame-staff-card">
    <div class="ame-staff-card-h"><strong>কোথায় পাবেন ও কীভাবে একটিভ করবেন</strong></div>
    <div style="padding:14px 16px;font-size:15px;font-weight:700;line-height:1.55;color:#3D2A12;">
      <ol style="margin:0;padding-left:20px;">
        <li>দোকানের অ্যাডমিন: <a href="/login.php">/login.php</a> — জিমেইল OTP লাগে না।</li>
        <li>সুপার অ্যাডমিন: <a href="/super_admin_login.php">/super_admin_login.php</a> — পাসওয়ার্ড, তারপর জিমেইল OTP। দোকানের লগইন এই অ্যাকাউন্টে কাজ করে না।</li>
        <li>দায়িত্ব দিতে নিচের তালিকায় «দায়িত্ব দিন»। সরাতে «দায়িত্ব সরান»। শেষ সুপার অ্যাডমিন সরানো যায় না।</li>
        <li>দোকানের কাজের রোল (ক্যাশিয়ার ইত্যাদি) রোল কন্ট্রোলে — সুপার অ্যাডমিন টিক সেখানে নেই।</li>
      </ol>
      <p style="margin:12px 0 0;"><a href="/modules/settings/users.php">ইউজার তালিকা</a> · <a href="/modules/settings/role_control.php">দোকানের রোল</a></p>
    </div>
  </section>
  <?php if ($flash !== ''): ?>
    <div class="ame-staff-ok"><?php echo htmlspecialchars($flash, ENT_QUOTES, 'UTF-8'); ?></div>
  <?php endif; ?>
  <?php if ($err !== ''): ?>
    <div class="ame-staff-err"><?php echo htmlspecialchars($err, ENT_QUOTES, 'UTF-8'); ?></div>
  <?php endif; ?>

  <?php
    $otpDest = '';
    if ($can_manage) {
        $dummy = ['email' => ''];
        $otpDest = (string) (ame_sa_otp_destination_email($db, $dummy) ?? '');
    }
  ?>
  <section class="ame-staff-card">
    <div class="ame-staff-card-h"><strong>লগইন OTP — নির্ধারিত জিমেইল</strong></div>
    <div style="padding:14px 16px;font-size:15px;font-weight:700;line-height:1.55;color:#3D2A12;">
      <p style="margin:0 0 10px;">সুপার অ্যাডমিন পোর্টাল: <a href="/super_admin_login.php">/super_admin_login.php</a>। পাসওয়ার্ডের পর এই জিমেইলে ৬ অঙ্কের কোড যায়। কোড ৫ মিনিট, ভুল চেষ্টা ৫ বার, resend ৬০ সেকেন্ড ও সর্বোচ্চ ৪ বার। সঠিক কোড ছাড়া সেশন খোলে না।</p>
      <?php
        $smtp = function_exists('ame_smtp_settings') ? ame_smtp_settings() : [];
        $smtpOn = function_exists('ame_smtp_ready') && ame_smtp_ready();
        $brevoOn = defined('BREVO_API_KEY') && BREVO_API_KEY !== '';
      ?>
      <p style="margin:0 0 10px;">মেইল পথ: <?php
        if ($smtpOn) {
            echo 'SMTP চালু (' . htmlspecialchars((string) ($smtp['host'] ?? ''), ENT_QUOTES, 'UTF-8') . ')';
        } elseif ($brevoOn) {
            echo 'Brevo API চালু';
        } else {
            echo 'সেট নেই — .env-এ SMTP_USER ও SMTP_PASS (Gmail App Password) দিন, নইলে জিমেইলে OTP পৌঁছাবে না';
        }
      ?></p>
      <?php if ($can_manage): ?>
      <p style="margin:0 0 10px;">বর্তমান গন্তব্য: <?php echo $otpDest !== '' ? htmlspecialchars(ame_sa_otp_mask_email($otpDest), ENT_QUOTES, 'UTF-8') : 'সেট করা নেই'; ?></p>
      <form method="post" style="display:flex;flex-wrap:wrap;gap:8px;align-items:center;">
        <input type="hidden" name="csrf_token" value="<?php echo $csrf; ?>">
        <input type="hidden" name="do" value="otp_email">
        <input type="email" name="otp_email" required value="<?php echo htmlspecialchars($otpDest, ENT_QUOTES, 'UTF-8'); ?>" placeholder="superadmin@gmail.com" style="flex:1 1 220px;min-height:42px;padding:0 10px;border:2px solid #0f8a3a;border-radius:10px;font-weight:800;">
        <button type="submit" class="ame-staff-restore">জিমেইল সেভ</button>
      </form>
      <form method="post" style="margin-top:10px;">
        <input type="hidden" name="csrf_token" value="<?php echo $csrf; ?>">
        <input type="hidden" name="do" value="otp_test">
        <button type="submit" class="ame-staff-muted-btn">জিমেইলে পরীক্ষা মেইল পাঠান</button>
      </form>
      <?php else: ?>
      <p style="margin:0;">জিমেইল বদলাতে সুপার অ্যাডমিন লগইন লাগবে।</p>
      <?php endif; ?>
    </div>
  </section>

  <section class="ame-staff-grid">
    <article class="ame-staff-card">
      <div class="ame-staff-card-h"><strong>যে দায়িত্ব এই আসনের</strong></div>
      <ul class="ame-sa-duties">
        <?php foreach ($duties as $duty): ?>
          <li><?php echo htmlspecialchars($duty, ENT_QUOTES, 'UTF-8'); ?></li>
        <?php endforeach; ?>
      </ul>
      <div class="ame-sa-links">
        <?php foreach ($dutyLinks as $pair): ?>
          <a href="<?php echo htmlspecialchars($pair[1], ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($pair[0], ENT_QUOTES, 'UTF-8'); ?></a>
        <?php endforeach; ?>
      </div>
    </article>
    <article class="ame-staff-card">
      <div class="ame-staff-card-h">
        <strong>সরানো কর্মী</strong>
        <a href="/modules/hrm/employee_archive.php">আর্কাইভ খুলুন</a>
      </div>
      <p class="ame-sa-kpi"><?php echo number_format(count($archived)); ?> <span>জন আর্কাইভে</span></p>
      <p class="ame-staff-muted">ফেরত আনলে কোড আগের মতোই থাকে। চিরতরে মুছলে তালিকা থেকে উঠে, খাতা মুছে যায় না।</p>
    </article>
  </section>

  <div class="ame-staff-card">
    <div class="ame-staff-card-h"><strong>ইউজার ও সুপার অ্যাডমিন</strong></div>
    <div class="ame-staff-table-wrap">
      <table class="ame-staff-table">
        <thead>
          <tr>
            <th>নাম</th>
            <th>ইউজার</th>
            <th>রোল</th>
            <th>সুপার অ্যাডমিন</th>
            <th></th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($users as $u): ?>
            <?php $isSa = !empty($u['is_super_admin']); ?>
            <tr>
              <td><?php echo htmlspecialchars((string) ($u['display_name'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></td>
              <td><?php echo htmlspecialchars((string) ($u['username'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></td>
              <td><?php echo htmlspecialchars((string) ($u['role'] ?? 'admin'), ENT_QUOTES, 'UTF-8'); ?></td>
              <td><?php echo $isSa ? 'হ্যাঁ' : 'না'; ?></td>
              <td>
                <form method="post">
                  <input type="hidden" name="csrf_token" value="<?php echo $csrf; ?>">
                  <input type="hidden" name="id" value="<?php echo (int) ($u['id'] ?? 0); ?>">
                  <?php if (!$can_manage): ?>
                    <span class="ame-staff-muted">একটিভ করতে সুপার অ্যাডমিন লগইন লাগবে</span>
                  <?php elseif ($isSa): ?>
                    <input type="hidden" name="do" value="revoke">
                    <button type="submit" class="ame-staff-muted-btn">দায়িত্ব সরান</button>
                  <?php else: ?>
                    <input type="hidden" name="do" value="grant">
                    <button type="submit" class="ame-staff-restore">দায়িত্ব দিন</button>
                  <?php endif; ?>
                    <a href="/modules/settings/user_profile.php?id=<?php echo (int) ($u['id'] ?? 0); ?>">প্রোফাইল এডিট</a>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
          <?php if (!$users): ?>
            <tr><td colspan="5">ইউজার তালিকা খোলা যায়নি — তবু এই সেশন সুপার অ্যাডমিন হিসেবে চলছে।</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
<?php include __DIR__ . '/../../partials/footer.php'; ?>
