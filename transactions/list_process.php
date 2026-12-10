<?php


/**
 * US07-02 – Xử lý nhận yêu cầu và lấy dữ liệu danh sách giao dịch.
 *
 * 3 chế độ gọi:
 *  1. Truy cập trực tiếp list_process.php?api=1[&page=&limit=] -> JSON (dữ liệu + phân trang).
 *  2. Truy cập trực tiếp list_process.php (không api) -> chuyển hướng về list.php.
 *  3. Được list.php nhúng bằng require_once -> giữ sẵn các biến
 *     $transactions, $totalTransactions, $totalPages, $currentPage, $errorMessage.
 *
 * 
 */


// Chặn người dùng chưa đăng nhập.
require_once __DIR__ . '/../includes/auth_guard.php';
requireLogin('../auth/login.php');


require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/val_transaction_list.php';
require_once __DIR__ . '/../models/transaction_list_model.php';


$userId = getCurrentUserId();


// 1. Kiểm tra quyền truy cập danh sách giao dịch.
$accessError = validateTransactionListAccess($userId);
if ($accessError !== '') {
    header('Location: ../auth/login.php?error=' . urlencode($accessError));
    exit;
}


// 2. Tham số phân trang: kiểm tra rồi chuẩn hóa về giá trị an toàn.
$rawPage = $_GET['page'] ?? 1;
$rawLimit = $_GET['limit'] ?? 20;


$errorMessage = validateTransactionListParams($rawPage, $rawLimit);
$pagination = normalizeListPagination($rawPage, $rawLimit);


// 3. Lấy dữ liệu danh sách và tính phân trang.
$totalTransactions = countTransactionsByUser($pdo, $userId);
$totalPages = max(1, (int) ceil($totalTransactions / $pagination['limit']));
$transactions = getTransactionsByUser($pdo, $userId, $pagination['limit'], $pagination['offset']);
$currentPage = $pagination['page'];


// ---------------------------------------------------------------------------
// Truy cập TRỰC TIẾP file này (không phải list.php nhúng).
// ---------------------------------------------------------------------------
$isDirectAccess = (basename($_SERVER['SCRIPT_FILENAME'] ?? '') === 'list_process.php');


if ($isDirectAccess) {
    // Chế độ 1: API JSON.
    if (($_GET['api'] ?? '') === '1') {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(
            [
                'status' => 'success',
                'data' => $transactions,
                'pagination' => [
                    'page' => $pagination['page'],
                    'limit' => $pagination['limit'],
                    'total' => $totalTransactions,
                    'total_pages' => $totalPages,
                ],
            ],
            JSON_UNESCAPED_UNICODE
        );
        exit;
    }


    // Chế độ 2: truy cập thường bằng trình duyệt -> về trang danh sách.
    header('Location: list.php');
    exit;
}


// Chế 3: được list.php nhúng -> các biến đã sẵn sàng, không xuất gì thêm.



