<?php


/**
 * US21-01 – Trang hiển thị biểu đồ thống kê chi tiêu theo danh mục.
 * http://localhost/He_thong_quan_ly_chi_tieu_ca_nha_gia_dinh_nhom_03/reports/category_chart.php
 *
 * - Nạp sẵn dữ liệu qua category_chart_process.php (require_once ở đầu file):
 *   $chartData, $filters, $periodLabel, $membership, $errorMessage.
 * - includes/header.php + includes/footer.php đã tồn tại trong workspace
 *   -> dùng giao diện chung toàn hệ thống (không chỉnh sửa 2 file này).
 * - Nhúng biểu đồ bằng require_once includes/form_category_chart.php.
 *
 * Không có: báo cáo tháng chi tiết (US22).
 *
 * Phụ thuộc (đã tồn tại):
 * - reports/category_chart_process.php (US21-02)
 * - includes/form_category_chart.php (US21-05)
 * - includes/val_category_chart.php (US21-03)
 * - models/category_chart_model.php (US21-06)
 * - includes/header.php, includes/footer.php (giao diện dùng chung)
 */


// Nạp dữ liệu + xác thực đăng nhập (3 chế độ xem trong category_chart_process.php).
require_once __DIR__ . '/category_chart_process.php';


// Giao diện dùng chung toàn hệ thống.
$pageTitle = 'Biểu đồ chi tiêu theo danh mục';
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
    <h1 class="h4 mb-2">Biểu đồ chi tiêu theo danh mục</h1>


    <nav class="nav nav-pills ff-subnav mb-4" aria-label="Điều hướng nhóm trang Báo cáo">
        <a class="nav-link active" href="category_chart.php">Biểu đồ danh mục</a>
        <a class="nav-link" href="monthly.php">Báo cáo thu chi tháng</a>
    </nav>
    <p class="text-muted small mb-4">
        Phân bổ chi tiêu theo từng danh mục dưới dạng biểu đồ tròn hoặc biểu đồ cột.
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
                    <form action="category_chart.php" method="GET"
                          class="row g-2 align-items-end mb-4">
                        <div class="col-6 col-md-3">
                            <label for="chart_scope" class="form-label small">Phạm vi</label>
                            <select name="scope" id="chart_scope" class="form-select form-select-sm">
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
                        <div class="col-6 col-md-2">
                            <label for="chart_month" class="form-label small">Tháng</label>
                            <select name="month" id="chart_month" class="form-select form-select-sm">
                                <?php for ($m = 1; $m <= 12; $m++): ?>
                                    <option value="<?= $m; ?>"
                                        <?= ($filters['month'] === $m) ? 'selected' : ''; ?>>
                                        Tháng <?= $m; ?>
                                    </option>
                                <?php endfor; ?>
                            </select>
                        </div>
                        <div class="col-6 col-md-2">
                            <label for="chart_year" class="form-label small">Năm</label>
                            <input type="number" name="year" id="chart_year"
                                   min="2000" max="2100" class="form-control form-control-sm"
                                   value="<?= (int) $filters['year']; ?>">
                        </div>
                        <div class="col-6 col-md-3">
                            <label for="chart_type" class="form-label small">Kiểu biểu đồ</label>
                            <select name="chart_type" id="chart_type" class="form-select form-select-sm">
                                <option value="doughnut"
                                    <?= ($filters['chart_type'] === 'doughnut') ? 'selected' : ''; ?>>
                                    Biểu đồ tròn rỗng (Doughnut)
                                </option>
                                <option value="pie"
                                    <?= ($filters['chart_type'] === 'pie') ? 'selected' : ''; ?>>
                                    Biểu đồ tròn (Pie)
                                </option>
                                <option value="bar"
                                    <?= ($filters['chart_type'] === 'bar') ? 'selected' : ''; ?>>
                                    Biểu đồ cột (Bar)
                                </option>
                            </select>
                        </div>
                        <div class="col-12 col-md-2 d-grid">
                            <button type="submit" class="btn btn-sm btn-primary">Xem biểu đồ</button>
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
                            Bạn chưa tham gia nhóm gia đình nào nên chưa có biểu đồ chi tiêu gia đình.
                            <a href="../family/create.php" class="alert-link fw-semibold">Tạo nhóm gia đình</a> hoặc
                            <a href="../family/invite.php" class="alert-link fw-semibold">Tham gia bằng mã mời</a>.
                        </div>
                    <?php endif; ?>


                    <!-- Thẻ biểu đồ + bảng chi tiết -->
                    <?php if ($errorMessage === ''
                        && ($filters['scope'] === 'personal' || $membership !== false)
                    ): ?>
                        <div class="card border mb-3">
                            <div class="card-header bg-white">
                                <strong>Phân bổ chi tiêu theo danh mục</strong>
                            </div>
                            <div class="card-body p-4">
                                <?php require_once __DIR__ . '/../includes/form_category_chart.php'; ?>
                            </div>
                        </div>
                    <?php endif; ?>


                    <!-- Liên kết điều hướng nhanh -->
                    <div class="d-flex flex-wrap gap-2">
                        <a href="../dashboard/index.php" class="btn btn-sm btn-outline-primary">
                            Tổng quan tài chính
                        </a>
                        <a href="../transactions/add_expense.php" class="btn btn-sm btn-outline-danger">
                            + Thêm chi tiêu
                        </a>
                        <a href="../transactions/list.php" class="btn btn-sm btn-outline-secondary">
                            Danh sách giao dịch
                        </a>
                    </div>


                </div>
            </div>


        </div>
    </div>


<?php require_once __DIR__ . '/../includes/footer.php'; ?>
