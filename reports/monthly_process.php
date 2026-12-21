<?php


/**
 * US22-02 – Lấy báo cáo thu chi theo tháng và năm (xử lý + xuất dữ liệu).
 * http://localhost/He_thong_quan_ly_chi_tieu_ca_nha_gia_dinh_nhom_03
/reports/monthly_process.php
 *
 * 3 chế độ gọi:
 *  1. ?api=1          -> xuất JSON (status/message/filters/period_label/
 *     previous_period_label/has_family/report/previous_report/comparison/
 *     top_expenses) rồi exit.
 *  2. Truy cập trực tiếp qua trình duyệt, không có api=1
 *     (basename($_SERVER['SCRIPT_FILENAME']) === 'monthly_process.php')
 *     -> chuyển hướng về monthly.php (kèm lại QUERY_STRING nếu có).
 *  3. Được reports/monthly.php nhúng bằng require_once
 *     -> giữ sẵn $report, $previousReport, $monthComparison, $topExpenses,
 *        $filters, $periodLabel, $previousPeriodLabel, $membership,
 *        $errorMessage cho trang giao diện sử dụng.
 *
 * Không có: xuất Excel/PDF, biểu đồ danh mục (US21), tổng thu/chi dashboard
 * (US20), cảnh báo ngân sách (US19).
 *
 * Phụ thuộc (đã tồn tại):
 * - includes/auth_guard.php (US02), config/db.php
 * - includes/val_monthly_report.php (US22-03)
 * - models/monthly_report_model.php (US22-06)
 */


// Chặn người dùng chưa đăng nhập.
require_once __DIR__ . '/../includes/auth_guard.php';
requireLogin('../auth/login.php');


require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/val_monthly_report.php';
require_once __DIR__ . '/../models/monthly_report_model.php';


$userId = getCurrentUserId();


// Thông tin nhóm gia đình (false nếu chưa thuộc nhóm nào).
$membership = getMonthlyReportFamilyMembershipByUser($pdo, $userId);


// Tham số báo cáo từ GET.
$rawMonth = $_GET['month'] ?? (int) date('n');
$rawYear = $_GET['year'] ?? (int) date('Y');
$rawScope = $_GET['scope'] ?? 'personal';


$errorMessage = validateMonthlyReportParams($rawMonth, $rawYear, $rawScope);
$filters = normalizeMonthlyReportParams([
    'month' => $rawMonth,
    'year' => $rawYear,
    'scope' => $rawScope,
]);


// Kỳ tháng trước (đối chiếu chênh lệch).
$prevMonth = ($filters['month'] === 1) ? 12 : ($filters['month'] - 1);
$prevYear = ($filters['month'] === 1) ? ($filters['year'] - 1) : $filters['year'];


// Nhãn kỳ hiện tại và kỳ trước.
$periodLabel = sprintf('Tháng %02d/%04d', $filters['month'], $filters['year']);
$previousPeriodLabel = sprintf('Tháng %02d/%04d', $prevMonth, $prevYear);


// Giá trị mặc định an toàn.
$report = buildMonthlyReportSummary(0, 0);
$previousReport = buildMonthlyReportSummary(0, 0);
$monthComparison = calculateMonthlyBalanceChange($report, $previousReport);
$topExpenses = [];


// Lấy dữ liệu theo phạm vi (chỉ khi tham số hợp lệ).
if ($errorMessage === '') {
    if ($filters['scope'] === 'personal') {
        $currentTotals = getPersonalMonthlyReportTotals(
            $pdo,
            $userId,
            $filters['month'],
            $filters['year']
        );
        $previousTotals = getPersonalMonthlyReportTotals(
            $pdo,
            $userId,
            $prevMonth,
            $prevYear
        );
        $topExpenses = getPersonalTopExpensesByMonth(
            $pdo,
            $userId,
            $filters['month'],
            $filters['year'],
            5
        );


        $report = buildMonthlyReportSummary(
            $currentTotals['total_income'],
            $currentTotals['total_expense'],
            $currentTotals['income_count'],
            $currentTotals['expense_count'],
            $currentTotals['transaction_count']
        );
        $previousReport = buildMonthlyReportSummary(
            $previousTotals['total_income'],
            $previousTotals['total_expense'],
            $previousTotals['income_count'],
            $previousTotals['expense_count'],
            $previousTotals['transaction_count']
        );
        $monthComparison = calculateMonthlyBalanceChange($report, $previousReport);
    } elseif ($filters['scope'] === 'family' && $membership !== false) {
        $familyId = (int) $membership['family_id'];


        $currentTotals = getFamilyMonthlyReportTotals(
            $pdo,
            $familyId,
            $filters['month'],
            $filters['year']
        );
        $previousTotals = getFamilyMonthlyReportTotals(
            $pdo,
            $familyId,
            $prevMonth,
            $prevYear
        );
        $topExpenses = getFamilyTopExpensesByMonth(
            $pdo,
            $familyId,
            $filters['month'],
            $filters['year'],
            5
        );


        $report = buildMonthlyReportSummary(
            $currentTotals['total_income'],
            $currentTotals['total_expense'],
            $currentTotals['income_count'],
            $currentTotals['expense_count'],
            $currentTotals['transaction_count']
        );
        $previousReport = buildMonthlyReportSummary(
            $previousTotals['total_income'],
            $previousTotals['total_expense'],
            $previousTotals['income_count'],
            $previousTotals['expense_count'],
            $previousTotals['transaction_count']
        );
        $monthComparison = calculateMonthlyBalanceChange($report, $previousReport);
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
            'previous_period_label' => $previousPeriodLabel,
            'has_family' => ($membership !== false),
            'report' => $report,
            'previous_report' => $previousReport,
            'comparison' => $monthComparison,
            'top_expenses' => $topExpenses,
        ],
        JSON_UNESCAPED_UNICODE
    );
    exit;
}


// ---------------------------------------------------------------------------
// Chế độ 2: truy cập trực tiếp qua trình duyệt -> chuyển hướng về monthly.php
// (Khi được reports/monthly.php require_once thì SCRIPT_FILENAME = monthly.php.)
// ---------------------------------------------------------------------------
if (basename((string) ($_SERVER['SCRIPT_FILENAME'] ?? '')) === 'monthly_process.php') {
    $queryString = (string) ($_SERVER['QUERY_STRING'] ?? '');
    $location = 'monthly.php';
    if ($queryString !== '') {
        $location .= '?' . $queryString;
    }
    header('Location: ' . $location);
    exit;
}


// ---------------------------------------------------------------------------
// Chế độ 3: được nhúng bởi reports/monthly.php -> giữ biến cho trang giao diện.
// ($report, $previousReport, $monthComparison, $topExpenses, $filters,
//  $periodLabel, $previousPeriodLabel, $membership, $errorMessage)
// ---------------------------------------------------------------------------


