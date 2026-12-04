<?php


/**
 * Model: Người dùng - Tạo tài khoản (US01-06)
 *
 * File này chỉ chứa các hàm truy vấn database:
 * - Không có HTML giao diện.
 * - Không xử lý $_POST.
 * - Không mã hóa mật khẩu; password phải được mã hóa bằng password_hash()
 *   trước khi truyền vào createUser().
 */


/**
 * Kiểm tra email đã tồn tại trong bảng users hay chưa.
 *
 * @param PDO    $pdo   Kết nối PDO.
 * @param string $email Email cần kiểm tra.
 * @return bool  true nếu email đã tồn tại, false nếu chưa tồn tại.
 */
function isEmailExists(PDO $pdo, string $email): bool
{
    $sql = 'SELECT 1 FROM users WHERE email = :email LIMIT 1';


    try {
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':email' => $email]);


        return $stmt->fetchColumn() !== false;
    } catch (PDOException $e) {
        error_log('isEmailExists: ' . $e->getMessage());
        return false;
    }
}


/**
 * Thêm người dùng mới vào bảng users.
 *
 * Cột created_at có DEFAULT CURRENT_TIMESTAMP nên không cần truyền vào.
 *
 * @param PDO    $pdo              Kết nối PDO.
 * @param string $full_name        Họ tên người dùng.
 * @param string $email            Email người dùng (đã UNIQUE).
 * @param string $hashed_password  Mật khẩu đã được mã hóa bằng password_hash().
 * @return bool  true nếu INSERT thành công, false nếu không thành công.
 */
function createUser(PDO $pdo, string $full_name, string $email, string $hashed_password): bool
{
    $sql = 'INSERT INTO users (full_name, email, password)
            VALUES (:full_name, :email, :password)';


    try {
        $stmt = $pdo->prepare($sql);


        return $stmt->execute([
            ':full_name' => $full_name,
            ':email' => $email,
            ':password' => $hashed_password,
        ]);
    } catch (PDOException $e) {
        error_log('createUser: ' . $e->getMessage());
        return false;
    }
}
