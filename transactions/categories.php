<?php


/**
 * US09-01 – Trang giao diện phân loại và quản lý danh mục giao dịch.
 * http://localhost/He_thong_quan_ly_ca_nha_gia_dinh_nhom_03/transactions/categories.php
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
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Phân loại danh mục giao dịch - Family Finance</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">


<div class="container py-4">
    <div class="row justify-content-center">
        <div class="col-12 col-lg-9 col-xl-8">


            <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
                <h1 class="h4 mb-0">Phân loại danh mục giao dịch</h1>
                <nav class="d-flex flex-wrap gap-2">
                    <a href="add_income.php" class="btn btn-sm btn-outline-success">Thêm thu nhập</a>
                    <a href="add_expense.php" class="btn btn-sm btn-outline-primary">Thêm chi tiêu</a>
                    <a href="../auth/profile.php" class="btn btn-sm btn-outline-secondary">Hồ sơ cá nhân</a>
                    <a href="../auth/logout.php" class="btn btn-sm btn-outline-danger">Đăng xuất</a>
                </nav>
            </div>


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


            <p class="text-center text-muted small">
                Family Finance - Quản lý chi tiêu cá nhân &amp; gia đình
            </p>


        </div>
    </div>
</div>


<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>




