<?php


/**
 * US20-01 – Trang Dashboard tổng quan tài chính (tổng thu, chi, số dư).
 * http://localhost/He_thong_quan_ly_chi_tieu_ca_nha_gia_dinh_nhom_03/dashboard/index.php
 *
 * - Nạp sẵn dữ liệu qua summary_process.php (require_once ở đầu file):
 *   $summary, $sqlTotals, $filters, $periodLabel, $membership, $errorMessage.
 * - includes/header.php + includes/footer.php đã tồn tại trong workspace
 *   -> dùng giao diện chung toàn hệ thống (không chỉnh sửa 2 file này).
 * - Nhúng 3 thẻ thống kê bằng require_once includes/form_finance_summary.php.
 *
 * Không có: biểu đồ danh mục (US21), báo cáo tháng chi tiết (US22),
 * bảng cảnh báo ngân sách (US19).
 *
 * Phụ thuộc (đã tồn tại):
 * - dashboard/summary_process.php (US20-02)
 * - includes/form_finance_summary.php (US20-05)
 * - includes/val_finance_summary.php (US20-03)
 * - models/finance_summary_model.php (US20-06)
 * - includes/header.php, includes/footer.php (giao diện dùng chung)
 */


// Nạp dữ liệu + xác thực đăng nhập (3 chế độ xem trong summary_process.php).
require_once __DIR__ . '/summary_process.php';


