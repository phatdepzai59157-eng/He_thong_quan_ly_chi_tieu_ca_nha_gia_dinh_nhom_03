<?php


/**
 * US14-01 – Trang xác nhận và nút rời khỏi nhóm gia đình.
 * http://localhost/He_thong_quan_ly_chi_tieu_ca_nha_gia_dinh_nhom_03/leave.php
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
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Rời khỏi nhóm gia đình - Family Finance</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">


<div class="container py-4">
    <div class="row justify-content-center">
        <div class="col-12 col-lg-9 col-xl-8">


            <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
                <h1 class="h4 mb-0">Rời khỏi nhóm gia đình</h1>
                <nav class="d-flex flex-wrap gap-2">
                    <a href="members.php" class="btn btn-sm btn-outline-primary">Danh sách thành viên</a>
                    <a href="create.php" class="btn btn-sm btn-outline-success">Tạo nhóm gia đình</a>
                    <a href="../transactions/list.php" class="btn btn-sm btn-outline-secondary">Danh sách giao dịch</a>
                    <a href="../auth/profile.php" class="btn btn-sm btn-outline-secondary">Hồ sơ cá nhân</a>
                    <a href="../auth/logout.php" class="btn btn-sm btn-outline-danger">Đăng xuất</a>
                </nav>
            </div>


            <div class="card shadow-sm mb-3">
                <div class="card-header bg-white"><strong>Rời khỏi nhóm gia đình</strong></div>
                <div class="card-body p-4">
                    <?php require_once __DIR__ . '/../includes/form_family_leave.php'; ?>
                </div>
            </div>


            <p class="text-center text-muted small">
                Family Finance - Quản lý chi tiêu cá nhân &amp; gia đình
            </p>


        </div>
    </div>
</div>


<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>


