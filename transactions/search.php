<?php

/**
 * US10-01 – Trang danh sách có chức năng tìm kiếm và lọc giao dịch.
 * http://localhost/He_thong_quan_ly_chi_tieu_ca_nha_gia_dinh_nhom_03/transactions/search.php
 *
 * - Nạp dữ liệu + xác thực đăng nhập qua search_process.php (chế độ nhúng).
 * - Nhúng thanh tìm kiếm/bộ lọc (form_transaction_filter.php) và bảng kết quả
 *   dùng chung form_transaction_item.php với trang danh sách (list.php), gồm
 *   cột "Thao tác" có nút Sửa/Xóa (liên kết US08).
 * - Không chỉnh sửa logic xử lý dữ liệu của US07/US08.
 * - Dùng header.php / footer.php làm giao diện chung toàn hệ thống.
 */

require_once __DIR__ . '/search_process.php';

$pageTitle = 'Tìm kiếm & Lọc giao dịch';
require_once __DIR__ . '/../includes/header.php';
?>
    <div class="row justify-content-center">
        <div class="col-12 col-xl-10">

            <h1 class="h4 mb-3">Tìm kiếm &amp; Lọc giao dịch</h1>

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
                    <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Ngày giao dịch</th>
                                <th>Danh mục</th>
                                <th>Loại giao dịch</th>
                                <th class="text-end">Số tiền</th>
                                <th>Ghi chú</th>
                                <th class="text-center">Thao tác</th>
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
            </div>
            <?php endif; ?>

        </div>
    </div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
