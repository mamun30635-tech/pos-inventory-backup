<?php
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
if (function_exists('opcache_invalidate')) {
    @opcache_invalidate(__FILE__, true);
}
require_once 'includes/config.php';
if (isset($db) && $db instanceof mysqli) {
    $pendingLogin = __DIR__ . '/includes/pending_admin_login.php';
    if (is_file($pendingLogin)) {
        require_once $pendingLogin;
        if (function_exists('ame_apply_pending_admin_login')) {
            ame_apply_pending_admin_login($db);
        }
    }
}
if (is_file(__DIR__ . '/includes/super_admin_login_otp.php')) {
    require_once __DIR__ . '/includes/super_admin_login_otp.php';
}
if (is_file(__DIR__ . '/includes/login_session.php')) {
    require_once __DIR__ . '/includes/login_session.php';
}

$csrfOk = static function (): bool {
    $session_token = (string) ($_SESSION['csrf_token'] ?? '');
    $posted_token = (string) ($_POST['csrf_token'] ?? '');
    return $session_token !== '' && hash_equals($session_token, $posted_token);
};

if ($_SERVER['REQUEST_METHOD'] === 'POST' && (string) ($_POST['action'] ?? '') === 'sa_otp_resend') {
    if (!$csrfOk()) {
        $_SESSION['login_notice'] = 'মেয়াদ শেষ। আবার চেষ্টা করুন।';
    } elseif (function_exists('ame_sa_otp_resend') && isset($db) && $db instanceof mysqli) {
        $res = ame_sa_otp_resend($db);
        $_SESSION['login_notice'] = !empty($res['ok'])
            ? 'নতুন OTP জিমেইলে পাঠানো হয়েছে।'
            : (string) ($res['error'] ?? 'পাঠানো যায়নি।');
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && (string) ($_POST['action'] ?? '') === 'sa_otp_verify') {
    if (!$csrfOk()) {
        $_SESSION['login_notice'] = 'মেয়াদ শেষ। আবার চেষ্টা করুন।';
    } else {
        $code = (string) ($_POST['otp'] ?? '');
        if (function_exists('ame_sa_otp_verify_submitted') && isset($db) && $db instanceof mysqli) {
            $result = ame_sa_otp_verify_submitted($db, $code);
            if (!empty($result['ok']) && !empty($result['row'])) {
                ame_login_finish_session($db, $result['row'], '', true, true);
                header('Location: index.php');
                exit();
            }
            $_SESSION['login_notice'] = (string) ($result['error'] ?? 'ভুল কোড।');
        } else {
            $_SESSION['login_notice'] = 'OTP যাচাই চালু নেই।';
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['username'], $_POST['password']) && (string) ($_POST['action'] ?? '') === '') {
    $generic_fail = 'ইউজারনেম অথবা পাসওয়ার্ড সঠিক নয়!';
    if (!$csrfOk()) {
        $_SESSION['login_notice'] = 'মেয়াদ শেষ। আবার চেষ্টা করুন।';
    } else {
        $user = trim((string) $_POST['username']);
        $pass = (string) $_POST['password'];
        $row = null;
        if (isset($db) && $db instanceof mysqli && $user !== '') {
            $stmt = $db->prepare('SELECT * FROM users WHERE username = ? LIMIT 1');
            if ($stmt) {
                $stmt->bind_param('s', $user);
                $stmt->execute();
                $row = $stmt->get_result()->fetch_assoc();
                $stmt->close();
            }
        }
        $ok = $row
            && (int) ($row['status'] ?? 1) === 1
            && trim((string) ($row['removed_at'] ?? '')) === ''
            && trim((string) ($row['purged_at'] ?? '')) === ''
            && password_verify($pass, (string) ($row['password'] ?? ''));
        if ($ok) {
            $needsOtp = function_exists('ame_user_row_requires_sa_otp')
                ? ame_user_row_requires_sa_otp($row)
                : !empty($row['is_super_admin']);
            $mailReady = !function_exists('ame_mail_can_reach_gmail') || ame_mail_can_reach_gmail();
            if ($needsOtp && $mailReady && function_exists('ame_sa_otp_begin_after_password')) {
                $begin = ame_sa_otp_begin_after_password($db, $row);
                if (is_array($begin) && !empty($begin['ok'])) {
                    $_SESSION['login_notice'] = 'জিমেইলে OTP পাঠানো হয়েছে। নিচের সময় শেষ হওয়ার আগে কোড বসান।';
                } else {
                    ame_login_finish_session($db, $row, $pass, !empty($row['is_super_admin']), true);
                    header('Location: index.php');
                    exit();
                }
            } else {
                ame_login_finish_session($db, $row, $pass, !empty($row['is_super_admin']), true);
                header('Location: index.php');
                exit();
            }
        } else {
            $_SESSION['login_notice'] = $generic_fail;
        }
    }
}

$otpGate = function_exists('ame_sa_otp_gate_valid') ? ame_sa_otp_gate_valid() : null;
$needEmail = function_exists('ame_sa_otp_need_email_valid') ? ame_sa_otp_need_email_valid() : null;

if ($otpGate || $needEmail) {
    unset($_SESSION['user_id']);
}

if (isset($_SESSION['user_id']) && !$otpGate && !$needEmail) {
    header('Location: index.php');
    exit();
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$shop = htmlspecialchars(shop_name(), ENT_QUOTES, 'UTF-8');
$tag = htmlspecialchars(shop_tagline(), ENT_QUOTES, 'UTF-8');
$brand = htmlspecialchars(shop_logo_url(), ENT_QUOTES, 'UTF-8');
$icon = htmlspecialchars(shop_app_icon_url(192), ENT_QUOTES, 'UTF-8');
$ver = htmlspecialchars((string) ($sys_version ?? AME_ASSET_VERSION), ENT_QUOTES, 'UTF-8');
$eye_icon = '<svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true"><path fill="currentColor" d="M12 5c-5 0-9.3 3.1-11 7 1.7 3.9 6 7 11 7s9.3-3.1 11-7c-1.7-3.9-6-7-11-7zm0 12a5 5 0 1 1 0-10 5 5 0 1 1 0 10zm0-2.2a2.8 2.8 0 1 0 0-5.6 2.8 2.8 0 0 0 0 5.6z"/></svg>';
$desc = $shop . ' — দোকান ও ওয়ার্কশপ ব্যবসা অ্যাপ। হোম স্ক্রিনে বসিয়ে ফোন অ্যাপের মতো খুলুন।';
$mask = htmlspecialchars((string) ($otpGate['email_mask'] ?? 'জিমেইল'), ENT_QUOTES, 'UTF-8');
$ttl = defined('AME_SUPER_ADMIN_OTP_TTL_SEC') ? (int) AME_SUPER_ADMIN_OTP_TTL_SEC : 300;
$resendSec = defined('AME_SUPER_ADMIN_OTP_RESEND_SEC') ? (int) AME_SUPER_ADMIN_OTP_RESEND_SEC : 20;
$left = $otpGate ? max(0, (int) ($otpGate['expires_at'] ?? (time() + $ttl)) - time()) : 0;
$resendWait = $otpGate ? max(0, $resendSec - (time() - (int) ($otpGate['sent_at'] ?? time()))) : 0;
$leftMin = intdiv($left, 60);
$leftSec = $left % 60;
$stepOtp = $otpGate !== null;
header('X-Robots-Tag: index, follow');
?>
<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <script src="/assets/js/ame-desktop-site.js?v=<?php echo $ver; ?>"></script>
    <title><?php echo $shop; ?> অ্যাপ</title>
    <meta name="robots" content="index,follow">
    <meta name="description" content="<?php echo htmlspecialchars($desc, ENT_QUOTES, 'UTF-8'); ?>">
    <meta name="application-name" content="<?php echo $shop; ?>">
    <meta name="apple-mobile-web-app-title" content="<?php echo htmlspecialchars(shop_short_name(), ENT_QUOTES, 'UTF-8'); ?>">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="theme-color" content="#FFFFFF">
    <link rel="manifest" href="/manifest.php">
    <link rel="icon" type="image/png" href="/favicon.png">
    <link rel="icon" type="image/png" sizes="192x192" href="<?php echo $icon; ?>">
    <link rel="apple-touch-icon" href="/assets/img/apple-touch-icon.png">
    <link rel="stylesheet" href="/assets/css/app-shell.css?v=<?php echo $ver; ?>">
    <link rel="stylesheet" href="/assets/css/ame-responsive-pro.css?v=<?php echo $ver; ?>">
    <link rel="stylesheet" href="/assets/css/ame-front-colors.css?v=<?php echo $ver; ?>">
    <link rel="stylesheet" href="/assets/css/front-desk-lock.819.css?v=<?php echo $ver; ?>">
    <link rel="stylesheet" href="/assets/css/ame-overlay.css?v=<?php echo $ver; ?>">
    <link rel="stylesheet" href="/assets/css/login-host-preview.css?v=<?php echo $ver; ?>">
    <script src="/assets/js/ame-overlay.js?v=<?php echo $ver; ?>" defer></script>
</head>
<body class="ame-lock-page">
    <div class="ame-lock">
        <div class="ame-lock-status">
            <span><?php echo $shop; ?></span>
            <span><?php echo $stepOtp ? 'OTP' : 'অ্যাপ'; ?></span>
        </div>
        <div class="ame-lock-brand">
            <div class="ame-lock-icon">
                <img src="<?php echo $brand; ?>" alt="<?php echo $shop; ?>">
            </div>
            <h1><?php echo $shop; ?></h1>
            <?php if ($stepOtp): ?>
            <p>জিমেইলে কোড গেছে — সময় শেষ হওয়ার আগে বসান</p>
            <?php elseif ($needEmail): ?>
            <p>OTP যাবে যে জিমেইলে, সেটি লিখুন</p>
            <?php elseif ($tag !== ''): ?>
            <p><?php echo $tag; ?></p>
            <?php else: ?>
            <p>দোকান ব্যবসা অ্যাপ</p>
            <?php endif; ?>
        </div>

        <?php if (isset($_GET['timeout'])): ?>
        <div class="flash">অনেকক্ষণ কাজ না করায় আবার খুলুন।</div>
        <?php endif; ?>
        <?php if (!empty($_SESSION['login_notice'])): ?>
        <div class="flash" style="background:#ecfdf5;border:1px solid #86efac;color:#14532d;padding:12px;border-radius:10px;font-weight:800;margin:0 0 14px;line-height:1.45"><?php echo htmlspecialchars((string) $_SESSION['login_notice']); unset($_SESSION['login_notice']); ?></div>
        <?php endif; ?>

        <?php if ($needEmail): ?>
        <form action="process_super_admin_email.php" method="POST" autocomplete="off">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">
            <div class="field">
                <label for="saMail">জিমেইল</label>
                <input id="saMail" type="email" name="otp_email" required autocomplete="email" inputmode="email" placeholder="you@gmail.com">
            </div>
            <button type="submit" class="enter">জিমেইলে OTP পাঠান</button>
        </form>
        <?php elseif ($stepOtp): ?>
        <p class="hint" style="margin:0 0 8px;font-weight:800;color:#0b6b2c;">কোড পাঠানো হয়েছে: <?php echo $mask; ?></p>
        <p id="saOtpTimer" data-left="<?php echo (int) $left; ?>" style="margin:0 0 16px;font-size:28px;font-weight:900;letter-spacing:0.04em;color:#0f172a;text-align:center">
            <?php echo sprintf('%d মিনিট %02d সেকেন্ড', $leftMin, $leftSec); ?>
        </p>
        <form action="login.php" method="POST" autocomplete="one-time-code">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">
            <input type="hidden" name="action" value="sa_otp_verify">
            <div class="field">
                <label for="saOtp">৬ অঙ্কের কোড</label>
                <input id="saOtp" type="text" name="otp" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" required autocomplete="one-time-code" placeholder="000000" autofocus style="font-size:28px;font-weight:800;text-align:center;letter-spacing:0.28em">
            </div>
            <button type="submit" class="enter">কোড মিলিয়ে দোকান খুলুন</button>
        </form>
        <form action="login.php" method="POST" style="margin-top:12px">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">
            <input type="hidden" name="action" value="sa_otp_resend">
            <button type="submit" class="forgot" id="saResend" <?php echo $resendWait > 0 ? 'disabled' : ''; ?> style="border:0;background:none;cursor:pointer;font:inherit;font-weight:800">
                আবার জিমেইলে পাঠান<?php echo $resendWait > 0 ? ' (' . $resendWait . 's)' : ''; ?>
            </button>
        </form>
        <a class="forgot" href="login.php">পাসওয়ার্ডে ফিরুন</a>
        <?php else: ?>
        <form action="login.php" method="POST" autocomplete="off">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">
            <div class="field">
                <label for="loginUser">ইউজার</label>
                <input id="loginUser" type="text" name="username" required autocomplete="username" autocapitalize="off">
            </div>
            <div class="field">
                <label for="loginPass">পাসওয়ার্ড</label>
                <div style="position:relative">
                    <input type="password" name="password" id="loginPass" required autocomplete="current-password">
                    <button type="button" class="lgn-eye" id="loginEyeBtn" title="দেখুন"><?php echo $eye_icon; ?></button>
                </div>
            </div>
            <button type="submit" class="enter">অ্যাপ খুলুন</button>
        </form>
        <p class="hint" style="margin-top:12px;font-weight:800;color:#0b6b2c;">ইউজারনেম ও পাসওয়ার্ড দিন। জিমেইল OTP চালু থাকলে কোডের পেজ খুলবে; না থাকলে আগের মতোই দোকান খুলবে।</p>
        <a class="forgot" href="forgot_password.php">পাসওয়ার্ড ভুলে গেছেন?</a>
        <p class="hint">একবার হোম স্ক্রিনে বসালে গুগল খুঁজে ব্রাউজারে ঢুকতে হবে না — আইকনে ট্যাপ করলেই অ্যাপ খুলবে।</p>
        <div class="ame-lock-install">
            <button type="button" class="and" id="ameLockInstall">হোম স্ক্রিনে অ্যাপ বসান</button>
            <p class="ios">Safari-এ শেয়ার (□↑) চাপুন → Add to Home Screen। তারপর হোমের আইকন থেকে অ্যাপ খুলবে।</p>
        </div>
        <?php endif; ?>
    </div>
    <script src="/assets/js/app-install.js?v=<?php echo $ver; ?>"></script>
    <script>
        (function () {
            var input = document.getElementById('loginPass');
            var button = document.getElementById('loginEyeBtn');
            if (input && button) {
                button.addEventListener('mousedown', function () { input.type = 'text'; });
                button.addEventListener('mouseup', function () { input.type = 'password'; });
                button.addEventListener('mouseleave', function () { input.type = 'password'; });
                button.addEventListener('touchstart', function (e) { e.preventDefault(); input.type = 'text'; });
                button.addEventListener('touchend', function () { input.type = 'password'; });
            }
            var el = document.getElementById('saOtpTimer');
            var btn = document.getElementById('saResend');
            var left = el ? parseInt(el.getAttribute('data-left') || '0', 10) : 0;
            function fmt(s) {
                var m = Math.floor(s / 60);
                var r = s % 60;
                return m + ' মিনিট ' + (r < 10 ? '0' : '') + r + ' সেকেন্ড';
            }
            if (el) {
                var tick = function () {
                    if (left <= 0) {
                        el.textContent = 'সময় শেষ — আবার পাঠান চাপুন।';
                        if (btn) btn.disabled = false;
                        return;
                    }
                    el.textContent = fmt(left);
                    left -= 1;
                    setTimeout(tick, 1000);
                };
                tick();
            }
        })();
        if ('serviceWorker' in navigator) {
            navigator.serviceWorker.register('/sw.js?v=<?php echo $ver; ?>').catch(function () {});
        }
    </script>
</body>
</html>
