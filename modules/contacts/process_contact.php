<?php
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/contacts_ui.php';
require_post();
csrf_verify();
ame_contacts_ensure_schema($db);

$group_id = (int) ($_POST['group_id'] ?? 0);
$name = clean_input($_POST['name'] ?? '');
$phone = clean_input($_POST['phone'] ?? '');
$email = clean_input($_POST['email'] ?? '');
$address = clean_input($_POST['address'] ?? '');

if ($group_id <= 0 || $name === '' || $phone === '') {
    ame_contacts_redirect('add.php', 'সব প্রয়োজনীয় ঘর পূরণ করুন।', false);
}

$stmt = $db->prepare('INSERT INTO contacts (group_id, name, phone, email, address) VALUES (?, ?, ?, ?, ?)');
if (!$stmt) {
    ame_contacts_redirect('add.php', 'সেভ করা যায়নি।', false);
}
$stmt->bind_param('issss', $group_id, $name, $phone, $email, $address);
if (!$stmt->execute()) {
    $stmt->close();
    ame_contacts_redirect('add.php', 'সেভ করা যায়নি।', false);
}
$stmt->close();
ame_contacts_redirect('list.php', 'যোগাযোগ সংরক্ষিত হয়েছে।');