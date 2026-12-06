<?php


/**
 * US03-01 – Trang hiển thị thông tin cá nhân.
 * http://localhost/He_thong_quan_ly_chi_tieu_ca_nhan_gia_dinh_nhom_03/auth/profile.php
 *
 * - Chặn người dùng chưa đăng nhập bằng requireLogin().
 * - Hiển thị thông tin hồ sơ (getUserProfileById) + ngày tạo tài khoản (chỉ đọc).
 * - Nhúng biểu mẫu chỉnh sửa qua includes/form_profile.php (POST -> profile_process.php).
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
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Thông tin cá nhân - Family Finance</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">


<div class="container">
    <div class="row justify-content-center align-items-center min-vh-100">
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


                    <div class="d-grid mt-3">
                        <a href="logout.php" class="btn btn-outline-secondary">Đăng xuất</a>
                    </div>
                </div>
            </div>


            <p class="text-center text-muted small mt-3 mb-4">
                Family Finance - Quản lý chi tiêu cá nhân &amp; gia đình
            </p>
        </div>
    </div>
</div>


<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>


