<?php
require_once '../../includes/config.php';
require_once '../../includes/supplier_functions.php';
require_once '../customers/customer_identity.php';

require_post();
csrf_verify();
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = clean_input($_POST['name']);
    $phone = clean_input($_POST['phone']);
    $address = clean_input($_POST['address']);
    $exceptCust = function_exists('ame_customer_except_for_supplier_phone')
        ? ame_customer_except_for_supplier_phone($db, (string)$phone, 0)
        : 0;
    $taken = ame_customer_identity_taken($db, '', (string)$phone, '', $exceptCust, 0);
    if ($taken !== null) {
        if (session_status() === PHP_SESSION_ACTIVE) {
            $_SESSION['ame_sup_error'] = $taken;
        }
        redirect('list.php');
    }
    $stmt = $db->prepare("INSERT INTO suppliers (name, phone, address) VALUES (?, ?, ?)");
    $stmt->bind_param("sss", $name, $phone, $address);
    if ($stmt->execute()) {
        $newId = (int)$stmt->insert_id;
        if ($newId > 0 && function_exists('ame_supplier_link_matching_customer')) {
            require_once '../../includes/supplier_functions.php';
            ame_supplier_link_matching_customer($db, $newId, (string)$phone, (string)$name);
        }
        redirect('list.php');
    }
}
?>