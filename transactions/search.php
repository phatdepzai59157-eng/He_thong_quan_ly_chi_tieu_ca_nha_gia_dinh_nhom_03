<?php


/**
 * US10-01 – Trang danh sách có chức năng tìm kiếm và lọc giao dịch.
 * http://localhost/He_thong_quan_ly_chi_tieu_ca_nha_gia_dinh_nhom_03/transactions/search.php
 *
 * - Nạp dữ liệu + xác thực đăng nhập qua search_process.php (chế độ nhúng).
 * - Nhúng thanh tìm kiếm/bộ lọc (form_transaction_filter.php) và bảng kết quả
 *   dùng chung form_transaction_item.php với trang danh sách (list.php).
 * - KHÔNG chỉnh sửa file US07/US08.
 */


require_once __DIR__ . '/search_process.php';
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Tìm kiếm &amp; Lọc giao dịch - Family Finance</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">


<div class="container py-4">
    <div class="row justify-content-center">
        <div class="col-12 col-xl-10">


            <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
                <h1 class="h4 mb-0">Tìm kiếm &amp; Lọc giao dịch</h1>
                <nav class="d-flex flex-wrap gap-2">
                    <a href="list.php" class="btn btn-sm btn-outline-secondary">Danh sách giao dịch</a>
                    <a href="add_income.php" class="btn btn-sm btn-outline-success">Thêm thu nhập</a>
                    <a href="add_expense.php" class="btn btn-sm btn-outline-primary">Thêm chi tiêu</a>
                    <a href="categories.php" class="btn btn-sm btn-outline-secondary">Danh mục</a>
                    <a href="../auth/profile.php" class="btn btn-sm btn-outline-secondary">Hồ sơ cá nhân</a>
                    <a href="../auth/logout.php" class="btn btn-sm btn-outline-danger">Đăng xuất</a>
                </nav>
            </div>


            <div class="card shadow-sm mb-3">
                <div class="card-body p-4">
                    <?php require_once __DIR__ . '/../includes/form_transaction_filter.php'; ?>
                </div>
            </div>


            <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
                <p class="mb-0">
                    Tìm thấy <strong><?php echo count($transactions); ?></strong> giao dịch
                    <?php if ($hasActiveFilter): ?>
                    <span class="badge bg-info-subtle text-info-emphasis">Đang bật bộ lọc</span>
                    <?php endif; ?>
                </p>
            </div>


            <?php if (count($transactions) === 0): ?>
            <div class="alert alert-warning" role="alert">
                <p class="mb-3">Không tìm thấy giao dịch nào phù hợp với điều kiện tìm kiếm và lọc.</p>
                <a href="search.php" class="btn btn-outline-secondary btn-sm">Đặt lại bộ lọc</a>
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


