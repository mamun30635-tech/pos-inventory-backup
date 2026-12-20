<?php
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/contacts_ui.php';
require_post();
csrf_verify();
admin_only();
ame_contacts_ensure_schema($db);

$name = clean_input($_POST['group_name'] ?? '');
if ($name === '') {
    ame_contacts_redirect('groups.php', 'গ্রুপের নাম লিখুন।', false);
}
if (ame_contacts_group_name_taken($db, $name)) {
    ame_contacts_redirect('groups.php', 'এই নামের গ্রুপ আগে থেকেই আছে।', false);
}
$stmt = $db->prepare('INSERT INTO contact_groups (group_name) VALUES (?)');
if (!$stmt || !$stmt->bind_param('s', $name) || !$stmt->execute()) {
    if ($stmt) {
        $stmt->close();
    }
    ame_contacts_redirect('groups.php', 'গ্রুপ তৈরি করা যায়নি।', false);
}
$stmt->close();
ame_contacts_redirect('groups.php', 'নতুন গ্রুপ যোগ হয়েছে।');