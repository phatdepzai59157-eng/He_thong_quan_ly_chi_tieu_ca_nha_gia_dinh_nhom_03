<?php


/**
 * Model: Giao dịch - Lấy danh sách giao dịch của người dùng (US07-06)
 *
 * File này chỉ chứa 2 hàm truy vấn PDO cho VIỆC LIỆT KÊ danh sách:
 * - Không có HTML giao diện.
 * - Không xử lý $_GET/$_POST.
 * - Không truy vấn tìm kiếm/lọc nâng cao (thuộc US10).
 * - Không sửa/xóa giao dịch (thuộc US08).
 *
 * Cột đã đối chiếu database.sql:
 * - transactions: id, user_id, family_id, category_id, type, amount, note,
 *                 transaction_date, created_at
 * - categories: id, user_id, name, type  (JOIN qua transactions.category_id)
 */


/**
 * Lấy danh sách giao dịch của người dùng (mới nhất trước), có kèm tên danh mục.
 *
 * @param PDO   $pdo    Kết nối PDO.
 * @param int   $userId id người dùng.
 * @param int   $limit  Số giao dịch tối đa trên 1 trang (mặc định 20).
 * @param int   $offset Số bản ghi bỏ qua (phân trang, mặc định 0).
 * @return array Mảng giao dịch (có category_name); mảng rỗng nếu lỗi.
 */
function getTransactionsByUser(PDO $pdo, int $userId, int $limit = 20, int $offset = 0): array
{
    $sql = 'SELECT t.id, t.user_id, t.category_id, t.type, t.amount, t.note,
                   t.transaction_date, t.created_at, c.name AS category_name
            FROM transactions t
            INNER JOIN categories c ON t.category_id = c.id
            WHERE t.user_id = :user_id
            ORDER BY t.transaction_date DESC, t.id DESC
            LIMIT :limit OFFSET :offset';


    try {
        $stmt = $pdo->prepare($sql);
        $stmt->bindValue(':user_id', $userId, PDO::PARAM_INT);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();


        return $stmt->fetchAll();
    } catch (PDOException $e) {
        error_log('getTransactionsByUser: ' . $e->getMessage());
        return [];
    }
}


/**
 * Đếm tổng số giao dịch của người dùng (dùng cho phân trang US07/US10).
 *
 * @param PDO $pdo    Kết nối PDO.
 * @param int $userId id người dùng.
 * @return int Tổng số giao dịch (0 nếu lỗi).
 */
function countTransactionsByUser(PDO $pdo, int $userId): int
{
    $sql = 'SELECT COUNT(*) FROM transactions WHERE user_id = :user_id';


    try {
        $stmt = $pdo->prepare($sql);
        $stmt->bindValue(':user_id', $userId, PDO::PARAM_INT);
        $stmt->execute();


        return (int) $stmt->fetchColumn();
    } catch (PDOException $e) {
        error_log('countTransactionsByUser: ' . $e->getMessage());
        return 0;
    }
}
