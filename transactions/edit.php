<?php


/**
 * US08-01 – Trang chỉnh sửa thông tin giao dịch và nút xóa.
 * http://localhost/He_thong_quan_ly_chi_tieu_ca_nha_gia_dinh_nhom_03/transactions/edit.php?id=<transaction_id>
 *
 * - Chặn người dùng chưa đăng nhập bằng requireLogin().
 * - Kiểm tra id và quyền sở hữu giao dịch (getTransactionByIdAndUser()).
 * - Nạp danh mục theo loại giao dịch rồi nhúng form_transaction_edit.php
 *   (2 form POST -> edit_delete_process.php với action=update / delete).
 */


require_once __DIR__ . '/../includes/auth_guard.php';
requireLogin('../auth/login.php');


require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../models/transaction_update_delete_model.php';


$userId = getCurrentUserId();
$transactionId = (int) ($_GET['id'] ?? 0);


// Thiếu id giao dịch.
if ($transactionId <= 0) {
    header('Location: list.php?error=' . urlencode('Không tìm thấy giao dịch cần chỉnh sửa'));
    exit;
}


// Không có quyền sở hữu giao dịch (hoặc giao dịch không tồn tại).
$transaction = getTransactionByIdAndUser($pdo, $transactionId, $userId);
if ($transaction === false) {
    header('Location: list.php?error=' . urlencode('Giao dịch không tồn tại hoặc bạn không có quyền truy cập'));
    exit;
}


// Danh mục theo loại giao dịch của bản ghi (danh mục hệ thống + danh mục riêng).
$categories = getCategoriesForTransactionType($pdo, $userId, $transaction['type']);


$isIncome = ($transaction['type'] === 'income');
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Chỉnh sửa giao dịch - Family Finance</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">


<div class="container">
    <div class="row justify-content-center align-items-center min-vh-100">
        <div class="col-12 col-sm-10 col-md-7 col-lg-6 col-xl-5">
            <div class="card shadow-sm">
                <div class="card-body p-4">
                    <div class="d-flex justify-content-between align-items-center mb-4 gap-2 flex-wrap">
                        <h1 class="card-title h4 mb-0">Chỉnh sửa giao dịch</h1>
                        <span class="badge <?php echo $isIncome ? 'bg-success' : 'bg-danger'; ?>">
                            <?php echo $isIncome ? 'Thu nhập' : 'Chi tiêu'; ?>
                        </span>
                    </div>


                    <?php require_once __DIR__ . '/../includes/form_transaction_edit.php'; ?>


                    <div class="mt-3 text-center">
                        <a href="list.php" class="text-decoration-none">Quay lại danh sách giao dịch</a>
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


