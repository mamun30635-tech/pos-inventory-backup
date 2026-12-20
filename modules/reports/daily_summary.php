<?php
require_once '../../includes/config.php';
require_once '../../includes/daily_summary_read.php';
require_permission($db, 'm-sales-report');

$date = ame_daily_summary_date();
$data = ame_daily_summary_load($db, $date);
$shop = function_exists('shop_name') ? shop_name() : 'Shop Management';
$ver = defined('AME_ASSET_VERSION') ? AME_ASSET_VERSION : '10.98.1279';

$refLabels = [
    'purchase' => 'পণ্য ক্রয়',
    'supplier_payment' => 'সাপ্লায়ার পেমেন্ট',
    'salary_payment' => 'বেতন',
    'manual_expense' => 'খরচ',
    'manual_income' => 'আয়',
    'personal_expense' => 'ব্যক্তিগত খরচ',
    'personal_income' => 'ব্যক্তিগত আয়',
    'sale_return' => 'বিক্রয় ফেরত',
    'loan_installment' => 'লোন কিস্তি',
    'loan_disbursement' => 'লোন গ্রহণ',
    'shared_bill' => 'ভাগের বিল',
    'customer_advance' => 'কাস্টমার অ্যাডভান্স',
];

function ame_ds_h($v): string
{
    return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
}

function ame_ds_ref_label(string $ref, array $labels): string
{
    $key = strtolower(trim($ref));
    return $labels[$key] ?? ($ref !== '' ? $ref : 'অন্যান্য');
}

$accIn = 0.0;
$accOut = 0.0;
$accBal = 0.0;
foreach ($data['accounts'] as $accRow) {
    $accIn += (float) $accRow['in'];
    $accOut += (float) $accRow['out'];
    $accBal += (float) $accRow['balance'];
}
$staffInBill = (float) $data['staff']['total'];
$productBill = (float) $data['sales']['product'];
$serviceBill = (float) $data['sales']['service'];
if ($serviceBill < 0.009 && $staffInBill > 0.009) {
    $serviceBill = $staffInBill;
    $productBill = max(0, (float) $data['sales']['total'] - $serviceBill);
}

include '../../partials/header.php';
?>
<link rel="stylesheet" href="/assets/css/daily-summary.css?v=<?php echo ame_ds_h($ver); ?>">

