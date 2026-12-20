<?php
/**
 * এক দিনের অস্থায়ী অ্যাডমিন লগইন — OTP লাগে না। ২৪ ঘণ্টা পর বন্ধ।
 */
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
if (function_exists('opcache_invalidate')) {
    @opcache_invalidate(__FILE__, true);
}
require_once 'includes/config.php';
require_once 'includes/login_session.php';
require_once 'includes/one_day_bypass.php';

$notice = '';
$until = ame_one_day_bypass_until();
$expired = $until > 0 && $until <= time();

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

if (!$expired && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['username'], $_POST['password'])) {
    $session_token = (string) ($_SESSION['csrf_token'] ?? '');
    $posted_token = (string) ($_POST['csrf_token'] ?? '');
    if ($session_token === '' || !hash_equals($session_token, $posted_token)) {
        $notice = 'মেয়াদ শেষ। আবার চেষ্টা করুন।';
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
            ame_one_day_bypass_activate();
            $asSa = !empty($row['is_super_admin']);
            ame_login_finish_session($db, $row, $pass, $asSa, true);
            header('Location: /index.php');
            exit();
        }
        $notice = 'ইউজারনেম অথবা পাসওয়ার্ড সঠিক নয়।';
    }
}

if (isset($_SESSION['user_id'])) {
    header('Location: /index.php');
    exit();
}

$shop = htmlspecialchars(shop_name(), ENT_QUOTES, 'UTF-8');
$brand = htmlspecialchars(shop_logo_url(), ENT_QUOTES, 'UTF-8');
$ver = htmlspecialchars((string) ($sys_version ?? AME_ASSET_VERSION), ENT_QUOTES, 'UTF-8');
$leftH = 0;
if (ame_one_day_bypass_active()) {
    $leftH = (int) ceil((ame_one_day_bypass_until() - time()) / 3600);
}
?>
<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title>এক দিনের লগইন — <?php echo $shop; ?></title>
    <link rel="stylesheet" href="/assets/css/app-shell.css?v=<?php echo $ver; ?>">
    <link rel="stylesheet" href="/assets/css/front-desk-lock.819.css?v=<?php echo $ver; ?>">
</head>
<body class="ame-lock-page">
    <div class="ame-lock">
        <div class="ame-lock-brand">
            <div class="ame-lock-icon"><img src="<?php echo $brand; ?>" alt=""></div>
            <h1>এক দিনের লগইন</h1>
            <p>জিমেইল OTP ছাড়া অ্যাডমিন ঢুকতে পারবেন। মেয়াদ ২৪ ঘণ্টা।</p>
        </div>
        <?php if ($notice !== ''): ?>
        <div class="flash" style="background:#fef2f2;border:1px solid #fecaca;color:#7f1d1d;padding:12px;border-radius:10px;font-weight:800;margin-bottom:12px"><?php echo htmlspecialchars($notice, ENT_QUOTES, 'UTF-8'); ?></div>
        <?php endif; ?>
        <?php if ($expired): ?>
        <p class="hint" style="font-weight:800">এই অস্থায়ী লগইনের মেয়াদ শেষ। এখন <a href="/login.php">লগইন পেজ</a> থেকে পাসওয়ার্ড ও জিমেইল OTP দিন।</p>
        <?php else: ?>
        <?php if ($leftH > 0): ?>
        <p class="hint" style="font-weight:800;color:#0b6b2c">এখনো প্রায় <?php echo $leftH; ?> ঘণ্টা বাকি।</p>
        <?php endif; ?>
        <form action="one_day_login.php" method="POST" autocomplete="off">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">
            <div class="field">
                <label for="u">ইউজার</label>
                <input id="u" type="text" name="username" required autocomplete="username" autocapitalize="off">
            </div>
            <div class="field">
                <label for="p">পাসওয়ার্ড</label>
                <input id="p" type="password" name="password" required autocomplete="current-password">
            </div>
            <button type="submit" class="enter">দোকান খুলুন</button>
        </form>
        <?php endif; ?>
        <a class="forgot" href="/login.php">সাধারণ লগইনে ফিরুন</a>
    </div>
</body>
</html>
