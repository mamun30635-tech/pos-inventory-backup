<?php
require_once __DIR__ . '/_boot.php';
fam_ensure_group('মাহফিলের');
include __DIR__ . '/../../partials/header.php';
fam_open('fam_title_contacts', 'fam_lead_contacts');

$q = trim((string)($_GET['q'] ?? ''));
$g = (int)($_GET['g'] ?? 0);
$edit = !empty($_GET['id']) ? fam_one('SELECT * FROM family_contacts WHERE id=' . (int)$_GET['id']) : null;
$backHref = fam_contact_back_url($g, $q);

$sql = 'SELECT c.*, g.name AS gname FROM family_contacts c LEFT JOIN family_groups g ON g.id=c.group_id WHERE 1';
if ($g) {
    $sql .= ' AND c.group_id=' . $g;
}
if ($q !== '') {
    $l = fam_db()->real_escape_string($q);
    $sql .= " AND (c.name LIKE '%$l%' OR c.mobile LIKE '%$l%' OR c.relation_note LIKE '%$l%' OR c.profession LIKE '%$l%' OR c.organization LIKE '%$l%')";
}
$sql .= ' ORDER BY c.name';
$rows = fam_rows($sql);

$allGroups = fam_groups();
$totalContacts = fam_count('family_contacts');
$activeGroupName = '';
if ($g > 0) {
    foreach ($allGroups as $gr) {
        if ((int)$gr['id'] === $g) {
            $activeGroupName = (string)$gr['name'];
            break;
        }
    }
}

$groupSections = [];
if ($g > 0) {
    if ($activeGroupName !== '') {
        $groupSections[] = ['id' => $g, 'name' => $activeGroupName, 'rows' => $rows];
    } else {
        $groupSections[] = ['id' => $g, 'name' => 'নির্বাচিত গ্রুপ', 'rows' => $rows];
    }
} else {
    $allSql = 'SELECT c.*, g.name AS gname FROM family_contacts c LEFT JOIN family_groups g ON g.id=c.group_id WHERE 1';
    if ($q !== '') {
        $l = fam_db()->real_escape_string($q);
        $allSql .= " AND (c.name LIKE '%$l%' OR c.mobile LIKE '%$l%' OR c.relation_note LIKE '%$l%' OR c.profession LIKE '%$l%' OR c.organization LIKE '%$l%')";
    }
    $allSql .= ' ORDER BY g.name IS NULL, g.name, c.name';
    $allRows = fam_rows($allSql);
    $bucket = [];
    foreach ($allRows as $c) {
        $gid = (int)($c['group_id'] ?? 0);
        if (!isset($bucket[$gid])) {
            $lbl = $gid > 0 ? (string)($c['gname'] ?? 'গ্রুপ') : 'গ্রুপ নির্ধারণ নেই';
            $bucket[$gid] = ['id' => $gid, 'name' => $lbl, 'rows' => []];
        }
        $bucket[$gid]['rows'][] = $c;
    }
    foreach ($allGroups as $gr) {
        $gid = (int)$gr['id'];
        if (!empty($bucket[$gid]['rows'])) {
            $bucket[$gid]['name'] = (string)$gr['name'];
            $groupSections[] = $bucket[$gid];
            unset($bucket[$gid]);
        }
    }
    if (!empty($bucket[0]['rows'] ?? [])) {
        $groupSections[] = $bucket[0];
        unset($bucket[0]);
    }
    foreach ($bucket as $sec) {
        if (!empty($sec['rows'])) {
            $groupSections[] = $sec;
        }
    }
}

$hintContacts = ($g > 0 && !$rows && $activeGroupName !== '') ? fam_contact_group_hints($g, $activeGroupName) : [];

$formGroup = $edit ? ($edit['group_id'] ?? null) : ($g > 0 ? $g : null);

