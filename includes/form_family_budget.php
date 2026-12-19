<?php


/**
 * Component biểu mẫu ngân sách gia đình (US17-05)
 *
 * Chỉ xuất mã HTML/PHP của: khung thông báo (Alert) và thẻ <form> dùng
 * Bootstrap 5. Không chứa thẻ <html>, <head>, <body>.
 *
 * Cách dùng (từ trang budgets/family.php):
 *   <?php require_once __DIR__ . '/../includes/form_family_budget.php'; ?>
 *
 * Biến trang gọi gán trước:
 * - $membership               : kết quả getFamilyBudgetMembershipByUser()
 *                               (mảng nếu đã thuộc nhóm, false nếu chưa).
 * - $canCreateFamilyBudget    : true nếu có quyền Owner/Admin tạo ngân sách.
 * - $categories               : mảng danh mục chi tiêu (id, name).
 *
 * POST tới family_process.php (US17-02).
 *
 * Không truy vấn database trong file này.
 * Bảng budgets trong database.sql KHÔNG có cột name/note -> không thêm input đó.
 * (Biểu mẫu chỉ tạo mới - không có chế độ sửa, theo phạm vi US17.)
 */


// Phòng trường hợp trang gọi chưa truyền biến.
if (!isset($membership)) {
    $membership = false;
}
if (!isset($canCreateFamilyBudget)) {
    $canCreateFamilyBudget = false;
}
if (!isset($categories) || !is_array($categories)) {
    $categories = [];
}


// Thông báo lỗi từ family_process.php (redirect ?error=...).
if (isset($_GET['error']) && $_GET['error'] !== '') {
    echo '<div class="alert alert-danger" role="alert">'
        . htmlspecialchars($_GET['error'], ENT_QUOTES, 'UTF-8')
        . '</div>';
}


// Thông báo thành công (redirect ?success=...).
if (isset($_GET['success']) && $_GET['success'] !== '') {
    echo '<div class="alert alert-success" role="alert">'
        . htmlspecialchars($_GET['success'], ENT_QUOTES, 'UTF-8')
        . '</div>';
}


// Trường hợp 1: chưa thuộc nhóm gia đình nào.
if (!is_array($membership) || empty($membership['family_id'])): ?>
    <div class="alert alert-info mb-0" role="alert">
        Bạn chưa tham gia nhóm gia đình nào.
        <a href="../family/create.php" class="alert-link fw-semibold">Tạo nhóm gia đình</a> hoặc
        <a href="../family/invite.php" class="alert-link fw-semibold">Tham gia bằng mã mời</a>.
    </div>
<?php
// Trường hợp 2: Member -> không hiển thị biểu mẫu.
elseif ($canCreateFamilyBudget !== true): ?>
    <div class="alert alert-warning mb-0" role="alert">
        Bạn đang ở vai trò Member — chỉ chủ nhóm (Owner) mới có quyền tạo ngân sách gia đình.
        Bạn có thể xem danh sách ngân sách chung bên dưới.
    </div>
<?php
// Trường hợp 3: Owner/Admin -> hiển thị biểu mẫu.
else: ?>
    <form action="family_process.php" method="POST">
        <div class="mb-3">
            <label for="family_budget_category_id" class="form-label">Danh mục chi tiêu gia đình</label>
            <select name="category_id" id="family_budget_category_id" class="form-select" required>
                <option value="" disabled selected>-- Chọn danh mục chi tiêu --</option>
                <?php foreach ($categories as $category): ?>
                    <option value="<?= (int) ($category['id'] ?? 0); ?>">
                        <?= htmlspecialchars($category['name'] ?? '', ENT_QUOTES, 'UTF-8'); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>


        <div class="mb-3">
            <label for="family_budget_amount_limit" class="form-label">Số tiền ngân sách (VNĐ)</label>
            <input type="number" name="amount_limit" id="family_budget_amount_limit"
                   step="0.01" min="0.01" class="form-control" required>
        </div>


        <div class="row g-3 mb-3">
            <div class="col-md-6">
                <label for="family_budget_month" class="form-label">Tháng áp dụng</label>
                <select name="month" id="family_budget_month" class="form-select" required>
                    <?php for ($m = 1; $m <= 12; $m++): ?>
                        <option value="<?= $m; ?>" <?= ((int) date('n') === $m) ? 'selected' : ''; ?>>
                            Tháng <?= $m; ?>
                        </option>
                    <?php endfor; ?>
                </select>
            </div>
            <div class="col-md-6">
                <label for="family_budget_year" class="form-label">Năm áp dụng</label>
                <input type="number" name="year" id="family_budget_year"
                       min="2000" max="2100" class="form-control"
                       value="<?= (int) date('Y'); ?>" required>
            </div>
        </div>


        <button type="submit" class="btn btn-primary">Tạo ngân sách gia đình</button>
    </form>
<?php endif; ?>
