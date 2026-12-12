<?php


/**
 * US10-02 – Xử lý nhận từ khóa và điều kiện lọc giao dịch.
 *
 * 3 chế độ gọi:
 *  1. Truy cập trực tiếp search_process.php?api=1[&keyword=&type=&...] -> JSON.
 *  2. Truy cập trực tiếp search_process.php (không api) -> chuyển hướng search.php
 *     (kèm lại QUERY_STRING nếu có).
 *  3. Được search.php nhúng bằng require_once -> giữ sẵn các biến
 *     $transactions, $categories, $filters, $hasActiveFilter, $errorMessage.
 *
 *
 */


// Chặn người dùng chưa đăng nhập.
require_once __DIR__ . '/../includes/auth_guard.php';
requireLogin('../auth/login.php');


require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/val_transaction_filter.php';
require_once __DIR__ . '/../models/transaction_search_model.php';


$userId = getCurrentUserId();


// 1. Nhận và kiểm tra điều kiện tìm kiếm/lọc từ $_GET.
$errorMessage = validateTransactionFilter($_GET);
$filters = normalizeTransactionFilter($_GET);


// 2. Có đang bật bộ lọc hay không (dùng cho giao diện trang search.php).
$hasActiveFilter = ($filters['keyword'] !== ''
    || $filters['type'] !== ''
    || $filters['category_id'] > 0
    || $filters['date_from'] !== ''
    || $filters['date_to'] !== '');


// 3. Danh mục cho bộ lọc.
$categories = getFilterCategoriesByUser($pdo, $userId);


// 4. Chỉ tìm kiếm khi điều kiện hợp lệ.
if ($errorMessage === '') {
    $transactions = searchTransactionsByUser($pdo, $userId, $filters);
} else {
    $transactions = [];
}


// ---------------------------------------------------------------------------
// Truy cập TRỰC TIẾP file này (không phải search.php nhúng).
// ---------------------------------------------------------------------------
$isDirectAccess = (basename($_SERVER['SCRIPT_FILENAME'] ?? '') === 'search_process.php');


if ($isDirectAccess) {
    // Chế độ 1: API JSON.
    if (($_GET['api'] ?? '') === '1') {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(
            [
                'status' => $errorMessage === '' ? 'success' : 'error',
                'message' => $errorMessage,
                'filters' => $filters,
                'total' => count($transactions),
                'data' => $transactions,
            ],
            JSON_UNESCAPED_UNICODE
        );
        exit;
    }


    // Chế độ 2: truy cập thường bằng trình duyệt -> về trang tìm kiếm
    // (giữ nguyên chuỗi truy vấn nếu có).
    $queryString = $_SERVER['QUERY_STRING'] ?? '';
    $location = 'search.php';
    if ($queryString !== '') {
        $location .= '?' . $queryString;
    }
    header('Location: ' . $location);
    exit;
}


// Chế độ 3: được search.php nhúng -> các biến đã sẵn sàng, không xuất gì thêm.


