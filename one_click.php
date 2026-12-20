<?php
/**
 * মোবাইল ওয়ান-ট্যাপ — সর্বশেষ ভার্সনের কমপ্লিট ক্লিন ZIP
 * (কোড + ডাটাবেজ টেবিল স্ট্রাকচার, লাইভ কাস্টমার/বিক্রয় ডাটা নয়)।
 */
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/pack_zip.php';
require_once __DIR__ . '/includes/product_package.php';
admin_only();

@set_time_limit(240);
if (function_exists('ini_set')) {
    @ini_set('max_execution_time', '240');
    @ini_set('memory_limit', '512M');
}
@ignore_user_abort(true);

while (ob_get_level() > 0) {
    ob_end_clean();
}

if (session_status() === PHP_SESSION_ACTIVE) {
    session_write_close();
}

$force = isset($_GET['rebuild']) && (string) $_GET['rebuild'] === '1';
$go = strtolower((string) ($_GET['go'] ?? ''));
$wantDownload = in_array($go, ['update', '1', 'stack', 'dl', 'full', 'complete'], true);

$dbConn = (isset($db) && $db instanceof mysqli) ? $db : null;

try {
    $built = ame_product_package_build($dbConn, $force);
    if (empty($built['ok']) || empty($built['path']) || !is_file((string) $built['path'])) {
        throw new RuntimeException((string) ($built['message'] ?? 'কমপ্লিট ZIP তৈরি হয়নি।'));
    }
    $update = [
        'path' => (string) $built['path'],
        'filename' => (string) ($built['filename'] ?? ame_product_package_filename()),
        'bytes' => (int) ($built['bytes'] ?? filesize($built['path'])),
        'sha256' => hash_file('sha256', (string) $built['path']) ?: '',
        'tables' => (int) ($built['tables'] ?? 0),
        'reused' => !empty($built['reused']),
    ];
} catch (Throwable $e) {
    http_response_code(500);
    header('Content-Type: text/html; charset=UTF-8');
    echo '<!DOCTYPE html><html lang="bn"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>ZIP</title></head><body style="font-family:sans-serif;padding:24px;background:#F4F7FB;color:#111827">';
    echo '<p>ZIP তৈরি হয়নি: ' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8') . '</p>';
    echo '<p><a href="/modules/settings/tools.php">টুলসে ফিরুন</a></p></body></html>';
    exit;
}

if ($wantDownload) {
    ame_stream_zip_file($update['path'], $update['filename']);
}

$ver = defined('AME_APP_VERSION') ? AME_APP_VERSION : '';
$file = $update['filename'];
$mb = number_format(((int) $update['bytes']) / 1048576, 2);
$tables = (int) ($update['tables'] ?? 0);
?>
<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>এক ট্যাপে ZIP — <?php echo htmlspecialchars(function_exists('shop_name') ? shop_name() : 'Shop Management', ENT_QUOTES, 'UTF-8'); ?> <?php echo htmlspecialchars($ver, ENT_QUOTES, 'UTF-8'); ?></title>
    <style>
        * { box-sizing: border-box; }
        html, body {
            margin: 0;
            min-height: 100vh;
            background: #F4F7FB !important;
            color: #111827 !important;
            font-family: "Noto Sans Bengali", "Segoe UI", system-ui, sans-serif;
        }
        .wrap { min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 20px 16px 32px; }
        .card {
            width: min(440px, 100%);
            background: #fff;
            border: 1px solid #D7DEE8;
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 10px 28px rgba(15, 23, 42, .06);
        }
        .bar { background: #003F8F; color: #fff; padding: 16px 18px; font-weight: 800; font-size: 15px; letter-spacing: .02em; }
        .body { padding: 20px 18px 22px; }
        h1 { margin: 0 0 8px; font-size: 22px; color: #003F8F; }
        p { margin: 0 0 12px; line-height: 1.55; font-weight: 600; color: #111827; }
        .muted { color: #667085; font-weight: 500; font-size: 14px; }
        ol { margin: 0 0 18px; padding-left: 20px; color: #111827; font-weight: 600; line-height: 1.55; }
        li { margin: 0 0 6px; }
        .btn {
            display: flex; align-items: center; justify-content: center;
            width: 100%; min-height: 56px; padding: 16px 14px;
            border: 0; border-radius: 12px; background: #003F8F; color: #fff;
            font-size: 18px; font-weight: 800; text-decoration: none; text-align: center;
        }
        .btn:active { background: #002e68; }
        .name { margin-top: 14px; font-size: 13px; color: #667085; word-break: break-all; }
        code { background: #F4F7FB; border: 1px solid #D7DEE8; border-radius: 6px; padding: 1px 6px; color: #111827; }
    </style>
</head>
<body>
    <div class="wrap">
        <div class="card">
            <div class="bar"><?php echo htmlspecialchars(function_exists('shop_name') ? shop_name() : 'Shop Management', ENT_QUOTES, 'UTF-8'); ?> <?php echo htmlspecialchars($ver, ENT_QUOTES, 'UTF-8'); ?> · সম্পূর্ণ প্রজেক্ট</div>
            <div class="body">
                <h1>এক ট্যাপে ZIP নামান</h1>
                <p class="muted">সর্বশেষ ভার্সনের কমপ্লিট ক্লিন ZIP — কোড + খালি ডাটাবেজ টেবিল। লাইভ কাস্টমার/বিক্রয়/.env নেই। নতুন দোকানে বিক্রি ও ইনস্টল করা যায়।</p>
                <ol>
                    <li>নীল বাটনে একবার ট্যাপ করুন — ZIP নামবে।</li>
                    <li>নতুন হোস্টে এক্সট্রাক্ট করুন, <code>install.php</code> খুলুন।</li>
                    <li>চাইলে <code>database/schema.sql</code> phpMyAdmin-এ ইমপোর্ট করুন।</li>
                </ol>
                <a class="btn" id="ameZipDl" href="/one_click.php?go=update" download="<?php echo htmlspecialchars($file, ENT_QUOTES, 'UTF-8'); ?>">⬇️ ZIP ডাউনলোড (<?php echo htmlspecialchars($mb, ENT_QUOTES, 'UTF-8'); ?> MB)</a>
                <script>
                (function () {
                    var a = document.getElementById('ameZipDl');
                    if (a) { setTimeout(function () { window.location = a.href; }, 400); }
                })();
                </script>
                <p class="name"><?php echo htmlspecialchars($file, ENT_QUOTES, 'UTF-8'); ?>
                    <br><?php echo $tables > 0 ? htmlspecialchars($tables . 'টি টেবিল স্ট্রাকচার', ENT_QUOTES, 'UTF-8') : 'টেবিল স্ট্রাকচার ZIP-এ আছে'; ?>
                    <br>SHA256: <?php echo htmlspecialchars($update['sha256'], ENT_QUOTES, 'UTF-8'); ?>
                </p>
            </div>
        </div>
    </div>
</body>
</html>