<div class="ds-wrap">
  <div class="ds-head">
    <div>
      <h1><?php echo ame_l('দৈনিক হিসাব', 'Daily Summary'); ?></h1>
      <p><?php echo ame_l('এক তারিখের বিক্রি, আদায়, খরচ ও অ্যাকাউন্ট ব্যালেন্স — শুধু পড়া, হিসাব বদলায় না।', 'One-day sales, collections, expenses and account balances. Read-only.'); ?></p>
      <p class="ds-date-bn"><?php echo ame_ds_h((string) $data['date_bn']); ?></p>
    </div>
    <form method="GET" class="ds-filter no-print" id="ds-filter">
      <div>
        <label for="ds-date"><?php echo ame_pair('তারিখ', 'Date'); ?></label>
        <input type="date" id="ds-date" name="date" value="<?php echo ame_ds_h($date); ?>">
      </div>
      <button type="submit"><?php echo ame_l('দেখুন', 'View'); ?></button>
      <a class="ds-today" href="?date=<?php echo ame_ds_h((new DateTime('now', new DateTimeZone('Asia/Dhaka')))->format('Y-m-d')); ?>"><?php echo ame_l('আজ', 'Today'); ?></a>
    </form>
  </div>
  <?php if ((int) $data['sales']['count'] === 0 && $data['last_sale_date'] !== '' && $data['last_sale_date'] !== $date): ?>
  <p class="ds-quiet">
    <?php echo ame_l('এই তারিখে সম্পন্ন বিক্রি নেই।', 'No completed sales on this date.'); ?>
    <a href="?date=<?php echo ame_ds_h($data['last_sale_date']); ?>"><?php echo ame_l('শেষ বিক্রির দিন খুলুন', 'Open last sale day'); ?> · <?php echo ame_ds_h(ame_ds_format_date_bn($data['last_sale_date'])); ?></a>
  </p>
  <?php endif; ?>

  <div class="ds-cards">
    <button type="button" class="ds-card ds-c1" data-ds-open="ds-modal-sales">
      <div class="ds-kicker"><?php echo ame_l('মোট পণ্য বিক্রয়', 'Total Sales'); ?></div>
      <div class="ds-amt"><?php echo ame_ds_money((float) $data['sales']['total']); ?></div>
      <div class="ds-sub">
        <?php echo ame_l('পণ্য', 'Goods'); ?> <?php echo ame_ds_money($productBill); ?><br>
        <?php echo ame_l('সার্ভিস', 'Service'); ?> <?php echo ame_ds_money($serviceBill); ?><br>
        <?php echo ame_l('নগদ', 'Cash'); ?> <?php echo ame_ds_money((float) $data['sales']['cash']); ?>
        · <?php echo ame_l('বাকি', 'Due'); ?> <?php echo ame_ds_money((float) $data['sales']['due']); ?>
      </div>
      <div class="ds-hint"><?php echo (int) $data['sales']['count']; ?> <?php echo ame_l('ইনভয়েস · নগদ+বাকি=মোট', 'invoices · cash+due=total'); ?></div>
    </button>

    <button type="button" class="ds-card ds-c2" data-ds-open="ds-modal-due">
      <div class="ds-kicker"><?php echo ame_l('বাকি আদায়', 'Due Collection'); ?></div>
      <div class="ds-amt"><?php echo ame_ds_money((float) $data['due_collection']['total']); ?></div>
      <div class="ds-sub"><?php echo (int) $data['due_collection']['customers']; ?> <?php echo ame_l('কাস্টমার', 'customers'); ?> · <?php echo (int) $data['due_collection']['count']; ?> <?php echo ame_l('লেনদেন', 'entries'); ?></div>
      <div class="ds-hint"><?php echo ame_l('নাম, ইনভয়েস ও টাকা দেখুন', 'Name, invoice and amount'); ?></div>
    </button>

    <button type="button" class="ds-card ds-c3" data-ds-open="ds-modal-staff">
      <div class="ds-kicker"><?php echo ame_l('কর্মীদের কাজের হিসাব', 'Staff Work / Service'); ?></div>
      <div class="ds-amt"><?php echo ame_ds_money((float) $data['staff']['total']); ?></div>
      <div class="ds-sub"><?php echo count($data['staff']['by_staff']); ?> <?php echo ame_l('কর্মী', 'staff'); ?> · <?php echo (int) $data['staff']['count']; ?> <?php echo ame_l('কাজ', 'jobs'); ?></div>
      <div class="ds-hint"><?php echo ame_l('বিক্রির সার্ভিস লাইন — আলাদা আয় নয়', 'Service lines inside sales, not extra income'); ?></div>
    </button>

    <button type="button" class="ds-card ds-c4" data-ds-open="ds-modal-exp">
      <div class="ds-kicker"><?php echo ame_l('অন্যান্য খরচ', 'Other Expenses'); ?></div>
      <div class="ds-amt"><?php echo ame_ds_money((float) $data['expenses']['total']); ?></div>
      <div class="ds-sub"><?php echo (int) $data['expenses']['count']; ?> <?php echo ame_l('খাত', 'entries'); ?></div>
      <div class="ds-hint"><?php echo ame_l('খরচের খাত দেখুন', 'See expense heads'); ?></div>
    </button>

    <button type="button" class="ds-card ds-c5" data-ds-open="ds-modal-inc">
      <div class="ds-kicker"><?php echo ame_l('অন্যান্য আয়', 'Other Income'); ?></div>
      <div class="ds-amt"><?php echo ame_ds_money((float) $data['other_income']['total']); ?></div>
      <div class="ds-sub"><?php echo ame_l('পণ্য বিক্রয়ের বাইরে', 'Besides product sales'); ?></div>
      <div class="ds-hint"><?php echo ame_l('উৎস দেখুন', 'See sources'); ?></div>
    </button>

    <button type="button" class="ds-card ds-c6" data-ds-open="ds-modal-out">
      <div class="ds-kicker"><?php echo ame_l('দিনের মোট ব্যয়', 'Total Daily Expense'); ?></div>
      <div class="ds-amt"><?php echo ame_ds_money((float) $data['daily_expense']['total']); ?></div>
      <div class="ds-sub"><?php echo (int) $data['daily_expense']['count']; ?> <?php echo ame_l('পেমেন্ট', 'payments'); ?></div>
      <div class="ds-hint"><?php echo ame_l('সব খরচ/পেমেন্ট দেখুন', 'See all outflows'); ?></div>
    </button>
  </div>

  <div class="ds-snap">
    <h2><?php echo ame_l('আজকের হিসাব মিল', 'Day totals'); ?></h2>
    <ul>
      <li><span><?php echo ame_l('মোট বিল (পণ্য+সার্ভিস)', 'Bills (goods+service)'); ?></span><b><?php echo ame_ds_money((float) $data['sales']['total']); ?></b></li>
      <li><span><?php echo ame_l('বিলের নগদ', 'Paid on bills'); ?></span><b class="ds-in"><?php echo ame_ds_money((float) $data['sales']['cash']); ?></b></li>
      <li><span><?php echo ame_l('বিলের বাকি', 'Due on bills'); ?></span><b class="ds-out"><?php echo ame_ds_money((float) $data['sales']['due']); ?></b></li>
      <li><span><?php echo ame_l('পুরনো বাকি আদায়', 'Old due collected'); ?></span><b class="ds-in"><?php echo ame_ds_money((float) $data['due_collection']['total']); ?></b></li>
      <li><span><?php echo ame_l('সার্ভিস/কর্মী (বিলের ভিতরে)', 'Staff service (inside bills)'); ?></span><b><?php echo ame_ds_money($staffInBill); ?></b></li>
      <li><span><?php echo ame_l('অন্যান্য খরচ', 'Other expenses'); ?></span><b class="ds-out"><?php echo ame_ds_money((float) $data['expenses']['total']); ?></b></li>
      <li><span><?php echo ame_l('অ্যাকাউন্ট ইন', 'Accounts in'); ?></span><b class="ds-in"><?php echo ame_ds_money($accIn); ?></b></li>
      <li><span><?php echo ame_l('অ্যাকাউন্ট আউট', 'Accounts out'); ?></span><b class="ds-out"><?php echo ame_ds_money($accOut); ?></b></li>
    </ul>
  </div>

  <div class="ds-section">
    <h2><?php echo ame_l('অ্যাকাউন্ট ভিত্তিক হিসাব', 'Account-wise summary'); ?></h2>
    <div class="ds-table-wrap">
      <?php if ($data['accounts'] === []): ?>
        <div class="ds-empty"><?php echo ame_l('ক্যাশ/ব্যাংক অ্যাকাউন্ট খোলা নেই। হিসাব → অ্যাকাউন্ট থেকে খুলুন।', 'No cash/bank accounts yet. Open them under Accounts.'); ?></div>
      <?php else: ?>
      <table class="ds-table">
        <thead>
          <tr>
            <th><?php echo ame_l('অ্যাকাউন্ট', 'Account'); ?></th>
            <th><?php echo ame_l('ধরন', 'Type'); ?></th>
            <th class="num"><?php echo ame_l('রিসিভ (In)', 'In'); ?></th>
            <th class="num"><?php echo ame_l('খরচ (Out)', 'Out'); ?></th>
            <th class="num"><?php echo ame_l('দিনশেষ ব্যালেন্স', 'Balance'); ?></th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($data['accounts'] as $acc): ?>
          <tr>
            <td><?php echo ame_ds_h($acc['name']); ?></td>
            <td><?php echo ame_ds_h($acc['type']); ?></td>
            <td class="num ds-in"><?php echo ame_ds_money((float) $acc['in']); ?></td>
            <td class="num ds-out"><?php echo ame_ds_money((float) $acc['out']); ?></td>
            <td class="num"><?php echo ame_ds_money((float) $acc['balance']); ?></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
        <tfoot>
          <tr>
            <th colspan="2"><?php echo ame_l('মোট', 'Total'); ?></th>
            <th class="num ds-in"><?php echo ame_ds_money($accIn); ?></th>
            <th class="num ds-out"><?php echo ame_ds_money($accOut); ?></th>
            <th class="num"><?php echo ame_ds_money($accBal); ?></th>
          </tr>
        </tfoot>
      </table>
      <?php endif; ?>
    </div>
  </div>
