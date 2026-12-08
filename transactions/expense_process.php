<?php


/**
 * US06-02 – Xử lý tạo giao dịch chi tiêu (chỉ nhận POST).
 *
 * Luồng: requireLogin -> chặn GET -> validate -> kiểm tra danh mục hợp lệ
 *        -> createExpenseTransaction -> chuyển hướng add_expense.php?success=... (hoặc ?error=...)
 *        
 */


// Chặn người dùng chưa đăng nhập.
require_once __DIR__ . '/../includes/auth_guard.php';
requireLogin('../auth/login.php');


// Chỉ xử lý POST; truy cập trực tiếp bằng GET thì quay về trang thêm chi tiêu.
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Location: add_expense.php');
    exit;
}


require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/val_expense.php';
require_once __DIR__ . '/../models/expense_model.php';


// Nhận dữ liệu từ $_POST (đã trim).
$userId = getCurrentUserId();
$categoryId = (int) ($_POST['category_id'] ?? 0);
$amount = trim($_POST['amount'] ?? '');
$transactionDate = trim($_POST['transaction_date'] ?? '');
$note = trim($_POST['note'] ?? '');


// 1. Kiểm tra dữ liệu đầu vào.
$error = validateExpense($amount, $categoryId, $transactionDate, $note);
if ($error !== '') {
    header('Location: add_expense.php?error=' . urlencode($error));
    exit;
}


// 2. Kiểm tra danh mục chi tiêu hợp lệ (thuộc hệ thống hoặc của người dùng).
if (!isValidExpenseCategory($pdo, $categoryId, $userId)) {
    header('Location: add_expense.php?error=' . urlencode('Danh mục chi tiêu không tồn tại hoặc không hợp lệ'));
    exit;
}


// 3. Lưu giao dịch chi tiêu.
if (!createExpenseTransaction($pdo, $userId, $categoryId, (float) $amount, $transactionDate, $note)) {
    header('Location: add_expense.php?error=' . urlencode('Thêm khoản chi tiêu thất bại, vui lòng thử lại.'));
    exit;
}


// 4. Thành công -> chuyển hướng về chính trang thêm kèm thông báo.
header('Location: add_expense.php?success=' . urlencode('Thêm khoản chi tiêu thành công'));
exit;



