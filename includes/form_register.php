<?php


/**
 * Component biểu mẫu đăng ký (US01-05)
 *
 * Chỉ xuất phần khung thông báo (Bootstrap Alert) và thẻ <form>.
 * Không chứa thẻ <html>, <head>, <body> — các thẻ này nằm ở includes/header.php.
 *
 * Cách dùng: từ auth/register.php gọi
 *   include __DIR__ . '/../includes/form_register.php';
 */


// Thông báo lỗi từ register_process.php (redirect ?error=...)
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


<form action="register_process.php" method="POST">
    <div class="mb-3">
        <label for="full_name" class="form-label">Họ tên</label>
        <input type="text" class="form-control" id="full_name" name="full_name" maxlength="100" required>
    </div>


    <div class="mb-3">
        <label for="email" class="form-label">Email</label>
        <input type="email" class="form-control" id="email" name="email" maxlength="100" required>
    </div>


    <div class="mb-3">
        <label for="password" class="form-label">Mật khẩu</label>
        <input type="password" class="form-control" id="password" name="password" required>
    </div>


    <div class="mb-3">
        <label for="confirm_password" class="form-label">Xác nhận mật khẩu</label>
        <input type="password" class="form-control" id="confirm_password" name="confirm_password" required>
    </div>


    <button type="submit" class="btn btn-primary w-100">Đăng ký</button>
</form>
