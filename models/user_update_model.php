<?php


/**
 * Model: Người dùng - Cập nhật thông tin hồ sơ (US03-06)
 *
 * File này chỉ chứa các hàm truy vấn database:
 * - Không có HTML giao diện.
 * - Không xử lý $_POST.
 * - Không đụng tới cột password (đổi mật khẩu thuộc US04 - Backlog).
 *
 * Cột bảng users (database.sql): id, full_name, email, password, created_at.
 * Các hàm chỉ thao tác: id, full_name, email, created_at.
 */


/**
 * Lấy thông tin hồ sơ theo id (không chọn cột password).
 *
 * @param PDO $pdo    Kết nối PDO.
 * @param int $userId id người dùng.
 * @return array|false Mảng kết hợp [id, full_name, email, created_at] nếu tìm thấy;
 *                     false nếu không tìm thấy hoặc truy vấn lỗi.
 */
function getUserProfileById(PDO $pdo, int $userId)
{
    $sql = 'SELECT id, full_name, email, created_at
            FROM users
            WHERE id = :id
            LIMIT 1';


    try {
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':id' => $userId]);


        $user = $stmt->fetch();
        return $user === false ? false : $user;
    } catch (PDOException $e) {
        error_log('getUserProfileById: ' . $e->getMessage());
        return false;
    }
}


/**
 * Kiểm tra email đã được tài khoản khác sử dụng chưa (trừ chính người dùng hiện tại).
 *
 * @param PDO    $pdo          Kết nối PDO.
 * @param string $email        Email cần kiểm tra (đã trim).
 * @param int    $excludeUserId id người dùng đang cập nhật (loại trừ).
 * @return bool  true nếu email đã thuộc tài khoản khác; false nếu chưa hoặc truy vấn lỗi.
 */
function isEmailTakenByOther(PDO $pdo, string $email, int $excludeUserId): bool
{
    $sql = 'SELECT id FROM users
            WHERE email = :email AND id != :id
            LIMIT 1';


    try {
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':email' => $email,
            ':id' => $excludeUserId,
        ]);


        return $stmt->fetchColumn() !== false;
    } catch (PDOException $e) {
        error_log('isEmailTakenByOther: ' . $e->getMessage());
        return false;
    }
}


/**
 * Cập nhật họ tên và email cho người dùng (không đụng tới password).
 *
 * Cột updated_at không tồn tại trong bảng users nên không truyền vào.
 * Nếu dữ liệu không thay đổi, execute() vẫn trả về true (UPDATE chạy thành công).
 *
 * @param PDO    $pdo       Kết nối PDO.
 * @param int    $userId    id người dùng cần cập nhật.
 * @param string $full_name Họ tên mới.
 * @param string $email     Email mới.
 * @return bool  true nếu lệnh UPDATE thực thi thành công; false nếu lỗi.
 */
function updateUserProfile(PDO $pdo, int $userId, string $full_name, string $email): bool
{
    $sql = 'UPDATE users
            SET full_name = :full_name,
                email = :email
            WHERE id = :id';


    try {
        $stmt = $pdo->prepare($sql);


        return $stmt->execute([
            ':full_name' => $full_name,
            ':email' => $email,
            ':id' => $userId,
        ]);
    } catch (PDOException $e) {
        error_log('updateUserProfile: ' . $e->getMessage());
        return false;
    }
}



