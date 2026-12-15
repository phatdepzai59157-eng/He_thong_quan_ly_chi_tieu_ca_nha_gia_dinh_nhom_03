<?php


/**
 * US14-02 – Xử lý yêu cầu rời khỏi nhóm gia đình.
 * http://localhost/He_thong_quan_ly_chi_tieu_ca_nha_gia_dinh_nhom_03 /family/leave_process.php
 *
 * Chỉ nhận POST (GET -> chuyển hướng về leave.php):
 *   1. validateLeaveConfirmation($_POST['confirm_leave'])  - cờ xác nhận = '1'.
 *   2. validateFamilyLeaveCondition($membership, $userId)  - chưa có nhóm /
 *      Owner/Admin không được rời trực tiếp.
 *   3. leaveFamilyByUser()                                 - DELETE dòng thành viên.
 * Sau đó redirect về leave.php với ?error=... hoặc ?success=... (urlencode).
 *
 * Phụ thuộc (đã tồn tại):
 * - includes/auth_guard.php (US02)
 * - config/db.php
 * - includes/val_family_leave.php (US14-03)
 * - models/family_leave_model.php (US14-06)
 */


// Chặn người dùng chưa đăng nhập.
require_once __DIR__ . '/../includes/auth_guard.php';
requireLogin('../auth/login.php');


// Chỉ xử lý phương thức POST.
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Location: leave.php');
    exit;
}


require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/val_family_leave.php';
require_once __DIR__ . '/../models/family_leave_model.php';


$userId = getCurrentUserId();
$confirmFlag = $_POST['confirm_leave'] ?? '';


// 1. Kiểm tra cờ xác nhận rời nhóm.
$confirmError = validateLeaveConfirmation($confirmFlag);
if ($confirmError !== '') {
    header('Location: leave.php?error=' . urlencode($confirmError));
    exit;
}


// 2. Kiểm tra điều kiện và quyền rời nhóm.
$membership = getCurrentFamilyMembership($pdo, $userId);
$conditionError = validateFamilyLeaveCondition($membership, $userId);
if ($conditionError !== '') {
    header('Location: leave.php?error=' . urlencode($conditionError));
    exit;
}


// 3. Gỡ dòng thành viên khỏi nhóm (families được giữ nguyên).
$leftSuccess = leaveFamilyByUser($pdo, (int) $membership['family_id'], $userId);


if ($leftSuccess === true) {
    header('Location: leave.php?success=' . urlencode('Bạn đã rời khỏi nhóm gia đình thành công'));
    exit;
}


header('Location: leave.php?error=' . urlencode('Không thể rời khỏi nhóm gia đình, vui lòng thử lại'));
exit;



