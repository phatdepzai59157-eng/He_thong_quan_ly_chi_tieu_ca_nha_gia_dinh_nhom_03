<?php


/**
 * Model: Ngân sách cá nhân (US16-06)
 *
 * File này chỉ chứa 7 hàm truy vấn PDO cho việc LƯU và CẬP NHẬT ngân sách cá nhân:
 * - Không có mã HTML giao diện.
 * - Không xử lý $_GET / $_POST.
 * - Luôn lọc family_id IS NULL để chỉ thao tác ngân sách cá nhân.
 *   (Ngân sách gia đình thuộc US17, chi tiêu thực tế US18, cảnh báo US19
 *    KHÔNG được viết trong file này.)
 *
 * Cột đã đối chiếu database.sql:
 * - categories: id, user_id (NULL = danh mục hệ thống), name, type ENUM('income','expense')
 * - budgets: id, user_id, family_id (NULL = cá nhân), category_id,
 *            amount_limit DECIMAL(15,2), month, year, created_at
 *   (bảng budgets KHÔNG có cột name/note -> không tham chiếu)
 *
 * Không trùng tên hàm với:
 * - expense_model.php   : getExpenseCategories(), isValidExpenseCategory(),
 *                         createExpenseTransaction()
 * - category_model.php  : getAllCategoriesByUser(), getCategoriesByType(), ...
 * - income_model.php    : getIncomeCategories(), isValidIncomeCategory(), ...
 */


/**
 * Lấy danh mục chi tiêu hợp lệ để người dùng chọn làm danh mục ngân sách.
 *
 * @param PDO $pdo    Kết nối PDO.
 * @param int $userId id người dùng.
 * @return array Danh mục chi tiêu (id, name) sắp xếp theo id ASC.
 */
function getPersonalBudgetExpenseCategories($pdo, $userId)
{
    $sql = 'SELECT id, name
            FROM categories
            WHERE type = \'expense\'
              AND (user_id IS NULL OR user_id = :user_id)
            ORDER BY id ASC';


    $stmt = $pdo->prepare($sql);
    $stmt->bindValue(':user_id', (int) $userId, PDO::PARAM_INT);
    $stmt->execute();


    $rows = $stmt->fetchAll();
    return ($rows !== false) ? $rows : [];
}


/**
 * Kiểm tra một danh mục có hợp lệ làm danh mục ngân sách cá nhân không.
 *
 * @param PDO $pdo        Kết nối PDO.
 * @param int $categoryId id danh mục cần kiểm tra.
 * @param int $userId     id người dùng.
 * @return bool true nếu danh mục tồn tại và là danh mục chi tiêu hợp lệ.
 */
function isValidPersonalBudgetCategory($pdo, $categoryId, $userId)
{
    $sql = 'SELECT id
            FROM categories
            WHERE id = :category_id
              AND type = \'expense\'
              AND (user_id IS NULL OR user_id = :user_id)
            LIMIT 1';


    $stmt = $pdo->prepare($sql);
    $stmt->bindValue(':category_id', (int) $categoryId, PDO::PARAM_INT);
    $stmt->bindValue(':user_id', (int) $userId, PDO::PARAM_INT);
    $stmt->execute();


    return ($stmt->fetch() !== false);
}


/**
 * Lấy danh sách ngân sách cá nhân của người dùng (kèm tên danh mục).
 *
 * @param PDO      $pdo    Kết nối PDO.
 * @param int      $userId id người dùng.
 * @param int|null $month  Tháng lọc (bỏ qua nếu null hoặc <= 0).
 * @param int|null $year   Năm lọc (bỏ qua nếu null hoặc <= 0).
 * @return array Danh sách ngân sách cá nhân.
 */
function getPersonalBudgetsByUser($pdo, $userId, $month = null, $year = null)
{
    $sql = 'SELECT b.id, b.user_id, b.family_id, b.category_id, b.amount_limit,
                   b.month, b.year, b.created_at, c.name AS category_name
            FROM budgets b
            INNER JOIN categories c ON b.category_id = c.id
            WHERE b.user_id = :user_id
              AND b.family_id IS NULL';


    $params = [':user_id' => (int) $userId];


    if ($month !== null && (int) $month > 0) {
        $sql .= ' AND b.month = :month';
        $params[':month'] = (int) $month;
    }


    if ($year !== null && (int) $year > 0) {
        $sql .= ' AND b.year = :year';
        $params[':year'] = (int) $year;
    }


    $sql .= ' ORDER BY b.year DESC, b.month DESC, c.name ASC, b.id DESC';


    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);


    $rows = $stmt->fetchAll();
    return ($rows !== false) ? $rows : [];
}


/**
 * Tìm ngân sách cá nhân theo danh mục + tháng + năm (chống trùng).
 *
 * @param PDO $pdo        Kết nối PDO.
 * @param int $userId     id người dùng.
 * @param int $categoryId id danh mục chi tiêu.
 * @param int $month      Tháng áp dụng.
 * @param int $year       Năm áp dụng.
 * @return array|Mảng thông tin ngân sách nếu tồn tại; false nếu chưa có.
 */
