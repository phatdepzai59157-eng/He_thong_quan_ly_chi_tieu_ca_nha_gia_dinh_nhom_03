<?php


/**
 * Component biểu mẫu tạo danh mục phân loại giao dịch (US09-05)
 *
 * Chỉ xuất phần khung thông báo (Bootstrap Alert) và thẻ <form>.
 * Không chứa thẻ <html>, <head>, <body> — các thẻ này nằm ở trang transactions/categories.php.
 *
 * Cách dùng: từ transactions/categories.php gọi
 *   include __DIR__ . '/../includes/form_category.php';
 *
 * Biến hidden action="create" để category_process.php phân biệt thêm mới (xóa sẽ có
 * nút riêng trong danh sách, gửi action="delete").
 */


// Thông báo lỗi từ category_process.php (redirect ?error=...)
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


<form action="category_process.php" method="POST">
    <input type="hidden" name="action" value="create">


    <div class="mb-3">
        <label for="name" class="form-label">Tên danh mục</label>
        <input type="text" name="name" id="name" maxlength="100" class="form-control"
               placeholder="Ví dụ: Tiền thưởng dự án, Tiền điện nước..." required>
    </div>


    <div class="mb-3">
        <label for="type" class="form-label">Phân loại</label>
        <select name="type" id="type" class="form-select" required>
            <option value="expense">Chi tiêu (Expense)</option>
            <option value="income">Thu nhập (Income)</option>
        </select>
    </div>


    <button type="submit" class="btn btn-primary w-100">Thêm danh mục</button>
</form>


