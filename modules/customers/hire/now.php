<?php
require_once __DIR__ . '/_boot.php';
hire_require($db, 'view');
if (!headers_sent()) {
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Pragma: no-cache');
    header('Expires: 0');
    header('X-LiteSpeed-Cache-Control: no-cache');
    header('X-Hire-List: 10.98.775');
}

$q = trim((string) ($_GET['q'] ?? ''));
$status = trim((string) ($_GET['status'] ?? ''));
$from = trim((string) ($_GET['from'] ?? ''));
$to = trim((string) ($_GET['to'] ?? ''));
$cid = (int) ($_GET['customer_id'] ?? 0);
$allowed = ['', 'live', 'ACTIVE', 'OVERDUE', 'PAUSED', 'INACTIVE', 'RETURNED', 'COMPLETED', 'CANCELLED', 'DRAFT'];
if (!in_array($status, $allowed, true)) {
    $status = '';
}

$liveSet = ['ACTIVE' => true, 'OVERDUE' => true, 'PAUSED' => true];
$doneSet = ['COMPLETED' => true, 'RETURNED' => true];

$dbIds = [];
$idRes = @$db->query('SELECT id FROM rental_contracts ORDER BY id DESC LIMIT 500');
if ($idRes) {
    while ($idRow = $idRes->fetch_assoc()) {
        $dbIds[] = (int) ($idRow['id'] ?? 0);
    }
}
$all = [];
foreach ($dbIds as $oneId) {
    if ($oneId <= 0) {
        continue;
    }
    $one = @$db->query('SELECT * FROM rental_contracts WHERE id = ' . $oneId . ' LIMIT 1');
    if ($one) {
        $row = $one->fetch_assoc();
        if (is_array($row)) {
            $all[] = $row;
        }
    }
}
$custIds = [];
foreach ($all as $r) {
    $id = (int) ($r['customer_id'] ?? 0);
    if ($id > 0) {
        $custIds[$id] = $id;
    }
}
$boundMissing = 0;
if ($custIds !== []) {
    $have = [];
    $hq = @$db->query('SELECT id FROM customers WHERE id IN (' . implode(',', array_map('intval', $custIds)) . ')');
    if ($hq) {
        while ($h = $hq->fetch_assoc()) {
            $have[(int) $h['id']] = true;
        }
    }
    foreach ($custIds as $cidNeed) {
        if (isset($have[$cidNeed])) {
            continue;
        }
        $code = 'HIRE-' . $cidNeed;
        $name = 'কাস্টমার #' . $cidNeed;
        $phone = '';
        $ins = @$db->prepare('INSERT INTO customers (id, customer_code, name, phone, is_customer, is_rental, status) VALUES (?, ?, ?, ?, 1, 1, 1)');
        if ($ins) {
            $ins->bind_param('isss', $cidNeed, $code, $name, $phone);
            if ($ins->execute()) {
                $boundMissing++;
            }
            $ins->close();
        }
    }
}
$custMap = [];
if ($custIds !== []) {
    $cq = @$db->query('SELECT id, name, phone FROM customers WHERE id IN (' . implode(',', array_map('intval', $custIds)) . ')');
    if ($cq) {
        while ($c = $cq->fetch_assoc()) {
            $custMap[(int) $c['id']] = $c;
        }
    }
}

