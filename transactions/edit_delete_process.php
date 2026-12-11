<?php


/**
 * US08-02 – Xử lý yêu cầu cập nhật và xóa giao dịch.
 * Chỉ nhận POST từ form trong includes/form_transaction_edit.php:
 *   - action=update  -> kiểm tra dữ liệu -> updateTransactionByUser()
 *   - action=delete  -> deleteTransactionByUser()
 *
 *
 */


// Chặn người dùng chưa đăng nhập.
require_once __DIR__ . '/../includes/auth_guard.php';
requireLogin('../auth/login.php');


// Chỉ xử lý phương thức POST.
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    header('Location: list.php');
    exit;
}


require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/val_transaction_edit.php';
require_once __DIR__ . '/../models/transaction_update_delete_model.php';


$userId = getCurrentUserId();
$action = trim($_POST['action'] ?? '');
$transactionId = (int) ($_POST['transaction_id'] ?? 0);


// Kiểm tra giao dịch tồn tại và quyền sở hữu.
$existingTransaction = getTransactionByIdAndUser($pdo, $transactionId, $userId);
$ownerError = validateTransactionOwnership($existingTransaction, $userId);
if ($ownerError !== '') {
    header('Location: list.php?error=' . urlencode($ownerError));
    exit;
}


// ---------------------------------------------------------------------------
// Hành động 1: cập nhật giao dịch.
// ---------------------------------------------------------------------------
if ($action === 'update') {
    $categoryId = (int) ($_POST['category_id'] ?? 0);
    $amount = trim($_POST['amount'] ?? '');
    $transactionDate = trim($_POST['transaction_date'] ?? '');
    $note = trim($_POST['note'] ?? '');


    // Kiểm tra dữ liệu biểu mẫu sửa giao dịch.
    $editError = validateTransactionEdit($transactionId, $amount, $categoryId, $transactionDate, $note);
    if ($editError !== '') {
        header('Location: edit.php?id=' . $transactionId . '&error=' . urlencode($editError));
        exit;
    }


    // Danh mục phải đúng loại giao dịch (income/expense) của bản ghi hiện tại.
    if (!isCategoryValidForType($pdo, $categoryId, $userId, $existingTransaction['type'])) {
        header('Location: edit.php?id=' . $transactionId . '&error='
            . urlencode('Vui lòng chọn danh mục hợp lệ cho loại giao dịch này'));
        exit;
    }


    $updated = updateTransactionByUser(
        $pdo,
        $transactionId,
        $userId,
        $categoryId,
        (float) $amount,
        $transactionDate,
        $note
    );


    if ($updated) {
        header('Location: edit.php?id=' . $transactionId . '&success='
            . urlencode('Cập nhật giao dịch thành công'));
        exit;
    }


    header('Location: edit.php?id=' . $transactionId . '&error='
        . urlencode('Không thể cập nhật giao dịch'));
    exit;
}


// ---------------------------------------------------------------------------
// Hành động 2: xóa giao dịch.
// ---------------------------------------------------------------------------
if ($action === 'delete') {
    $deleted = deleteTransactionByUser($pdo, $transactionId, $userId);


    if ($deleted) {
        header('Location: list.php?success=' . urlencode('Xóa giao dịch thành công'));
        exit;
    }


    header('Location: edit.php?id=' . $transactionId . '&error='
        . urlencode('Không thể xóa giao dịch'));
    exit;
}


// Hành động không hợp lệ.
header('Location: list.php?error=' . urlencode('Yêu cầu không hợp lệ'));
exit;


