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

/** সেটিংসের ১২% অটো ছাড় চালু কিনা — কাস্টমার স্ট্যাটাস বদলায় না। */
function ame_pos_twelve_discount_on(mysqli $db): bool
{
    $res = @$db->query('SELECT pos_discount_auto FROM invoice_settings WHERE id = 1 LIMIT 1');
    if (!($res instanceof mysqli_result)) {
        return false;
    }
    $row = $res->fetch_assoc() ?: [];
    $res->free();
    return !empty($row['pos_discount_auto']);
}

/** ডাটাবেসের আসল পাইকারি স্ট্যাটাস — সুইচ এটা বদলায় না। */
function ame_customer_always_wholesale(mysqli $db, int $customer_id): bool
{
    if ($customer_id <= 0 || !ame_customer_wholesale_col_ready($db)) {
        return false;
    }
    $stmt = @$db->prepare('SELECT always_wholesale FROM customers WHERE id = ? LIMIT 1');
    if (!$stmt) {
        return false;
    }
    $stmt->bind_param('i', $customer_id);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    return !empty($row['always_wholesale']);
}

/** পাইকারি কাস্টমারের ক্যাটালগ দাম বিক্রয়ে জোর করে বসবে। */
function ame_customer_forces_catalog_price(mysqli $db, int $customer_id): bool
{
    return ame_customer_always_wholesale($db, $customer_id);
}

/**
 * বিক্রয়ের কার্যকর প্রাইস মোড।
 * ১২% ছাড় চালু থাকলে পাইকারি কাস্টমারও খুচরা রেট পায়; স্ট্যাটাস অপরিবর্তিত থাকে।
 */
function ame_customer_forced_price_mode(mysqli $db, int $customer_id): string
{
    if (!ame_customer_always_wholesale($db, $customer_id)) {
        return 'retail';
    }
    return ame_pos_twelve_discount_on($db) ? 'retail' : 'wholesale';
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