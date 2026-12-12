<?php


/**
 * Component thanh tìm kiếm và bộ lọc giao dịch (US10-05)
 *
 * Chỉ xuất phần khung thông báo (Bootstrap Alert) và thẻ <form> bộ lọc.
 * Không chứa thẻ <html>, <head>, <body> — các thẻ này nằm ở trang
 * transactions/search.php.
 *
 * Biến cần được trang cha gán trước khi include file này:
 * - $filters: mảng điều kiện chuẩn (từ normalizeTransactionFilter()),
 *   có các khóa keyword, type, category_id, date_from, date_to.
 * - $categories: mảng danh mục bộ lọc (từ getFilterCategoriesByUser()),
 *   mỗi phần tử có id, name, type.
 *
 * Cả 2 nút (submit và "Xóa bộ lọc") đều trỏ tới search.php.
 *
 * Cách dùng: từ transactions/search.php gọi
 *   include __DIR__ . '/../includes/form_transaction_filter.php';
 */


// Thông báo lỗi: từ $_GET['error'] (redirect) hoặc $errorMessage (biến local).
$filterAlert = '';
if (isset($_GET['error']) && $_GET['error'] !== '') {
    $filterAlert = (string) $_GET['error'];
}
if (isset($errorMessage) && is_string($errorMessage) && $errorMessage !== '') {
    $filterAlert .= ($filterAlert !== '' ? ' ' : '') . $errorMessage;
}


if ($filterAlert !== '') {
    echo '<div class="alert alert-danger" role="alert">'
        . htmlspecialchars($filterAlert, ENT_QUOTES, 'UTF-8')
        . '</div>';
}


// Không xuất biểu mẫu nếu trang cha chưa truyền $filters.
if (!isset($filters) || !is_array($filters)) {
    $filters = [];
}
$filterCategories = (isset($categories) && is_array($categories)) ? $categories : [];


$currentType = (string) ($filters['type'] ?? '');
$currentCategoryId = (int) ($filters['category_id'] ?? 0);
?>


<form action="search.php" method="GET" class="row g-3">
    <div class="col-12 col-md-4">
        <label for="keyword" class="form-label">Từ khóa</label>
        <input type="text" name="keyword" id="keyword" maxlength="100"
               class="form-control"
               placeholder="Tìm theo tên hoặc ghi chú giao dịch..."
               value="<?= htmlspecialchars($filters['keyword'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
    </div>


    <div class="col-6 col-md-2">
        <label for="type" class="form-label">Loại giao dịch</label>
        <select name="type" id="type" class="form-select">
            <option value="" <?php echo ($currentType === '') ? 'selected' : ''; ?>>Tất cả loại</option>
            <option value="income" <?php echo ($currentType === 'income') ? 'selected' : ''; ?>>Thu nhập</option>
            <option value="expense" <?php echo ($currentType === 'expense') ? 'selected' : ''; ?>>Chi tiêu</option>
        </select>
    </div>


    <div class="col-6 col-md-3">
        <label for="category_id" class="form-label">Danh mục</label>
        <select name="category_id" id="category_id" class="form-select">
            <option value="0" <?php echo ($currentCategoryId === 0) ? 'selected' : ''; ?>>Tất cả danh mục</option>
            <?php foreach ($filterCategories as $category): ?>
            <option value="<?php echo (int) $category['id']; ?>"
                <?php echo ((int) $category['id'] === $currentCategoryId) ? 'selected' : ''; ?>>
                <?php echo htmlspecialchars($category['name'], ENT_QUOTES, 'UTF-8'); ?>
                (<?php echo (($category['type'] ?? '') === 'income') ? 'Thu' : 'Chi'; ?>)
            </option>
            <?php endforeach; ?>
        </select>
    </div>


    <div class="col-6 col-md-1">
        <label for="date_from" class="form-label">Từ ngày</label>
        <input type="date" name="date_from" id="date_from" class="form-control"
               value="<?= htmlspecialchars($filters['date_from'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
    </div>


    <div class="col-6 col-md-1">
        <label for="date_to" class="form-label">Đến ngày</label>
        <input type="date" name="date_to" id="date_to" class="form-control"
               value="<?= htmlspecialchars($filters['date_to'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
    </div>


    <div class="col-12 d-flex flex-wrap gap-2 align-items-end">
        <button type="submit" class="btn btn-primary">Tìm kiếm / Lọc</button>
        <a href="search.php" class="btn btn-outline-secondary">Xóa bộ lọc</a>
    </div>
</form>


