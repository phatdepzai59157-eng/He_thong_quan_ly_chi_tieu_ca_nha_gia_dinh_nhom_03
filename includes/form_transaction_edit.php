<?php


/**
 * Component biểu mẫu chỉnh sửa và hộp thoại xác nhận xóa giao dịch (US08-05)
 *
 * Chỉ xuất phần khung thông báo (Bootstrap Alert), biểu mẫu cập nhật và
 * Modal xác nhận xóa. Không chứa thẻ <html>, <head>, <body> — các thẻ này
 * nằm ở trang transactions/edit_transaction.php.
 *
 * Biến cần được trang cha gán trước khi include file này:
 * - $transaction: mảng 1 giao dịch (từ getTransactionByIdAndUser()).
 * - $categories: mảng danh mục theo loại giao dịch (từ
 *   getCategoriesForTransactionType()), mỗi phần tử có id và name.
 *
 * Cả 2 form đều POST tới edit_delete_process.php (US08-02) với trường
 * hidden name="action" phân biệt 'update' và 'delete'.
 *
 * Cách dùng: từ transactions/edit_transaction.php gọi
 *   include __DIR__ . '/../includes/form_transaction_edit.php';
 */


// Thông báo lỗi (redirect ?error=... từ edit_delete_process.php).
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


// Không xuất biểu mẫu nếu trang cha chưa truyền $transaction.
if (!isset($transaction) || !is_array($transaction) || $transaction === []) {
    return;
}


$editCategories = (isset($categories) && is_array($categories)) ? $categories : [];
$currentCategoryId = (int) ($transaction['category_id'] ?? 0);
?>


<form action="edit_delete_process.php" method="POST">
    <input type="hidden" name="action" value="update">
    <input type="hidden" name="transaction_id" value="<?= (int) $transaction['id'] ?>">


    <div class="mb-3">
        <label for="category_id" class="form-label">Danh mục</label>
        <select name="category_id" id="category_id" class="form-select" required>
            <?php foreach ($editCategories as $category): ?>
            <option value="<?php echo (int) $category['id']; ?>"
                <?php echo ((int) $category['id'] === $currentCategoryId) ? 'selected' : ''; ?>>
                <?php echo htmlspecialchars($category['name'], ENT_QUOTES, 'UTF-8'); ?>
            </option>
            <?php endforeach; ?>
        </select>
    </div>


    <div class="mb-3">
        <label for="amount" class="form-label">Số tiền</label>
        <input type="number" name="amount" id="amount" step="0.01" min="0.01"
               class="form-control"
               value="<?= htmlspecialchars((string) $transaction['amount'], ENT_QUOTES, 'UTF-8') ?>"
               required>
    </div>


    <div class="mb-3">
        <label for="transaction_date" class="form-label">Ngày giao dịch</label>
        <input type="date" name="transaction_date" id="transaction_date"
               max="<?= date('Y-m-d') ?>" class="form-control"
               value="<?= htmlspecialchars($transaction['transaction_date'], ENT_QUOTES, 'UTF-8') ?>"
               required>
    </div>


    <div class="mb-3">
        <label for="note" class="form-label">Ghi chú</label>
        <textarea name="note" id="note" maxlength="500" rows="3"
                  class="form-control"><?= htmlspecialchars($transaction['note'] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>
    </div>


    <div class="d-flex flex-wrap gap-2">
        <button type="submit" class="btn btn-primary">Lưu thay đổi</button>
        <button type="button" class="btn btn-outline-danger"
                data-bs-toggle="modal" data-bs-target="#deleteTransactionModal">
            Xóa giao dịch
        </button>
    </div>
</form>


<!-- Hộp thoại xác nhận xóa giao dịch -->
<div class="modal fade" id="deleteTransactionModal" tabindex="-1"
     aria-labelledby="deleteTransactionModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="deleteTransactionModalLabel">Xác nhận xóa</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"
                        aria-label="Đóng"></button>
            </div>
            <div class="modal-body">
                <div class="alert alert-warning mb-0" role="alert">
                    Bạn có chắc chắn muốn xóa giao dịch này? Thao tác này không thể hoàn tác.
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary"
                        data-bs-dismiss="modal">Hủy</button>
                <form action="edit_delete_process.php" method="POST">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="transaction_id"
                           value="<?= (int) $transaction['id'] ?>">
                    <button type="submit" class="btn btn-danger">Xác nhận xóa</button>
                </form>
            </div>
        </div>
    </div>
</div>
