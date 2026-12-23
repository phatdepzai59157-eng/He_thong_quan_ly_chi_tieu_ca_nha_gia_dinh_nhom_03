<?php


/**
 * US15-01 – Giao diện quản lý vai trò thành viên nhóm gia đình.
 * http://localhost/He_thong_quan_ly_chi_tieu_ca_nha_gia_dinh_nhom_03/family/permissions.php
 *
 * - Chặn người dùng chưa đăng nhập bằng requireLogin().
 * - Nạp $actorMembership, tính $canManagePermissions + $allowedActions,
 *   lấy $members rồi nhúng form_family_permission.php.
 * - includes/header.php + includes/footer.php đã tồn tại trong workspace
 *   -> dùng giao diện chung toàn hệ thống ($pageTitle đã gán trước).
 *
 * Không có: mời thành viên (US12), rời nhóm (US14), ngân sách (US16-US18).
 *
 * Phụ thuộc (đã tồn tại):
 * - includes/auth_guard.php (US02), config/db.php
 * - models/family_permission_model.php (US15-06)
 * - includes/val_family_permission.php (US15-03)
 * - includes/form_family_permission.php (US15-05)
 * - family/permissions_process.php (US15-02) – đích POST của bảng phân quyền
 * - includes/header.php, includes/footer.php (giao diện dùng chung)
 */


require_once __DIR__ . '/../includes/auth_guard.php';
requireLogin('../auth/login.php');


require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../models/family_permission_model.php';
require_once __DIR__ . '/../includes/val_family_permission.php';


$userId = getCurrentUserId();


// Thông tin vai trò hiện tại (false nếu chưa thuộc nhóm nào).
$actorMembership = getPermissionMembershipByUser($pdo, $userId);


// Quyền phân quyền + danh sách thao tác được phép theo vai trò.
$canManagePermissions = ($actorMembership !== false
    && canUserPerformFamilyAction($actorMembership, 'manage_permissions'));
$allowedActions = getAllowedActionsByRole($actorMembership);


// Danh sách thành viên để quản lý vai trò.
$members = ($actorMembership !== false)
    ? getFamilyMembersForPermissions($pdo, (int) $actorMembership['family_id'])
    : [];


// Giao diện dùng chung toàn hệ thống.
$pageTitle = 'Phân quyền thành viên';
require_once __DIR__ . '/../includes/header.php';
?>
    <h1 class="h4 mb-2">Phân quyền thành viên</h1>


    <nav class="nav nav-pills ff-subnav mb-4" aria-label="Điều hướng nhóm trang Gia đình">
        <a class="nav-link" href="create.php">Nhóm của tôi</a>
        <a class="nav-link" href="invite.php">Mời &amp; Tham gia</a>
        <a class="nav-link" href="members.php">Thành viên</a>
        <a class="nav-link active" href="permissions.php">Phân quyền</a>
        <a class="nav-link" href="leave.php">Rời nhóm</a>
    </nav>
    <p class="text-muted small mb-4">
        Phân quyền các thao tác cho thành viên theo vai trò; chỉ Owner/Admin mới chỉnh sửa được.
    </p>


    <div class="row justify-content-center">
        <div class="col-12 col-xl-10">


            <div class="card shadow-sm">
                <div class="card-header bg-white">
                    <strong>Phân quyền thành viên<?php if ($actorMembership !== false): ?>
                        — <?php echo htmlspecialchars($actorMembership['family_name'] ?? '', ENT_QUOTES, 'UTF-8'); ?>
                    <?php endif; ?></strong>
                </div>
                <div class="card-body p-4">
                    <?php require_once __DIR__ . '/../includes/form_family_permission.php'; ?>
                </div>
            </div>


        </div>
    </div>


<?php require_once __DIR__ . '/../includes/footer.php'; ?>
