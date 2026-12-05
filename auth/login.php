<?php


/**
 * US02-01 – Trang giao diện đăng nhập và điều hướng sau đăng nhập.
 * http://localhost/He_thong_quan_ly_chi_tieu_ca_nha_gia_dinh_nhom_03/auth/login.php
 *
 * - Đã đăng nhập: chuyển hướng sang profile.php (nếu file tồn tại);
 *   ngược lại hiển thị Card thông báo kèm nút Đăng xuất (logout.php).
 * - Chưa đăng nhập: hiển thị biểu mẫu đăng nhập (nhúng qua includes/form_login.php).
 */


require_once __DIR__ . '/../includes/auth_guard.php';


// Người dùng đã đăng nhập -> điều hướng sau đăng nhập.
if (isLoggedIn()) {
    if (file_exists(__DIR__ . '/profile.php')) {
        header('Location: profile.php');
        exit;
    }


    // profile.php chưa tồn tại: hiển thị thông báo đang đăng nhập.
    $fullName = $_SESSION['full_name'] ?? '';
    ?>
    <!DOCTYPE html>
    <html lang="vi">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>Đăng nhập - Family Finance</title>
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    </head>
    <body class="bg-light">


    <div class="container">
        <div class="row justify-content-center align-items-center min-vh-100">
            <div class="col-12 col-sm-8 col-md-6 col-lg-5 col-xl-4">
                <div class="card shadow-sm">
                    <div class="card-body p-4 text-center">
                        <h1 class="card-title mb-3 h4">Bạn đã đăng nhập</h1>
                        <p class="mb-4">
                            Xin chào,
                            <strong><?php echo htmlspecialchars($fullName, ENT_QUOTES, 'UTF-8'); ?></strong>!
                        </p>
                        <a href="logout.php" class="btn btn-outline-secondary">Đăng xuất</a>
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
    <?php
    exit;
}


// Người dùng chưa đăng nhập: hiển thị biểu mẫu đăng nhập.
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Đăng nhập - Family Finance</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">


<div class="container">
    <div class="row justify-content-center align-items-center min-vh-100">
        <div class="col-12 col-sm-8 col-md-6 col-lg-5 col-xl-4">
            <div class="card shadow-sm">
                <div class="card-body p-4">
                    <h1 class="card-title text-center mb-4 h4">Đăng nhập</h1>


                    <?php require_once __DIR__ . '/../includes/form_login.php'; ?>


                    <p class="text-center mt-3 mb-0">
                        <a href="register.php" class="text-decoration-none">Chưa có tài khoản? Đăng ký ngay</a>
                    </p>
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