$fc_render_card = static function (array $c, string $backHref, int $g): void {
    $meta = trim(implode(' · ', array_filter([(string)($c['relation_note'] ?? ''), (string)($c['profession'] ?? '')])), ' ·');
    $org = trim((string)($c['organization'] ?? ''));
    $tel = $c['mobile'] ?: ($c['alt_mobile'] ?? '');
    $editQs = 'id=' . (int)$c['id'] . ($g ? '&g=' . $g : '');
  echo '<article class="fc-card fam-row">';
  echo '<div class="fc-card-lead">';
  echo '<div class="fc-avatar" aria-hidden="true">' . esc_html(fam_contact_initials((string)$c['name'])) . '</div>';
  echo '<div class="fc-card-body">';
  echo '<strong class="fc-name">' . esc_html($c['name']) . '</strong>';
    if ($meta !== '') {
        echo '<small class="fc-meta">' . esc_html($meta) . '</small>';
    }
    if ($org !== '') {
        echo '<small class="fc-org">' . esc_html($org) . '</small>';
    }
  echo '</div></div>';
    echo '<div class="fc-actions">';
    echo fam_tel_btns($tel);
    if (fam_can_write()) {
        echo '<a class="fam-mini" href="contacts.php?' . esc_html($editQs) . '">সম্পাদনা</a>';
        echo '<form method="post" action="/modules/family/process.php" style="display:inline" onsubmit="return confirm(\'মুছবেন?\')">';
        echo csrf_field();
        echo '<input type="hidden" name="do" value="contact_delete">';
        echo '<input type="hidden" name="back" value="' . esc_html($backHref) . '">';
        echo '<input type="hidden" name="id" value="' . (int)$c['id'] . '">';
        echo '<button class="fam-mini" type="submit">মুছুন</button>';
        echo '</form>';
    }
    echo '</div></article>';
};
?>
<header class="fc-hero fam-desk-hero">
  <p class="fc-hero-kicker">পরিচিত ব্যক্তি</p>
  <h2>ঠিকানা বই — গ্রুপ ও যোগাযোগ</h2>
  <p>গ্রুপ চিপে ফিল্টার করুন; প্রতিটি গ্রুপে কতজন আছে তা ব্যাজে দেখাবে। খালি গ্রুপে মিল খোঁজার পরামর্শ দেখানো হয় — শুধু আপনার ক্লিকে গ্রুপ সেট হবে।</p>
</header>
<nav class="fc-chips" aria-label="গ্রুপ ফিল্টার">
  <a class="fc-chip<?php echo !$g ? ' on' : ''; ?>" href="contacts.php">সব <span class="fc-chip-n"><?php echo (int)$totalContacts; ?></span></a>
  <?php foreach ($allGroups as $gr): ?>
    <a class="fc-chip<?php echo $g === (int)$gr['id'] ? ' on' : ''; ?>" href="contacts.php?g=<?php echo (int)$gr['id']; ?>"><?php echo esc_html($gr['name']); ?> <span class="fc-chip-n"><?php echo (int)($gr['n'] ?? 0); ?></span></a>
  <?php endforeach; ?>
</nav>
<div class="fc-layout">
<?php if (fam_can_write()): ?>
<aside class="fc-aside fc-panel">
  <h2><?php echo $edit ? 'সম্পাদনা' : 'নতুন পরিচিত'; ?></h2>
  <form class="fam-form" method="post" action="/modules/family/process.php">
    <?php echo csrf_field(); ?>
    <input type="hidden" name="do" value="contact_save">
    <input type="hidden" name="back" value="<?php echo esc_html($backHref); ?>">
    <input type="hidden" name="id" value="<?php echo (int)($edit['id'] ?? 0); ?>">
    <label>নাম<input name="name" required value="<?php echo esc_html($edit['name'] ?? ''); ?>"></label>
    <label>গ্রুপ<select name="group_id" required><?php echo fam_group_opts($formGroup, false); ?></select></label>
    <div class="row2">
      <label>মোবাইল<input name="mobile" value="<?php echo esc_html($edit['mobile'] ?? ''); ?>"></label>
      <label>বিকল্প নম্বর<input name="alt_mobile" value="<?php echo esc_html($edit['alt_mobile'] ?? ''); ?>"></label>
    </div>
    <label>ঠিকানা<textarea name="address"><?php echo esc_html($edit['address'] ?? ''); ?></textarea></label>
    <label>ইমেইল<input name="email" value="<?php echo esc_html($edit['email'] ?? ''); ?>"></label>
    <div class="row2">
      <label>পেশা<input name="profession" value="<?php echo esc_html($edit['profession'] ?? ''); ?>"></label>
      <label>প্রতিষ্ঠান<input name="organization" value="<?php echo esc_html($edit['organization'] ?? ''); ?>"></label>
    </div>
    <label>সম্পর্ক<input name="relation_note" value="<?php echo esc_html($edit['relation_note'] ?? ''); ?>"></label>
    <label>নোট<textarea name="notes"><?php echo esc_html($edit['notes'] ?? ''); ?></textarea></label>
    <button class="fam-btn" type="submit">সংরক্ষণ</button>
  </form>
