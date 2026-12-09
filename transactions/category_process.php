<?php


/**
 * US09-02 – API lấy danh sách danh mục và xử lý phân loại giao dịch.
 *
 * GET:
 *   - category_process.php?api=1[&type=income|expense] -> JSON danh mục.
 *   - GET thường (không api) -> chuyển hướng về categories.php.
 * POST:
 *   - action=delete   -> xóa danh mục cá nhân.
 *   - action=create   -> validate -> kiểm tra trùng -> thêm danh mục mới.
 *
 * 
 */


// Chặn người dùng chưa đăng nhập.
require_once __DIR__ . '/../includes/auth_guard.php';
requireLogin('../auth/login.php');


require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/val_category.php';
require_once __DIR__ . '/../models/category_model.php';


$userId = getCurrentUserId();


// ---------------------------------------------------------------------------
// GET: API lấy danh sách danh mục (hoặc chuyển hướng về trang quản lý).
// ---------------------------------------------------------------------------
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'GET') {
    if (($_GET['api'] ?? '') === '1') {
        $type = $_GET['type'] ?? '';


        if ($type === 'income' || $type === 'expense') {
            $categories = getCategoriesByType($pdo, $userId, $type);
        } else {
            $categories = getAllCategoriesByUser($pdo, $userId);
        }


        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['status' => 'success', 'data' => $categories], JSON_UNESCAPED_UNICODE);
        exit;
    }


    // GET thông thường không có api=1 -> quay về trang quản lý danh mục.
    header('Location: categories.php');
    exit;
}


// ---------------------------------------------------------------------------
// POST: thêm mới hoặc xóa danh mục.
// ---------------------------------------------------------------------------
$action = $_POST['action'] ?? 'create';


// --- Xóa danh mục ---
if ($action === 'delete') {
    $categoryId = (int) ($_POST['category_id'] ?? 0);


    if (deleteUserCategory($pdo, $categoryId, $userId)) {
        header('Location: categories.php?success=' . urlencode('Xóa danh mục thành công'));
    } else {
        header('Location: categories.php?error=' . urlencode('Không thể xóa danh mục mặc định hoặc danh mục đang có giao dịch'));
    }
    exit;
}


// --- Thêm danh mục mới ---
$name = trim($_POST['name'] ?? '');
$type = trim($_POST['type'] ?? '');


// 1. Kiểm tra dữ liệu đầu vào.
$error = validateCategory($name, $type);
if ($error !== '') {
    header('Location: categories.php?error=' . urlencode($error));
    exit;
}


// 2. Kiểm tra trùng tên danh mục cùng loại (không phân biệt hoa thường).
if (isCategoryExists($pdo, $userId, $name, $type)) {
    header('Location: categories.php?error=' . urlencode('Tên danh mục đã tồn tại'));
    exit;
}


// 3. Thêm danh mục.
if (!createCategory($pdo, $userId, $name, $type)) {
    header('Location: categories.php?error=' . urlencode('Thêm danh mục thất bại, vui lòng thử lại.'));
    exit;
}


header('Location: categories.php?success=' . urlencode('Thêm danh mục mới thành công'));
exit;
