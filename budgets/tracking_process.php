<?php


/**
 * US18-02 – Lấy thông tin ngân sách và số tiền đã chi (xử lý + xuất dữ liệu).
 * http://localhost/He_thong_quan_ly_chi_tieu_ca_nha_gia_dinh_nhom_03
/budgets/tracking_process.php
 *
 * 3 chế độ gọi:
 *  1. ?api=1          -> xuất JSON (status/message/filters/summary/total/data) rồi exit.
 *  2. Truy cập trực tiếp qua trình duyệt, không có api=1
 *     (basename($_SERVER['SCRIPT_FILENAME']) === 'tracking_process.php')
 *     -> chuyển hướng về tracking.php (kèm lại QUERY_STRING nếu có).
 *  3. Được budgets/tracking.php nhúng bằng require_once
 *     -> giữ sẵn $trackingItems, $summary, $filters, $membership, $errorMessage
 *     cho trang giao diện sử dụng.
 *
 * Không có: cảnh báo vượt ngân sách (US19), biểu đồ/báo cáo (US20-US22).
 *
 * Phụ thuộc (đã tồn tại):
 * - includes/auth_guard.php (US02), config/db.php
 * - includes/val_budget_tracking.php (US18-03)
 * - models/budget_tracking_model.php (US18-06)
 */


// Chặn người dùng chưa đăng nhập.
require_once __DIR__ . '/../includes/auth_guard.php';
requireLogin('../auth/login.php');


require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/val_budget_tracking.php';
require_once __DIR__ . '/../models/budget_tracking_model.php';


$userId = getCurrentUserId();


// Thông tin nhóm gia đình (false nếu chưa thuộc nhóm nào).
$membership = getTrackingFamilyMembershipByUser($pdo, $userId);


// Tham số theo dõi từ GET.
$rawScope = $_GET['scope'] ?? 'all';
$rawMonth = $_GET['month'] ?? (int) date('n');
$rawYear = $_GET['year'] ?? (int) date('Y');


$errorMessage = validateBudgetTrackingParams($rawScope, $rawMonth, $rawYear);
$filters = normalizeBudgetTrackingParams([
    'scope' => $rawScope,
    'month' => $rawMonth,
    'year' => $rawYear,
]);


// ---------------------------------------------------------------------------
// Dữ liệu theo dõi
// ---------------------------------------------------------------------------
$trackingItems = [];


if ($errorMessage === '') {
    // --- Ngân sách cá nhân ---
    if ($filters['scope'] === 'all' || $filters['scope'] === 'personal') {
        $personalBudgets = getPersonalBudgetsForTracking(
            $pdo,
            $userId,
            $filters['month'],
            $filters['year']
        );


        foreach ($personalBudgets as $b) {
            $spent = getPersonalExpenseTotalByCategoryPeriod(
                $pdo,
                $userId,
                (int) $b['category_id'],
                $filters['month'],
                $filters['year']
            );
            $usage = calculateBudgetUsage($b['amount_limit'], $spent);


            $trackingItems[] = array_merge([
                'scope' => 'personal',
                'id' => (int) $b['id'],
                'category_id' => (int) $b['category_id'],
                'category_name' => $b['category_name'],
                'month' => (int) $b['month'],
                'year' => (int) $b['year'],
            ], $usage);
        }
    }


    // --- Ngân sách gia đình (chỉ khi đã thuộc nhóm) ---
    if (($filters['scope'] === 'all' || $filters['scope'] === 'family')
        && $membership !== false
    ) {
        $familyBudgets = getFamilyBudgetsForTracking(
            $pdo,
            (int) $membership['family_id'],
            $filters['month'],
            $filters['year']
        );


        foreach ($familyBudgets as $b) {
            $spent = getFamilyExpenseTotalByCategoryPeriod(
                $pdo,
                (int) $membership['family_id'],
                (int) $b['category_id'],
                $filters['month'],
                $filters['year']
            );
            $usage = calculateBudgetUsage($b['amount_limit'], $spent);


            $trackingItems[] = array_merge([
                'scope' => 'family',
                'id' => (int) $b['id'],
                'category_id' => (int) $b['category_id'],
                'category_name' => $b['category_name'],
                'month' => (int) $b['month'],
                'year' => (int) $b['year'],
            ], $usage);
        }
    }
}


// Tổng hợp kỳ theo dõi.
$summary = calculateBudgetTrackingSummary($trackingItems);


// ---------------------------------------------------------------------------
// Chế độ 1: API JSON (?api=1)
// ---------------------------------------------------------------------------
if (($_GET['api'] ?? '') === '1') {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(
        [
            'status' => ($errorMessage === '') ? 'success' : 'error',
            'message' => $errorMessage,
            'filters' => $filters,
            'summary' => $summary,
            'total' => count($trackingItems),
            'data' => $trackingItems,
        ],
        JSON_UNESCAPED_UNICODE
    );
    exit;
}


// ---------------------------------------------------------------------------
// Chế độ 2: truy cập trực tiếp qua trình duyệt -> chuyển hướng về tracking.php
// (Khi được tracking.php require_once thì SCRIPT_FILENAME = tracking.php -> bỏ qua.)
// ---------------------------------------------------------------------------
if (basename((string) ($_SERVER['SCRIPT_FILENAME'] ?? '')) === 'tracking_process.php') {
    $queryString = (string) ($_SERVER['QUERY_STRING'] ?? '');
    $location = 'tracking.php';
    if ($queryString !== '') {
        $location .= '?' . $queryString;
    }
    header('Location: ' . $location);
    exit;
}


// ---------------------------------------------------------------------------
// Chế độ 3: được nhúng bởi tracking.php -> giữ biến cho trang giao diện.
// ($trackingItems, $summary, $filters, $membership, $errorMessage)
// ---------------------------------------------------------------------------
