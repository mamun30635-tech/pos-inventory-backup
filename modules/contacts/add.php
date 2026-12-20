<?php
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/contacts_ui.php';
ame_contacts_ensure_schema($db);
$groups = $db->query('SELECT id, group_name FROM contact_groups ORDER BY group_name ASC');
include __DIR__ . '/../../partials/header.php';
echo ame_contacts_styles();
ame_contacts_page_open('নতুন যোগাযোগ', 'Add a contact to your directory');
?>
<div class="ame-ct-card" style="max-width:520px;margin:0 auto">
    <?php if (!$groups || $groups->num_rows === 0): ?>
    <p class="ame-ct-empty">প্রথমে <a href="groups.php">একটি গ্রুপ</a> তৈরি করুন।</p>
    <?php else: ?>
    <form action="process_contact.php" method="post">
        <?php echo csrf_field(); ?>
        <label class="ame-ct-label">গ্রুপ</label>
        <select name="group_id" class="ame-ct-select" required>
            <?php while ($g = $groups->fetch_assoc()): ?>
            <option value="<?php echo (int) $g['id']; ?>"><?php echo htmlspecialchars($g['group_name'], ENT_QUOTES, 'UTF-8'); ?></option>
            <?php endwhile; ?>
        </select>
        <label class="ame-ct-label">নাম</label>
        <input type="text" name="name" class="ame-ct-input" required maxlength="100" autocomplete="name">
        <label class="ame-ct-label">মোবাইল</label>
        <input type="tel" name="phone" class="ame-ct-input" required maxlength="20" inputmode="tel">
        <label class="ame-ct-label">ইমেইল (ঐচ্ছিক)</label>
        <input type="email" name="email" class="ame-ct-input" maxlength="100" autocomplete="email" inputmode="email">
        <label class="ame-ct-label">ঠিকানা (ঐচ্ছিক)</label>
        <textarea name="address" class="ame-ct-textarea" rows="3" maxlength="500"></textarea>
        <button type="submit" class="ame-ct-btn success" style="width:100%;margin-top:16px">সেভ করুন</button>
    </form>
    <?php endif; ?>
    <p style="text-align:center;margin:16px 0 0"><a href="list.php">← তালিকায় ফিরুন</a></p>
</div>
<?php
ame_contacts_page_close();
include __DIR__ . '/../../partials/footer.php';