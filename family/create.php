<?php


/**
 * US11-01 – Trang tạo nhóm gia đình.
 * http://localhost/He_thong_quan_ly_chi_tieu_ca_nha_gia_dinh_nhom_03/family/create.php
 *
 * - Chặn người dùng chưa đăng nhập bằng requireLogin().
 * - Kiểm tra người dùng đã có nhóm gia đình chưa (isUserInFamily).
 * - Nhúng biểu mẫu / thông tin nhóm hiện tại qua form_family_create.php.
 *
 * Phụ thuộc (đã tồn tại):
 * - includes/auth_guard.php, config/db.php
 * - models/family_create_model.php (US11-06)
 * - includes/form_family_create.php (US11-05)
 * - create_process.php (US11-04) – đích xử lý POST của biểu mẫu.
 */


require_once __DIR__ . '/../includes/auth_guard.php';
requireLogin('../auth/login.php');


require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../models/family_create_model.php';


$userId = getCurrentUserId();


// Kết quả dùng chung cho form_family_create.php:
// mảng nếu đã thuộc nhóm (hiển thị thông tin), false nếu chưa (hiển thị form).
$existingFamily = isUserInFamily($pdo, $userId);
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Tạo nhóm gia đình - Family Finance</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">


<div class="container py-4">
    <div class="row justify-content-center">
        <div class="col-12 col-lg-9 col-xl-8">


            <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
                <h1 class="h4 mb-0">Tạo nhóm gia đình</h1>
                <nav class="d-flex flex-wrap gap-2">
                    <a href="../transactions/list.php" class="btn btn-sm btn-outline-primary">Danh sách giao dịch</a>
                    <a href="../auth/profile.php" class="btn btn-sm btn-outline-secondary">Hồ sơ cá nhân</a>
                    <a href="../auth/logout.php" class="btn btn-sm btn-outline-danger">Đăng xuất</a>
                </nav>
            </div>


            <div class="card shadow-sm mb-3">
                <div class="card-header bg-white"><strong>Tạo nhóm gia đình</strong></div>
                <div class="card-body p-4">
                    <?php require_once __DIR__ . '/../includes/form_family_create.php'; ?>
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


