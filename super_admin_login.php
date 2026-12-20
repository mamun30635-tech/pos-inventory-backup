<?php
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('X-Robots-Tag: noindex, nofollow');
require_once 'includes/config.php';
require_once 'includes/super_admin_login_otp.php';

if (!empty($_SESSION['user_id']) && !empty($_SESSION['is_super_admin'])) {
    header('Location: /modules/settings/super_admin.php');
    exit();
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$shop = htmlspecialchars(shop_name(), ENT_QUOTES, 'UTF-8');
$ver = htmlspecialchars((string) ($sys_version ?? AME_ASSET_VERSION), ENT_QUOTES, 'UTF-8');
$notice = '';
if (!empty($_SESSION['sa_login_notice'])) {
    $notice = (string) $_SESSION['sa_login_notice'];
    unset($_SESSION['sa_login_notice']);
}
?>
<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title>সুপার অ্যাডমিন লগইন — <?php echo $shop; ?></title>
    <link rel="stylesheet" href="/assets/css/sa-gate.css?v=<?php echo $ver; ?>">
</head>
<body class="sa-gate">
    <div class="sa-gate-wrap">
        <div class="sa-gate-card">
            <p class="sa-gate-kicker">Restricted console</p>
            <h1>সুপার অ্যাডমিন লগইন</h1>
            <p class="lead">প্রথমে নির্ধারিত ইউজার ও পাসওয়ার্ড। সঠিক হলে নির্ধারিত জিমেইলে OTP যাবে — সেই কোড ছাড়া ড্যাশবোর্ড খুলবে না।</p>
            <?php if ($notice !== ''): ?>
            <div class="flash"><?php echo htmlspecialchars($notice, ENT_QUOTES, 'UTF-8'); ?></div>
            <?php endif; ?>
            <form action="/process_super_admin_login.php" method="POST" autocomplete="off">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">
                <label for="saUser">সুপার অ্যাডমিন ইউজারনেম</label>
                <input id="saUser" type="text" name="username" required autocomplete="username" autocapitalize="off" spellcheck="false">
                <label for="saPass">পাসওয়ার্ড</label>
                <input id="saPass" type="password" name="password" required autocomplete="current-password">
                <button type="submit" class="enter">OTP পাঠান</button>
            </form>
            <div class="row-actions">
                <a href="/login.php">দোকানের লগইন</a>
            </div>
            <p class="hint">কোড ৫ মিনিট বৈধ। ভুল চেষ্টা সীমিত। সেশন শুধু OTP মিললেই খোলে।</p>
        </div>
    </div>
</body>
</html>