</div>

<div class="ds-modal" id="ds-modal-sales" aria-hidden="true">
  <div class="ds-modal-box" role="dialog" aria-labelledby="ds-h-sales">
    <div class="ds-modal-head">
      <h3 id="ds-h-sales"><?php echo ame_l('মোট পণ্য বিক্রয় — বিস্তারিত', 'Total sales — details'); ?></h3>
      <button type="button" class="ds-modal-cancel" data-ds-close onclick="window.ameDsClose&&window.ameDsClose();return false;"><?php echo ame_l('বন্ধ করুন', 'Close'); ?></button>
      <button type="button" class="ds-modal-x" data-ds-close aria-label="<?php echo ame_l('বন্ধ', 'Close'); ?>" onclick="window.ameDsClose&&window.ameDsClose();return false;">×</button>
    </div>
    <div class="ds-modal-body">
      <?php if ($data['sales']['rows'] === []): ?>
        <div class="ds-empty"><?php echo ame_l('এই তারিখে কোনো বিক্রি নেই।', 'No sales on this date.'); ?></div>
      <?php else: ?>
      <table class="ds-table">
        <thead>
          <tr>
            <th><?php echo ame_l('ইনভয়েস', 'Invoice'); ?></th>
            <th><?php echo ame_l('কাস্টমার', 'Customer'); ?></th>
            <th class="num"><?php echo ame_l('মোট', 'Total'); ?></th>
            <th class="num"><?php echo ame_l('নগদ', 'Cash'); ?></th>
            <th class="num"><?php echo ame_l('বাকি', 'Due'); ?></th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($data['sales']['rows'] as $row): ?>
          <tr>
            <td>
              <a class="ds-link" href="/modules/sales/invoice_digital.php?id=<?php echo (int) $row['id']; ?>">
                <?php echo ame_ds_h($row['invoice_number'] ?: ('#' . $row['id'])); ?>
              </a>
            </td>
            <td><?php echo ame_ds_h($row['customer_name'] ?: '—'); ?></td>
            <td class="num"><?php echo ame_ds_money((float) $row['net_payable']); ?></td>
            <td class="num ds-in"><?php echo ame_ds_money((float) $row['paid_amount']); ?></td>
            <td class="num ds-out"><?php echo ame_ds_money((float) $row['due_amount']); ?></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
        <tfoot>
          <tr>
            <th colspan="2"><?php echo ame_l('মোট', 'Total'); ?> · <?php echo (int) $data['sales']['count']; ?></th>
            <th class="num"><?php echo ame_ds_money((float) $data['sales']['total']); ?></th>
            <th class="num ds-in"><?php echo ame_ds_money((float) $data['sales']['cash']); ?></th>
            <th class="num ds-out"><?php echo ame_ds_money((float) $data['sales']['due']); ?></th>
          </tr>
        </tfoot>
      </table>
      <?php endif; ?>
    </div>
  </div>
