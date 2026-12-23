<?php


/**
 * US18-01 – Trang hiển thị tình trạng sử dụng ngân sách.
 * http://localhost/He_thong_quan_ly_chi_tieu_ca_nha_gia_dinh_nhom_03/budgets/tracking.php
 *
 * - Nạp sẵn dữ liệu qua tracking_process.php (require_once ở đầu file):
 *   $trackingItems, $summary, $filters, $membership, $errorMessage.
 * - includes/header.php + includes/footer.php đã tồn tại trong workspace
 *   -> dùng giao diện chung toàn hệ thống ($pageTitle gán sau tracking_process).
 * - Vòng lặp hiển thị từng mục bằng `require` (không require_once).
 *
 * Không có: cảnh báo vượt ngân sách (US19), biểu đồ/báo cáo (US21-US22).
 *
 * Phụ thuộc (đã tồn tại):
 * - budgets/tracking_process.php (US18-02)
 * - includes/form_budget_tracking.php (US18-05)
 * - includes/val_budget_tracking.php (US18-03)
 * - models/budget_tracking_model.php (US18-06)
 * - includes/header.php, includes/footer.php (giao diện dùng chung)
 */


// Nạp dữ liệu + xác thực đăng nhập (3 chế độ xem trong tracking_process.php).
require_once __DIR__ . '/tracking_process.php';


// Giao diện dùng chung toàn hệ thống.
$pageTitle = 'Theo dõi ngân sách';
require_once __DIR__ . '/../includes/header.php';
?>
    <h1 class="h4 mb-2">Theo dõi ngân sách</h1>


    <nav class="nav nav-pills ff-subnav mb-4" aria-label="Điều hướng nhóm trang Ngân sách">
        <a class="nav-link" href="personal.php">Cá nhân</a>
        <a class="nav-link" href="family.php">Gia đình</a>
        <a class="nav-link active" href="tracking.php">Theo dõi</a>
        <a class="nav-link" href="../dashboard/budget_alerts.php">Cảnh báo</a>
    </nav>
    <p class="text-muted small mb-4">
        Theo dõi tỷ lệ sử dụng ngân sách cá nhân và gia đình theo kỳ.
    </p>


    <div class="row justify-content-center">
        <div class="col-12 col-xl-10">


            <div class="card shadow-sm mb-4">
                <div class="card-header bg-white">
                    <strong>Theo dõi ngân sách đã sử dụng</strong>
                </div>
                <div class="card-body p-4">


                    <!-- Biểu mẫu lọc -->
                    <form action="tracking.php" method="GET"
                          class="row g-2 align-items-end mb-4">
                        <div class="col-12 col-md-3">
                            <label for="tracking_scope" class="form-label small">Phạm vi</label>
                            <select name="scope" id="tracking_scope" class="form-select form-select-sm">
                                <option value="all"
                                    <?= ($filters['scope'] === 'all') ? 'selected' : ''; ?>>
                                    Tất cả
                                </option>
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
                            <label for="tracking_month" class="form-label small">Tháng</label>
                            <select name="month" id="tracking_month" class="form-select form-select-sm">
                                <?php for ($m = 1; $m <= 12; $m++): ?>
                                    <option value="<?= $m; ?>"
                                        <?= ($filters['month'] === $m) ? 'selected' : ''; ?>>
                                        Tháng <?= $m; ?>
                                    </option>
                                <?php endfor; ?>
                            </select>
                        </div>
                        <div class="col-6 col-md-3">
                            <label for="tracking_year" class="form-label small">Năm</label>
                            <input type="number" name="year" id="tracking_year"
                                   min="2000" max="2100" class="form-control form-control-sm"
                                   value="<?= (int) $filters['year']; ?>">
                        </div>
                        <div class="col-12 col-md-3 d-grid">
                            <button type="submit" class="btn btn-sm btn-primary">Xem</button>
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
                            Bạn chưa tham gia nhóm gia đình nào nên chưa có ngân sách gia đình để theo dõi.
                            <a href="../family/create.php" class="alert-link fw-semibold">Tạo nhóm gia đình</a> hoặc
                            <a href="../family/invite.php" class="alert-link fw-semibold">Tham gia bằng mã mời</a>.
                        </div>
                    <?php endif; ?>


                    <!-- Card tổng hợp kỳ theo dõi -->
                    <div class="card bg-light border mb-4">
                        <div class="card-body p-4">
                            <div class="row g-3 text-center mb-3">
                                <div class="col-4">
                                    <div class="text-muted small">Ngân sách ban đầu</div>
                                    <div class="fw-bold">
                                        <?= number_format((float) $summary['total_budget'], 0, ',', '.'); ?> VNĐ
                                    </div>
                                </div>
                                <div class="col-4">
                                    <div class="text-muted small">Đã chi tiêu</div>
                                    <div class="fw-bold text-primary">
                                        <?= number_format((float) $summary['total_spent'], 0, ',', '.'); ?> VNĐ
                                    </div>
                                </div>
                                <div class="col-4">
                                    <div class="text-muted small">Còn lại</div>
                                    <div class="fw-bold">
                                        <?= number_format((float) $summary['total_remaining'], 0, ',', '.'); ?> VNĐ
                                    </div>
                                </div>
                            </div>


                            <div class="progress" style="height: 20px;"
                                 role="progressbar"
                                 aria-valuenow="<?= (float) $summary['progress_percent']; ?>"
                                 aria-valuemin="0"
                                 aria-valuemax="100">
                                <div class="progress-bar bg-primary"
                                     style="width: <?= (float) $summary['progress_percent']; ?>%"
                                     role="progressbar"
                                     aria-valuenow="<?= (float) $summary['progress_percent']; ?>"
                                     aria-valuemin="0"
                                     aria-valuemax="100">
                                    <?= number_format((float) $summary['overall_percent'], 1, ',', '.'); ?>%
                                </div>
                            </div>
                        </div>
                    </div>


                    <!-- Danh sách các mục theo dõi -->
                    <?php if (count($trackingItems) === 0): ?>
                        <div class="alert alert-light border mb-0" role="alert">
                            Chưa có ngân sách nào trong kỳ này để theo dõi.
                            <a href="personal.php" class="alert-link fw-semibold">Tạo ngân sách cá nhân</a> hoặc
                            <a href="family.php" class="alert-link fw-semibold">Tạo ngân sách gia đình</a>.
                        </div>
                    <?php else: ?>
                        <?php foreach ($trackingItems as $trackingItem): ?>
                            <?php require __DIR__ . '/../includes/form_budget_tracking.php'; ?>
                        <?php endforeach; ?>
                    <?php endif; ?>


                </div>
            </div>


        </div>
    </div>


<?php require_once __DIR__ . '/../includes/footer.php'; ?>
