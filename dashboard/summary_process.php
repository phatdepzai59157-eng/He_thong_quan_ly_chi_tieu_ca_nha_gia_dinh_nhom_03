<?php


/**
 * US20-02 – Lấy dữ liệu thống kê tài chính tổng quan (xử lý + xuất dữ liệu).
 * http://localhost/He_thong_quan_ly_chi_tieu_ca_nha_gia_dinh_nhom_03
/dashboard/summary_process.php
 *
 * 3 chế độ gọi:
 *  1. ?api=1          -> xuất JSON (status/message/filters/period_label/
 *     has_family/summary/sql_totals) rồi exit.
 *  2. Truy cập trực tiếp qua trình duyệt, không có api=1
 *     (basename($_SERVER['SCRIPT_FILENAME']) === 'summary_process.php')
 *     -> chuyển hướng về index.php (kèm lại QUERY_STRING nếu có).
 *  3. Được dashboard/index.php nhúng bằng require_once
 *     -> giữ sẵn $summary, $sqlTotals, $filters, $periodLabel, $membership,
 *        $errorMessage, $transactions cho trang giao diện sử dụng.
 *
 * Không có: biểu đồ danh mục (US21), báo cáo tháng chi tiết (US22),
 * bảng cảnh báo ngân sách (US19).
 *
 * Phụ thuộc (đã tồn tại):
 * - includes/auth_guard.php (US02), config/db.php
 * - includes/val_finance_summary.php (US20-03)
 * - models/finance_summary_model.php (US20-06)
 */


// Chặn người dùng chưa đăng nhập.
require_once __DIR__ . '/../includes/auth_guard.php';
requireLogin('../auth/login.php');


require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/val_finance_summary.php';
require_once __DIR__ . '/../models/finance_summary_model.php';


$userId = getCurrentUserId();


// Thông tin nhóm gia đình (false nếu chưa thuộc nhóm nào).
$membership = getSummaryFamilyMembershipByUser($pdo, $userId);


// Tham số thống kê từ GET.
$rawScope = $_GET['scope'] ?? 'personal';
$rawPeriod = $_GET['period'] ?? 'month';
$rawMonth = $_GET['month'] ?? (int) date('n');
$rawYear = $_GET['year'] ?? (int) date('Y');


$errorMessage = validateFinanceSummaryParams($rawScope, $rawPeriod, $rawMonth, $rawYear);
$filters = normalizeFinanceSummaryParams([
    'scope' => $rawScope,
    'period' => $rawPeriod,
    'month' => $rawMonth,
    'year' => $rawYear,
]);


// Nhãn kỳ thống kê.
if ($filters['period'] === 'month') {
    $periodLabel = sprintf('Tháng %02d/%04d', $filters['month'], $filters['year']);
} elseif ($filters['period'] === 'year') {
    $periodLabel = sprintf('Năm %04d', $filters['year']);
} else {
    $periodLabel = 'Toàn bộ thời gian';
}


// Giá trị mặc định an toàn.
$transactions = [];
$summary = calculateFinanceSummary([]);
$sqlTotals = [
    'total_income' => 0.0,
    'total_expense' => 0.0,
    'income_count' => 0,
    'expense_count' => 0,
    'transaction_count' => 0,
];


// Lấy dữ liệu theo phạm vi (chỉ khi tham số hợp lệ).
if ($errorMessage === '') {
    if ($filters['scope'] === 'personal') {
        $transactions = getPersonalTransactionsForSummary(
            $pdo,
            $userId,
            $filters['period'],
            $filters['month'],
            $filters['year']
        );
        $sqlTotals = getPersonalSummaryTotalsFromSql(
            $pdo,
            $userId,
            $filters['period'],
            $filters['month'],
            $filters['year']
        );
        $summary = calculateFinanceSummary($transactions);
    } elseif ($filters['scope'] === 'family' && $membership !== false) {
        $familyId = (int) $membership['family_id'];
        $transactions = getFamilyTransactionsForSummary(
            $pdo,
            $familyId,
            $filters['period'],
            $filters['month'],
            $filters['year']
        );
        $sqlTotals = getFamilySummaryTotalsFromSql(
            $pdo,
            $familyId,
            $filters['period'],
            $filters['month'],
            $filters['year']
        );
        $summary = calculateFinanceSummary($transactions);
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
            'summary' => $summary,
            'sql_totals' => $sqlTotals,
        ],
        JSON_UNESCAPED_UNICODE
    );
    exit;
}


// ---------------------------------------------------------------------------
// Chế độ 2: truy cập trực tiếp qua trình duyệt -> chuyển hướng về index.php
// (Khi được dashboard/index.php require_once thì SCRIPT_FILENAME = index.php.)
// ---------------------------------------------------------------------------
if (basename((string) ($_SERVER['SCRIPT_FILENAME'] ?? '')) === 'summary_process.php') {
    $queryString = (string) ($_SERVER['QUERY_STRING'] ?? '');
    $location = 'index.php';
    if ($queryString !== '') {
        $location .= '?' . $queryString;
    }
    header('Location: ' . $location);
    exit;
}


// ---------------------------------------------------------------------------
// Chế độ 3: được nhúng bởi dashboard/index.php -> giữ biến cho trang giao diện.
// ($summary, $sqlTotals, $filters, $periodLabel, $membership, $errorMessage,
//  $transactions)
// ---------------------------------------------------------------------------
