<?php
declare(strict_types=1);

/**
 * @return array{0: string, 1: bool, 2: ?string} flash, flashOk, redirect
 */
function ame_biz_loan_handle_post(mysqli $db, int $userId): array
{
    $flash = '';
    $flashOk = false;
    $redirect = null;
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        return [$flash, $flashOk, $redirect];
    }
    csrf_verify();
    $act = (string)($_POST['act'] ?? '');
    try {
        if ($act === 'create') {
            $newId = ame_biz_loan_create($db, $_POST, $userId);
            $flash = 'ঋণ যোগ হয়েছে। টাকা নির্বাচিত অ্যাকাউন্টে জমা হয়েছে।';
            $flashOk = true;
            $redirect = 'room.php?loan=' . $newId;
        } elseif ($act === 'meta') {
            ame_biz_loan_update_meta($db, (int)($_POST['loan_id'] ?? 0), $_POST);
            $flash = 'ঋণের তথ্য সেভ হয়েছে।';
            $flashOk = true;
            $redirect = 'room.php?loan=' . (int)($_POST['loan_id'] ?? 0);
        } elseif ($act === 'pay') {
            $lid = (int)($_POST['loan_id'] ?? 0);
            ame_biz_loan_pay($db, $lid, $_POST, $userId);
            $flash = (string)($_POST['kind'] ?? '') === 'savings_out'
                ? 'সঞ্চয় ফেরত নেওয়া হয়েছে।'
                : 'পেমেন্ট হয়েছে।';
            $flashOk = true;
            $redirect = 'room.php?loan=' . $lid . '#blPayBox';
        } elseif ($act === 'topup') {
            $lid = (int)($_POST['loan_id'] ?? 0);
            $before = ame_biz_loan_row($db, $lid);
            $wasPaid = $before && ((string)$before['status'] === 'paid' || ame_biz_loan_remaining($before) <= 0.009);
            ame_biz_loan_topup($db, $lid, $_POST, $userId);
            $flash = $wasPaid
                ? 'টপ-আপ ঋণ জমা হয়েছে। মোট আসল ও বাকি বেড়েছে, ঋণ আবার চলমান হয়েছে, টাকা নির্বাচিত অ্যাকাউন্টে ঢুকেছে।'
                : 'টপ-আপ ঋণ জমা হয়েছে। মোট আসল ও বাকি বেড়েছে, টাকা নির্বাচিত অ্যাকাউন্টে ঢুকেছে।';
            $flashOk = true;
            $redirect = 'room.php?loan=' . $lid . '#blBook';
        } elseif ($act === 'topup_edit') {
            $lid = (int)($_POST['loan_id'] ?? 0);
            ame_biz_loan_topup_edit($db, $lid, $_POST, $userId);
            $flash = 'টপ-আপ আপডেট হয়েছে। তারিখ, টাকা, অ্যাকাউন্ট ও ঋণের হিসাব নতুন করে মিলানো হয়েছে।';
            $flashOk = true;
            $redirect = 'room.php?loan=' . $lid . '#blBook';
        } elseif ($act === 'void') {
            ame_biz_loan_void($db, (int)($_POST['txn_id'] ?? 0), $userId);
            $flash = 'এন্ট্রি বাতিল হয়েছে।';
            $flashOk = true;
            $redirect = 'room.php?loan=' . (int)($_POST['loan_id'] ?? 0) . '#blBook';
        } elseif ($act === 'delete') {
            $lid = (int)($_POST['loan_id'] ?? 0);
            ame_biz_loan_delete_loan($db, $lid, $userId);
            $flash = 'ডুপ্লিকেট ঋণ মুছে ফেলা হয়েছে।';
            $flashOk = true;
            $redirect = 'desk.php';
        }
    } catch (Throwable $e) {
        $flash = $e->getMessage();
        if ($act === 'pay' || $act === 'void' || $act === 'meta' || $act === 'topup' || $act === 'topup_edit') {
            $redirect = 'room.php?loan=' . (int)($_POST['loan_id'] ?? 0);
        } elseif ($act === 'delete') {
            $redirect = 'desk.php';
        }
    }

    return [$flash, $flashOk, $redirect];
}