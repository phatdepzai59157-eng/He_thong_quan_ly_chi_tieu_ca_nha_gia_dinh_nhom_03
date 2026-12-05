<?php


/**
 * US02-02b – Xử lý đăng xuất: xóa toàn bộ phiên và chuyển hướng về login.php.
 *
 * auth_guard.php đảm bảo session đã được khởi tạo (session_status check).
 */


require_once __DIR__ . '/../includes/auth_guard.php';


// Xóa toàn bộ dữ liệu trong $_SESSION.
$_SESSION = [];


// Hủy session phía server.
session_destroy();


// Đăng xuất thành công -> quay về trang đăng nhập.
header('Location: login.php?success=' . urlencode('Đăng xuất thành công.'));
exit;
