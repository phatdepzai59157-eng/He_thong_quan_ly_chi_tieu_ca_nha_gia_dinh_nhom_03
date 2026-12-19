<?php


/**
 * US17-02 – Xử lý yêu cầu tạo ngân sách gia đình.
 * http://localhost/He_thong_quan_ly_chi_tieu_ca_nha_gia_dinh_nhom_03
/budgets/family_process.php
 *
 * - Chỉ xử lý POST; GET trực tiếp -> chuyển hướng về family.php.
 * - Luỗi kiểm tra: quyền Owner/Admin (validateFamilyBudgetOwnerPermission)
 *   -> validate input -> kiểm tra danh mục -> chống trùng theo danh mục/tháng/năm
 *   -> INSERT (family_id NOT NULL) -> redirect.
 * - Redirect kèm ?error=/ ?success= (urlencode) theo quy ước dự án.
 *
 * Không có: theo dõi tiến độ chi tiêu (US18), cảnh báo vượt ngân sách (US19),
 * sửa/xóa ngân sách gia đình (ngoài phạm vi US17).
 *
 * Phụ thuộc (đã tồn tại):
 * - includes/auth_guard.php (US02), config/db.php
 * - includes/val_family_budget.php (US17-03)
 * - models/family_budget_model.php (US17-06)
 */


// Chặn người dùng chưa đăng nhập.
require_once __DIR__ . '/../includes/auth_guard.php';
requireLogin('../auth/login.php');


// Chỉ xử lý POST; truy cập trực tiếp bằng GET -> về trang quản lý.
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    header('Location: family.php');
    exit;
}


require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/val_family_budget.php';
require_once __DIR__ . '/../models/family_budget_model.php';


$userId = getCurrentUserId();
$membership = getFamilyBudgetMembershipByUser($pdo, $userId);


// 1. Kiểm tra quyền Owner/Admin tạo ngân sách gia đình.
$ownerError = validateFamilyBudgetOwnerPermission($membership, $userId);
if ($ownerError !== '') {
    header('Location: family.php?error=' . urlencode($ownerError));
    exit;
}


$familyId = (int) $membership['family_id'];


// 2. Dữ liệu thô từ biểu mẫu.
$categoryIdRaw = $_POST['category_id'] ?? '';
$amountLimitRaw = trim((string) ($_POST['amount_limit'] ?? ''));
$monthRaw = $_POST['month'] ?? '';
$yearRaw = $_POST['year'] ?? '';


$inputError = validateFamilyBudgetInput($categoryIdRaw, $amountLimitRaw, $monthRaw, $yearRaw);
if ($inputError !== '') {
    header('Location: family.php?error=' . urlencode($inputError));
    exit;
}


$categoryId = (int) $categoryIdRaw;
$amountLimit = (float) $amountLimitRaw;
$month = (int) $monthRaw;
$year = (int) $yearRaw;


// 3. Kiểm tra danh mục chi tiêu hợp lệ.
if (isValidFamilyBudgetCategory($pdo, $categoryId, $userId) === false) {
    header('Location: family.php?error='
        . urlencode('Danh mục chi tiêu không tồn tại hoặc không hợp lệ'));
    exit;
}


// 4. Chống trùng theo danh mục + tháng + năm trong cùng nhóm gia đình.
$existingBudget = findFamilyBudgetByCategoryPeriod($pdo, $familyId, $categoryId, $month, $year);
$duplicateError = validateFamilyBudgetDuplicate($existingBudget);
if ($duplicateError !== '') {
    header('Location: family.php?error=' . urlencode($duplicateError));
    exit;
}


// 5. Tạo mới ngân sách gia đình.
$created = createFamilyBudget($pdo, $userId, $familyId, $categoryId, $amountLimit, $month, $year);
if ($created === true) {
    header('Location: family.php?success=' . urlencode('Tạo ngân sách gia đình thành công'));
    exit;
}


header('Location: family.php?error='
    . urlencode('Không thể tạo ngân sách gia đình, vui lòng thử lại'));
exit;


