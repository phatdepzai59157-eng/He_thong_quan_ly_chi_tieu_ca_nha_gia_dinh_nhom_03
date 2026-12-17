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
<?php $pageTitle = 'Tạo nhóm gia đình'; ?>
<?php require_once __DIR__ . '/../includes/header.php'; ?>
    <div class="row justify-content-center">
        <div class="col-12 col-lg-9 col-xl-8">

            <h1 class="h4 mb-3">Tạo nhóm gia đình</h1>

            <div class="card shadow-sm mb-3">
                <div class="card-header bg-white"><strong>Tạo nhóm gia đình</strong></div>
                <div class="card-body p-4">
                    <?php require_once __DIR__ . '/../includes/form_family_create.php'; ?>
                </div>
            </div>

        </div>
    </div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
