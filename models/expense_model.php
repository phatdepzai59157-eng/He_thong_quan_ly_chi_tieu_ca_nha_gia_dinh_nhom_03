<?php


/**
 * Model: Khoản chi tiêu - Truy vấn danh mục và lưu giao dịch (US06-06)
 *
 * File này chỉ chứa các hàm truy vấn database cho KHOẢN CHI TIÊU:
 * - Không có HTML giao diện.
 * - Không xử lý $_POST.
 * - Không đụng tới dữ liệu thu nhập (thuộc US05 - income).
 * - Không xử lý cảnh báo ngân sách (thuộc US19 - budgets).
 *
 * Cột đã đối chiếu database.sql:
 * - categories: id, user_id (NULL = danh mục hệ thống), name, type ('income'|'expense')
 * - transactions: id, user_id, family_id, category_id, type, amount, note, transaction_date, created_at
 */


/**
 * Lấy danh sách danh mục chi tiêu (danh mục hệ thống + danh mục riêng của người dùng).
 *
 * @param PDO $pdo    Kết nối PDO.
 * @param int $userId id người dùng.
 * @return array Mảng danh mục [ ['id' => ..., 'name' => ...], ... ]; mảng rỗng nếu không có.
 */
function getExpenseCategories(PDO $pdo, int $userId): array
{
    $sql = 'SELECT id, name
            FROM categories
            WHERE type = \'expense\' AND (user_id IS NULL OR user_id = :user_id)
            ORDER BY id ASC';


    try {
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':user_id' => $userId]);


        return $stmt->fetchAll();
    } catch (PDOException $e) {
        error_log('getExpenseCategories: ' . $e->getMessage());
        return [];
    }
}


/**
 * Kiểm tra danh mục có hợp lệ để ghi khoản chi tiêu hay không
 * (phải tồn tại, type = 'expense', thuộc hệ thống hoặc của chính người dùng).
 *
 * @param PDO $pdo        Kết nối PDO.
 * @param int $categoryId id danh mục cần kiểm tra.
 * @param int $userId     id người dùng.
 * @return bool true nếu danh mục hợp lệ; false nếu không hợp lệ hoặc truy vấn lỗi.
 */
function isValidExpenseCategory(PDO $pdo, int $categoryId, int $userId): bool
{
    $sql = 'SELECT id
            FROM categories
            WHERE id = :category_id
              AND type = \'expense\'
              AND (user_id IS NULL OR user_id = :user_id)
            LIMIT 1';


    try {
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':category_id' => $categoryId,
            ':user_id' => $userId,
        ]);


        return $stmt->fetchColumn() !== false;
    } catch (PDOException $e) {
        error_log('isValidExpenseCategory: ' . $e->getMessage());
        return false;
    }
}


/**
 * Thêm một giao dịch chi tiêu vào bảng transactions.
 *
 * family_id = NULL (ghi nhận ở mức cá nhân); type cố định 'expense';
 * cột created_at có DEFAULT CURRENT_TIMESTAMP nên không truyền vào.
 *
 * @param PDO    $pdo             Kết nối PDO.
 * @param int    $userId          id người dùng sở hữu giao dịch.
 * @param int    $categoryId      id danh mục chi tiêu.
 * @param string $amount          Số tiền (DECIMAL(15,2), phải > 0 - đã validate ở tầng gọi).
 * @param string $transactionDate Ngày giao dịch dạng Y-m-d.
 * @param string $note            Ghi chú (nullable, tối đa 500 ký tự - đã validate ở tầng gọi).
 * @return bool  true nếu INSERT thành công; false nếu lỗi.
 */
function createExpenseTransaction(
    PDO $pdo,
    int $userId,
    int $categoryId,
    string $amount,
    string $transactionDate,
    string $note
): bool {
    $sql = 'INSERT INTO transactions (user_id, family_id, category_id, type, amount, note, transaction_date)
            VALUES (:user_id, NULL, :category_id, \'expense\', :amount, :note, :transaction_date)';


    try {
        $stmt = $pdo->prepare($sql);


        return $stmt->execute([
            ':user_id' => $userId,
            ':category_id' => $categoryId,
            ':amount' => $amount,
            ':note' => $note,
            ':transaction_date' => $transactionDate,
        ]);
    } catch (PDOException $e) {
        error_log('createExpenseTransaction: ' . $e->getMessage());
        return false;
    }
}


