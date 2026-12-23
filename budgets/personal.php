<?php


/**
 * US16-01 – Trang tạo, hiển thị, lọc và chỉnh sửa ngân sách cá nhân.
 * http://localhost/He_thong_quan_ly_chi_tieu_ca_nha_gia_dinh_nhom_03/budgets/personal.php
 *
 * - Chặn người dùng chưa đăng nhập bằng requireLogin().
 * - Chế độ chỉnh sửa qua ?edit_id= (getPersonalBudgetByIdAndUser).
 * - Lọc danh sách qua ?filter_month= và ?filter_year=.
 * - includes/header.php + includes/footer.php đã tồn tại trong workspace
 *   -> dùng giao diện chung toàn hệ thống ($pageTitle gán trước header).
 *
 * Không có: thanh tiến độ chi tiêu thực tế (US18), cảnh báo vượt ngân sách (US19),
 * ngân sách gia đình (US17).
 *
 * Phụ thuộc (đã tồn tại):
 * - includes/auth_guard.php (US02), config/db.php
 * - models/personal_budget_model.php (US16-06)
 * - includes/form_personal_budget.php (US16-05)
 * - includes/header.php, includes/footer.php (giao diện dùng chung)
 */


require_once __DIR__ . '/../includes/auth_guard.php';
requireLogin('../auth/login.php');


require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../models/personal_budget_model.php';


$userId = getCurrentUserId();


// ---------------------------------------------------------------------------
// Chế độ chỉnh sửa qua ?edit_id=
// ---------------------------------------------------------------------------
$editId = (int) ($_GET['edit_id'] ?? 0);


if ($editId > 0) {
    $editingBudget = getPersonalBudgetByIdAndUser($pdo, $editId, $userId);
    if ($editingBudget === false) {
        header('Location: personal.php?error='
            . urlencode('Ngân sách cá nhân không tồn tại hoặc bạn không có quyền chỉnh sửa'));
        exit;
    }
} else {
    $editingBudget = false;
}


// ---------------------------------------------------------------------------
// Bộ lọc tháng / năm cho danh sách
// ---------------------------------------------------------------------------
$filterMonth = (isset($_GET['filter_month']) && $_GET['filter_month'] !== '')
    ? (int) $_GET['filter_month']
    : null;
$filterYear = (isset($_GET['filter_year']) && $_GET['filter_year'] !== '')
    ? (int) $_GET['filter_year']
    : null;


// Danh mục chi tiêu + danh sách ngân sách cá nhân.
$categories = getPersonalBudgetExpenseCategories($pdo, $userId);
$budgets = getPersonalBudgetsByUser($pdo, $userId, $filterMonth, $filterYear);


// Giao diện dùng chung toàn hệ thống.
$pageTitle = 'Ngân sách cá nhân';
require_once __DIR__ . '/../includes/header.php';
?>
    <h1 class="h4 mb-2">Ngân sách cá nhân</h1>


    <nav class="nav nav-pills ff-subnav mb-4" aria-label="Điều hướng nhóm trang Ngân sách">
        <a class="nav-link active" href="personal.php">Cá nhân</a>
        <a class="nav-link" href="family.php">Gia đình</a>
        <a class="nav-link" href="tracking.php">Theo dõi</a>
        <a class="nav-link" href="../dashboard/budget_alerts.php">Cảnh báo</a>
    </nav>
    <p class="text-muted small mb-4">
        Tạo và quản lý hạn mức chi tiêu cá nhân theo từng danh mục, từng tháng.
    </p>


    <div class="row g-4">
        <div class="col-12 col-lg-5">


            <!-- Card 1: Biểu mẫu tạo / cập nhật -->
            <div class="card shadow-sm">
                <div class="card-header bg-white">
                    <strong>
                        <?= $editingBudget !== false
                            ? 'Cập nhật ngân sách cá nhân'
                            : 'Tạo ngân sách cá nhân'; ?>
                    </strong>
                </div>
                <div class="card-body p-4">
                    <?php require_once __DIR__ . '/../includes/form_personal_budget.php'; ?>
                </div>
            </div>


        </div>
        <div class="col-12 col-lg-7">


            <!-- Card 2: Danh sách ngân sách cá nhân -->
            <div class="card shadow-sm">
                <div class="card-header bg-white">
                    <strong>Danh sách ngân sách cá nhân</strong>
                </div>
                <div class="card-body p-4">


                    <!-- Bộ lọc tháng / năm -->
                    <form action="personal.php" method="GET" class="row g-2 align-items-end mb-3">
                        <div class="col-5 col-md-3">
                            <label for="filter_month" class="form-label small">Tháng</label>
                            <select name="filter_month" id="filter_month" class="form-select form-select-sm">
                                <option value="">Tất cả</option>
                                <?php for ($m = 1; $m <= 12; $m++): ?>
                                    <option value="<?= $m; ?>"
                                        <?= ($filterMonth === $m) ? 'selected' : ''; ?>>
                                        Tháng <?= $m; ?>
                                    </option>
                                <?php endfor; ?>
                            </select>
                        </div>
                        <div class="col-5 col-md-3">
                            <label for="filter_year" class="form-label small">Năm</label>
                            <input type="number" name="filter_year" id="filter_year"
                                   min="2000" max="2100" class="form-control form-control-sm"
                                   value="<?= ($filterYear !== null)
                                       ? htmlspecialchars((string) $filterYear, ENT_QUOTES, 'UTF-8')
                                       : ''; ?>">
                        </div>
                        <div class="col-2 col-md-3 d-grid">
                            <button type="submit" class="btn btn-sm btn-outline-primary">Lọc</button>
                        </div>
                        <?php if ($filterMonth !== null || $filterYear !== null): ?>
                            <div class="col-12 col-md-3">
                                <a href="personal.php" class="btn btn-sm btn-outline-secondary w-100">
                                    Bỏ lọc
                                </a>
                            </div>
                        <?php endif; ?>
                    </form>


                    <?php if (count($budgets) === 0): ?>
                        <div class="alert alert-light border mb-0" role="alert">
                            Chưa có ngân sách cá nhân nào được thiết lập.
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>Danh mục chi tiêu</th>
                                        <th>Tháng/Năm</th>
                                        <th class="text-end">Hạn mức</th>
                                        <th>Ngày tạo</th>
                                        <th class="text-center">Thao tác</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($budgets as $b): ?>
                                        <tr>
                                            <td>
                                                <?= htmlspecialchars(
                                                    $b['category_name'] ?? '',
                                                    ENT_QUOTES,
                                                    'UTF-8'
                                                ); ?>
                                            </td>
                                            <td class="text-nowrap">
                                                <?= sprintf(
                                                    '%02d/%04d',
                                                    (int) ($b['month'] ?? 0),
                                                    (int) ($b['year'] ?? 0)
                                                ); ?>
                                            </td>
                                            <td class="text-end text-nowrap">
                                                <?= number_format((float) ($b['amount_limit'] ?? 0), 0, ',', '.'); ?> đ
                                            </td>
                                            <td class="text-nowrap">
                                                <?= htmlspecialchars(
                                                    date('d/m/Y', strtotime((string) ($b['created_at'] ?? 'now'))),
                                                    ENT_QUOTES,
                                                    'UTF-8'
                                                ); ?>
                                            </td>
                                            <td class="text-center">
                                                <a href="personal.php?edit_id=<?= (int) ($b['id'] ?? 0); ?>"
                                                   class="btn btn-sm btn-outline-primary">
                                                    Sửa
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>


                </div>
            </div>


        </div>
    </div>


<?php require_once __DIR__ . '/../includes/footer.php'; ?>
