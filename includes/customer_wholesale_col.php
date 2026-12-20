<?php
/**
 * POS party search — always_wholesale কলাম (পুরো customer_schema ছাড়া)।
 */
function ame_customer_wholesale_col_ready(mysqli $db): bool
{
    static $ready = null;
    if ($ready !== null) {
        return $ready;
    }
    $res = @$db->query("SHOW COLUMNS FROM customers LIKE 'always_wholesale'");
    if ($res && $res->num_rows > 0) {
        $ready = true;
        return true;
    }
    @$db->query('ALTER TABLE customers ADD COLUMN always_wholesale TINYINT(1) NOT NULL DEFAULT 0');
    $res2 = @$db->query("SHOW COLUMNS FROM customers LIKE 'always_wholesale'");
    $ready = $res2 && $res2->num_rows > 0;
    return $ready;
}

/** পাইকারি যুক্ত কাস্টমার — বিক্রয়ে পাইকারি দাম। */
function ame_customer_forced_price_mode(mysqli $db, int $customer_id): string
{
    if ($customer_id <= 0 || !ame_customer_wholesale_col_ready($db)) {
        return 'retail';
    }
    $stmt = @$db->prepare('SELECT always_wholesale FROM customers WHERE id = ? LIMIT 1');
    if (!$stmt) {
        return 'retail';
    }
    $stmt->bind_param('i', $customer_id);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    return !empty($row['always_wholesale']) ? 'wholesale' : 'retail';
}

function ame_product_unit_price_for_mode(array $product, string $mode): float
{
    $retail = (float)($product['sale_price'] ?? 0);
    if ($mode === 'wholesale') {
        $p = (float)($product['wholesale_price'] ?? 0);
        return $p > 0 ? $p : $retail;
    }
    if ($mode === 'dealer') {
        $p = (float)($product['dealer_price'] ?? 0);
        return $p > 0 ? $p : $retail;
    }
    return $retail;
}