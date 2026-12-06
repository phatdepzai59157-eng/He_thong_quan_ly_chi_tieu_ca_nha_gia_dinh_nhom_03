<?php


/**
 * Component biểu mẫu cập nhật thông tin cá nhân (US03-05)
 *
 * Chỉ xuất phần khung thông báo (Bootstrap Alert) và thẻ <form>.
 * Không chứa thẻ <html>, <head>, <body> — các thẻ này nằm ở trang auth/profile.php.
 *
 * Biến $user (mảng từ getUserProfileById()) cần được trang cha gán
 * trước khi include file này để điền sẵn giá trị hiện tại.
 *
 * Không có ô nhập mật khẩu — đổi mật khẩu thuộc US04 (Backlog).
 *
 * Cách dùng: từ auth/profile.php gọi
 *   include __DIR__ . '/../includes/form_profile.php';
 */


// Thông báo lỗi từ profile_process.php (redirect ?error=...)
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


<form action="profile_process.php" method="POST">
    <div class="mb-3">
        <label for="full_name" class="form-label">Họ tên</label>
        <input type="text" class="form-control" id="full_name" name="full_name" maxlength="100" required
               value="<?php echo htmlspecialchars($user['full_name'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">
    </div>


    <div class="mb-3">
        <label for="email" class="form-label">Email</label>
        <input type="email" class="form-control" id="email" name="email" maxlength="100" required
               value="<?php echo htmlspecialchars($user['email'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">
    </div>


    <button type="submit" class="btn btn-primary w-100">Cập nhật thông tin</button>
</form>