</div>

<div class="ds-modal" id="ds-modal-due" aria-hidden="true">
  <div class="ds-modal-box" role="dialog" aria-labelledby="ds-h-due">
    <div class="ds-modal-head">
      <h3 id="ds-h-due"><?php echo ame_l('বাকি আদায় — বিস্তারিত', 'Due collection — details'); ?></h3>
      <button type="button" class="ds-modal-cancel" data-ds-close onclick="window.ameDsClose&&window.ameDsClose();return false;"><?php echo ame_l('বন্ধ করুন', 'Close'); ?></button>
      <button type="button" class="ds-modal-x" data-ds-close aria-label="<?php echo ame_l('বন্ধ', 'Close'); ?>" onclick="window.ameDsClose&&window.ameDsClose();return false;">×</button>
    </div>
    <div class="ds-modal-body">
      <?php if ($data['due_collection']['rows'] === []): ?>
        <div class="ds-empty"><?php echo ame_l('এই তারিখে বাকি আদায় নেই।', 'No due collections on this date.'); ?></div>
      <?php else: ?>
      <table class="ds-table">
        <thead>
          <tr>
            <th><?php echo ame_l('কাস্টমার', 'Customer'); ?></th>
            <th><?php echo ame_l('ইনভয়েস / রেফারেন্স', 'Invoice / ref'); ?></th>
            <th><?php echo ame_l('মাধ্যম', 'Method'); ?></th>
            <th class="num"><?php echo ame_l('টাকা', 'Amount'); ?></th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($data['due_collection']['rows'] as $row): ?>
          <tr>
            <td><?php echo ame_ds_h($row['customer_name'] ?: '—'); ?></td>
            <td><?php echo ame_ds_h($row['reference_no'] ?: '—'); ?></td>
            <td><?php echo ame_ds_h($row['method'] ?: '—'); ?></td>
            <td class="num ds-in"><?php echo ame_ds_money((float) $row['amount']); ?></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
        <tfoot>
          <tr>
            <th colspan="3"><?php echo ame_l('মোট আদায়', 'Total collected'); ?></th>
            <th class="num ds-in"><?php echo ame_ds_money((float) $data['due_collection']['total']); ?></th>
          </tr>
        </tfoot>
      </table>
      <?php endif; ?>
    </div>
  </div>
