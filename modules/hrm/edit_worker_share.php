<?php
require_once '../../includes/config.php';
require_once '../../includes/hrm_functions.php';
ensure_hrm_schema($db);

$id = (int)($_GET['id'] ?? 0);
$ym = trim((string)($_GET['month'] ?? date('Y-m')));
if (!preg_match('/^\d{4}-\d{2}$/', $ym)) {
    $ym = date('Y-m');
}

$data = ame_worker_statement($db, $id, $ym);
if (!$data) {
    die('❌ কর্মী পাওয়া যায়নি। <a href="worker_share.php">ফিরে যান</a>');
}

$emp = $data['employee'];
$lines = $data['lines'];
$payouts = $data['payouts'];

$flash_ok = (string)($_GET['ok'] ?? '');
$flash_err = (string)($_GET['err'] ?? '');
$ok_msgs = [
    'saved' => 'লাইন আপডেট সম্পন্ন হয়েছে। ব্যালেন্স সমন্বয় হয়েছে।',
    'deleted' => 'লাইন মুছে ফেলা হয়েছে।',
    'recalc' => 'শতকরা হার অনুসারে সমস্ত লাইন নতুন করে হিসাব করা হয়েছে।',
    'override' => 'সরাসরি ব্যালেন্স ঠিক করা হয়েছে।',
    'added' => 'নতুন সার্ভিস কাজ যোগ করা হয়েছে।',
];
$err_msgs = [
    'save' => 'সংরক্ষণ ব্যর্থ হয়েছে। আবার চেষ্টা করুন।',
    'notfound' => 'রেকর্ড পাওয়া যায়নি।',
    'invalid' => 'অনুরোধ সঠিক নয়।',
];

