<?php


/**
 * US06-01 – Trang thêm khoản chi tiêu.
 * http://localhost/He_thong_quan_ly_chi_tieu_ca_nha_gia_dinh_nhom_03/transactions/add_expense.php
 *
 * - Chặn người dùng chưa đăng nhập bằng requireLogin().
 * - Nạp danh sách danh mục chi tiêu rồi nhúng form_expense.php (POST -> expense_process.php).
 * - Dùng header.php / footer.php làm giao diện chung toàn hệ thống.
 */


require_once __DIR__ . '/../includes/auth_guard.php';
requireLogin('../auth/login.php');


require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../models/expense_model.php';


// Lấy danh sách danh mục chi tiêu (hệ thống + của người dùng).
$categories = getExpenseCategories($pdo, getCurrentUserId());


$pageTitle = 'Thêm khoản chi tiêu';
require_once __DIR__ . '/../includes/header.php';
?>
    <!-- Điều hướng quay lại danh sách giao dịch (Sprint 4). -->
    <div class="mb-3">
        <a href="list.php" class="btn btn-sm btn-outline-secondary">&larr; Quay lại danh sách giao dịch</a>
    </div>
    <div class="row justify-content-center">
        <div class="col-12 col-sm-8 col-md-6 col-lg-5 col-xl-4">
            <div class="card shadow-sm">
                <div class="card-body p-4">
                    <h1 class="card-title text-center mb-4 h4">Thêm khoản chi tiêu</h1>


                    <?php require_once __DIR__ . '/../includes/form_expense.php'; ?>
                </div>
            </div>
        </div>
    </div>


<?php require_once __DIR__ . '/../includes/footer.php'; ?>
