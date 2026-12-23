<?php


/**
 * US17-01 – Trang tạo và hiển thị ngân sách gia đình.
 * http://localhost/He_thong_quan_ly_chi_tieu_ca_nha_gia_dinh_nhom_03/budgets/family.php
 *
 * - Chặn người dùng chưa đăng nhập bằng requireLogin().
 * - Lấy $membership, tính $canCreateFamilyBudget qua
 *   validateFamilyBudgetOwnerPermission() (Owner/Admin mới được tạo).
 * - Lọc danh sách qua ?filter_month= và ?filter_year=.
 * - includes/header.php + includes/footer.php đã tồn tại trong workspace
 *   -> dùng giao diện chung toàn hệ thống ($pageTitle gán trước header).
 *
 * Không có: tạo/sửa/xóa ngân sách gia đình sau khi tạo (US17 chỉ tạo + hiển thị),
 * thanh tiến độ chi tiêu thực tế (US18), cảnh báo vượt ngân sách (US19),
 * ngân sách cá nhân (US16 - xem personal.php).
 *
 * Phụ thuộc (đã tồn tại):
 * - includes/auth_guard.php (US02), config/db.php
 * - models/family_budget_model.php (US17-06)
 * - includes/val_family_budget.php (US17-03)
 * - includes/form_family_budget.php (US17-05)
 * - includes/header.php, includes/footer.php (giao diện dùng chung)
 */


require_once __DIR__ . '/../includes/auth_guard.php';
requireLogin('../auth/login.php');


require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../models/family_budget_model.php';
require_once __DIR__ . '/../includes/val_family_budget.php';


$userId = getCurrentUserId();


// Thông tin nhóm gia đình + vai trò (false nếu chưa thuộc nhóm nào).
$membership = getFamilyBudgetMembershipByUser($pdo, $userId);


// Quyền tạo ngân sách gia đình (Owner/Admin).
$canCreateFamilyBudget = ($membership !== false
    && validateFamilyBudgetOwnerPermission($membership, $userId) === '');


// Bộ lọc tháng / năm cho danh sách.
$filterMonth = (isset($_GET['filter_month']) && $_GET['filter_month'] !== '')
    ? (int) $_GET['filter_month']
    : null;
$filterYear = (isset($_GET['filter_year']) && $_GET['filter_year'] !== '')
    ? (int) $_GET['filter_year']
    : null;


// Danh mục chi tiêu (chỉ Owner/Admin cần) + danh sách ngân sách gia đình.
if ($membership !== false) {
    $categories = $canCreateFamilyBudget
        ? getFamilyBudgetExpenseCategories($pdo, $userId)
        : [];
    $familyBudgets = getFamilyBudgetsByFamilyId(
        $pdo,
        (int) $membership['family_id'],
        $filterMonth,
        $filterYear
    );
} else {
    $categories = [];
    $familyBudgets = [];
}


// Giao diện dùng chung toàn hệ thống.
$pageTitle = 'Ngân sách gia đình';
require_once __DIR__ . '/../includes/header.php';
?>
    <h1 class="h4 mb-2">Ngân sách gia đình</h1>


    <nav class="nav nav-pills ff-subnav mb-4" aria-label="Điều hướng nhóm trang Ngân sách">
        <a class="nav-link" href="personal.php">Cá nhân</a>
        <a class="nav-link active" href="family.php">Gia đình</a>
        <a class="nav-link" href="tracking.php">Theo dõi</a>
        <a class="nav-link" href="../dashboard/budget_alerts.php">Cảnh báo</a>
    </nav>
    <p class="text-muted small mb-4">
        Ngân sách chung cho cả nhóm — chỉ Owner/Admin mới có quyền tạo.
    </p>


    <div class="row g-4">
        <div class="col-12 col-lg-5">


            <!-- Card 1: Biểu mẫu tạo ngân sách gia đình -->
            <div class="card shadow-sm">
                <div class="card-header bg-white">
                    <strong>
                        Tạo ngân sách gia đình
                        <?php if ($membership !== false): ?>
                            — <?= htmlspecialchars(
                                $membership['family_name'] ?? '',
                                ENT_QUOTES,
                                'UTF-8'
                            ); ?>
                        <?php endif; ?>
                    </strong>
                </div>
                <div class="card-body p-4">
                    <?php require_once __DIR__ . '/../includes/form_family_budget.php'; ?>
                </div>
            </div>


        </div>
        <div class="col-12 col-lg-7">


            <!-- Card 2: Danh sách ngân sách gia đình -->
            <div class="card shadow-sm">
                <div class="card-header bg-white">
                    <strong>Danh sách ngân sách gia đình</strong>
                </div>
                <div class="card-body p-4">


                    <?php if ($membership === false): ?>
                        <div class="alert alert-light border mb-0" role="alert">
                            Bạn chưa tham gia nhóm gia đình nào nên chưa có danh sách ngân sách chung.
                        </div>
                    <?php else: ?>


                        <!-- Bộ lọc tháng / năm -->
                        <form action="family.php" method="GET" class="row g-2 align-items-end mb-3">
                            <div class="col-5 col-md-3">
                                <label for="family_filter_month" class="form-label small">Tháng</label>
                                <select name="filter_month" id="family_filter_month"
                                        class="form-select form-select-sm">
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
                                <label for="family_filter_year" class="form-label small">Năm</label>
                                <input type="number" name="filter_year" id="family_filter_year"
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
                                    <a href="family.php" class="btn btn-sm btn-outline-secondary w-100">
                                        Bỏ lọc
                                    </a>
                                </div>
                            <?php endif; ?>
                        </form>


                        <?php if (count($familyBudgets) === 0): ?>
                            <div class="alert alert-light border mb-0" role="alert">
                                Chưa có ngân sách gia đình nào được thiết lập.
                            </div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-hover align-middle mb-0">
                                    <thead class="table-light">
                                        <tr>
                                            <th>Danh mục chi tiêu</th>
                                            <th>Tháng/Năm</th>
                                            <th class="text-end">Hạn mức</th>
                                            <th>Người tạo</th>
                                            <th>Ngày tạo</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($familyBudgets as $b): ?>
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
                                                    <?= number_format(
                                                        (float) ($b['amount_limit'] ?? 0),
                                                        0,
                                                        ',',
                                                        '.'
                                                    ); ?> đ
                                                </td>
                                                <td>
                                                    <?= htmlspecialchars(
                                                        $b['created_by_name'] ?? '',
                                                        ENT_QUOTES,
                                                        'UTF-8'
                                                    ); ?>
                                                </td>
                                                <td class="text-nowrap">
                                                    <?= htmlspecialchars(
                                                        date('d/m/Y', strtotime((string) ($b['created_at'] ?? 'now'))),
                                                        ENT_QUOTES,
                                                        'UTF-8'
                                                    ); ?>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>


                    <?php endif; ?>


                </div>
            </div>


        </div>
    </div>


<?php require_once __DIR__ . '/../includes/footer.php'; ?>
