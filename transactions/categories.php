<?php

/**
 * US09-01 – Trang giao diện phân loại và quản lý danh mục giao dịch.
 * http://localhost/He_thong_quan_ly_chi_tieu_ca_nha_gia_dinh_nhom_03/transactions/categories.php
 *
 * - Chặn người dùng chưa đăng nhập bằng requireLogin().
 * - Nạp danh mục theo loại (income/expense), nhúng form thêm mới (form_category.php)
 *   và hiển thị 2 bảng danh sách kèm nút Xóa cho danh mục cá nhân
 *   (POST category_process.php?action=delete).
 */

require_once __DIR__ . '/../includes/auth_guard.php';
requireLogin('../auth/login.php');

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../models/category_model.php';

$userId = getCurrentUserId();

// Lấy danh mục theo 2 loại phân loại.
$incomeCategories = getCategoriesByType($pdo, $userId, 'income');
$expenseCategories = getCategoriesByType($pdo, $userId, 'expense');

/**
 * Hiển thị một bảng danh mục (dùng cho cả Thu nhập và Chi tiêu).
 *
 * @param array  $categories Danh sách danh mục (id, user_id, name, type).
 * @param string $emptyText  Thông báo khi không có danh mục.
 * @return string Mã HTML của bảng.
 */
function renderCategoryTable(array $categories, string $emptyText): string
{
    if (count($categories) === 0) {
        return '<p class="text-muted small mb-0">' . htmlspecialchars($emptyText, ENT_QUOTES, 'UTF-8') . '</p>';
    }

    $html = '<div class="table-responsive"><table class="table table-striped mb-0 align-middle">';
    $html .= '<thead class="table-light"><tr><th>Tên danh mục</th><th style="width:22%">Loại</th><th style="width:24%"></th></tr></thead><tbody>';

    foreach ($categories as $category) {
        $isSystem = ($category['user_id'] === null);
        $typeLabel = $isSystem
            ? '<span class="badge bg-secondary">Mặc định</span>'
            : '<span class="badge bg-info text-dark">Cá nhân</span>';

        $html .= '<tr>';
        $html .= '<td>' . htmlspecialchars($category['name'], ENT_QUOTES, 'UTF-8') . '</td>';
        $html .= '<td>' . $typeLabel . '</td>';
        $html .= '<td class="text-end">';

        // Chỉ danh mục cá nhân mới có nút Xóa.
        if (!$isSystem) {
            $html .= '<form action="category_process.php" method="POST" class="d-inline" '
                . 'onsubmit="return confirm(\'Bạn có chắc muốn xóa danh mục này?\');">';
            $html .= '<input type="hidden" name="action" value="delete">';
            $html .= '<input type="hidden" name="category_id" value="' . (int) $category['id'] . '">';
            $html .= '<button type="submit" class="btn btn-sm btn-outline-danger">Xóa</button>';
            $html .= '</form>';
        }

        $html .= '</td></tr>';
    }

    $html .= '</tbody></table></div>';
    return $html;
}
?>
<?php $pageTitle = 'Phân loại danh mục giao dịch'; ?>
<?php require_once __DIR__ . '/../includes/header.php'; ?>
    <div class="row justify-content-center">
        <div class="col-12 col-lg-9 col-xl-8">

            <h1 class="h4 mb-3">Phân loại danh mục giao dịch</h1>

            <div class="card shadow-sm mb-3">
                <div class="card-body p-4">
                    <h2 class="h5 mb-3">Thêm danh mục mới</h2>
                    <?php require_once __DIR__ . '/../includes/form_category.php'; ?>
                </div>
            </div>

            <div class="card shadow-sm mb-3">
                <div class="card-body p-0">
                    <div class="card-header bg-white"><strong>Danh mục Thu nhập</strong></div>
                    <?php echo renderCategoryTable($incomeCategories, 'Chưa có danh mục thu nhập.'); ?>
                </div>
            </div>

            <div class="card shadow-sm mb-4">
                <div class="card-body p-0">
                    <div class="card-header bg-white"><strong>Danh mục Chi tiêu</strong></div>
                    <?php echo renderCategoryTable($expenseCategories, 'Chưa có danh mục chi tiêu.'); ?>
                </div>
            </div>

        </div>
    </div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