</div>

<div class="ds-modal" id="ds-modal-staff" aria-hidden="true">
  <div class="ds-modal-box" role="dialog" aria-labelledby="ds-h-staff">
    <div class="ds-modal-head">
      <h3 id="ds-h-staff"><?php echo ame_l('কর্মীদের কাজ — বিস্তারিত', 'Staff work — details'); ?></h3>
      <button type="button" class="ds-modal-cancel" data-ds-close onclick="window.ameDsClose&&window.ameDsClose();return false;"><?php echo ame_l('বন্ধ করুন', 'Close'); ?></button>
      <button type="button" class="ds-modal-x" data-ds-close aria-label="<?php echo ame_l('বন্ধ', 'Close'); ?>" onclick="window.ameDsClose&&window.ameDsClose();return false;">×</button>
    </div>
    <div class="ds-modal-body">
      <?php if ($data['staff']['by_staff'] === []): ?>
        <div class="ds-empty"><?php echo ame_l('এই তারিখে কোনো সার্ভিস কাজ নেই।', 'No service work on this date.'); ?></div>
      <?php else: ?>
      <p class="ds-note"><?php echo ame_l('এই টাকা বিলের সার্ভিস লাইন। মোট বিক্রির উপরে আলাদা আয় নয়।', 'These amounts are service lines on the same bills, not extra income.'); ?></p>
      <table class="ds-table">
        <thead>
          <tr>
            <th><?php echo ame_l('কর্মী', 'Staff'); ?></th>
            <th class="num"><?php echo ame_l('কাজ', 'Jobs'); ?></th>
            <th class="num"><?php echo ame_l('মোট', 'Total'); ?></th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($data['staff']['by_staff'] as $st): ?>
          <tr>
            <td><?php echo ame_ds_h($st['name']); ?></td>
            <td class="num"><?php echo (int) $st['jobs']; ?></td>
            <td class="num"><?php echo ame_ds_money((float) $st['total']); ?></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
        <tfoot>
          <tr>
            <th><?php echo ame_l('মোট', 'Total'); ?></th>
            <th class="num"><?php echo (int) $data['staff']['count']; ?></th>
            <th class="num"><?php echo ame_ds_money((float) $data['staff']['total']); ?></th>
          </tr>
        </tfoot>
      </table>
      <table class="ds-table" style="margin-top:16px;">
        <thead>
          <tr>
            <th><?php echo ame_l('ইনভয়েস', 'Invoice'); ?></th>
            <th><?php echo ame_l('কর্মী', 'Staff'); ?></th>
            <th><?php echo ame_l('কাজ', 'Service'); ?></th>
            <th class="num"><?php echo ame_l('টাকা', 'Amount'); ?></th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($data['staff']['rows'] as $row): ?>
          <tr>
            <td>
              <a class="ds-link" href="/modules/sales/invoice_digital.php?id=<?php echo (int) $row['sale_id']; ?>">
                <?php echo ame_ds_h($row['invoice_number'] ?: ('#' . $row['sale_id'])); ?>
              </a>
            </td>
            <td><?php echo ame_ds_h($row['staff_name']); ?></td>
            <td><?php echo ame_ds_h($row['service_type'] ?: '—'); ?></td>
            <td class="num"><?php echo ame_ds_money((float) $row['amount']); ?></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
        <tfoot>
          <tr>
            <th colspan="3"><?php echo ame_l('মোট সার্ভিস', 'Service total'); ?></th>
            <th class="num"><?php echo ame_ds_money((float) $data['staff']['total']); ?></th>
          </tr>
        </tfoot>
      </table>
      <?php endif; ?>
    </div>
  </div>
