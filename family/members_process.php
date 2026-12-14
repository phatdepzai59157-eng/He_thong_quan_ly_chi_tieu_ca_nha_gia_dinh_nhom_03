<?php


/**
 * US13-02 – Xử lý yêu cầu lấy danh sách thành viên gia đình.
 * http://localhost/He_thong_quan_ly_chi_tieu_ca_nha_gia_dinh_nhom_03/family/members_process.php
 *
 * 3 chế độ gọi:
 *  1. ?api=1            -> JSON: status, message, family, total, data.
 *  2. Truy cập trực tiếp (không api=1) -> redirect về members.php
 *                          (kèm ?error=... nếu có lỗi truy cập).
 *  3. require_once từ members.php -> giữ biến $family, $members, $membership,
 *      $currentUserId, $errorMessage cho trang giao diện.
 *
 * Phụ thuộc (đã tồn tại):
 * - includes/auth_guard.php (US02)
 * - config/db.php
 * - includes/val_family_access.php (US13-03)
 * - models/family_member_list_model.php (US13-06)
 *
 * Lưu ý: members.php (US13-01) chưa tồn tại -> chế độ 2 sẽ 404 tới khi tạo trang đó.
 */


// Chặn người dùng chưa đăng nhập.
require_once __DIR__ . '/../includes/auth_guard.php';
requireLogin('../auth/login.php');


require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/val_family_access.php';
require_once __DIR__ . '/../models/family_member_list_model.php';


$userId = getCurrentUserId();
$currentUserId = $userId;
$errorMessage = '';


// 1. Kiểm tra tham số tùy chọn family_id (GET).
$familyIdParam = $_GET['family_id'] ?? null;
$idError = validateFamilyIdParam($familyIdParam);
if ($idError !== '') {
    $errorMessage = $idError;
    $requestedFamilyId = 0;
} else {
    $requestedFamilyId = (int) ($familyIdParam ?? 0);
}


$membership = false;
$family = false;
$members = [];


// 2. Kiểm tra quyền truy cập danh sách thành viên.
if ($errorMessage === '') {
    $membership = getFamilyMembershipByUser($pdo, $userId);
    $errorMessage = validateFamilyMemberAccess($membership, $requestedFamilyId);
}


// 3. Hợp lệ -> nạp thông tin nhóm và danh sách thành viên.
if ($errorMessage === '') {
    $family = getFamilyById($pdo, (int) $membership['family_id']);
    $members = getFamilyMembersByFamilyId($pdo, (int) $membership['family_id']);
}


$isApiCall = (($_GET['api'] ?? '') === '1');
$isDirectAccess = (basename($_SERVER['SCRIPT_FILENAME'] ?? '') === 'members_process.php');


// ---------------------------------------------------------------------------
// Chế độ 1: API JSON.
// ---------------------------------------------------------------------------
if ($isApiCall) {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'status' => $errorMessage === '' ? 'success' : 'error',
        'message' => $errorMessage,
        'family' => $family ?: null,
        'total' => count($members),
        'data' => $members,
    ], JSON_UNESCAPED_UNICODE);
    exit;
}


// ---------------------------------------------------------------------------
// Chế độ 2: truy cập trực tiếp bằng trình duyệt -> chuyển hướng về members.php.
// ---------------------------------------------------------------------------
if ($isDirectAccess) {
    if ($errorMessage !== '') {
        header('Location: members.php?error=' . urlencode($errorMessage));
    } else {
        header('Location: members.php');
    }
    exit;
}


// ---------------------------------------------------------------------------
// Chế độ 3: được members.php require_once -> giữ biến cho trang giao diện.
// ---------------------------------------------------------------------------