</aside>
<?php endif; ?>
<section class="fc-main fc-panel">
  <div class="fc-list-hd">
    <h2><?php echo $g > 0 && $activeGroupName !== '' ? esc_html($activeGroupName) : 'পরিচিত তালিকা'; ?></h2>
    <span class="fc-list-count"><?php echo count($rows); ?> জন</span>
  </div>
  <?php if (count($rows) > 0 && $g > 0): ?>
    <div class="fc-cards fam-contacts-list" data-ame-skip-fit="1">
      <?php foreach ($rows as $c) {
          $fc_render_card($c, $backHref, $g);
      } ?>
    </div>
  <?php elseif (count($rows) === 0): ?>
    <div class="fc-empty">
      <div class="fc-empty-ico" aria-hidden="true">◎</div>
      <h3><?php echo $g > 0 && $activeGroupName !== '' ? esc_html($activeGroupName) . ' — এখনো কেউ নেই' : 'কোনো পরিচিত নেই'; ?></h3>
      <p><?php echo $g > 0 ? 'বামের ফর্মে এই গ্রুপ সিলেক্ট করে সংরক্ষণ করুন, অথবা নিচে মিলে যাওয়া অগ্রুপভুক্ত পরিচিতদের এক ক্লিকে সেট করুন।' : 'প্রথম পরিচিত যোগ করতে ফর্ম ব্যবহার করুন।'; ?></p>
    </div>
    <?php if ($hintContacts): ?>
      <div class="fc-hint">
        <p class="fc-hint-hd">গ্রুপ নির্ধারণ নেই — নাম/নোটে «<?php echo esc_html($activeGroupName); ?>» মিলে <?php echo count($hintContacts); ?> জন</p>
        <ul class="fc-hint-list">
          <?php foreach ($hintContacts as $hc): ?>
            <li class="fc-hint-row">
              <div>
                <strong><?php echo esc_html($hc['name']); ?></strong>
                <?php if (trim((string)($hc['relation_note'] ?? '')) !== ''): ?>
                  <small><?php echo esc_html($hc['relation_note']); ?></small>
                <?php endif; ?>
              </div>
              <form method="post" action="/modules/family/process.php">
                <?php echo csrf_field(); ?>
                <input type="hidden" name="do" value="contact_group_assign">
                <input type="hidden" name="back" value="<?php echo esc_html($backHref); ?>">
                <input type="hidden" name="group_id" value="<?php echo $g; ?>">
                <input type="hidden" name="ids[]" value="<?php echo (int)$hc['id']; ?>">
                <button type="submit" class="fc-hint-btn">এই গ্রুপে সেট করুন</button>
              </form>
            </li>
          <?php endforeach; ?>
        </ul>
        <?php if (count($hintContacts) > 1): ?>
          <form class="fc-hint-bulk" method="post" action="/modules/family/process.php">
            <?php echo csrf_field(); ?>
            <input type="hidden" name="do" value="contact_group_assign">
            <input type="hidden" name="back" value="<?php echo esc_html($backHref); ?>">
            <input type="hidden" name="group_id" value="<?php echo $g; ?>">
            <?php foreach ($hintContacts as $hc): ?>
              <input type="hidden" name="ids[]" value="<?php echo (int)$hc['id']; ?>">
            <?php endforeach; ?>
            <button type="submit" class="fc-hint-btn">সবাইকে এই গ্রুপে সেট করুন</button>
          </form>
        <?php endif; ?>
      </div>
    <?php endif; ?>
  <?php else: ?>
    <?php foreach ($groupSections as $sec): ?>
      <div class="fc-section-hd">
        <span><?php echo esc_html($sec['name']); ?></span>
        <em><?php echo count($sec['rows']); ?> জন</em>
      </div>
      <div class="fc-cards">
        <?php foreach ($sec['rows'] as $c) {
            $fc_render_card($c, $backHref, $g);
        } ?>
      </div>
    <?php endforeach; ?>
  <?php endif; ?>
</section>
</div>
<?php fam_close(); include __DIR__ . '/../../partials/footer.php'; ?>