</div>

<div class="ds-modal" id="ds-modal-exp" aria-hidden="true">
  <div class="ds-modal-box" role="dialog" aria-labelledby="ds-h-exp">
    <div class="ds-modal-head">
      <h3 id="ds-h-exp"><?php echo ame_l('অন্যান্য খরচ — বিস্তারিত', 'Other expenses — details'); ?></h3>
      <button type="button" class="ds-modal-cancel" data-ds-close onclick="window.ameDsClose&&window.ameDsClose();return false;"><?php echo ame_l('বন্ধ করুন', 'Close'); ?></button>
      <button type="button" class="ds-modal-x" data-ds-close aria-label="<?php echo ame_l('বন্ধ', 'Close'); ?>" onclick="window.ameDsClose&&window.ameDsClose();return false;">×</button>
    </div>
    <div class="ds-modal-body">
      <?php if ($data['expenses']['rows'] === []): ?>
        <div class="ds-empty"><?php echo ame_l('এই তারিখে অন্যান্য খরচ নেই।', 'No other expenses on this date.'); ?></div>
      <?php else: ?>
      <table class="ds-table">
        <thead>
          <tr>
            <th><?php echo ame_l('খাত', 'Head'); ?></th>
            <th><?php echo ame_l('নোট', 'Note'); ?></th>
            <th class="num"><?php echo ame_l('টাকা', 'Amount'); ?></th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($data['expenses']['rows'] as $row): ?>
          <tr>
            <td><?php echo ame_ds_h($row['category'] ?: '—'); ?></td>
            <td><?php echo ame_ds_h($row['note'] ?: '—'); ?></td>
            <td class="num ds-out"><?php echo ame_ds_money((float) $row['amount']); ?></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
        <tfoot>
          <tr>
            <th colspan="2"><?php echo ame_l('মোট খরচ', 'Expense total'); ?></th>
            <th class="num ds-out"><?php echo ame_ds_money((float) $data['expenses']['total']); ?></th>
          </tr>
        </tfoot>
      </table>
      <?php endif; ?>
    </div>
  </div>
</div>

