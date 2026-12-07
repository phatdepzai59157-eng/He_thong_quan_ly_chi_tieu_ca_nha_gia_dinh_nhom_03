<?php
/**
 * Component biểu mẫu thêm khoản thu nhập (US05-05)
 *
 * Chỉ xuất phần khung thông báo (Bootstrap Alert) và thẻ <form>.
 * Không chứa thẻ <html>, <head>, <body> — các thẻ này nằm ở trang transactions/add_income.php.
 *
 * Biến $categories (từ getIncomeCategories()) cần được trang cha gán
 * trước khi include file này; mỗi phần tử có id và name.
 *
 * Cách dùng: từ transactions/add_income.php gọi
 *   include __DIR__ . '/../includes/form_income.php';
 */

// Thông báo lỗi từ income_process.php (redirect ?error=...)
if (isset($_GET['error']) && $_GET['error'] !== '') {
    echo '<div class="alert alert-danger" role="alert">'
        . htmlspecialchars($_GET['error'], ENT_QUOTES, 'UTF-8')
        . '</div>';
}

// Thông báo thành công (redirect ?success=...)
if (isset($_GET['success']) && $_GET['success'] !== '') {
    echo '<div class="alert alert-success" role="alert">'
        . htmlspecialchars($_GET['success'], ENT_QUOTES, 'UTF-8')
        . '</div>';
}
?>

<form action="income_process.php" method="POST">
    <div class="mb-3">
        <label for="category_id" class="form-label">Danh mục thu nhập</label>
        <select name="category_id" id="category_id" class="form-select" required>
            <?php foreach ($categories as $category): ?>
            <option value="<?php echo (int) $category['id']; ?>">
                <?php echo htmlspecialchars($category['name'], ENT_QUOTES, 'UTF-8'); ?>
            </option>
            <?php endforeach; ?>
        </select>
    </div>

    <div class="mb-3">
        <label for="amount" class="form-label">Số tiền</label>
        <input type="number" name="amount" id="amount" step="0.01" min="0.01"
               class="form-control" required>
    </div>

    <div class="mb-3">
        <label for="transaction_date" class="form-label">Ngày giao dịch</label>
        <input type="date" name="transaction_date" id="transaction_date"
               value="<?= date('Y-m-d') ?>" max="<?= date('Y-m-d') ?>"
               class="form-control" required>
    </div>

    <div class="mb-3">
        <label for="note" class="form-label">Ghi chú</label>
        <textarea name="note" id="note" maxlength="500" rows="3" class="form-control"></textarea>
    </div>

    <button type="submit" class="btn btn-primary w-100">Lưu khoản thu</button>
</form>