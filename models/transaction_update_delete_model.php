<?php


/**
 * Model: Giao dịch - Cập nhật và xóa giao dịch (US08-06)
 *
 * File này chỉ chứa 5 hàm truy vấn PDO cho việc SỬA / XÓA giao dịch:
 * - Không có HTML giao diện.
 * - Không xử lý $_GET/$_POST.
 * - Không truy vấn tìm kiếm/lọc nâng cao (thuộc US10).
 *
 * Cột đã đối chiếu database.sql:
 * - transactions: id, user_id, family_id, category_id, type, amount, note,
 *                 transaction_date, created_at
 * - categories: id, user_id (NULL = danh mục hệ thống), name, type
 */


/**
 * Lấy thông tin 1 giao dịch theo id và id người dùng (kèm tên danh mục).
 *
 * @param PDO $pdo           Kết nối PDO.
 * @param int $transactionId id giao dịch.
 * @param int $userId        id người dùng sở hữu giao dịch.
 * @return array|false Mảng kết hợp thông tin giao dịch; false nếu không tìm thấy.
 */
function getTransactionByIdAndUser(PDO $pdo, int $transactionId, int $userId)
{
    $sql = 'SELECT t.id, t.user_id, t.family_id, t.category_id, t.type, t.amount,
                   t.note, t.transaction_date, c.name AS category_name
            FROM transactions t
            INNER JOIN categories c ON t.category_id = c.id
            WHERE t.id = :id AND t.user_id = :user_id
            LIMIT 1';


    try {
        $stmt = $pdo->prepare($sql);
        $stmt->bindValue(':id', $transactionId, PDO::PARAM_INT);
        $stmt->bindValue(':user_id', $userId, PDO::PARAM_INT);
        $stmt->execute();


        $row = $stmt->fetch();
        return ($row !== false) ? $row : false;
    } catch (PDOException $e) {
        error_log('getTransactionByIdAndUser: ' . $e->getMessage());
        return false;
    }
}


/**
 * Lấy danh mục theo loại giao dịch (danh mục hệ thống + danh mục riêng của người dùng).
 *
 * @param PDO    $pdo    Kết nối PDO.
 * @param int    $userId id người dùng.
 * @param string $type   Loại giao dịch: 'income' hoặc 'expense'.
 * @return array Mảng danh mục [ ['id' => ..., 'name' => ...], ... ]; mảng rỗng nếu không có.
 */
function getCategoriesForTransactionType(PDO $pdo, int $userId, string $type): array
{
    $sql = 'SELECT id, name
            FROM categories
            WHERE type = :type AND (user_id IS NULL OR user_id = :user_id)
            ORDER BY id ASC';


    try {
        $stmt = $pdo->prepare($sql);
        $stmt->bindValue(':type', $type, PDO::PARAM_STR);
        $stmt->bindValue(':user_id', $userId, PDO::PARAM_INT);
        $stmt->execute();


        return $stmt->fetchAll();
    } catch (PDOException $e) {
        error_log('getCategoriesForTransactionType: ' . $e->getMessage());
        return [];
    }
}


/**
 * Kiểm tra danh mục có hợp lệ cho loại giao dịch hay không
 * (phải tồn tại, đúng type, thuộc hệ thống hoặc của chính người dùng).
 *
 * @param PDO    $pdo        Kết nối PDO.
 * @param int    $categoryId id danh mục cần kiểm tra.
 * @param int    $userId     id người dùng.
 * @param string $type       Loại giao dịch: 'income' hoặc 'expense'.
 * @return bool true nếu danh mục hợp lệ; false nếu không hợp lệ hoặc truy vấn lỗi.
 */
function isCategoryValidForType(PDO $pdo, int $categoryId, int $userId, string $type): bool
{
    $sql = 'SELECT id
            FROM categories
            WHERE id = :category_id
              AND type = :type
              AND (user_id IS NULL OR user_id = :user_id)
            LIMIT 1';


    try {
        $stmt = $pdo->prepare($sql);
        $stmt->bindValue(':category_id', $categoryId, PDO::PARAM_INT);
        $stmt->bindValue(':type', $type, PDO::PARAM_STR);
        $stmt->bindValue(':user_id', $userId, PDO::PARAM_INT);
        $stmt->execute();


        return $stmt->fetchColumn() !== false;
    } catch (PDOException $e) {
        error_log('isCategoryValidForType: ' . $e->getMessage());
        return false;
    }
}


/**
 * Cập nhật 1 giao dịch (danh mục, số tiền, ngày, ghi chú) theo id và người dùng.
 *
 * Không cập nhật type (loại thu/chi không đổi qua form sửa thuộc US08).
 * family_id giữ nguyên (không nằm trong câu UPDATE).
 *
 * @param PDO    $pdo             Kết nối PDO.
 * @param int    $transactionId   id giao dịch cần cập nhật.
 * @param int    $userId          id người dùng sở hữu giao dịch.
 * @param int    $categoryId      id danh mục mới.
 * @param string $amount          Số tiền (DECIMAL(15,2), phải > 0 - đã validate ở tầng gọi).
 * @param string $transactionDate Ngày giao dịch dạng Y-m-d.
 * @param string $note            Ghi chú (nullable, tối đa 500 ký tự - đã validate ở tầng gọi).
 * @return bool true nếu thực thi thành công; false nếu lỗi.
 */
function updateTransactionByUser(
    PDO $pdo,
    int $transactionId,
    int $userId,
    int $categoryId,
    string $amount,
    string $transactionDate,
    string $note
): bool {
    $sql = 'UPDATE transactions
            SET category_id = :category_id,
                amount = :amount,
                transaction_date = :transaction_date,
                note = :note
            WHERE id = :id AND user_id = :user_id';


    try {
        $stmt = $pdo->prepare($sql);


        return $stmt->execute([
            ':category_id' => $categoryId,
            ':amount' => $amount,
            ':transaction_date' => $transactionDate,
            ':note' => $note,
            ':id' => $transactionId,
            ':user_id' => $userId,
        ]);
    } catch (PDOException $e) {
        error_log('updateTransactionByUser: ' . $e->getMessage());
        return false;
    }
}


/**
 * Xóa 1 giao dịch theo id và người dùng.
 *
 * @param PDO $pdo           Kết nối PDO.
 * @param int $transactionId id giao dịch cần xóa.
 * @param int $userId        id người dùng sở hữu giao dịch.
 * @return bool true nếu có dòng bị tác động (đã xóa); false nếu không xóa được.
 */
function deleteTransactionByUser(PDO $pdo, int $transactionId, int $userId): bool
{
    $sql = 'DELETE FROM transactions WHERE id = :id AND user_id = :user_id';


    try {
        $stmt = $pdo->prepare($sql);
        $stmt->bindValue(':id', $transactionId, PDO::PARAM_INT);
        $stmt->bindValue(':user_id', $userId, PDO::PARAM_INT);
        $stmt->execute();


        return $stmt->rowCount() > 0;
    } catch (PDOException $e) {
        error_log('deleteTransactionByUser: ' . $e->getMessage());
        return false;
    }
}
