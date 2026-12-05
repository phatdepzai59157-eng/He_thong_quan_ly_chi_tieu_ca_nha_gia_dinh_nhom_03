<?php


/**
 * US02-02a – Xử lý đăng nhập (chỉ nhận POST).
 *
 * Luồng: kiểm tra POST -> validate email/password -> findUserByEmail
 *        -> password_verify -> session_regenerate_id -> gán phiên
 *        -> chuyển hướng profile.php (nếu có) hoặc login.php?success=...
 */


// Chỉ xử lý POST; truy cập trực tiếp bằng GET thì quay về trang đăng nhập.
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Location: login.php');
    exit;
}


require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth_guard.php'; // đã khởi tạo session ở đầu file.
require_once __DIR__ . '/../models/user_auth_model.php';


// Nhận dữ liệu từ $_POST (email được trim trước khi truy vấn).
$email = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';


// 1. Kiểm tra dữ liệu đầu vào không được để trống.
if ($email === '' || $password === '') {
    header('Location: login.php?error=' . urlencode('Vui lòng nhập email và mật khẩu.'));
    exit;
}


// 2. Tìm tài khoản theo email.
$user = findUserByEmail($pdo, $email);


// 3. Không tồn tại email hoặc sai mật khẩu -> cùng một thông báo (không tiết lộ email có tồn tại).
if ($user === false || !password_verify($password, $user['password'])) {
    header('Location: login.php?error=' . urlencode('Email hoặc mật khẩu không chính xác.'));
    exit;
}


// 4. Đăng nhập thành công: đổi id phiên tránh session fixation, gán 2 biến session chuẩn.
session_regenerate_id(true);
$_SESSION['user_id'] = $user['id'];
$_SESSION['full_name'] = $user['full_name'];


// 5. Điều hướng sau đăng nhập: ưu tiên profile.php nếu đã tồn tại.
if (file_exists(__DIR__ . '/profile.php')) {
    header('Location: profile.php');
    exit;
}


header('Location: login.php?success=' . urlencode('Đăng nhập thành công.'));
exit;
