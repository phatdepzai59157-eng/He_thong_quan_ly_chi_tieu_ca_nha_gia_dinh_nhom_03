<?php

/**
 * US14-01 – Trang xác nhận và nút rời khỏi nhóm gia đình.
 * http://localhost/He_thong_quan_ly_chi_tieu_ca_nha_gia_dinh_nhom_03/family/leave.php
 *
 * - Chặn người dùng chưa đăng nhập bằng requireLogin().
 * - Nạp $membership (getCurrentFamilyMembership) và $leaveRuleError
 *   (validateFamilyLeaveCondition) -> nhúng form_family_leave.php
 *   (nút rời nhóm + Modal xác nhận, US14-05).
 * - Bootstrap 5 CSS + JS Bundle CDN để hộp thoại Modal hoạt động.
 *
 * Không chỉnh sửa file US11 / US13.
 *
 * Phụ thuộc (đã tồn tại):
 * - includes/auth_guard.php (US02)
 * - config/db.php
 * - models/family_leave_model.php (US14-06)
 * - includes/val_family_leave.php (US14-03)
 * - includes/form_family_leave.php (US14-05)
 * - leave_process.php (US14-02, đích POST của biểu mẫu - chưa tồn tại)
 */

require_once __DIR__ . '/../includes/auth_guard.php';
requireLogin('../auth/login.php');

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../models/family_leave_model.php';
require_once __DIR__ . '/../includes/val_family_leave.php';

$userId = getCurrentUserId();

// Thông tin nhóm hiện tại + điều kiện được rời nhóm (Owner/Admin -> khác '').
$membership = getCurrentFamilyMembership($pdo, $userId);
$leaveRuleError = ($membership !== false) ? validateFamilyLeaveCondition($membership, $userId) : '';
?>
<?php $pageTitle = 'Rời khỏi nhóm gia đình'; ?>
<?php require_once __DIR__ . '/../includes/header.php'; ?>
    <div class="row justify-content-center">
        <div class="col-12 col-lg-9 col-xl-8">

            <h1 class="h4 mb-3">Rời khỏi nhóm gia đình</h1>

            <div class="card shadow-sm mb-3">
                <div class="card-header bg-white"><strong>Rời khỏi nhóm gia đình</strong></div>
                <div class="card-body p-4">
                    <?php require_once __DIR__ . '/../includes/form_family_leave.php'; ?>
                </div>
            </div>

        </div>
    </div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
