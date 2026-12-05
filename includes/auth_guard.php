<?php


/**
 * US02-03 – Middleware xác thực người dùng và kiểm tra phiên đăng nhập.
 *
 * Cách dùng: đặt require_once ở đầu mọi trang cần đăng nhập:
 *   require_once __DIR__ . '/../includes/auth_guard.php';
 *   requireLogin();               // chuyển hướng về login.php nếu chưa đăng nhập
 *   $userId = getCurrentUserId(); // lấy id người dùng hiện tại
 *
 * Quy ước phiên: chỉ dùng $_SESSION['user_id']
 * và $_SESSION['full_name'].
 * File này chỉ chứa hàm kiểm tra phiên, không có HTML giao diện.
 */


// Khởi tạo phiên an toàn nếu chưa có (chỉ gọi khi session chưa được khởi tạo).
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}


/**
 * Kiểm tra người dùng đã đăng nhập hay chưa.
 *
 * @return bool true nếu tồn tại $_SESSION['user_id'] và khác rỗng;
 *              false nếu chưa đăng nhập.
 */
function isLoggedIn(): bool
{
    return isset($_SESSION['user_id']) && $_SESSION['user_id'] !== '';
}


/**
 * Bắt buộc phải đăng nhập; nếu chưa đăng nhập thì chuyển hướng về trang đăng nhập.
 *
 * @param string $redirectPath Đường dẫn trang đăng nhập (mặc định ../auth/login.php).
 * @return void (kết thúc bằng exit sau khi chuyển hướng).
 */
function requireLogin($redirectPath = '../auth/login.php'): void
{
    if (!isLoggedIn()) {
        header('Location: ' . $redirectPath . '?error=' . urlencode('Vui lòng đăng nhập để tiếp tục'));
        exit;
    }
}


/**
 * Lấy id của người dùng đang đăng nhập.
 *
 * @return int|string|null id người dùng; null nếu chưa đăng nhập.
 */
function getCurrentUserId()
{
    return $_SESSION['user_id'] ?? null;
}
