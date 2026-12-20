<?php
/**
 * যোগাযোগ তালিকা — প্রফেশনাল UI (শুধু contacts মডিউল)
 */
declare(strict_types=1);

function ame_contacts_ensure_schema(mysqli $db): void
{
    static $done = false;
    if ($done) {
        return;
    }
    $done = true;
    @$db->query("CREATE TABLE IF NOT EXISTS contact_groups (
        id INT AUTO_INCREMENT PRIMARY KEY,
        group_name VARCHAR(100) NOT NULL,
        description TEXT NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    @$db->query("CREATE TABLE IF NOT EXISTS contacts (
        id INT AUTO_INCREMENT PRIMARY KEY,
        group_id INT NULL,
        name VARCHAR(100) NOT NULL,
        phone VARCHAR(20) NOT NULL,
        address TEXT NULL,
        email VARCHAR(100) NULL,
        created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
        KEY group_id (group_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
}

function ame_contacts_flash_pull(): array
{
    $msg = (string) ($_SESSION['contacts_flash'] ?? '');
    $ok = !empty($_SESSION['contacts_flash_ok']);
    unset($_SESSION['contacts_flash'], $_SESSION['contacts_flash_ok']);
    return ['message' => $msg, 'ok' => $ok];
}

function ame_contacts_flash_set(string $message, bool $ok = true): void
{
    $_SESSION['contacts_flash'] = $message;
    $_SESSION['contacts_flash_ok'] = $ok;
}

function ame_contacts_redirect(string $path, string $message = '', bool $ok = true): void
{
    if ($message !== '') {
        ame_contacts_flash_set($message, $ok);
    }
    header('Location: ' . $path);
    exit;
}

function ame_contacts_page_open(string $titleBn, string $titleEn = ''): void
{
    $GLOBALS['ame_body_class'] = trim(($GLOBALS['ame_body_class'] ?? '') . ' ame-contacts-module');
    $flash = ame_contacts_flash_pull();
    echo '<div class="ame-ct-wrap">';
    echo '<header class="ame-ct-head">';
    echo '<h1 class="ame-ct-title">' . htmlspecialchars($titleBn, ENT_QUOTES, 'UTF-8') . '</h1>';
    if ($titleEn !== '') {
        echo '<p class="ame-ct-sub">' . htmlspecialchars($titleEn, ENT_QUOTES, 'UTF-8') . '</p>';
    }
    echo '</header>';
    if ($flash['message'] !== '') {
        $fcls = $flash['ok'] ? ' ok' : ' err';
        echo '<div class="ame-ct-flash' . $fcls . '">' . htmlspecialchars($flash['message'], ENT_QUOTES, 'UTF-8') . '</div>';
    }
}

function ame_contacts_page_close(): void
{
    echo '</div>';
}

function ame_contacts_styles(): string
{
    return <<<'CSS'
<style>
.ame-ct-wrap{max-width:1100px;margin:0 auto;padding:12px 14px 32px;font-family:system-ui,-apple-system,"Segoe UI",sans-serif;color:#0b1e4d}
.ame-ct-head{margin:0 0 16px}
.ame-ct-title{margin:0;font-size:23px;font-weight:900;letter-spacing:-.02em}
.ame-ct-sub{margin:8px 0 0;font-size:13px;color:#64748b;line-height:1.45}
.ame-ct-flash{padding:12px 14px;border-radius:12px;font-weight:700;margin-bottom:14px}
.ame-ct-flash.ok{background:#ecfdf5;border:1px solid #6ee7b7;color:#065f46}
.ame-ct-flash.err{background:#fff1f2;border:1px solid #fecaca;color:#7f1d1d}
.ame-ct-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:10px;margin-bottom:16px}
.ame-ct-stat{background:linear-gradient(180deg,#fff 0%,#f8fafc 100%);border:1px solid #e2e8f0;border-radius:16px;padding:16px}
.ame-ct-stat span{font-size:12px;color:#64748b;font-weight:800;text-transform:uppercase;letter-spacing:.04em}
.ame-ct-stat b{display:block;font-size:22px;margin-top:6px;font-weight:900}
.ame-ct-card{background:#fff;border:1px solid #e2e8f0;border-radius:18px;padding:16px;margin-bottom:14px;box-shadow:0 8px 24px rgba(15,23,42,.06)}
.ame-ct-toolbar{display:flex;flex-wrap:wrap;gap:10px;align-items:stretch}
.ame-ct-toolbar .grow{flex:1;min-width:min(100%,200px)}
.ame-ct-btn{display:inline-flex;align-items:center;justify-content:center;padding:12px 18px;border-radius:12px;border:none;font-weight:800;font-size:14px;text-decoration:none;cursor:pointer;white-space:nowrap}
.ame-ct-btn.primary{background:#0d47a1;color:#fff}
.ame-ct-btn.success{background:#0e8f52;color:#fff}
.ame-ct-btn.ghost{background:#f8fafc;color:#0b1e4d;border:1px solid #cbd5e1}
.ame-ct-input,.ame-ct-select,.ame-ct-textarea{width:100%;box-sizing:border-box;padding:12px 14px;border:1px solid #cbd5e1;border-radius:12px;font-size:16px;background:#fff}
.ame-ct-label{display:block;font-weight:800;font-size:13px;margin:12px 0 6px;color:#334155}
.ame-ct-table-wrap{overflow-x:auto;border-radius:14px;border:1px solid #e2e8f0;-webkit-overflow-scrolling:touch}
.ame-ct-table{width:100%;border-collapse:collapse;font-size:14px;min-width:520px}
.ame-ct-table thead th{background:#0b1e4d;color:#fff;text-align:left;padding:13px 12px;font-weight:800;position:sticky;top:0}
.ame-ct-table tbody td{padding:12px;border-bottom:1px solid #eef2f6;vertical-align:middle}
.ame-ct-table tbody tr:hover{background:#f1f5f9}
.ame-ct-empty{text-align:center;padding:32px 16px;color:#64748b;font-weight:600}
.ame-ct-pill{display:inline-block;padding:4px 10px;border-radius:999px;font-size:11px;font-weight:800;background:#e0f2fe;color:#0369a1}
.ame-ct-actions{display:flex;flex-wrap:wrap;gap:8px;margin-top:6px}
.ame-ct-link{font-weight:800;color:#0d47a1;text-decoration:none;font-size:13px}
.ame-ct-wa{color:#128c7e;font-weight:800;text-decoration:none}
.ame-ct-mail{color:#64748b;font-size:13px}
.ame-ct-row-actions{display:flex;flex-wrap:wrap;gap:8px;align-items:center}
.ame-ct-act{display:inline-flex;align-items:center;justify-content:center;min-height:46px;padding:10px 16px;background:#fff;color:#0b1e4d;border:2px solid #0b1e4d;border-radius:12px;font-size:16px;font-weight:800;line-height:1.2;cursor:pointer;text-decoration:none;font-family:inherit}
.ame-ct-act.danger{color:#7f1d1d;border-color:#9f1239;background:#fff}
.ame-ct-act:hover{background:#f8fafc}
.ame-ct-modal{position:fixed;inset:0;z-index:10000;background:rgba(15,23,42,.45);display:flex;align-items:flex-end;justify-content:center;padding:12px}
.ame-ct-modal[hidden]{display:none}
.ame-ct-dialog{width:min(520px,100%);background:#fff;color:#0b1e4d;border-radius:18px;padding:18px;box-shadow:0 20px 50px rgba(15,23,42,.25)}
.ame-ct-dialog h2{margin:0 0 12px;font-size:20px}
.ame-ct-dialog .ame-ct-err{margin:8px 0 0;color:#7f1d1d;font-weight:800}
.ame-ct-member-box{display:flex;flex-wrap:wrap;gap:10px;align-items:center}
.ame-ct-member-box .ame-ct-input,.ame-ct-member-box .ame-ct-select{flex:1;min-width:min(100%,180px)}
@media(max-width:640px){
.ame-ct-title{font-size:20px}
.ame-ct-btn{width:100%}
.ame-ct-table{min-width:100%;font-size:15px}
.ame-ct-groups{min-width:0}
.ame-ct-groups thead{display:none}
.ame-ct-groups tr{display:block;padding:8px 0;border-bottom:1px solid #e2e8f0}
.ame-ct-groups td{display:block;border:0;padding:6px 10px}
.ame-ct-act{width:100%;font-size:17px;min-height:48px}
.ame-ct-modal{align-items:flex-end;padding:0}
.ame-ct-dialog{border-radius:18px 18px 0 0;padding:18px 16px 22px}
}
</style>
CSS;
}

function ame_contacts_group_name_taken(mysqli $db, string $name, int $exceptId = 0): bool
{
    $needle = mb_strtolower(trim($name), 'UTF-8');
    if ($needle === '') {
        return false;
    }
    $res = $db->query('SELECT id, group_name FROM contact_groups');
    if (!$res) {
        return false;
    }
    while ($row = $res->fetch_assoc()) {
        if ((int) $row['id'] === $exceptId) {
            continue;
        }
        $have = mb_strtolower(trim((string) $row['group_name']), 'UTF-8');
        if ($have === $needle) {
            return true;
        }
    }
    return false;
}

function ame_contacts_json(array $payload, int $status = 200): void
{
    if (!headers_sent()) {
        http_response_code($status);
        header('Content-Type: application/json; charset=UTF-8');
        header('Cache-Control: no-store, no-cache, must-revalidate, private');
    }
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}