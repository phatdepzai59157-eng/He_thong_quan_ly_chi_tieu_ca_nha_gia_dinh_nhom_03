<?php

/**
 * US03-01 – Trang hiển thị thông tin cá nhân.
 * http://localhost/He_thong_quan_ly_chi_tieu_ca_nha_gia_dinh_nhom_03/auth/profile.php
 *
 * - Chặn người dùng chưa đăng nhập bằng requireLogin().
 * - Hiển thị thông tin hồ sơ (getUserProfileById) + ngày tạo tài khoản (chỉ đọc).
 * - Nhúng biểu mẫu chỉnh sửa qua includes/form_profile.php (POST -> profile_process.php).
 * - Dùng header.php / footer.php làm giao diện chung toàn hệ thống (navbar đã có
 *   liên kết Hồ sơ và nút Đăng xuất nên không lặp lại trong thẻ).
 */

require_once __DIR__ . '/../includes/auth_guard.php';
requireLogin('login.php');

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../models/user_update_model.php';

// Lấy thông tin người dùng hiện tại theo phiên đăng nhập.
$user = getUserProfileById($pdo, getCurrentUserId());

// Không tìm thấy bản ghi (tài khoản đã bị xóa...) -> đăng xuất để hủy phiên vô hiệu.
if ($user === false) {
    header('Location: logout.php');
    exit;
}

$pageTitle = 'Thông tin cá nhân';
require_once __DIR__ . '/../includes/header.php';
?>
    <div class="row justify-content-center">
        <div class="col-12 col-sm-8 col-md-6 col-lg-5 col-xl-4">
            <div class="card shadow-sm">
                <div class="card-body p-4">
                    <h1 class="card-title text-center mb-4 h4">Thông tin cá nhân</h1>

                    <div class="mb-3">
                        <label class="form-label text-muted small mb-1">Ngày tạo tài khoản</label>
                        <input type="text" class="form-control" readonly
                               value="<?php echo htmlspecialchars($user['created_at'], ENT_QUOTES, 'UTF-8'); ?>">
                    </div>

                    <?php require_once __DIR__ . '/../includes/form_profile.php'; ?>
                </div>
            </div>
        </div>
    </div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