// Giao diện dùng chung toàn hệ thống.
$pageTitle = 'Tổng quan tài chính';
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
    <h1 class="h4 mb-2">Tổng quan tài chính</h1>


    <nav class="nav nav-pills ff-subnav mb-4" aria-label="Điều hướng nhóm trang Tổng quan">
        <a class="nav-link active" href="index.php">Tổng quan</a>
        <a class="nav-link" href="budget_alerts.php">Cảnh báo ngân sách</a>
        <a class="nav-link" href="../reports/category_chart.php">Biểu đồ chi tiêu</a>
        <a class="nav-link" href="../reports/monthly.php">Báo cáo thu chi</a>
    </nav>
    <p class="text-muted small mb-4">
        Theo dõi tổng thu, tổng chi và số dư theo kỳ — áp dụng cho cá nhân hoặc cả gia đình.
    </p>


    <div class="row justify-content-center">
        <div class="col-12 col-xl-10">


            <div class="card shadow-sm mb-4">
                <!-- Tiêu đề card đã gộp vào h1 phía trên (tránh tiêu đề lặp). -->
                <div class="card-body p-4">


                    <!-- Nhãn phạm vi + kỳ thống kê -->
                    <div class="d-flex flex-wrap align-items-center gap-2 mb-3">
                        <span class="badge bg-info text-dark">
                            <?= htmlspecialchars($scopeLabel, ENT_QUOTES, 'UTF-8'); ?>
                        </span>
                        <span class="badge bg-light text-dark border">
                            <?= htmlspecialchars($periodLabel, ENT_QUOTES, 'UTF-8'); ?>
                        </span>
                    </div>


                    <!-- Biểu mẫu lọc -->
                    <form action="index.php" method="GET"
                          class="row g-2 align-items-end mb-4">
                        <div class="col-6 col-md-3">
                            <label for="summary_scope" class="form-label small">Phạm vi</label>
                            <select name="scope" id="summary_scope" class="form-select form-select-sm">
                                <option value="personal"
                                    <?= ($filters['scope'] === 'personal') ? 'selected' : ''; ?>>
                                    Cá nhân
                                </option>
                                <option value="family"
                                    <?= ($filters['scope'] === 'family') ? 'selected' : ''; ?>>
                                    Gia đình
                                </option>
                            </select>
                        </div>
                        <div class="col-6 col-md-3">
                            <label for="summary_period" class="form-label small">Kỳ thống kê</label>
                            <select name="period" id="summary_period" class="form-select form-select-sm">
                                <option value="month"
                                    <?= ($filters['period'] === 'month') ? 'selected' : ''; ?>>
                                    Theo tháng
                                </option>
                                <option value="year"
                                    <?= ($filters['period'] === 'year') ? 'selected' : ''; ?>>
                                    Theo năm
                                </option>
                                <option value="all"
                                    <?= ($filters['period'] === 'all') ? 'selected' : ''; ?>>
                                    Toàn bộ thời gian
                                </option>
                            </select>
                        </div>
                        <div class="col-6 col-md-2">
                            <label for="summary_month" class="form-label small">Tháng</label>
                            <select name="month" id="summary_month" class="form-select form-select-sm">
                                <?php for ($m = 1; $m <= 12; $m++): ?>
                                    <option value="<?= $m; ?>"
                                        <?= ($filters['month'] === $m) ? 'selected' : ''; ?>>
                                        Tháng <?= $m; ?>
                                    </option>
                                <?php endfor; ?>
                            </select>
                        </div>
                        <div class="col-6 col-md-2">
                            <label for="summary_year" class="form-label small">Năm</label>
                            <input type="number" name="year" id="summary_year"
                                   min="2000" max="2100" class="form-control form-control-sm"
                                   value="<?= (int) $filters['year']; ?>">
                        </div>
                        <div class="col-12 col-md-2 d-grid">
                            <button type="submit" class="btn btn-sm btn-primary">Xem thống kê</button>
                        </div>
                    </form>


                    <!-- Lỗi tham số (nếu có) -->
                    <?php if ($errorMessage !== ''): ?>
                        <div class="alert alert-danger" role="alert">
                            <?= htmlspecialchars($errorMessage, ENT_QUOTES, 'UTF-8'); ?>
                        </div>
                    <?php endif; ?>


                    <!-- Phạm vi Gia đình nhưng chưa có nhóm -->
                    <?php if ($filters['scope'] === 'family' && $membership === false): ?>
                        <div class="alert alert-info" role="alert">
                            Bạn chưa tham gia nhóm gia đình nào nên chưa có thống kê tài chính gia đình.
                            <a href="../family/create.php" class="alert-link fw-semibold">Tạo nhóm gia đình</a> hoặc
                            <a href="../family/invite.php" class="alert-link fw-semibold">Tham gia bằng mã mời</a>.
                        </div>
                    <?php endif; ?>


                    <!-- 3 thẻ thống kê tài chính -->
                    <?php require_once __DIR__ . '/../includes/form_finance_summary.php'; ?>


                    <!-- Chưa có giao dịch trong kỳ -->
                    <?php if ($errorMessage === ''
                        && ($filters['scope'] === 'personal' || $membership !== false)
                        && (int) $summary['transaction_count'] === 0
                    ): ?>
                        <div class="alert alert-light border mt-3" role="alert">
                            Chưa có giao dịch nào trong kỳ thống kê này.
                        </div>
                    <?php endif; ?>


                    <!-- Thao tác nhanh -->
                    <div class="card border mt-3">
                        <div class="card-body p-3">
                            <div class="small text-muted mb-2">Thao tác nhanh</div>
                            <div class="d-flex flex-wrap gap-2">
                                <a href="../transactions/add_income.php" class="btn btn-sm btn-success">
                                    + Thêm thu nhập
                                </a>
                                <a href="../transactions/add_expense.php" class="btn btn-sm btn-danger">
                                    - Thêm chi tiêu
                                </a>
                                <a href="../transactions/list.php" class="btn btn-sm btn-outline-primary">
                                    Xem danh sách giao dịch
                                </a>
                                <a href="budget_alerts.php" class="btn btn-sm btn-outline-warning">
                                    Cảnh báo ngân sách
                                </a>
                            </div>
                        </div>
                    </div>


                </div>
            </div>


        </div>
    </div>


<?php require_once __DIR__ . '/../includes/footer.php'; ?>
