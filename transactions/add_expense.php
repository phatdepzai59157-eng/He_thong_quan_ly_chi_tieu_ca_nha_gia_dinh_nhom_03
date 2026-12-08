<?php


/**
 * US06-01 – Trang thêm khoản chi tiêu.
 * http://localhost/He_thong_quan_ly_chi_tieu_ca_nha_gia_dinh_nhom_03/transactions/add_expense.php
 *
 * - Chặn người dùng chưa đăng nhập bằng requireLogin().
 * - Nạp danh sách danh mục chi tiêu rồi nhúng form_expense.php (POST -> expense_process.php).
 */


require_once __DIR__ . '/../includes/auth_guard.php';
requireLogin('../auth/login.php');


require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../models/expense_model.php';


// Lấy danh sách danh mục chi tiêu (hệ thống + của người dùng).
$categories = getExpenseCategories($pdo, getCurrentUserId());
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Thêm khoản chi tiêu - Family Finance</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">


<div class="container">
    <div class="row justify-content-center align-items-center min-vh-100">
        <div class="col-12 col-sm-8 col-md-6 col-lg-5 col-xl-4">
            <div class="card shadow-sm">
                <div class="card-body p-4">
                    <h1 class="card-title text-center mb-4 h4">Thêm khoản chi tiêu</h1>


                    <?php require_once __DIR__ . '/../includes/form_expense.php'; ?>


                    <div class="d-flex justify-content-between mt-3">
                        <a href="../auth/profile.php" class="text-decoration-none small">Hồ sơ cá nhân</a>
                        <a href="../auth/logout.php" class="text-decoration-none small">Đăng xuất</a>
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



