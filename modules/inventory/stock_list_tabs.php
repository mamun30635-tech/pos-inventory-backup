<?php
$ame_stock_tab = $ame_stock_tab ?? 'short';
$ame_stock_tab_en = function_exists('current_lang') && current_lang() === 'en';
$ame_stock_tabs = [
    'short' => [
        'href' => '/modules/inventory/restock_invoice.php',
        'label' => $ame_stock_tab_en ? 'Product Short List' : 'প্রোডাক্ট শর্ট লিস্ট',
    ],
    'stock' => [
        'href' => '/modules/inventory/product_stock_list.php',
        'label' => $ame_stock_tab_en ? 'Product Stock List' : 'প্রোডাক্ট স্টক লিস্ট',
    ],
];
?>
<nav class="ame-stock-tabs no-print" aria-label="<?php echo $ame_stock_tab_en ? 'Product lists' : 'পণ্যের তালিকা'; ?>">
    <?php foreach ($ame_stock_tabs as $ame_stock_tab_key => $ame_stock_tab_item): ?>
        <a
            href="<?php echo htmlspecialchars($ame_stock_tab_item['href'], ENT_QUOTES, 'UTF-8'); ?>"
            class="ame-stock-tab<?php echo $ame_stock_tab === $ame_stock_tab_key ? ' is-on' : ''; ?>"
            <?php echo $ame_stock_tab === $ame_stock_tab_key ? 'aria-current="page"' : ''; ?>
        ><?php echo htmlspecialchars($ame_stock_tab_item['label'], ENT_QUOTES, 'UTF-8'); ?></a>
    <?php endforeach; ?>
</nav>
