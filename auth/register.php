<?php


/**
 * US01-01 – Trang giao diện đăng ký tài khoản.
 *
 * Trang hiển thị biểu mẫu đăng ký (nhúng qua includes/form_register.php).
 * Biểu mẫu POST tới register_process.php (xử lý riêng, chưa tồn tại).
 */


?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Đăng ký tài khoản - Family Finance</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">


<div class="container">
    <div class="row justify-content-center align-items-center min-vh-100">
        <div class="col-12 col-sm-8 col-md-6 col-lg-5 col-xl-4">
            <div class="card shadow-sm">
                <div class="card-body p-4">
                    <h1 class="card-title text-center mb-4 h4">Đăng ký tài khoản</h1>


                    <?php require_once __DIR__ . '/../includes/form_register.php'; ?>


                    <p class="text-center mt-3 mb-0">
                        <a href="login.php" class="text-decoration-none">Đã có tài khoản? Đăng nhập</a>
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
