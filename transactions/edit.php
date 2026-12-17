<?php

/**
 * US08-01 – Trang chỉnh sửa thông tin giao dịch và nút xóa.
 * http://localhost/He_thong_quan_ly_chi_tieu_ca_nha_gia_dinh_nhom_03/transactions/edit.php?id=<transaction_id>
 *
 * - Chặn người dùng chưa đăng nhập bằng requireLogin().
 * - Kiểm tra id và quyền sở hữu giao dịch (getTransactionByIdAndUser()).
 * - Nạp danh mục theo loại giao dịch rồi nhúng form_transaction_edit.php
 *   (2 form POST -> edit_delete_process.php với action=update / delete).
 * - Dùng header.php / footer.php làm giao diện chung toàn hệ thống
 *   (footer.php đã nạp Bootstrap JS Bundle cho Modal xác nhận xóa).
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

// Giao diện dùng chung toàn hệ thống - đặt SAU requireLogin()
// và SAU mọi lệnh header('Location: ...') ở phía trên.
$pageTitle = 'Chỉnh sửa giao dịch';
require_once __DIR__ . '/../includes/header.php';
?>
    <div class="row justify-content-center">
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

        </div>
    </div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
