<?php


/**
 * US03-02 – Xử lý cập nhật thông tin cá nhân (chỉ nhận POST).
 *
 * Luồng: requireLogin -> chặn GET -> validate -> kiểm tra email trùng (trừ mình)
 *        -> updateUserProfile -> đồng bộ $_SESSION['full_name']
 *        -> chuyển hướng profile.php?success=... (hoặc ?error=...)
 */


// Chặn người dùng chưa đăng nhập.
require_once __DIR__ . '/../includes/auth_guard.php';
requireLogin('login.php');


// Chỉ xử lý POST; truy cập trực tiếp bằng GET thì quay về trang hồ sơ.
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Location: profile.php');
    exit;
}


require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/val_profile.php';
require_once __DIR__ . '/../models/user_update_model.php';


// Nhận dữ liệu từ $_POST (đã trim).
$userId = getCurrentUserId();
$full_name = trim($_POST['full_name'] ?? '');
$email = trim($_POST['email'] ?? '');


// 1. Kiểm tra dữ liệu đầu vào.
$error = validateProfile($full_name, $email);
if ($error !== '') {
    header('Location: profile.php?error=' . urlencode($error));
    exit;
}


// 2. Email không được thuộc về tài khoản khác.
if (isEmailTakenByOther($pdo, $email, $userId)) {
    header('Location: profile.php?error=' . urlencode('Email này đã được tài khoản khác sử dụng'));
    exit;
}


// 3. Cập nhật thông tin.
if (!updateUserProfile($pdo, $userId, $full_name, $email)) {
    header('Location: profile.php?error=' . urlencode('Cập nhật thất bại, vui lòng thử lại.'));
    exit;
}


// 4. Đồng bộ tên hiển thị trong phiên rồi báo thành công.
$_SESSION['full_name'] = $full_name;


header('Location: profile.php?success=' . urlencode('Cập nhật thông tin thành công'));
exit;
