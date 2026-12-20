<?php


/**
 * US19-02 – Lấy dữ liệu và phân loại cảnh báo ngân sách (xử lý + xuất dữ liệu).
 * http://localhost/He_thong_quan_ly_chi_tieu_ca_nha_gia_dinh_nhom_03
/dashboard/budget_alerts_process.php
 *
 * 3 chế độ gọi:
 *  1. ?api=1          -> xuất JSON (status/message/filters/summary/total/data) rồi exit.
 *  2. Truy cập trực tiếp qua trình duyệt, không có api=1
 *     (basename($_SERVER['SCRIPT_FILENAME']) === 'budget_alerts_process.php')
 *     -> chuyển hướng về budget_alerts.php (kèm lại QUERY_STRING nếu có).
 *  3. Được dashboard/budget_alerts.php nhúng bằng require_once
 *     -> giữ sẵn $alertItems, $allAlertItems, $alertSummary, $filters,
 *        $membership, $errorMessage cho trang giao diện sử dụng.
 *
 * Không có: tổng thu/chi/số dư (US20), biểu đồ (US21), báo cáo tháng (US22).
 *
 * Phụ thuộc (đã tồn tại):
 * - includes/auth_guard.php (US02), config/db.php
 * - includes/val_budget_alert.php (US19-03)
 * - models/budget_alert_model.php (US19-06)
 */


// Chặn người dùng chưa đăng nhập.
require_once __DIR__ . '/../includes/auth_guard.php';
requireLogin('../auth/login.php');


require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/val_budget_alert.php';
require_once __DIR__ . '/../models/budget_alert_model.php';


$userId = getCurrentUserId();


// Thông tin nhóm gia đình (false nếu chưa thuộc nhóm nào).
$membership = getAlertFamilyMembershipByUser($pdo, $userId);


// Tham số cảnh báo từ GET.
$rawScope = $_GET['scope'] ?? 'all';
$rawMonth = $_GET['month'] ?? (int) date('n');
$rawYear = $_GET['year'] ?? (int) date('Y');
$rawLevel = $_GET['level'] ?? 'all';


$errorMessage = validateBudgetAlertParams($rawScope, $rawMonth, $rawYear, $rawLevel);
$filters = normalizeBudgetAlertParams([
    'scope' => $rawScope,
    'month' => $rawMonth,
    'year' => $rawYear,
    'level' => $rawLevel,
]);


// ---------------------------------------------------------------------------
// Dữ liệu cảnh báo
// ---------------------------------------------------------------------------
$allAlertItems = [];


if ($errorMessage === '') {
    // --- Ngân sách cá nhân ---
    if ($filters['scope'] === 'all' || $filters['scope'] === 'personal') {
        $personalBudgets = getPersonalBudgetsForAlerts(
            $pdo,
            $userId,
            $filters['month'],
            $filters['year']
        );


        foreach ($personalBudgets as $b) {
            $spent = getPersonalSpentForAlert(
                $pdo,
                $userId,
                (int) $b['category_id'],
                $filters['month'],
                $filters['year']
            );
            $status = determineBudgetAlertStatus($b['amount_limit'], $spent);


            $allAlertItems[] = array_merge([
                'scope' => 'personal',
                'id' => (int) $b['id'],
                'category_id' => (int) $b['category_id'],
                'category_name' => $b['category_name'],
                'month' => (int) $b['month'],
                'year' => (int) $b['year'],
            ], $status);
        }
    }


    // --- Ngân sách gia đình (chỉ khi đã thuộc nhóm) ---
    if (($filters['scope'] === 'all' || $filters['scope'] === 'family')
        && $membership !== false
    ) {
        $familyBudgets = getFamilyBudgetsForAlerts(
            $pdo,
            (int) $membership['family_id'],
            $filters['month'],
            $filters['year']
        );


        foreach ($familyBudgets as $b) {
            $spent = getFamilySpentForAlert(
                $pdo,
                (int) $membership['family_id'],
                (int) $b['category_id'],
                $filters['month'],
                $filters['year']
            );
            $status = determineBudgetAlertStatus($b['amount_limit'], $spent);


            $allAlertItems[] = array_merge([
                'scope' => 'family',
                'id' => (int) $b['id'],
                'category_id' => (int) $b['category_id'],
                'category_name' => $b['category_name'],
                'month' => (int) $b['month'],
                'year' => (int) $b['year'],
            ], $status);
        }
    }
}


// Sắp xếp: mức cảnh báo cao hơn lên đầu (exceeded -> warning -> safe),
// cùng mức thì usage_percent giảm dần.
$alertPriority = ['exceeded' => 0, 'warning' => 1, 'safe' => 2];
usort($allAlertItems, function ($a, $b) use ($alertPriority) {
    $levelA = $alertPriority[$a['alert_level'] ?? 'safe'] ?? 3;
    $levelB = $alertPriority[$b['alert_level'] ?? 'safe'] ?? 3;


    if ($levelA !== $levelB) {
        return $levelA - $levelB;
    }


    // Cùng mức: usage_percent giảm dần.
    return (float) ($b['usage_percent'] ?? 0) <=> (float) ($a['usage_percent'] ?? 0);
});


// Thống kê trên TOÀN BỘ ngân sách của kỳ/phạm vi (trước khi lọc theo mức).
$alertSummary = summarizeBudgetAlerts($allAlertItems);


// Lọc theo mức cảnh báo để hiển thị.
if ($filters['level'] === 'all') {
    $alertItems = $allAlertItems;
} else {
    $filtered = [];
    foreach ($allAlertItems as $item) {
        if (($item['alert_level'] ?? '') === $filters['level']) {
            $filtered[] = $item;
        }
    }
    $alertItems = array_values($filtered);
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
            'summary' => $alertSummary,
            'total' => count($alertItems),
            'data' => $alertItems,
        ],
        JSON_UNESCAPED_UNICODE
    );
    exit;
}


// ---------------------------------------------------------------------------
// Chế độ 2: truy cập trực tiếp qua trình duyệt -> chuyển hướng về budget_alerts.php
// (Khi được budget_alerts.php require_once thì SCRIPT_FILENAME = budget_alerts.php.)
// ---------------------------------------------------------------------------
if (basename((string) ($_SERVER['SCRIPT_FILENAME'] ?? '')) === 'budget_alerts_process.php') {
    $queryString = (string) ($_SERVER['QUERY_STRING'] ?? '');
    $location = 'budget_alerts.php';
    if ($queryString !== '') {
        $location .= '?' . $queryString;
    }
    header('Location: ' . $location);
    exit;
}


// ---------------------------------------------------------------------------
// Chế độ 3: được nhúng bởi budget_alerts.php -> giữ biến cho trang giao diện.
// ($alertItems, $allAlertItems, $alertSummary, $filters, $membership, $errorMessage)
// ---------------------------------------------------------------------------
