<?php


/**
 * Model: Danh mục - Phân loại giao dịch (US09-06)
 *
 * File này chỉ chứa các hàm truy vấn vào bảng categories:
 * - Không có HTML giao diện.
 * - Không xử lý $_POST.
 *
 * Cột đã đối chiếu database.sql:
 * - categories: id, user_id (NULL = danh mục mặc định hệ thống), name, type ENUM('income','expense')
 * - FK: categories.user_id -> users(id) ON DELETE CASCADE
 * - transactions.category_id -> categories(id) ON DELETE RESTRICT
 *   (nên DELETE danh mục đang có giao dịch tham chiếu sẽ lỗi -> trả false).
 *
 * Dữ liệu mặc định đã seed trong database.sql:
 *   income : Lương, Thưởng, Thu nhập khác
 *   expense: Ăn uống, Đi lại, Học tập, Mua sắm, Hóa đơn & Tiện ích
 */


/**
 * Lấy tất cả danh mục (mặc định hệ thống + riêng của người dùng).
 *
 * @param PDO $pdo    Kết nối PDO.
 * @param int $userId id người dùng.
 * @return array Mảng danh mục [ ['id'=>, 'user_id'=>, 'name'=>, 'type'=>], ... ]; mảng rỗng nếu lỗi.
 */
function getAllCategoriesByUser(PDO $pdo, int $userId): array
{
    $sql = 'SELECT id, user_id, name, type
            FROM categories
            WHERE user_id IS NULL OR user_id = :user_id
            ORDER BY type ASC, id ASC';


    try {
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':user_id' => $userId]);


        return $stmt->fetchAll();
    } catch (PDOException $e) {
        error_log('getAllCategoriesByUser: ' . $e->getMessage());
        return [];
    }
}


/**
 * Lấy danh mục theo loại ('income' hoặc 'expense').
 *
 * @param PDO    $pdo    Kết nối PDO.
 * @param int    $userId id người dùng.
 * @param string $type   'income' hoặc 'expense'.
 * @return array Mảng danh mục; mảng rỗng nếu lỗi.
 */
function getCategoriesByType(PDO $pdo, int $userId, string $type): array
{
    $sql = 'SELECT id, user_id, name, type
            FROM categories
            WHERE type = :type AND (user_id IS NULL OR user_id = :user_id)
            ORDER BY id ASC';


    try {
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':type' => $type,
            ':user_id' => $userId,
        ]);


        return $stmt->fetchAll();
    } catch (PDOException $e) {
        error_log('getCategoriesByType: ' . $e->getMessage());
        return [];
    }
}


/**
 * Kiểm tra tên danh mục cùng loại đã tồn tại chưa (so sánh không phân biệt hoa thường),
 * tính cả danh mục mặc định (user_id IS NULL) và của chính người dùng.
 *
 * @param PDO    $pdo    Kết nối PDO.
 * @param int    $userId id người dùng.
 * @param string $name   Tên danh mục cần kiểm tra.
 * @param string $type   'income' hoặc 'expense'.
 * @return bool true nếu tên đã tồn tại; false nếu chưa tồn tại hoặc truy vấn lỗi.
 */
function isCategoryExists(PDO $pdo, int $userId, string $name, string $type): bool
{
    $sql = 'SELECT id
            FROM categories
            WHERE LOWER(name) = LOWER(:name)
              AND type = :type
              AND (user_id IS NULL OR user_id = :user_id)
            LIMIT 1';


    try {
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':name' => $name,
            ':type' => $type,
            ':user_id' => $userId,
        ]);


        return $stmt->fetchColumn() !== false;
    } catch (PDOException $e) {
        error_log('isCategoryExists: ' . $e->getMessage());
        return false;
    }
}


/**
 * Thêm danh mục riêng của người dùng.
 *
 * @param PDO    $pdo    Kết nối PDO.
 * @param int    $userId id người dùng sở hữu danh mục.
 * @param string $name   Tên danh mục.
 * @param string $type   'income' hoặc 'expense'.
 * @return bool true nếu INSERT thành công; false nếu lỗi.
 */
function createCategory(PDO $pdo, int $userId, string $name, string $type): bool
{
    $sql = 'INSERT INTO categories (user_id, name, type)
            VALUES (:user_id, :name, :type)';


    try {
        $stmt = $pdo->prepare($sql);


        return $stmt->execute([
            ':user_id' => $userId,
            ':name' => $name,
            ':type' => $type,
        ]);
    } catch (PDOException $e) {
        error_log('createCategory: ' . $e->getMessage());
        return false;
    }
}


/**
 * Xóa danh mục do chính người dùng tạo (không xóa được danh mục mặc định user_id IS NULL
 * vì điều kiện user_id = :user_id không khớp giá trị NULL).
 *
 * Nếu danh mục đang được giao dịch tham chiếu (FK ON DELETE RESTRICT) thì
 * PDOException được bắt và trả về false.
 *
 * @param PDO $pdo        Kết nối PDO.
 * @param int $categoryId id danh mục cần xóa.
 * @param int $userId     id người dùng (phải là chủ danh mục).
 * @return bool true nếu xóa thành công; false nếu không xóa được (sai chủ, danh mục mặc định
 *              hoặc đang bị giao dịch tham chiếu).
 */
function deleteUserCategory(PDO $pdo, int $categoryId, int $userId): bool
{
    $sql = 'DELETE FROM categories
            WHERE id = :id AND user_id = :user_id';


    try {
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':id' => $categoryId,
            ':user_id' => $userId,
        ]);


        return $stmt->rowCount() > 0;
    } catch (PDOException $e) {
        // ON DELETE RESTRICT: danh mục đang được giao dịch sử dụng -> không xóa được.
        error_log('deleteUserCategory: ' . $e->getMessage());
        return false;
    }
}