include '../../partials/header.php';
?>
<link rel="stylesheet" href="/assets/css/worker-share.css?v=<?php echo htmlspecialchars(AME_ASSET_VERSION, ENT_QUOTES, 'UTF-8'); ?>">
<style>
.ws-edit-wrap { max-width: 960px; margin: 0 auto; padding: 14px 12px 60px; }
.ws-box { background: #fff; border-radius: 14px; padding: 18px; box-shadow: 0 3px 14px rgba(0,0,0,0.06); margin-bottom: 16px; }
.ws-box h3 { margin: 0 0 12px; color: #0b1e4d; font-size: 16px; border-bottom: 2px solid #f1f5f9; padding-bottom: 8px; }
.ws-grid-3 { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 12px; }
.ws-infield { display: flex; flex-direction: column; gap: 4px; }
.ws-infield label { font-size: 12px; font-weight: 700; color: #475569; }
.ws-infield input, .ws-infield select { padding: 9px 12px; border: 1.5px solid #cbd5e1; border-radius: 8px; font-size: 14px; font-weight: 600; }
.ws-btn-save { background: #059669; color: #fff; border: 0; padding: 10px 16px; border-radius: 8px; font-weight: 800; cursor: pointer; }
.ws-btn-danger { background: #dc2626; color: #fff; border: 0; padding: 6px 10px; border-radius: 6px; font-weight: 700; cursor: pointer; font-size: 12px; }
.ws-btn-info { background: #0284c7; color: #fff; border: 0; padding: 10px 16px; border-radius: 8px; font-weight: 800; cursor: pointer; }
.ws-tbl-edit { width: 100%; border-collapse: collapse; font-size: 13px; margin-top: 8px; }
.ws-tbl-edit th { background: #EFE6D4; color: #3D2A12; padding: 8px 6px; text-align: left; font-size: 12px; }
.ws-tbl-edit td { padding: 8px 6px; border-bottom: 1px solid #e2e8f0; vertical-align: middle; }
.ws-tbl-edit input, .ws-tbl-edit select { padding: 6px 8px; border: 1px solid #cbd5e1; border-radius: 6px; font-size: 13px; font-weight: 600; width: 100%; box-sizing: border-box; }
.ws-kpi-bar { display: grid; grid-template-columns: repeat(auto-fit, minmax(140px, 1fr)); gap: 10px; margin-bottom: 14px; }
.ws-kpi { background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px; padding: 10px 12px; }
.ws-kpi small { display: block; font-size: 11px; color: #64748b; font-weight: 700; }
.ws-kpi b { display: block; font-size: 17px; margin-top: 2px; }
.ws-kpi.w b { color: #059669; }
.ws-kpi.s b { color: #0284c7; }
.ws-kpi.d b { color: #ea580c; }
</style>

<div class="ws-edit-wrap">
    <div class="ws-hero" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px;">
        <div>
            <div class="ws-kicker">সার্ভিস ব্যালেন্স এডিট ও সংশোধন</div>
            <h1 style="margin:4px 0;"><?php echo htmlspecialchars($emp['name'], ENT_QUOTES, 'UTF-8'); ?> (<?php echo htmlspecialchars($emp['employee_code'] ?? '-', ENT_QUOTES, 'UTF-8'); ?>)</h1>
            <p>মাস: <b><?php echo htmlspecialchars($data['label'], ENT_QUOTES, 'UTF-8'); ?></b> · বর্তমান শতকরা হার: <b><?php echo rtrim(rtrim(number_format((float)($emp['service_share_percent'] ?? 50), 2), '0'), '.'); ?>%</b></p>
        </div>
        <div style="display:flex; gap:8px;">
            <a href="worker_share.php?month=<?php echo urlencode($ym); ?>" class="ws-btn" style="text-decoration:none; background:#475569;">← সব কর্মী তালিকা</a>
            <a href="worker_statement.php?id=<?php echo (int)$id; ?>&month=<?php echo urlencode($ym); ?>" class="ws-btn" style="text-decoration:none; background:#EFE6D4; color:#3D2A12; border:1px solid #D4C4A8;">স্টেটমেন্ট দেখুন</a>
        </div>
    </div>

    <?php if (isset($ok_msgs[$flash_ok])): ?>
        <div class="ws-flash ok"><?php echo htmlspecialchars($ok_msgs[$flash_ok], ENT_QUOTES, 'UTF-8'); ?></div>
    <?php endif; ?>
    <?php if (isset($err_msgs[$flash_err])): ?>
        <div class="ws-flash err"><?php echo htmlspecialchars($err_msgs[$flash_err], ENT_QUOTES, 'UTF-8'); ?></div>
    <?php endif; ?>

    <!-- KPI Summary -->
    <div class="ws-kpi-bar">
        <div class="ws-kpi"><small>মোট বিল</small><b><?php echo number_format((float)$data['service_total'], 2); ?> ৳</b></div>
        <div class="ws-kpi w"><small>কর্মীর অংশ</small><b><?php echo number_format((float)$data['worker_share'], 2); ?> ৳</b></div>
        <div class="ws-kpi s"><small>দোকানের অংশ</small><b><?php echo number_format((float)$data['shop_share'], 2); ?> ৳</b></div>
        <div class="ws-kpi d"><small>কর্মীর বাকি অংশ</small><b><?php echo number_format((float)$data['due_share'], 2); ?> ৳</b></div>
    </div>

    <!-- পদ্ধতি ১: এক ক্লিকে শতাংশ হার দিয়ে পুরো মাস পুনরায় হিসাব -->
    <div class="ws-box">
        <h3>⚡ শতকরা হার বদলিয়ে পুরো মাস রিক্যালকুলেট (স্বয়ংক্রিয় হিসাব)</h3>
        <p style="font-size:13px; color:#64748b; margin-top:0;">এই কর্মীর ভাগ কত শতাংশ হবে লিখুন (যেমন ৫০% বা ৬০% বা ৪০%)। সেভ দিলে এই মাসের সব সার্ভিস বিল স্বয়ংক্রিয়ভাবে কর্মী ও দোকানের মধ্যে ভাগ হয়ে যাবে এবং ব্যালেন্স ঠিক হয়ে যাবে।</p>
        <form action="process_edit_worker_share.php" method="POST" style="display:flex; gap:12px; align-items:flex-end; flex-wrap:wrap;">
            <?php echo csrf_field(); ?>
            <input type="hidden" name="action" value="recalculate">
            <input type="hidden" name="employee_id" value="<?php echo (int)$id; ?>">
            <input type="hidden" name="month" value="<?php echo htmlspecialchars($ym, ENT_QUOTES, 'UTF-8'); ?>">

            <div class="ws-infield" style="width:140px;">
                <label>কর্মীর ভাগ (%)</label>
                <input type="number" name="percent" step="0.5" min="0" max="100" value="<?php echo (float)($emp['service_share_percent'] ?? 50); ?>" required>
            </div>
            <label style="display:flex; align-items:center; gap:6px; font-size:13px; font-weight:700; color:#334155; margin-bottom:10px;">
                <input type="checkbox" name="save_default_percent" value="1" checked> প্রোফাইলেও এই হার সেভ রাখুন
            </label>
            <button type="submit" class="ws-btn-info">🔄 এই মাসের সব ব্যালেন্স রিক্যালকুলেট করুন</button>
        </form>
    </div>

    <!-- পদ্ধতি ২: প্রতি লাইনের বিল, কর্মী ও দোকানের অংশ আলাদা আলাদা এডিট -->
    <div class="ws-box">
        <h3>📝 এই মাসের প্রতিটি সার্ভিস কাজের লাইন এডিট / ব্যালেন্স পরিবর্তন</h3>
        <p style="font-size:13px; color:#64748b; margin-top:0;">যে লাইনে টাকার অঙ্ক ভুল হয়েছে, সেটির ঘরে সরাসরি নতুন টাকা বসিয়ে <b>'সেভ'</b> চাপুন। অথবা লাইনটি ভুল হলে <b>'মুছুন'</b> চাপুন।</p>
        <?php if (!$lines): ?>
            <p style="color:#64748b; font-size:13px;">এই মাসে কোনো সার্ভিস কাজের লাইন নেই।</p>
        <?php else: ?>
            <div style="overflow-x:auto;">
                <table class="ws-tbl-edit">
                    <thead>
                        <tr>
                            <th style="width:100px;">তারিখ</th>
                            <th style="width:130px;">ইনভয়েস/কাজ</th>
                            <th style="width:105px;">মোট বিল (৳)</th>
                            <th style="width:75px;">হার (%)</th>
                            <th style="width:105px;">কর্মী পাবে (৳)</th>
                            <th style="width:105px;">দোকান (৳)</th>
                            <th style="width:95px;">স্ট্যাটাস</th>
                            <th style="width:120px;">অ্যাকশন</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($lines as $line):
                            $lid = (int)$line['id'];
                            $inv = trim((string)($line['invoice_number'] ?? ''));
                            if ($inv === '') { $inv = 'INV-' . (int)$line['sale_id']; }
                            $stype = (string)($line['service_type'] ?? 'সার্ভিস');
                            ?>
                            <tr>
                                <form action="process_edit_worker_share.php" method="POST">
                                    <?php echo csrf_field(); ?>
                                    <input type="hidden" name="action" value="save_line">
                                    <input type="hidden" name="employee_id" value="<?php echo (int)$id; ?>">
                                    <input type="hidden" name="line_id" value="<?php echo $lid; ?>">
                                    <input type="hidden" name="month" value="<?php echo htmlspecialchars($ym, ENT_QUOTES, 'UTF-8'); ?>">

                                    <td style="font-size:11.5px;"><?php echo date('d/m/Y', strtotime((string)$line['created_at'])); ?><br><small style="color:#64748b;">#<?php echo $lid; ?></small></td>
                                    <td>
                                        <input type="text" name="service_type" value="<?php echo htmlspecialchars($stype, ENT_QUOTES, 'UTF-8'); ?>" title="কাজের বিবরণ">
                                        <small style="color:#64748b; display:block; margin-top:2px;"><?php echo htmlspecialchars($inv, ENT_QUOTES, 'UTF-8'); ?></small>
                                    </td>
                                    <td>
                                        <input type="number" step="0.01" name="service_amount" id="sb_<?php echo $lid; ?>" value="<?php echo htmlspecialchars(number_format((float)$line['service_amount'], 2, '.', ''), ENT_QUOTES, 'UTF-8'); ?>" oninput="calcLine(<?php echo $lid; ?>)">
                                    </td>
                                    <td>
                                        <input type="number" step="0.5" name="commission_rate" id="sr_<?php echo $lid; ?>" value="<?php echo htmlspecialchars(number_format((float)$line['commission_rate'], 1, '.', ''), ENT_QUOTES, 'UTF-8'); ?>" oninput="calcLine(<?php echo $lid; ?>)">
                                    </td>
                                    <td>
                                        <input type="number" step="0.01" name="commission_amount" id="sw_<?php echo $lid; ?>" value="<?php echo htmlspecialchars(number_format((float)$line['commission_amount'], 2, '.', ''), ENT_QUOTES, 'UTF-8'); ?>" oninput="calcShopFromWorker(<?php echo $lid; ?>)">
                                    </td>
                                    <td>
                                        <input type="number" step="0.01" name="shop_amount" id="ss_<?php echo $lid; ?>" value="<?php echo htmlspecialchars(number_format((float)$line['shop_amount'], 2, '.', ''), ENT_QUOTES, 'UTF-8'); ?>">
                                    </td>
                                    <td>
                                        <select name="status">
                                            <option value="pending" <?php echo ($line['status'] ?? '') === 'pending' ? 'selected' : ''; ?>>বাকি</option>
                                            <option value="paid" <?php echo ($line['status'] ?? '') === 'paid' ? 'selected' : ''; ?>>পরিশোধ</option>
                                        </select>
                                    </td>
                                    <td>
                                        <button type="submit" class="ws-btn-save" style="padding:6px 10px; font-size:12px;">💾 সেভ</button>
                                </form>
                                <form action="process_edit_worker_share.php" method="POST" style="display:inline;" onsubmit="return confirm('এই লাইনটি সম্পূর্ণ মুছে ফেলতে চান?');">
                                    <?php echo csrf_field(); ?>
                                    <input type="hidden" name="action" value="delete_line">
                                    <input type="hidden" name="employee_id" value="<?php echo (int)$id; ?>">
                                    <input type="hidden" name="line_id" value="<?php echo $lid; ?>">
                                    <input type="hidden" name="month" value="<?php echo htmlspecialchars($ym, ENT_QUOTES, 'UTF-8'); ?>">
                                    <button type="submit" class="ws-btn-danger">🗑️</button>
                                </form>
                                    </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

    <!-- পদ্ধতি ৩: নতুন সার্ভিস এন্ট্রি বা সমন্বয় যোগ করা -->
    <div class="ws-box">
        <h3>➕ এই মাসে নতুন সার্ভিস কাজ বা ব্যালেন্স সমন্বয় যোগ করুন</h3>
        <form action="process_edit_worker_share.php" method="POST" class="ws-grid-3">
            <?php echo csrf_field(); ?>
            <input type="hidden" name="action" value="add_line">
            <input type="hidden" name="employee_id" value="<?php echo (int)$id; ?>">
            <input type="hidden" name="month" value="<?php echo htmlspecialchars($ym, ENT_QUOTES, 'UTF-8'); ?>">

            <div class="ws-infield">
                <label>তারিখ</label>
                <input type="date" name="entry_date" value="<?php echo date('Y-m-d'); ?>" required>
            </div>
            <div class="ws-infield">
                <label>কাজের বিবরণ / ইনভয়েস নোট</label>
                <input type="text" name="service_type" placeholder="যেমন: ইঞ্জিন মেরামত সার্ভিস" required>
            </div>
            <div class="ws-infield">
                <label>মোট সার্ভিস বিল (৳)</label>
                <input type="number" step="0.01" name="service_amount" id="newLineBill" placeholder="0.00" required oninput="calcNewLine()">
            </div>
            <div class="ws-infield">
                <label>কর্মীর ভাগ (%)</label>
                <input type="number" step="0.5" name="commission_rate" id="newLineRate" value="<?php echo (float)($emp['service_share_percent'] ?? 50); ?>" oninput="calcNewLine()">
            </div>
            <div class="ws-infield">
                <label>কর্মী পাবেন (৳)</label>
                <input type="number" step="0.01" name="commission_amount" id="newLineWorker" placeholder="0.00" oninput="calcNewLineShop()">
            </div>
            <div class="ws-infield">
                <label>দোকানের অংশ (৳)</label>
                <input type="number" step="0.01" name="shop_amount" id="newLineShop" placeholder="0.00">
            </div>
            <div class="ws-infield">
                <label>স্ট্যাটাস</label>
                <select name="status">
                    <option value="pending" selected>বাকি (Pending)</option>
                    <option value="paid">পরিশোধিত (Paid)</option>
                </select>
            </div>
            <div class="ws-infield" style="justify-content:flex-end;">
                <button type="submit" class="ws-btn-save">➕ নতুন লাইন যোগ করুন</button>
            </div>
        </form>
    </div>

    <!-- পদ্ধতি ৪: সরাসরি মোট ব্যালেন্স বসিয়ে সমন্বয় (Direct Override) -->
    <div class="ws-box" style="border-left: 4px solid #f59e0b;">
        <h3 style="color:#b45309;">🎯 এক নজরে কাঙ্ক্ষিত মোট ব্যালেন্স বসান (Direct Override)</h3>
        <p style="font-size:13px; color:#64748b; margin-top:0;">যদি কোনো গণনার ঝামেলায় না গিয়ে আপনি সরাসরি এই মাসের মোট বিল, কর্মীর অংশ এবং দোকানের অংশ ঠিক করে দিতে চান, তাহলে নিচে কাঙ্ক্ষিত সংখ্যাগুলো বসান:</p>
        <form action="process_edit_worker_share.php" method="POST" class="ws-grid-3">
            <?php echo csrf_field(); ?>
            <input type="hidden" name="action" value="direct_override">
            <input type="hidden" name="employee_id" value="<?php echo (int)$id; ?>">
            <input type="hidden" name="month" value="<?php echo htmlspecialchars($ym, ENT_QUOTES, 'UTF-8'); ?>">

            <div class="ws-infield">
                <label>কাঙ্ক্ষিত মোট সার্ভিস বিল (৳)</label>
                <input type="number" step="0.01" name="target_bill" id="targetBill" value="<?php echo number_format((float)$data['service_total'], 2, '.', ''); ?>" required oninput="calcTargetShop()">
            </div>
            <div class="ws-infield">
                <label>কর্মী পাবেন (৳)</label>
                <input type="number" step="0.01" name="target_worker" id="targetWorker" value="<?php echo number_format((float)$data['worker_share'], 2, '.', ''); ?>" required oninput="calcTargetShop()">
            </div>
            <div class="ws-infield">
                <label>দোকানে থাকবে (৳)</label>
                <input type="number" step="0.01" name="target_shop" id="targetShop" value="<?php echo number_format((float)$data['shop_share'], 2, '.', ''); ?>" required>
            </div>
            <div class="ws-infield">
                <label>সমন্বয়ের কারণ / নোট</label>
                <input type="text" name="note" value="মালিক কর্তৃক সরাসরি ব্যালেন্স সমন্বয়">
            </div>
            <div class="ws-infield" style="grid-column: 1 / -1;">
                <label style="display:flex; align-items:center; gap:8px; font-size:13px; font-weight:700; color:#b45309;">
                    <input type="checkbox" name="consolidate" value="1" checked> পুরানো সব জটিল হিসাব ভেঙে এই মাসের জন্য একক পরিষ্কার ব্যালেন্স এন্ট্রি তৈরি করুন
                </label>
            </div>
            <div class="ws-infield">
                <button type="submit" class="ws-btn" style="background:#b45309; padding:10px 18px; font-weight:800;">✅ সরাসরি এই ব্যালেন্সে সেট করুন</button>
            </div>
        </form>
    </div>
</div>

<script>
function calcLine(id) {
    var b = parseFloat(document.getElementById('sb_' + id).value) || 0;
    var r = parseFloat(document.getElementById('sr_' + id).value) || 0;
    var w = Math.round((b * (r / 100)) * 100) / 100;
    var s = Math.round((b - w) * 100) / 100;
    document.getElementById('sw_' + id).value = w.toFixed(2);
    document.getElementById('ss_' + id).value = s.toFixed(2);
}
function calcShopFromWorker(id) {
    var b = parseFloat(document.getElementById('sb_' + id).value) || 0;
    var w = parseFloat(document.getElementById('sw_' + id).value) || 0;
    var s = Math.round((b - w) * 100) / 100;
    document.getElementById('ss_' + id).value = s.toFixed(2);
}
function calcNewLine() {
    var b = parseFloat(document.getElementById('newLineBill').value) || 0;
    var r = parseFloat(document.getElementById('newLineRate').value) || 0;
    var w = Math.round((b * (r / 100)) * 100) / 100;
    var s = Math.round((b - w) * 100) / 100;
    document.getElementById('newLineWorker').value = w.toFixed(2);
    document.getElementById('newLineShop').value = s.toFixed(2);
}
function calcNewLineShop() {
    var b = parseFloat(document.getElementById('newLineBill').value) || 0;
    var w = parseFloat(document.getElementById('newLineWorker').value) || 0;
    var s = Math.round((b - w) * 100) / 100;
    document.getElementById('newLineShop').value = s.toFixed(2);
}
function calcTargetShop() {
    var b = parseFloat(document.getElementById('targetBill').value) || 0;
    var w = parseFloat(document.getElementById('targetWorker').value) || 0;
    var s = Math.round((b - w) * 100) / 100;
    document.getElementById('targetShop').value = s.toFixed(2);
}
</script>

<?php include '../../partials/footer.php'; ?>
