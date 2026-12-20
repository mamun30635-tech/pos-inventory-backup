<?php
/**
 * সারসংক্ষেপ: ঠিক ৭টি পূর্ণচওড়া বক্স — সাবেক → লাভ → মুখ্য যোগফল → খরচ → নিট ফান্ড → পার্টনার (২)।
 * @var callable $h @var callable $mny @var callable $sgn @var callable $bn
 * @var float $sum_open @var float $sum_profit @var float $sum_carry
 * @var float $stmt_exp_grand @var array $stmt_derived @var array $stmt_partner_fund
 * @var string $stmt_month_short
 */
$period_lbl = (string)($stmt_month_short ?? 'এ মাসের');
$flow = [
    ['key' => 'open', 'label' => 'সাবেক ব্যালেন্স (মোট)', 'value' => $mny($sum_open), 'cls' => ''],
    ['key' => 'profit', 'label' => $period_lbl . ' সর্বমোট লাভ', 'value' => $sgn($sum_profit, '+'), 'cls' => 'pos'],
    ['key' => 'carry', 'label' => 'সমান = মুখ্য যোগফল', 'value' => $mny($sum_carry), 'cls' => 'hi'],
    ['key' => 'expense', 'label' => $period_lbl . ' খরচ', 'value' => $sgn($stmt_exp_grand, '-'), 'cls' => 'neg'],
    ['key' => 'fund', 'label' => $period_lbl . ' সর্বমোট এমাউন্ট (নিট ফান্ড)', 'value' => $mny($stmt_derived['fund_net'] ?? 0), 'cls' => 'fund'],
];
$step_no = 5;
foreach (($stmt_partner_fund['rows'] ?? []) as $pf) {
    $step_no++;
    $flow[] = [
        'key' => 'partner' . $step_no,
        'label' => (string)($pf['name'] ?? 'পার্টনার') . ' ব্যালেন্স',
        'value' => $mny($pf['fund'] ?? 0),
        'cls' => 'partner',
    ];
}
?>
<div class="psp-flow-stack" role="list" aria-label="পার্টনার হিসাব সারসংক্ষেপ">
<?php foreach ($flow as $i => $box):
    $n = $i + 1;
    $hi = in_array($box['cls'], ['hi', 'fund'], true);
    ?>
    <div class="psp-flow-box<?php echo $hi ? ' hi' : ''; ?><?php echo $box['cls'] !== '' ? ' tone-' . $h($box['cls']) : ''; ?> key-<?php echo $h($box['key']); ?>" role="listitem">
        <span class="psp-flow-n"><?php echo $h($bn($n)); ?></span>
        <div class="psp-flow-main">
            <span class="psp-flow-k"><?php echo $h($box['label']); ?></span>
            <span class="psp-flow-v"><?php echo $h($box['value']); ?></span>
        </div>
    </div>
<?php endforeach; ?>
</div>
<?php if (!empty($psp_flow_ledger) && !empty($stmt_derived['ledger_balance'])): ?>
<p class="psp-flow-ledger" data-psp-share-omit><?php echo $h($mny($stmt_derived['ledger_balance'])); ?> <span>বইয়ের ব্যালেন্স (উত্তোলন ও সমন্বয়সহ)</span></p>
<?php endif; ?>