function findPersonalBudgetByUserCategoryPeriod($pdo, $userId, $categoryId, $month, $year)
{
    $sql = 'SELECT id, user_id, family_id, category_id, amount_limit, month, year, created_at
            FROM budgets
            WHERE user_id = :user_id
              AND family_id IS NULL
              AND category_id = :category_id
              AND month = :month
              AND year = :year
            LIMIT 1';


    $stmt = $pdo->prepare($sql);
    $stmt->bindValue(':user_id', (int) $userId, PDO::PARAM_INT);
    $stmt->bindValue(':category_id', (int) $categoryId, PDO::PARAM_INT);
    $stmt->bindValue(':month', (int) $month, PDO::PARAM_INT);
    $stmt->bindValue(':year', (int) $year, PDO::PARAM_INT);
    $stmt->execute();


    $row = $stmt->fetch();
    return ($row !== false) ? $row : false;
}


/**
 * Lấy thông tin một ngân sách cá nhân theo id (kèm tên danh mục).
 *
 * @param PDO $pdo      Kết nối PDO.
 * @param int $budgetId id ngân sách.
 * @param int $userId   id người dùng (chỉ lấy ngân sách thuộc về người này).
 * @return array|Mảng thông tin ngân sách; false nếu không tồn tại
 *         hoặc không thuộc quyền sở hữu của người dùng.
 */
function getPersonalBudgetByIdAndUser($pdo, $budgetId, $userId)
{
    $sql = 'SELECT b.id, b.user_id, b.family_id, b.category_id, b.amount_limit,
                   b.month, b.year, b.created_at, c.name AS category_name
            FROM budgets b
            INNER JOIN categories c ON b.category_id = c.id
            WHERE b.id = :id
              AND b.user_id = :user_id
              AND b.family_id IS NULL
            LIMIT 1';


    $stmt = $pdo->prepare($sql);
    $stmt->bindValue(':id', (int) $budgetId, PDO::PARAM_INT);
    $stmt->bindValue(':user_id', (int) $userId, PDO::PARAM_INT);
    $stmt->execute();


    $row = $stmt->fetch();
    return ($row !== false) ? $row : false;
}


/**
 * Tạo mới một ngân sách cá nhân (family_id = NULL).
 *
 * @param PDO   $pdo        Kết nối PDO.
 * @param int   $userId     id người dùng sở hữu.
 * @param int   $categoryId id danh mục chi tiêu.
 * @param float $amountLimit Hạn mức ngân sách (> 0).
 * @param int   $month      Tháng áp dụng (1-12).
 * @param int   $year       Năm áp dụng.
 * @return bool true nếu thêm thành công; ngược lại false.
 */
function createPersonalBudget($pdo, $userId, $categoryId, $amountLimit, $month, $year)
{
    $sql = 'INSERT INTO budgets (user_id, family_id, category_id, amount_limit, month, year)
            VALUES (:user_id, NULL, :category_id, :amount_limit, :month, :year)';


    $stmt = $pdo->prepare($sql);
    $stmt->bindValue(':user_id', (int) $userId, PDO::PARAM_INT);
    $stmt->bindValue(':category_id', (int) $categoryId, PDO::PARAM_INT);
    $stmt->bindValue(':amount_limit', (float) $amountLimit, PDO::PARAM_STR);
    $stmt->bindValue(':month', (int) $month, PDO::PARAM_INT);
    $stmt->bindValue(':year', (int) $year, PDO::PARAM_INT);


    return $stmt->execute();
}


/**
 * Cập nhật một ngân sách cá nhân theo id + người dùng sở hữu.
 *
 * @param PDO   $pdo        Kết nối PDO.
 * @param int   $budgetId   id ngân sách cần cập nhật.
 * @param int   $userId     id người dùng sở hữu.
 * @param int   $categoryId id danh mục chi tiêu mới.
 * @param float $amountLimit Hạn mức ngân sách mới.
 * @param int   $month      Tháng áp dụng mới.
 * @param int   $year       Năm áp dụng mới.
 * @return bool true nếu thực thi thành công; ngược lại false.
 */
function updatePersonalBudgetByUser($pdo, $budgetId, $userId, $categoryId, $amountLimit, $month, $year)
{
    $sql = 'UPDATE budgets
            SET category_id = :category_id,
                amount_limit = :amount_limit,
                month = :month,
                year = :year
            WHERE id = :id
              AND user_id = :user_id
              AND family_id IS NULL';


    $stmt = $pdo->prepare($sql);
    $stmt->bindValue(':category_id', (int) $categoryId, PDO::PARAM_INT);
    $stmt->bindValue(':amount_limit', (float) $amountLimit, PDO::PARAM_STR);
    $stmt->bindValue(':month', (int) $month, PDO::PARAM_INT);
    $stmt->bindValue(':year', (int) $year, PDO::PARAM_INT);
    $stmt->bindValue(':id', (int) $budgetId, PDO::PARAM_INT);
    $stmt->bindValue(':user_id', (int) $userId, PDO::PARAM_INT);


    return $stmt->execute();
}
