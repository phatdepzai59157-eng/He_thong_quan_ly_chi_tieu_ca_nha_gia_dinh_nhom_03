<?php


/**
 * US07-01 – Trang hiển thị danh sách giao dịch.
 * http://localhost/He_thong_quan_ly_chi_tieu_ca_nha_gia_dinh_nhom_03/transactions/list.php
 *
 * - Nạp dữ liệu + xác thực đăng nhập qua list_process.php (chế độ nhúng).
 * - Hiển thị bảng giao dịch (form_transaction_item.php) + phân trang + điều hướng.
 * - KHÔNG có form tìm kiếm/lọc (US10) và KHÔNG có nút Sửa/Xóa (US08).
 */


require_once __DIR__ . '/list_process.php';
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Danh sách giao dịch - Family Finance</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">


<div class="container py-4">
    <div class="row justify-content-center">
        <div class="col-12 col-xl-10">


            <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
                <h1 class="h4 mb-0">Danh sách giao dịch</h1>
                <nav class="d-flex flex-wrap gap-2">
                    <a href="add_income.php" class="btn btn-sm btn-outline-success">Thêm thu nhập</a>
                    <a href="add_expense.php" class="btn btn-sm btn-outline-primary">Thêm chi tiêu</a>
                    <a href="categories.php" class="btn btn-sm btn-outline-secondary">Danh mục</a>
                    <a href="../auth/profile.php" class="btn btn-sm btn-outline-secondary">Hồ sơ cá nhân</a>
                    <a href="../auth/logout.php" class="btn btn-sm btn-outline-danger">Đăng xuất</a>
                </nav>
            </div>


            <?php if (isset($_GET['error']) && $_GET['error'] !== ''): ?>
            <div class="alert alert-danger" role="alert">
                <?php echo htmlspecialchars($_GET['error'], ENT_QUOTES, 'UTF-8'); ?>
            </div>
            <?php endif; ?>


            <?php if (isset($_GET['success']) && $_GET['success'] !== ''): ?>
            <div class="alert alert-success" role="alert">
                <?php echo htmlspecialchars($_GET['success'], ENT_QUOTES, 'UTF-8'); ?>
            </div>
            <?php endif; ?>


            <?php if ($errorMessage !== ''): ?>
            <div class="alert alert-warning" role="alert">
                <?php echo htmlspecialchars($errorMessage, ENT_QUOTES, 'UTF-8'); ?>
            </div>
            <?php endif; ?>


            <?php if (count($transactions) === 0): ?>
            <div class="card shadow-sm">
                <div class="card-body p-4 text-center">
                    <p class="mb-4">Chưa có giao dịch nào được ghi nhận.</p>
                    <a href="add_income.php" class="btn btn-success">+ Thêm thu nhập</a>
                    <a href="add_expense.php" class="btn btn-primary">- Thêm chi tiêu</a>
                </div>
            </div>
            <?php else: ?>
            <div class="card shadow-sm">
                <div class="card-body p-0">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Ngày giao dịch</th>
                                <th>Danh mục</th>
                                <th>Loại giao dịch</th>
                                <th class="text-end">Số tiền</th>
                                <th>Ghi chú</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($transactions as $transaction): ?>
                                <?php require __DIR__ . '/../includes/form_transaction_item.php'; ?>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>


            <?php if ($totalPages > 1): ?>
            <nav class="mt-3" aria-label="Phân trang danh sách giao dịch">
                <ul class="pagination justify-content-center flex-wrap mb-0">
                    <li class="page-item <?php echo ($currentPage <= 1) ? 'disabled' : ''; ?>">
                        <a class="page-link" href="?page=<?php echo max(1, $currentPage - 1); ?>">&laquo; Trước</a>
                    </li>


                    <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                    <li class="page-item <?php echo ($i === $currentPage) ? 'active' : ''; ?>">
                        <a class="page-link" href="?page=<?php echo $i; ?>"><?php echo $i; ?></a>
                    </li>
                    <?php endfor; ?>


                    <li class="page-item <?php echo ($currentPage >= $totalPages) ? 'disabled' : ''; ?>">
                        <a class="page-link" href="?page=<?php echo min($totalPages, $currentPage + 1); ?>">Sau &raquo;</a>
                    </li>
                </ul>
            </nav>
            <?php endif; ?>


            <p class="text-muted small mt-3 mb-0 text-center">
                Tổng cộng <?php echo (int) $totalTransactions; ?> giao dịch &mdash;
                Trang <?php echo (int) $currentPage; ?>/<?php echo (int) $totalPages; ?>
            </p>
            <?php endif; ?>


            <p class="text-center text-muted small mt-4">
                Family Finance - Quản lý chi tiêu cá nhân &amp; gia đình
            </p>


        </div>
    </div>
</div>


<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>


