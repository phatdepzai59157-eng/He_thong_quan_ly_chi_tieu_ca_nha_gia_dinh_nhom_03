<?php


/**
 * Model: Giao dịch - Tìm kiếm và lọc giao dịch theo điều kiện (US10-06)
 *
 * File này chỉ chứa 2 hàm truy vấn PDO cho TÌM KIẾM/LỌC:
 * - Không có HTML giao diện.
 * - Không xử lý $_GET/$_POST (tầng nhận request là trang/process khác).
 * - Điều kiện lọc ghép ĐỘNG vào WHERE bằng Prepared Statements
 *   (không nối dữ liệu người dùng vào chuỗi SQL).
 *
 * Cột đã đối chiếu database.sql:
 * - transactions: id, user_id, family_id, category_id, type, amount, note,
 *                 transaction_date, created_at
 * - categories: id, user_id (NULL = danh mục hệ thống), name, type
 */


/**
 * Lấy tất cả danh mục dùng cho bộ lọc tìm kiếm (danh mục hệ thống + danh mục riêng).
 *
 * @param PDO $pdo    Kết nối PDO.
 * @param int $userId id người dùng.
 * @return array Mảng danh mục [ ['id' => ..., 'name' => ..., 'type' => ...], ... ];
 *               mảng rỗng nếu không có hoặc lỗi.
 */
function getFilterCategoriesByUser(PDO $pdo, int $userId): array
{
    $sql = 'SELECT id, name, type
            FROM categories
            WHERE user_id IS NULL OR user_id = :user_id
            ORDER BY type ASC, id ASC';


    try {
        $stmt = $pdo->prepare($sql);
        $stmt->bindValue(':user_id', $userId, PDO::PARAM_INT);
        $stmt->execute();


        return $stmt->fetchAll();
    } catch (PDOException $e) {
        error_log('getFilterCategoriesByUser: ' . $e->getMessage());
        return [];
    }
}


/**
 * Tìm kiếm/giao dịch của người dùng theo các điều kiện lọc động.
 *
 * Mỗi điều kiện trong $filters chỉ được áp dụng khi khác rỗng / lớn hơn 0:
 * - keyword:     (t.note LIKE :keyword OR c.name LIKE :keyword)
 *                — không phân biệt hoa thường (collation utf8mb4_unicode_ci).
 * - type:        t.type = :type            ('income' hoặc 'expense')
 * - category_id: t.category_id = :category_id
 * - date_from:   t.transaction_date >= :date_from
 * - date_to:     t.transaction_date <= :date_to
 *
 * @param PDO   $pdo     Kết nối PDO.
 * @param int   $userId  id người dùng.
 * @param array $filters Mảng điều kiện lọc (có thể rỗng).
 * @return array Mảng giao dịch tìm được (có category_name), mảng rỗng nếu lỗi.
 */
function searchTransactionsByUser(PDO $pdo, int $userId, array $filters = []): array
{
    $sql = 'SELECT t.id, t.user_id, t.category_id, t.type, t.amount, t.note,
                   t.transaction_date, t.created_at, c.name AS category_name
            FROM transactions t
            INNER JOIN categories c ON t.category_id = c.id
            WHERE t.user_id = :user_id';


    $params = [':user_id' => $userId];


    // Điều kiện: từ khóa trên ghi chú hoặc tên danh mục.
    if (!empty($filters['keyword'])) {
        $sql .= ' AND (t.note LIKE :keyword OR c.name LIKE :keyword)';
        $params[':keyword'] = '%' . $filters['keyword'] . '%';
    }


    // Điều kiện: loại giao dịch.
    if (!empty($filters['type'])) {
        $sql .= ' AND t.type = :type';
        $params[':type'] = $filters['type'];
    }


    // Điều kiện: danh mục.
    if (!empty($filters['category_id']) && (int) $filters['category_id'] > 0) {
        $sql .= ' AND t.category_id = :category_id';
        $params[':category_id'] = (int) $filters['category_id'];
    }


    // Điều kiện: khoảng ngày (từ).
    if (!empty($filters['date_from'])) {
        $sql .= ' AND t.transaction_date >= :date_from';
        $params[':date_from'] = $filters['date_from'];
    }


    // Điều kiện: khoảng ngày (đến).
    if (!empty($filters['date_to'])) {
        $sql .= ' AND t.transaction_date <= :date_to';
        $params[':date_to'] = $filters['date_to'];
    }


    $sql .= ' ORDER BY t.transaction_date DESC, t.id DESC';


    try {
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);


        return $stmt->fetchAll();
    } catch (PDOException $e) {
        error_log('searchTransactionsByUser: ' . $e->getMessage());
        return [];
    }
}


