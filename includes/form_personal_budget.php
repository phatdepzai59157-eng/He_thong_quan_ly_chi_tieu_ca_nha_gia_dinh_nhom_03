<?php


/**
 * Component biểu mẫu ngân sách cá nhân (US16-05)
 *
 * Chỉ xuất mã HTML/PHP của: khung thông báo (Alert) và thẻ <form> dùng
 * Bootstrap 5. Không chứa thẻ <html>, <head>, <body>.
 *
 * Cách dùng (từ trang budgets/personal.php):
 *   <?php require_once __DIR__ . '/../includes/form_personal_budget.php'; ?>
 *
 * Biến trang gọi gán trước:
 * - $categories      : mảng danh mục chi tiêu (id, name).
 * - $editingBudget   : mảng ngân sách đang chỉnh sửa (false nếu tạo mới).
 *
 * POST tới personal_process.php với action=create/update.
 *
 * Không truy vấn database trong file này.
 * Bảng budgets trong database.sql KHÔNG có cột name/note -> không thêm input đó.
 */


// Phòng trường hợp trang gọi chưa truyền biến.
if (!isset($categories) || !is_array($categories)) {
    $categories = [];
}
if (!isset($editingBudget)) {
    $editingBudget = false;
}


// Thông báo lỗi từ personal_process.php (redirect ?error=...).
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


// Chế độ chỉnh sửa hay tạo mới.
$isEditing = (isset($editingBudget) && is_array($editingBudget) && !empty($editingBudget['id']));
?>
<form action="personal_process.php" method="POST">
    <input type="hidden" name="action" value="<?= $isEditing ? 'update' : 'create'; ?>">
    <?php if ($isEditing === true): ?>
        <input type="hidden" name="budget_id" value="<?= (int) $editingBudget['id']; ?>">
    <?php endif; ?>


    <div class="mb-3">
        <label for="budget_category_id" class="form-label">Danh mục chi tiêu áp dụng</label>
        <select name="category_id" id="budget_category_id" class="form-select" required>
            <option value="" disabled
                <?= $isEditing ? '' : 'selected'; ?>>
                -- Chọn danh mục chi tiêu --
            </option>
            <?php foreach ($categories as $category): ?>
                <?php
                $isSelected = ($isEditing === true
                    && (int) ($editingBudget['category_id'] ?? 0) === (int) ($category['id'] ?? 0));
                ?>
                <option value="<?= (int) ($category['id'] ?? 0); ?>"
                    <?= $isSelected ? 'selected' : ''; ?>>
                    <?= htmlspecialchars($category['name'] ?? '', ENT_QUOTES, 'UTF-8'); ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>


    <div class="mb-3">
        <label for="budget_amount_limit" class="form-label">Số tiền ngân sách (VNĐ)</label>
        <input type="number" name="amount_limit" id="budget_amount_limit"
               step="0.01" min="0.01" class="form-control" required
               value="<?= $isEditing
                   ? htmlspecialchars((string) ($editingBudget['amount_limit'] ?? ''), ENT_QUOTES, 'UTF-8')
                   : ''; ?>">
    </div>


    <div class="row g-3 mb-3">
        <div class="col-md-6">
            <label for="budget_month" class="form-label">Tháng áp dụng</label>
            <select name="month" id="budget_month" class="form-select" required>
                <?php for ($m = 1; $m <= 12; $m++): ?>
                    <?php
                    $selectedMonth = ($isEditing === true)
                        ? (int) ($editingBudget['month'] ?? 0)
                        : (int) date('n');
                    ?>
                    <option value="<?= $m; ?>" <?= ($selectedMonth === $m) ? 'selected' : ''; ?>>
                        Tháng <?= $m; ?>
                    </option>
                <?php endfor; ?>
            </select>
        </div>
        <div class="col-md-6">
            <label for="budget_year" class="form-label">Năm áp dụng</label>
            <input type="number" name="year" id="budget_year"
                   min="2000" max="2100" class="form-control" required
                   value="<?= ($isEditing === true)
                       ? (int) ($editingBudget['year'] ?? 0)
                       : (int) date('Y'); ?>">
        </div>
    </div>


    <div class="d-flex flex-wrap gap-2">
        <button type="submit" class="btn btn-primary">
            <?= $isEditing ? 'Cập nhật ngân sách' : 'Lưu ngân sách cá nhân'; ?>
        </button>
        <?php if ($isEditing === true): ?>
            <a href="personal.php" class="btn btn-outline-secondary">Hủy chỉnh sửa</a>
        <?php endif; ?>
    </div>
</form>
