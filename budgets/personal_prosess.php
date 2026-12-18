<?php


/**
 * US16-02 – Xử lý yêu cầu tạo và cập nhật ngân sách cá nhân.
 * http://localhost/He_thong_quan_ly_chi_tieu_ca_nha_gia_dinh_nhom_03
/budgets/personal_process.php
 *
 * - Chỉ xử lý POST; GET trực tiếp -> chuyển hướng về personal.php.
 * - action=create : validate input -> kiểm tra danh mục -> chống trùng -> INSERT.
 * - action=update : validate id -> kiểm tra quyền sở hữu -> validate input
 *                   -> kiểm tra danh mục -> chống trùng (khác id) -> UPDATE.
 * - Redirect kèm ?error=/ ?success= (urlencode) theo quy ước dự án.
 *
 * Không có: ngân sách gia đình (US17), chi tiêu thực tế (US18), cảnh báo (US19).
 *
 * Phụ thuộc (đã tồn tại):
 * - includes/auth_guard.php (US02), config/db.php
 * - includes/val_personal_budget.php (US16-03)
 * - models/personal_budget_model.php (US16-06)
 */


// Chặn người dùng chưa đăng nhập.
require_once __DIR__ . '/../includes/auth_guard.php';
requireLogin('../auth/login.php');


// Chỉ xử lý POST; truy cập trực tiếp bằng GET -> về trang quản lý.
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    header('Location: personal.php');
    exit;
}


require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/val_personal_budget.php';
require_once __DIR__ . '/../models/personal_budget_model.php';


$userId = getCurrentUserId();
$action = trim((string) ($_POST['action'] ?? 'create'));


// Dữ liệu thô từ biểu mẫu.
$categoryIdRaw = $_POST['category_id'] ?? '';
$amountLimitRaw = trim((string) ($_POST['amount_limit'] ?? ''));
$monthRaw = $_POST['month'] ?? '';
$yearRaw = $_POST['year'] ?? '';


// ---------------------------------------------------------------------------
// 1. Tạo mới ngân sách cá nhân
// ---------------------------------------------------------------------------
if ($action === 'create') {
    $inputError = validatePersonalBudgetInput($categoryIdRaw, $amountLimitRaw, $monthRaw, $yearRaw);
    if ($inputError !== '') {
        header('Location: personal.php?error=' . urlencode($inputError));
        exit;
    }


    $categoryId = (int) $categoryIdRaw;
    $amountLimit = (float) $amountLimitRaw;
    $month = (int) $monthRaw;
    $year = (int) $yearRaw;


    if (isValidPersonalBudgetCategory($pdo, $categoryId, $userId) === false) {
        header('Location: personal.php?error='
            . urlencode('Danh mục chi tiêu không tồn tại hoặc không hợp lệ'));
        exit;
    }


    $existingBudget = findPersonalBudgetByUserCategoryPeriod($pdo, $userId, $categoryId, $month, $year);
    $ruleError = validatePersonalBudgetRule($existingBudget, false, 0);
    if ($ruleError !== '') {
        header('Location: personal.php?error=' . urlencode($ruleError));
        exit;
    }


    $created = createPersonalBudget($pdo, $userId, $categoryId, $amountLimit, $month, $year);
    if ($created === true) {
        header('Location: personal.php?success=' . urlencode('Tạo ngân sách cá nhân thành công'));
        exit;
    }


    header('Location: personal.php?error='
        . urlencode('Không thể tạo ngân sách cá nhân, vui lòng thử lại'));
    exit;
}


// ---------------------------------------------------------------------------
// 2. Cập nhật ngân sách cá nhân
// ---------------------------------------------------------------------------
if ($action === 'update') {
    $budgetIdRaw = $_POST['budget_id'] ?? '';
    $idError = validatePersonalBudgetId($budgetIdRaw);
    if ($idError !== '') {
        header('Location: personal.php?error=' . urlencode($idError));
        exit;
    }


    $budgetId = (int) $budgetIdRaw;


    // Kiểm tra quyền sở hữu ngân sách.
    $currentBudget = getPersonalBudgetByIdAndUser($pdo, $budgetId, $userId);
    $ownerError = validatePersonalBudgetOwnership($currentBudget, $userId);
    if ($ownerError !== '') {
        header('Location: personal.php?error=' . urlencode($ownerError));
        exit;
    }


    // Lỗi dữ liệu đầu vào -> giữ nguyên chế độ chỉnh sửa.
    $inputError = validatePersonalBudgetInput($categoryIdRaw, $amountLimitRaw, $monthRaw, $yearRaw);
    if ($inputError !== '') {
        header('Location: personal.php?edit_id=' . $budgetId . '&error=' . urlencode($inputError));
        exit;
    }


    $categoryId = (int) $categoryIdRaw;
    $amountLimit = (float) $amountLimitRaw;
    $month = (int) $monthRaw;
    $year = (int) $yearRaw;


    if (isValidPersonalBudgetCategory($pdo, $categoryId, $userId) === false) {
        header('Location: personal.php?edit_id=' . $budgetId . '&error='
            . urlencode('Danh mục chi tiêu không tồn tại hoặc không hợp lệ'));
        exit;
    }


    // Chống trùng: chỉ chặn nếu tồn tại ngân sách KHÁC cho cùng danh mục/tháng/năm.
    $duplicateBudget = findPersonalBudgetByUserCategoryPeriod($pdo, $userId, $categoryId, $month, $year);
    $ruleError = validatePersonalBudgetRule($duplicateBudget, true, $budgetId);
    if ($ruleError !== '') {
        header('Location: personal.php?edit_id=' . $budgetId . '&error=' . urlencode($ruleError));
        exit;
    }


    $updated = updatePersonalBudgetByUser($pdo, $budgetId, $userId, $categoryId, $amountLimit, $month, $year);
    if ($updated === true) {
        header('Location: personal.php?success=' . urlencode('Cập nhật ngân sách cá nhân thành công'));
        exit;
    }


    header('Location: personal.php?edit_id=' . $budgetId . '&error='
        . urlencode('Không thể cập nhật ngân sách cá nhân, vui lòng thử lại'));
    exit;
}


// ---------------------------------------------------------------------------
// 3. Hành động không hợp lệ
// ---------------------------------------------------------------------------
header('Location: personal.php?error=' . urlencode('Yêu cầu không hợp lệ'));
exit;


