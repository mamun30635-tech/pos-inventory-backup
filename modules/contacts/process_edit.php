<?php
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/contacts_ui.php';
require_post();
csrf_verify();

$id = (int) ($_POST['id'] ?? 0);
$group_id = (int) ($_POST['group_id'] ?? 0);
$name = clean_input($_POST['name'] ?? '');
$phone = clean_input($_POST['phone'] ?? '');
$email = clean_input($_POST['email'] ?? '');
$address = clean_input($_POST['address'] ?? '');

if ($id <= 0 || $group_id <= 0 || $name === '' || $phone === '') {
    ame_contacts_redirect('list.php', 'সঠিক তথ্য দিন।', false);
}

$stmt = $db->prepare('UPDATE contacts SET group_id = ?, name = ?, phone = ?, email = ?, address = ? WHERE id = ? LIMIT 1');
if (!$stmt) {
    ame_contacts_redirect('edit.php?id=' . $id, 'আপডেট করা যায়নি।', false);
}
$stmt->bind_param('issssi', $group_id, $name, $phone, $email, $address, $id);
if (!$stmt->execute() || $stmt->affected_rows < 0) {
    $stmt->close();
    ame_contacts_redirect('edit.php?id=' . $id, 'আপডেট করা যায়নি।', false);
}
$stmt->close();
ame_contacts_redirect('list.php', 'যোগাযোগ আপডেট হয়েছে।');