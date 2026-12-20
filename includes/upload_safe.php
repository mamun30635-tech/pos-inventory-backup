<?php
declare(strict_types=1);

/**
 * Shared upload rules. Does not change ledger or stock.
 */
function ame_upload_allow_image(array $file, int $maxBytes = 5242880): string
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        throw new RuntimeException('ফাইল ওঠেনি।');
    }
    if (empty($file['tmp_name']) || !is_uploaded_file((string) $file['tmp_name'])) {
        throw new RuntimeException('ফাইল ওঠেনি।');
    }
    if ((int) ($file['size'] ?? 0) <= 0 || (int) $file['size'] > $maxBytes) {
        throw new RuntimeException('ফাইল সাইজ সীমার বাইরে।');
    }
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime = $finfo ? (string) finfo_file($finfo, (string) $file['tmp_name']) : '';
    if ($finfo) {
        finfo_close($finfo);
    }
    $map = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
        'application/pdf' => 'pdf',
    ];
    if (!isset($map[$mime])) {
        throw new RuntimeException('এই ধরনের ফাইল চলবে না।');
    }
    return $map[$mime];
}

function ame_upload_random_name(string $ext): string
{
    return 'u_' . date('YmdHis') . '_' . bin2hex(random_bytes(8)) . '.' . $ext;
}
