<?php


/**
 * US12-01 – Trang hiển thị mã mời và giao diện tham gia nhóm gia đình.
 * http://localhost/He_thong_quan_ly_chi_tieu_ca_nha_gia_dinh_nhom_03
/family/invite.php
 *
 * - Chặn người dùng chưa đăng nhập bằng requireLogin().
 * - Nạp $currentMembership (getInviteFamilyByUser) và tính $canRegenerate
 *   (validateGenerateInvitePermission) rồi nhúng form_family_invite.php.
 * - includes/header.php + includes/footer.php đã tồn tại trong workspace
 *   -> dùng giao diện chung toàn hệ thống ($pageTitle đã gán trước).
 *
 * Phụ thuộc (đã tồn tại):
 * - includes/auth_guard.php (US02), config/db.php
 * - models/family_invite_model.php (US12-06)
 * - includes/val_family_invite.php (US12-03)
 * - includes/form_family_invite.php (US12-05)
 * - family/invite_process.php (US12-02) – đích POST của 2 form
 * - includes/header.php, includes/footer.php (giao diện dùng chung)
 */


require_once __DIR__ . '/../includes/auth_guard.php';
requireLogin('../auth/login.php');


require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../models/family_invite_model.php';
require_once __DIR__ . '/../includes/val_family_invite.php';


$userId = getCurrentUserId();


// Thông tin nhóm hiện tại (false nếu người dùng chưa thuộc nhóm nào).
$currentMembership = getInviteFamilyByUser($pdo, $userId);


// Chỉ chủ nhóm (Owner/Admin) mới được tạo lại mã mời.
$canRegenerate = ($currentMembership !== false
    && validateGenerateInvitePermission($currentMembership, $userId) === '');


// Giao diện dùng chung toàn hệ thống.
$pageTitle = 'Mời thành viên & Tham gia nhóm';
require_once __DIR__ . '/../includes/header.php';
?>
    <h1 class="h4 mb-2">Mời thành viên &amp; Tham gia nhóm</h1>


    <nav class="nav nav-pills ff-subnav mb-4" aria-label="Điều hướng nhóm trang Gia đình">
        <a class="nav-link" href="create.php">Nhóm của tôi</a>
        <a class="nav-link active" href="invite.php">Mời &amp; Tham gia</a>
        <a class="nav-link" href="members.php">Thành viên</a>
        <a class="nav-link" href="permissions.php">Phân quyền</a>
        <a class="nav-link" href="leave.php">Rời nhóm</a>
    </nav>
    <p class="text-muted small mb-4">
        Chia sẻ mã mời với người thân, hoặc nhập mã mời để tham gia nhóm gia đình đã có.
    </p>


    <div class="row justify-content-center">
        <div class="col-12 col-lg-9 col-xl-7">


            <!-- Tiêu đề card đã gộp vào h1 phía trên (tránh tiêu đề lặp). -->
            <div class="card shadow-sm">
                <div class="card-body p-4">
                    <?php require_once __DIR__ . '/../includes/form_family_invite.php'; ?>
                </div>
            </div>


        </div>
    </div>


<?php require_once __DIR__ . '/../includes/footer.php'; ?>


