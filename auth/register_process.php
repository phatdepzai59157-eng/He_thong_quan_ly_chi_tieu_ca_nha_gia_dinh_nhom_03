<?php


/**
 * US01-02 – Xử lý đăng ký tài khoản (chỉ nhận POST).
 *
 * Luồng: validate -> kiểm tra email trùng -> password_hash -> createUser
 *        -> chuyển hướng login.php?success=... (hoặc register.php?error=...)
 */


// Chỉ xử lý POST; truy cập trực tiếp bằng GET thì quay về trang đăng ký.
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Location: register.php');
    exit;
}


require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/val_register.php';
require_once __DIR__ . '/../models/user_create_model.php';


// Nhận dữ liệu từ $_POST (chuẩn hóa khoảng trắng ở họ tên và email).
$full_name = trim($_POST['full_name'] ?? '');
$email = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';
$confirm_password = $_POST['confirm_password'] ?? '';


// 1. Kiểm tra dữ liệu đầu vào.
$error = validateRegister($full_name, $email, $password, $confirm_password);
if ($error !== '') {
    header('Location: register.php?error=' . urlencode($error));
    exit;
}


// 2. Kiểm tra email đã tồn tại.
if (isEmailExists($pdo, $email)) {
    header('Location: register.php?error=' . urlencode('Email này đã được đăng ký.'));
    exit;
}


// 3. Mã hóa mật khẩu và lưu tài khoản (không mã hóa trong model).
$hashed_password = password_hash($password, PASSWORD_DEFAULT);


if (!createUser($pdo, $full_name, $email, $hashed_password)) {
    header('Location: register.php?error=' . urlencode('Đăng ký thất bại, vui lòng thử lại.'));
    exit;
}


// 4. Đăng ký thành công -> chuyển sang trang đăng nhập.
header('Location: login.php?success=' . urlencode('Đăng ký thành công! Vui lòng đăng nhập.'));
exit;