$qLow = $q === '' ? '' : (function_exists('mb_strtolower') ? mb_strtolower($q, 'UTF-8') : strtolower($q));
$counts = ['all' => 0, 'live' => 0, 'INACTIVE' => 0, 'COMPLETED' => 0];
$rows = [];
foreach ($all as $r) {
    $stRaw = strtoupper(trim((string) ($r['status'] ?? '')));
    $st = preg_replace('/[^A-Z]/', '', $stRaw) ?: $stRaw;
    $isDone = isset($doneSet[$st]) || $st === 'CANCELLED';
    $isInactive = ($st === 'INACTIVE');
    $isLive = isset($liveSet[$st]) || (!$isDone && !$isInactive && $st !== 'DRAFT');
    $counts['all']++;
    if ($isLive) {
        $counts['live']++;
    }
    if ($isInactive) {
        $counts['INACTIVE']++;
    }
    if (isset($doneSet[$st])) {
        $counts['COMPLETED']++;
    }
    $c = $custMap[(int) ($r['customer_id'] ?? 0)] ?? null;
    $r['customer_name'] = (string) ($c['name'] ?? '');
    $r['customer_phone'] = (string) ($c['phone'] ?? '');
    $r['_st'] = $st !== '' ? $st : 'ACTIVE';
    $r['_live'] = $isLive;
    $r['_start'] = substr((string) ($r['start_date'] ?? $r['created_at'] ?? ''), 0, 10);

    if ($cid > 0 && (int) ($r['customer_id'] ?? 0) !== $cid) {
        continue;
    }
    if ($status === 'live' && !$isLive) {
        continue;
    }
    if ($status === 'COMPLETED' && !isset($doneSet[$st])) {
        continue;
    }
    if ($status !== '' && $status !== 'live' && $status !== 'COMPLETED' && $st !== $status) {
        continue;
    }
    if ($from !== '' && $r['_start'] !== '' && $r['_start'] < $from) {
        continue;
    }
    if ($to !== '' && $r['_start'] !== '' && $r['_start'] > $to) {
        continue;
    }
    if ($qLow !== '') {
        $hay = trim(($r['rental_no'] ?? '') . ' ' . ($r['item_name'] ?? '') . ' ' . ($r['customer_name'] ?? '') . ' ' . ($r['customer_phone'] ?? '') . ' ' . ($r['serial_no'] ?? '') . ' ' . ($r['vehicle_no'] ?? ''));
        $hayL = function_exists('mb_strtolower') ? mb_strtolower($hay, 'UTF-8') : strtolower($hay);
        if (!str_contains($hayL, $qLow)) {
            continue;
        }
    }
    $rows[] = $r;
}
usort($rows, static function ($a, $b) {
    $ra = !empty($a['_live']) ? 0 : ((($a['_st'] ?? '') === 'INACTIVE') ? 1 : 2);
    $rb = !empty($b['_live']) ? 0 : ((($b['_st'] ?? '') === 'INACTIVE') ? 1 : 2);
    if ($ra !== $rb) {
        return $ra <=> $rb;
    }
    return ((int) ($b['id'] ?? 0)) <=> ((int) ($a['id'] ?? 0));
});