<div class="ds-modal" id="ds-modal-inc" aria-hidden="true">
  <div class="ds-modal-box" role="dialog" aria-labelledby="ds-h-inc">
    <div class="ds-modal-head">
      <h3 id="ds-h-inc"><?php echo ame_l('অন্যান্য আয় — বিস্তারিত', 'Other income — details'); ?></h3>
      <button type="button" class="ds-modal-cancel" data-ds-close onclick="window.ameDsClose&&window.ameDsClose();return false;"><?php echo ame_l('বন্ধ করুন', 'Close'); ?></button>
      <button type="button" class="ds-modal-x" data-ds-close aria-label="<?php echo ame_l('বন্ধ', 'Close'); ?>" onclick="window.ameDsClose&&window.ameDsClose();return false;">×</button>
    </div>
    <div class="ds-modal-body">
      <?php if ($data['other_income']['rows'] === []): ?>
        <div class="ds-empty"><?php echo ame_l('এই তারিখে অন্যান্য আয় নেই।', 'No other income on this date.'); ?></div>
      <?php else: ?>
      <table class="ds-table">
        <thead>
          <tr>
            <th><?php echo ame_l('উৎস', 'Source'); ?></th>
            <th><?php echo ame_l('অ্যাকাউন্ট', 'Account'); ?></th>
            <th><?php echo ame_l('নোট', 'Note'); ?></th>
            <th class="num"><?php echo ame_l('টাকা', 'Amount'); ?></th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($data['other_income']['rows'] as $row): ?>
          <tr>
            <td><?php echo ame_ds_h(ame_ds_ref_label((string) $row['ref_type'], $refLabels)); ?></td>
            <td><?php echo ame_ds_h($row['account_name'] ?: '—'); ?></td>
            <td><?php echo ame_ds_h($row['note'] ?: '—'); ?></td>
            <td class="num ds-in"><?php echo ame_ds_money((float) $row['amount']); ?></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
        <tfoot>
          <tr>
            <th colspan="3"><?php echo ame_l('মোট আয়', 'Income total'); ?></th>
            <th class="num ds-in"><?php echo ame_ds_money((float) $data['other_income']['total']); ?></th>
          </tr>
        </tfoot>
      </table>
      <?php endif; ?>
    </div>
  </div>
</div>

<div class="ds-modal" id="ds-modal-out" aria-hidden="true">
  <div class="ds-modal-box" role="dialog" aria-labelledby="ds-h-out">
    <div class="ds-modal-head">
      <h3 id="ds-h-out"><?php echo ame_l('দিনের মোট ব্যয় — বিস্তারিত', 'Total daily expense — details'); ?></h3>
      <button type="button" class="ds-modal-cancel" data-ds-close onclick="window.ameDsClose&&window.ameDsClose();return false;"><?php echo ame_l('বন্ধ করুন', 'Close'); ?></button>
      <button type="button" class="ds-modal-x" data-ds-close aria-label="<?php echo ame_l('বন্ধ', 'Close'); ?>" onclick="window.ameDsClose&&window.ameDsClose();return false;">×</button>
    </div>
    <div class="ds-modal-body">
      <?php if ($data['daily_expense']['rows'] === []): ?>
        <div class="ds-empty"><?php echo ame_l('এই তারিখে কোনো ব্যয় নেই।', 'No expenses on this date.'); ?></div>
      <?php else: ?>
      <table class="ds-table">
        <thead>
          <tr>
            <th><?php echo ame_l('খাত', 'Head'); ?></th>
            <th><?php echo ame_l('অ্যাকাউন্ট', 'Account'); ?></th>
            <th><?php echo ame_l('নোট', 'Note'); ?></th>
            <th class="num"><?php echo ame_l('টাকা', 'Amount'); ?></th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($data['daily_expense']['rows'] as $row): ?>
          <tr>
            <td><?php echo ame_ds_h(ame_ds_ref_label((string) $row['ref_type'], $refLabels)); ?></td>
            <td><?php echo ame_ds_h($row['account_name'] ?: '—'); ?></td>
            <td><?php echo ame_ds_h($row['note'] ?: '—'); ?></td>
            <td class="num ds-out"><?php echo ame_ds_money((float) $row['amount']); ?></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
        <tfoot>
          <tr>
            <th colspan="3"><?php echo ame_l('মোট ব্যয়', 'Outflow total'); ?></th>
            <th class="num ds-out"><?php echo ame_ds_money((float) $data['daily_expense']['total']); ?></th>
          </tr>
        </tfoot>
      </table>
      <?php endif; ?>
    </div>
  </div>
</div>

<script>
window.ameDsClose = function () {
  document.querySelectorAll('.ds-modal').forEach(function (el) {
    el.classList.remove('open');
    el.setAttribute('aria-hidden', 'true');
  });
  document.body.classList.remove('ds-modal-on');
  return true;
};
</script>
<script src="/assets/js/daily-summary.js?v=<?php echo ame_ds_h($ver); ?>"></script>
<?php include '../../partials/footer.php'; ?>
