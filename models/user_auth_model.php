<?php


/**
 * Model: Người dùng - Truy vấn xác thực & tra cứu tài khoản (US02-06)
 *
 * File này chỉ chứa các hàm truy vấn database:
 * - Không có HTML giao diện.
 * - Không xử lý $_POST.
 * - Không mã hóa mật khẩu; khi đăng nhập phải dùng password_verify()
 *   với cột password trả về từ findUserByEmail().
 *
 * Cột bảng users (database.sql): id, full_name, email, password, created_at.
 */


/**
 * Tìm tài khoản theo email (dùng cho đăng nhập).
 *
 * @param PDO    $pdo   Kết nối PDO.
 * @param string $email Email cần tìm (đã trim).
 * @return array|false  Mảng kết hợp [id, full_name, email, password] nếu tìm thấy;
 *                      false nếu không tìm thấy hoặc truy vấn lỗi.
 */
function findUserByEmail(PDO $pdo, string $email)
{
    $sql = 'SELECT id, full_name, email, password
            FROM users
            WHERE email = :email
            LIMIT 1';


    try {
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':email' => $email]);


        $user = $stmt->fetch();
        return $user === false ? false : $user;
    } catch (PDOException $e) {
        error_log('findUserByEmail: ' . $e->getMessage());
        return false;
    }
}


/**
 * Tìm tài khoản theo id (dùng cho auth_guard, hồ sơ cá nhân).
 *
 * Không chọn cột password vì không cần khi hiển thị thông tin người dùng.
 *
 * @param PDO $pdo Kết nối PDO.
 * @param int $id  id người dùng.
 * @return array|false Mảng kết hợp [id, full_name, email, created_at] nếu tìm thấy;
 *                     false nếu không tìm thấy hoặc truy vấn lỗi.
 */
function findUserById(PDO $pdo, int $id)
{
    $sql = 'SELECT id, full_name, email, created_at
            FROM users
            WHERE id = :id
            LIMIT 1';


    try {
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':id' => $id]);


        $user = $stmt->fetch();
        return $user === false ? false : $user;
    } catch (PDOException $e) {
        error_log('findUserById: ' . $e->getMessage());
        return false;
    }
}
