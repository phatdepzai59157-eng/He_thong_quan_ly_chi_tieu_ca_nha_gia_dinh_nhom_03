<?php


/**
 * US21-02 – Lấy dữ liệu biểu đồ chi tiêu theo danh mục (xử lý + xuất dữ liệu).
 * http://localhost/He_thong_quan_ly_chi_tieu_ca_nha_gia_dinh_nhom_03/reports/category_chart_process.php
 *
 * 3 chế độ gọi:
 *  1. ?api=1          -> xuất JSON (status/message/filters/period_label/
 *     has_family/chart_data) rồi exit.
 *  2. Truy cập trực tiếp qua trình duyệt, không có api=1
 *     (basename($_SERVER['SCRIPT_FILENAME']) === 'category_chart_process.php')
 *     -> chuyển hướng về category_chart.php (kèm lại QUERY_STRING nếu có).
 *  3. Được reports/category_chart.php nhúng bằng require_once
 *     -> giữ sẵn $chartData, $filters, $periodLabel, $membership,
 *        $errorMessage cho trang giao diện sử dụng.
 *
 * Không có: báo cáo tháng (US22), tổng thu/chi/số dư dashboard (US20),
 * bảng cảnh báo ngân sách (US19).
 *
 * Phụ thuộc (đã tồn tại):
 * - includes/auth_guard.php (US02), config/db.php
 * - includes/val_category_chart.php (US21-03)
 * - models/category_chart_model.php (US21-06)
 */


// Chặn người dùng chưa đăng nhập.
require_once __DIR__ . '/../includes/auth_guard.php';
requireLogin('../auth/login.php');


require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/val_category_chart.php';
require_once __DIR__ . '/../models/category_chart_model.php';


$userId = getCurrentUserId();


// Thông tin nhóm gia đình (false nếu chưa thuộc nhóm nào).
$membership = getChartFamilyMembershipByUser($pdo, $userId);


// Tham số biểu đồ từ GET.
$rawScope = $_GET['scope'] ?? 'personal';
$rawMonth = $_GET['month'] ?? (int) date('n');
$rawYear = $_GET['year'] ?? (int) date('Y');
$rawChartType = $_GET['chart_type'] ?? 'doughnut';


$errorMessage = validateCategoryChartParams($rawScope, $rawMonth, $rawYear, $rawChartType);
$filters = normalizeCategoryChartParams([
    'scope' => $rawScope,
    'month' => $rawMonth,
    'year' => $rawYear,
    'chart_type' => $rawChartType,
]);


// Nhãn kỳ thống kê.
$periodLabel = sprintf('Tháng %02d/%04d', $filters['month'], $filters['year']);


// Giá trị mặc định an toàn.
$chartData = buildCategoryChartData([]);


// Lấy dữ liệu theo phạm vi (chỉ khi tham số hợp lệ).
if ($errorMessage === '') {
    if ($filters['scope'] === 'personal') {
        $rows = getPersonalExpenseTotalsByCategory(
            $pdo,
            $userId,
            $filters['month'],
            $filters['year']
        );
        $chartData = buildCategoryChartData($rows);
    } elseif ($filters['scope'] === 'family' && $membership !== false) {
        $rows = getFamilyExpenseTotalsByCategory(
            $pdo,
            (int) $membership['family_id'],
            $filters['month'],
            $filters['year']
        );
        $chartData = buildCategoryChartData($rows);
    }
}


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
            'period_label' => $periodLabel,
            'has_family' => ($membership !== false),
            'chart_data' => $chartData,
        ],
        JSON_UNESCAPED_UNICODE
    );
    exit;
}


// ---------------------------------------------------------------------------
// Chế độ 2: truy cập trực tiếp qua trình duyệt -> chuyển hướng về category_chart.php
// (Khi được reports/category_chart.php require_once thì SCRIPT_FILENAME =
// category_chart.php.)
// ---------------------------------------------------------------------------
if (basename((string) ($_SERVER['SCRIPT_FILENAME'] ?? '')) === 'category_chart_process.php') {
    $queryString = (string) ($_SERVER['QUERY_STRING'] ?? '');
    $location = 'category_chart.php';
    if ($queryString !== '') {
        $location .= '?' . $queryString;
    }
    header('Location: ' . $location);
    exit;
}


// ---------------------------------------------------------------------------
// Chế độ 3: được nhúng bởi reports/category_chart.php -> giữ biến cho trang.
// ($chartData, $filters, $periodLabel, $membership, $errorMessage)
// ---------------------------------------------------------------------------
