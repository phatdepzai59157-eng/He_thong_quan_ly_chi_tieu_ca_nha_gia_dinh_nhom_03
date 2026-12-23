<?php


/**
 * US19-01 – Trang hiển thị tình trạng cảnh báo ngân sách.
 * http://localhost/He_thong_quan_ly_chi_tieu_ca_nha_gia_dinh_nhom_03/dashboard/budget_alerts.php
 *
 * - Nạp sẵn dữ liệu qua budget_alerts_process.php (require_once ở đầu file):
 *   $alertItems, $allAlertItems, $alertSummary, $filters, $membership,
 *   $errorMessage.
 * - includes/header.php + includes/footer.php đã tồn tại trong workspace
 *   -> dùng giao diện chung toàn hệ thống (không chỉnh sửa 2 file này).
 * - Vòng lặp hiển thị từng cảnh báo bằng `require` (không require_once).
 *
 * Không có: tổng thu/chi/số dư (US20), biểu đồ (US21), báo cáo tháng (US22).
 *
 * Phụ thuộc (đã tồn tại):
 * - dashboard/budget_alerts_process.php (US19-02)
 * - includes/form_budget_alert.php (US19-05)
 * - includes/val_budget_alert.php (US19-03)
 * - models/budget_alert_model.php (US19-06)
 * - includes/header.php, includes/footer.php (giao diện dùng chung)
 */


// Nạp dữ liệu + xác thực đăng nhập (3 chế độ xem trong budget_alerts_process.php).
require_once __DIR__ . '/budget_alerts_process.php';


