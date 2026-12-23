<?php


/**
 * US22-01 – Trang hiển thị báo cáo thu chi hàng tháng.
 * http://localhost/He_thong_quan_ly_chi_tieu_ca_nha_gia_dinh_nhom_03/reports/monthly.php
 *
 * - Nạp sẵn dữ liệu qua monthly_process.php (require_once ở đầu file):
 *   $report, $previousReport, $monthComparison, $topExpenses, $filters,
 *   $periodLabel, $previousPeriodLabel, $membership, $errorMessage.
 * - includes/header.php + includes/footer.php đã tồn tại trong workspace
 *   -> dùng giao diện chung toàn hệ thống (không chỉnh sửa 2 file này).
 * - Nhúng nội dung bằng require_once includes/form_monthly_report.php.
 *
 * Không có: xuất Excel/PDF, biểu đồ danh mục (US21).
 *
 * Phụ thuộc (đã tồn tại):
 * - reports/monthly_process.php (US22-02)
 * - includes/form_monthly_report.php (US22-05)
 * - includes/val_monthly_report.php (US22-03)
 * - models/monthly_report_model.php (US22-06)
 * - includes/header.php, includes/footer.php (giao diện dùng chung)
 */


// Nạp dữ liệu + xác thực đăng nhập (3 chế độ xem trong monthly_process.php).
require_once __DIR__ . '/monthly_process.php';


// Giao diện dùng chung toàn hệ thống.
$pageTitle = 'Báo cáo thu chi hàng tháng';
require_once __DIR__ . '/../includes/header.php';


// Nhãn phạm vi hiển thị.
$scopeLabel = 'Cá nhân';
if ($filters['scope'] === 'family') {
    if ($membership !== false) {
        $scopeLabel = 'Gia đình - ' . (string) ($membership['family_name'] ?? '');
    } else {
        $scopeLabel = 'Gia đình';
    }
}
?>
    <h1 class="h4 mb-2">Báo cáo thu chi hàng tháng</h1>


    <nav class="nav nav-pills ff-subnav mb-4" aria-label="Điều hướng nhóm trang Báo cáo">
        <a class="nav-link" href="category_chart.php">Biểu đồ danh mục</a>
        <a class="nav-link active" href="monthly.php">Báo cáo thu chi tháng</a>
    </nav>
    <p class="text-muted small mb-4">
        Tổng hợp thu, chi và số dư theo từng tháng, kèm so sánh với tháng trước.
    </p>


    <div class="row justify-content-center">
        <div class="col-12 col-xl-10">


            <div class="card shadow-sm mb-4">
                <!-- Tiêu đề card đã gộp vào h1 phía trên (tránh tiêu đề lặp). -->
                <div class="card-body p-4">


                    <!-- Nhãn phạm vi + kỳ báo cáo -->
                    <div class="d-flex flex-wrap align-items-center gap-2 mb-3">
                        <span class="badge bg-info text-dark">
                            <?= htmlspecialchars($scopeLabel, ENT_QUOTES, 'UTF-8'); ?>
                        </span>
                        <span class="badge bg-light text-dark border">
                            <?= htmlspecialchars($periodLabel, ENT_QUOTES, 'UTF-8'); ?>
                        </span>
                    </div>


                    <!-- Form chọn kỳ + bảng báo cáo + top chi tiêu -->
                    <?php require_once __DIR__ . '/../includes/form_monthly_report.php'; ?>


                </div>
            </div>


            <!-- Liên kết điều hướng nhanh -->
            <div class="d-flex flex-wrap gap-2 mb-4">
                <a href="../dashboard/index.php" class="btn btn-sm btn-outline-primary">
                    Tổng quan tài chính
                </a>
                <a href="category_chart.php" class="btn btn-sm btn-outline-warning">
                    Biểu đồ theo danh mục
                </a>
                <a href="../transactions/list.php" class="btn btn-sm btn-outline-secondary">
                    Danh sách giao dịch
                </a>
                <a href="../transactions/add_income.php" class="btn btn-sm btn-outline-success">
                    + Thêm thu nhập
                </a>
                <a href="../transactions/add_expense.php" class="btn btn-sm btn-outline-danger">
                    - Thêm chi tiêu
                </a>
            </div>


        </div>
    </div>


<?php require_once __DIR__ . '/../includes/footer.php'; ?>