$here = 'now.php';
include __DIR__ . '/../../../partials/header.php';
$chipQs = static function (array $over) use ($q, $status, $from, $to, $cid): string {
    $qs = http_build_query(array_filter([
        'status' => array_key_exists('status', $over) ? $over['status'] : ($status !== '' ? $status : null),
        'q' => $q !== '' ? $q : null,
        'from' => $from !== '' ? $from : null,
        'to' => $to !== '' ? $to : null,
        'customer_id' => $cid > 0 ? $cid : null,
    ], static fn ($v) => $v !== null && $v !== ''));
    return 'now.php' . ($qs !== '' ? ('?' . $qs) : '');
};
?>
<?php hire_assets(); ?>
<div class="hire-wrap hire-all-page">
  <header class="hire-mast">
    <p class="hire-kicker">Rent · Contracts</p>
    <h1>সব চুক্তি</h1>
    <p>ডাটাবেজে <?php echo count($dbIds); ?>টি চুক্তি।<?php if ($boundMissing > 0): ?> মিসিং কাস্টমার <?php echo (int) $boundMissing; ?>টি বসানো হয়েছে।<?php endif; ?></p>
  </header>
  <?php include __DIR__ . '/_nav.php'; ?>
  <section class="hire-cards hire-cards-four">
    <article class="hire-card"><span>মোট</span><b><?php echo (int) $counts['all']; ?></b></article>
    <article class="hire-card"><span>চলমান</span><b><?php echo (int) $counts['live']; ?></b></article>
    <article class="hire-card"><span>ইনঅ্যাকটিভ</span><b><?php echo (int) $counts['INACTIVE']; ?></b></article>
    <article class="hire-card"><span>সম্পন্ন</span><b><?php echo (int) $counts['COMPLETED']; ?></b></article>
  </section>
  <nav class="hire-view-tabs no-print">
    <a class="<?php echo $status === '' ? 'is-on' : ''; ?>" href="<?php echo hire_h($chipQs(['status' => ''])); ?>">সব</a>
    <a class="<?php echo $status === 'live' ? 'is-on' : ''; ?>" href="<?php echo hire_h($chipQs(['status' => 'live'])); ?>">চলমান</a>
    <a class="<?php echo $status === 'INACTIVE' ? 'is-on' : ''; ?>" href="<?php echo hire_h($chipQs(['status' => 'INACTIVE'])); ?>">ইনঅ্যাকটিভ</a>
    <a class="<?php echo $status === 'COMPLETED' ? 'is-on' : ''; ?>" href="<?php echo hire_h($chipQs(['status' => 'COMPLETED'])); ?>">সম্পন্ন</a>
  </nav>
  <form class="hire-panel hire-search-card" method="get">
    <?php if ($status !== ''): ?><input type="hidden" name="status" value="<?php echo hire_h($status); ?>"><?php endif; ?>
    <?php if ($cid > 0): ?><input type="hidden" name="customer_id" value="<?php echo $cid; ?>"><?php endif; ?>
    <label>নাম / মোবাইল / চুক্তি
      <input type="search" name="q" value="<?php echo hire_h($q); ?>" placeholder="খুঁজুন" autocomplete="off">
    </label>
    <div class="hire-actions">
      <button class="hire-btn hire-btn-primary" type="submit">খুঁজুন</button>
      <a class="hire-btn" href="now.php">রিসেট</a>
    </div>
  </form>
  <?php if ($all === []): ?>
  <section class="hire-panel"><p class="hire-empty">এখন কোনো ভাড়া চুক্তি নেই।</p></section>
  <?php elseif ($rows === []): ?>
  <section class="hire-panel"><p class="hire-empty">এই ফিল্টারে নেই। <a href="now.php">সব দেখুন</a></p></section>
  <?php else: ?>
  <div class="hire-live-list hire-all-ol" id="hirePlainBox">
    <?php foreach ($rows as $i => $r):
        $name = trim((string) ($r['customer_name'] ?? ''));
        if ($name === '') {
            $name = 'কাস্টমার #' . (int) ($r['customer_id'] ?? 0);
        }
        $phone = trim((string) ($r['customer_phone'] ?? ''));
        $item = trim((string) ($r['item_name'] ?? ''));
        $label = function_exists('hire_status_label') ? hire_status_label((string) $r['_st']) : (string) $r['_st'];
    ?>
    <article class="hire-live-card" data-hire-row="<?php echo (int) $r['id']; ?>">
      <div class="hire-live-top">
        <div>
          <p class="hire-live-no"><?php echo (int) $i + 1; ?>. <?php echo hire_h((string) ($r['rental_no'] ?? '')); ?> · <?php echo hire_h((string) ($r['_start'] ?? '')); ?></p>
          <h3><a href="contract.php?id=<?php echo (int) $r['id']; ?>"><?php echo hire_h($name); ?></a></h3>
          <?php if ($phone !== '' || $item !== ''): ?>
          <p class="hire-muted"><?php echo hire_h(trim($phone . ($phone !== '' && $item !== '' ? ' · ' : '') . $item)); ?></p>
          <?php endif; ?>
        </div>
        <span class="hire-badge st-<?php echo hire_h((string) $r['_st']); ?>"><?php echo hire_h($label); ?></span>
      </div>
      <div class="hire-live-links">
        <a class="hire-btn hire-btn-primary" href="contract.php?id=<?php echo (int) $r['id']; ?>">খুলুন</a>
      </div>
    </article>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
</div>
<?php include __DIR__ . '/../../../partials/footer.php'; ?>
