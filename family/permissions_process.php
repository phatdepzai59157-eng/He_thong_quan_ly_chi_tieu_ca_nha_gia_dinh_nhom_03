<?php


/**
 * US15-02 – Kiểm tra quyền truy cập chức năng (API) và cập nhật vai trò thành viên.
 * http://localhost/He_thong_quan_ly_chi_tieu_ca_nha_gia_dinh_nhom_03
/family/permissions_process.php
 *
 * - GET  ?api=1&feature=<key> -> xuất JSON quyền của người dùng rồi exit;
 *   GET  thường               -> chuyển hướng về permissions.php.
 * - POST action=update_role   -> kiểm tra quyền (validateMemberRoleUpdate)
 *   -> UPDATE vai trò (updateMemberRoleInFamily) -> redirect permissions.php.
 *
 * Phụ thuộc (đã tồn tại):
 * - includes/auth_guard.php (US02)
 * - config/db.php
 * - includes/val_family_permission.php (US15-03)
 * - models/family_permission_model.php (US15-06)
 */


// Chặn người dùng chưa đăng nhập.
require_once __DIR__ . '/../includes/auth_guard.php';
requireLogin('../auth/login.php');


require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/val_family_permission.php';
require_once __DIR__ . '/../models/family_permission_model.php';


$userId = getCurrentUserId();
$actorMembership = getPermissionMembershipByUser($pdo, $userId);


// ---------------------------------------------------------------------------
// Phương thức GET: kiểm tra quyền truy cập chức năng qua API.
// ---------------------------------------------------------------------------
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    // Truy cập trực tiếp không có api=1 -> về trang quản lý.
    if (trim((string) ($_GET['api'] ?? '')) !== '1') {
        header('Location: permissions.php');
        exit;
    }


    $feature = trim((string) ($_GET['feature'] ?? ''));
    $allowedActions = getAllowedActionsByRole($actorMembership);


    $roleLabel = ($actorMembership === false)
        ? 'none'
        : (isFamilyOwnerRole($actorMembership) ? 'owner' : 'member');


    if ($feature !== '') {
        $isAllowed = canUserPerformFamilyAction($actorMembership, $feature);
        $message = $isAllowed
            ? 'Bạn có quyền thực hiện chức năng này'
            : 'Bạn không có quyền thực hiện chức năng này';
    } else {
        $isAllowed = ($actorMembership !== false);
        $message = ($actorMembership !== false)
            ? 'Lấy thông tin quyền thành công'
            : 'Bạn chưa tham gia nhóm gia đình nào';
    }


    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(
        [
            'status' => 'success',
            'role' => $roleLabel,
            'feature' => $feature,
            'allowed' => $isAllowed,
            'allowed_actions' => $allowedActions,
            'message' => $message,
        ],
        JSON_UNESCAPED_UNICODE
    );
    exit;
}


// ---------------------------------------------------------------------------
// Phương thức POST: cập nhật vai trò thành viên.
// ---------------------------------------------------------------------------
$action = trim((string) ($_POST['action'] ?? ''));


if ($action !== 'update_role') {
    header('Location: permissions.php?error=' . urlencode('Yêu cầu không hợp lệ'));
    exit;
}


$targetUserId = (int) ($_POST['target_user_id'] ?? 0);
$newRole = trim((string) ($_POST['role'] ?? ''));


// Người thực hiện chưa thuộc nhóm gia đình nào.
if ($actorMembership === false) {
    header('Location: permissions.php?error=' . urlencode('Bạn chưa tham gia nhóm gia đình nào'));
    exit;
}


// Kiểm tra thành viên mục tiêu + toàn bộ điều kiện phân quyền.
$targetMember = getTargetFamilyMember($pdo, (int) $actorMembership['family_id'], $targetUserId);
$validationError = validateMemberRoleUpdate($actorMembership, $targetMember, $newRole);
if ($validationError !== '') {
    header('Location: permissions.php?error=' . urlencode($validationError));
    exit;
}


// Cập nhật vai trò trong database.
$updated = updateMemberRoleInFamily(
    $pdo,
    (int) $actorMembership['family_id'],
    $targetUserId,
    $newRole
);


if ($updated === true) {
    header('Location: permissions.php?success=' . urlencode('Cập nhật vai trò thành viên thành công'));
    exit;
}


header('Location: permissions.php?error=' . urlencode('Không thể cập nhật vai trò thành viên, vui lòng thử lại'));
exit;