// Giao diện dùng chung toàn hệ thống.
$pageTitle = 'Cảnh báo ngân sách';
require_once __DIR__ . '/../includes/header.php';
?>
    <h1 class="h4 mb-2">Cảnh báo ngân sách</h1>


    <nav class="nav nav-pills ff-subnav mb-4" aria-label="Điều hướng nhóm trang Ngân sách">
        <a class="nav-link" href="../budgets/personal.php">Cá nhân</a>
        <a class="nav-link" href="../budgets/family.php">Gia đình</a>
        <a class="nav-link" href="../budgets/tracking.php">Theo dõi</a>
        <a class="nav-link active" href="budget_alerts.php">Cảnh báo</a>
    </nav>
    <p class="text-muted small mb-4">
        Xem các ngân sách đang an toàn, sắp đạt giới hạn hoặc đã vượt hạn mức trong kỳ.
    </p>


    <div class="row justify-content-center">
        <div class="col-12 col-xl-10">


            <div class="card shadow-sm mb-4">
                <!-- Tiêu đề card đã gộp vào h1 phía trên (tránh tiêu đề lặp). -->
                <div class="card-body p-4">


                    <!-- Mô tả các mức cảnh báo -->
                    <p class="text-muted small mb-3">
                        Các mức cảnh báo:
                        <span class="badge bg-success">An toàn</span> (&lt; 80%),
                        <span class="badge bg-warning text-dark">Sắp đạt giới hạn</span> (80% – 100%),
                        <span class="badge bg-danger">Vượt ngân sách</span> (&gt; 100%).
                    </p>


                    <!-- Biểu mẫu lọc -->
                    <form action="budget_alerts.php" method="GET"
                          class="row g-2 align-items-end mb-4">
                        <div class="col-6 col-md-3">
                            <label for="alert_scope" class="form-label small">Phạm vi</label>
                            <select name="scope" id="alert_scope" class="form-select form-select-sm">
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
                        <div class="col-6 col-md-2">
                            <label for="alert_month" class="form-label small">Tháng</label>
                            <select name="month" id="alert_month" class="form-select form-select-sm">
                                <?php for ($m = 1; $m <= 12; $m++): ?>
                                    <option value="<?= $m; ?>"
                                        <?= ($filters['month'] === $m) ? 'selected' : ''; ?>>
                                        Tháng <?= $m; ?>
                                    </option>
                                <?php endfor; ?>
                            </select>
                        </div>
                        <div class="col-6 col-md-2">
                            <label for="alert_year" class="form-label small">Năm</label>
                            <input type="number" name="year" id="alert_year"
                                   min="2000" max="2100" class="form-control form-control-sm"
                                   value="<?= (int) $filters['year']; ?>">
                        </div>
                        <div class="col-6 col-md-3">
                            <label for="alert_level" class="form-label small">Mức cảnh báo</label>
                            <select name="level" id="alert_level" class="form-select form-select-sm">
                                <option value="all"
                                    <?= ($filters['level'] === 'all') ? 'selected' : ''; ?>>
                                    Tất cả mức độ
                                </option>
                                <option value="exceeded"
                                    <?= ($filters['level'] === 'exceeded') ? 'selected' : ''; ?>>
                                    Vượt ngân sách
                                </option>
                                <option value="warning"
                                    <?= ($filters['level'] === 'warning') ? 'selected' : ''; ?>>
                                    Sắp đạt giới hạn
                                </option>
                                <option value="safe"
                                    <?= ($filters['level'] === 'safe') ? 'selected' : ''; ?>>
                                    An toàn
                                </option>
                            </select>
                        </div>
                        <div class="col-12 col-md-2 d-grid">
                            <button type="submit" class="btn btn-sm btn-primary">Lọc cảnh báo</button>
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
                            Bạn chưa tham gia nhóm gia đình nào nên chưa có cảnh báo ngân sách gia đình.
                            <a href="../family/create.php" class="alert-link fw-semibold">Tạo nhóm gia đình</a> hoặc
                            <a href="../family/invite.php" class="alert-link fw-semibold">Tham gia bằng mã mời</a>.
                        </div>
                    <?php endif; ?>


                    <!-- Thông báo tổng quan -->
                    <?php if ((int) $alertSummary['exceeded_count'] > 0): ?>
                        <div class="alert alert-danger" role="alert">
                            Đang có <strong><?= (int) $alertSummary['exceeded_count']; ?></strong>
                            ngân sách vượt hạn mức trong kỳ này — cần xem lại chi tiêu.
                        </div>
                    <?php elseif ((int) $alertSummary['warning_count'] > 0): ?>
                        <div class="alert alert-warning" role="alert">
                            Có <strong><?= (int) $alertSummary['warning_count']; ?></strong>
                            ngân sách sắp đạt giới hạn trong kỳ này.
                        </div>
                    <?php endif; ?>


                    <!-- Lưới 4 thẻ thống kê -->
                    <div class="row g-3 mb-4">
                        <div class="col-6 col-lg-3">
                            <div class="card border">
                                <div class="card-body text-center py-3">
                                    <div class="text-muted small">Tổng ngân sách</div>
                                    <div class="fs-5 fw-bold">
                                        <?= (int) $alertSummary['total_budgets']; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-6 col-lg-3">
                            <div class="card border-danger">
                                <div class="card-body text-center py-3">
                                    <div class="text-danger small">Vượt ngân sách</div>
                                    <div class="fs-5 fw-bold text-danger">
                                        <?= (int) $alertSummary['exceeded_count']; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-6 col-lg-3">
                            <div class="card border-warning">
                                <div class="card-body text-center py-3">
                                    <div class="text-warning small">Sắp đạt giới hạn</div>
                                    <div class="fs-5 fw-bold text-warning">
                                        <?= (int) $alertSummary['warning_count']; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-6 col-lg-3">
                            <div class="card border-success">
                                <div class="card-body text-center py-3">
                                    <div class="text-success small">An toàn</div>
                                    <div class="fs-5 fw-bold text-success">
                                        <?= (int) $alertSummary['safe_count']; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>


                    <!-- Danh sách cảnh báo -->
                    <?php if (count($alertItems) === 0): ?>
                        <?php if (count($allAlertItems) === 0): ?>
                            <div class="alert alert-light border mb-0" role="alert">
                                Chưa có ngân sách nào trong kỳ này để theo dõi cảnh báo.
                                <a href="../budgets/personal.php" class="alert-link fw-semibold">Tạo ngân sách cá nhân</a> hoặc
                                <a href="../budgets/family.php" class="alert-link fw-semibold">Tạo ngân sách gia đình</a>.
                            </div>
                        <?php else: ?>
                            <div class="alert alert-light border mb-0" role="alert">
                                Không có ngân sách nào khớp với mức cảnh báo đã chọn.
                                <a href="budget_alerts.php?scope=<?= htmlspecialchars($filters['scope'], ENT_QUOTES, 'UTF-8'); ?>&month=<?= (int) $filters['month']; ?>&year=<?= (int) $filters['year']; ?>"
                                   class="alert-link fw-semibold">
                                    Xem lại tất cả mức độ
                                </a>
                            </div>
                        <?php endif; ?>
                    <?php else: ?>
                        <?php foreach ($alertItems as $alertItem): ?>
                            <?php require __DIR__ . '/../includes/form_budget_alert.php'; ?>
                        <?php endforeach; ?>
                    <?php endif; ?>


                </div>
            </div>


        </div>
    </div>


<?php require_once __DIR__ . '/../includes/footer.php'; ?>
