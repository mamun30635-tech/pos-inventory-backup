<?php
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/contacts_ui.php';
ame_contacts_ensure_schema($db);

$id = (int) ($_GET['id'] ?? 0);
if ($id <= 0) {
    ame_contacts_redirect('list.php', 'যোগাযোগ খুঁজে পাওয়া যায়নি।', false);
}
$st = $db->prepare('SELECT * FROM contacts WHERE id = ? LIMIT 1');
$st->bind_param('i', $id);
$st->execute();
$row = $st->get_result()->fetch_assoc();
$st->close();
if (!$row) {
    ame_contacts_redirect('list.php', 'যোগাযোগ খুঁজে পাওয়া যায়নি।', false);
}
$groups = $db->query('SELECT id, group_name FROM contact_groups ORDER BY group_name ASC');
include __DIR__ . '/../../partials/header.php';
echo ame_contacts_styles();
ame_contacts_page_open('যোগাযোগ সম্পাদনা', 'Edit contact');
?>
<div class="ame-ct-card" style="max-width:520px;margin:0 auto">
    <form action="process_edit.php" method="post">
        <?php echo csrf_field(); ?>
        <input type="hidden" name="id" value="<?php echo $id; ?>">
        <label class="ame-ct-label">গ্রুপ</label>
        <select name="group_id" class="ame-ct-select" required>
            <?php while ($g = $groups->fetch_assoc()):
                $gid = (int) $g['id'];
            ?>
            <option value="<?php echo $gid; ?>" <?php echo (int) ($row['group_id'] ?? 0) === $gid ? 'selected' : ''; ?>><?php echo htmlspecialchars($g['group_name'], ENT_QUOTES, 'UTF-8'); ?></option>
            <?php endwhile; ?>
        </select>
        <label class="ame-ct-label">নাম</label>
        <input type="text" name="name" class="ame-ct-input" required maxlength="100" value="<?php echo htmlspecialchars($row['name'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">
        <label class="ame-ct-label">মোবাইল</label>
        <input type="tel" name="phone" class="ame-ct-input" required maxlength="20" value="<?php echo htmlspecialchars($row['phone'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">
        <label class="ame-ct-label">ইমেইল</label>
        <input type="email" name="email" class="ame-ct-input" maxlength="100" value="<?php echo htmlspecialchars($row['email'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">
        <label class="ame-ct-label">ঠিকানা</label>
        <textarea name="address" class="ame-ct-textarea" rows="3" maxlength="500"><?php echo htmlspecialchars($row['address'] ?? '', ENT_QUOTES, 'UTF-8'); ?></textarea>
        <button type="submit" class="ame-ct-btn primary" style="width:100%;margin-top:16px">আপডেট করুন</button>
    </form>
    <p style="text-align:center;margin:16px 0 0"><a href="list.php">← তালিকা</a></p>
</div>
<?php
ame_contacts_page_close();
include __DIR__ . '/../../partials/footer.php';