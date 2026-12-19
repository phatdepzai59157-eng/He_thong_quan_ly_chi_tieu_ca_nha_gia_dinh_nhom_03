<?php


/**
 * Model: Theo dõi tiến độ sử dụng ngân sách (US18-06)
 *
 * File này chỉ chứa 5 hàm truy vấn PDO lấy ngân sách + tổng chi tiêu theo kỳ:
 * - Không có mã HTML giao diện.
 * - Không xử lý $_GET / $_POST.
 * - Không cảnh báo vượt ngân sách (US19), không dashboard/biểu đồ (US20-US22).
 * - Dùng Prepared Statement; KHÔNG tái sử dụng trùng tên placeholder trong cùng
 *   một câu SQL (tương thích khi tắt emulate prepares).
 *
 * Cột đã đối chiếu database.sql:
 * - budgets: id, user_id, family_id, category_id, amount_limit, month, year, created_at
 * - transactions: id, user_id, family_id, category_id, type, amount, note,
 *                 transaction_date DATE, created_at
 * - categories: id, user_id, name, type
 * - families: id, name, invite_code, created_by, created_at
 * - family_members: id, family_id, user_id, role, joined_at
 *
 * Không trùng tên hàm với:
 * - personal_budget_model.php : getPersonalBudgetsByUser(), findPersonalBudgetByUserCategoryPeriod(), ...
 * - family_budget_model.php   : getFamilyBudgetMembershipByUser(), getFamilyBudgetsByFamilyId(), ...
 * - family_permission_model.php: getPermissionMembershipByUser(), ...
 * - expense_model.php         : getExpenseCategories(), createExpenseTransaction(), ...
 */


/**
 * Lấy thông tin nhóm gia đình hiện tại của người dùng (cho theo dõi ngân sách).
 *
 * @param PDO $pdo    Kết nối PDO.
 * @param int $userId id người dùng.
 * @return array|Mảng ['family_id','role','family_name','created_by'] nếu đã
 *         thuộc nhóm; false nếu chưa.
 */
function getTrackingFamilyMembershipByUser($pdo, $userId)
{
    $sql = 'SELECT fm.family_id, fm.role, f.name AS family_name, f.created_by
            FROM family_members fm
            INNER JOIN families f ON fm.family_id = f.id
            WHERE fm.user_id = :user_id
            LIMIT 1';


    $stmt = $pdo->prepare($sql);
    $stmt->bindValue(':user_id', (int) $userId, PDO::PARAM_INT);
    $stmt->execute();


    $row = $stmt->fetch();
    return ($row !== false) ? $row : false;
}


/**
 * Lấy danh sách ngân sách cá nhân của kỳ tháng/năm (cho theo dõi).
 *
 * @param PDO $pdo    Kết nối PDO.
 * @param int $userId id người dùng.
 * @param int $month  Tháng kỳ theo dõi.
 * @param int $year   Năm kỳ theo dõi.
 * @return array Danh sách ngân sách cá nhân (kèm category_name).
 */
function getPersonalBudgetsForTracking($pdo, $userId, $month, $year)
{
    $sql = 'SELECT b.id, b.user_id, b.family_id, b.category_id, b.amount_limit,
                   b.month, b.year, b.created_at, c.name AS category_name
            FROM budgets b
            INNER JOIN categories c ON b.category_id = c.id
            WHERE b.user_id = :user_id
              AND b.family_id IS NULL
              AND b.month = :month
              AND b.year = :year
            ORDER BY c.name ASC, b.id DESC';


    $stmt = $pdo->prepare($sql);
    $stmt->bindValue(':user_id', (int) $userId, PDO::PARAM_INT);
    $stmt->bindValue(':month', (int) $month, PDO::PARAM_INT);
    $stmt->bindValue(':year', (int) $year, PDO::PARAM_INT);
    $stmt->execute();


    $rows = $stmt->fetchAll();
    return ($rows !== false) ? $rows : [];
}


/**
 * Lấy danh sách ngân sách gia đình của kỳ tháng/năm (cho theo dõi).
 *
 * @param PDO $pdo      Kết nối PDO.
 * @param int $familyId id nhóm gia đình.
 * @param int $month    Tháng kỳ theo dõi.
 * @param int $year     Năm kỳ theo dõi.
 * @return array Danh sách ngân sách gia đình (kèm category_name, family_name).
 */
function getFamilyBudgetsForTracking($pdo, $familyId, $month, $year)
{
    $sql = 'SELECT b.id, b.user_id, b.family_id, b.category_id, b.amount_limit,
                   b.month, b.year, b.created_at,
                   c.name AS category_name, f.name AS family_name
            FROM budgets b
            INNER JOIN categories c ON b.category_id = c.id
            INNER JOIN families f ON b.family_id = f.id
            WHERE b.family_id = :family_id
              AND b.month = :month
              AND b.year = :year
            ORDER BY c.name ASC, b.id DESC';


    $stmt = $pdo->prepare($sql);
    $stmt->bindValue(':family_id', (int) $familyId, PDO::PARAM_INT);
    $stmt->bindValue(':month', (int) $month, PDO::PARAM_INT);
    $stmt->bindValue(':year', (int) $year, PDO::PARAM_INT);
    $stmt->execute();


    $rows = $stmt->fetchAll();
    return ($rows !== false) ? $rows : [];
}


/**
 * Tổng tiền chi tiêu CÁ NHÂN theo danh mục + kỳ tháng/năm.
 *
 * @param PDO $pdo        Kết nối PDO.
 * @param int $userId     id người dùng.
 * @param int $categoryId id danh mục chi tiêu.
 * @param int $month      Tháng giao dịch.
 * @param int $year       Năm giao dịch.
 * @return float Tổng tiền đã chi (0.0 nếu chưa có giao dịch).
 */
function getPersonalExpenseTotalByCategoryPeriod($pdo, $userId, $categoryId, $month, $year)
{
    $sql = 'SELECT COALESCE(SUM(amount), 0) AS total_spent
            FROM transactions
            WHERE user_id = :user_id
              AND family_id IS NULL
              AND category_id = :category_id
              AND type = \'expense\'
              AND MONTH(transaction_date) = :txn_month
              AND YEAR(transaction_date) = :txn_year';


    $stmt = $pdo->prepare($sql);
    $stmt->bindValue(':user_id', (int) $userId, PDO::PARAM_INT);
    $stmt->bindValue(':category_id', (int) $categoryId, PDO::PARAM_INT);
    $stmt->bindValue(':txn_month', (int) $month, PDO::PARAM_INT);
    $stmt->bindValue(':txn_year', (int) $year, PDO::PARAM_INT);
    $stmt->execute();


    return (float) $stmt->fetchColumn();
}


/**
 * Tổng tiền chi tiêu của NHÓM GIA ĐÌNH theo danh mục + kỳ tháng/năm.
 *
 * Gồm: giao dịch gắn family_id = :family_id
 *      + giao dịch cá nhân (family_id IS NULL) của các thành viên trong nhóm
 *        (user_id IN (SELECT ... fm.family_id = :member_family_id)).
 * Dùng 2 placeholder riêng biệt để không trùng tên trong cùng câu SQL.
 *
 * @param PDO $pdo      Kết nối PDO.
 * @param int $familyId id nhóm gia đình.
 * @param int $categoryId id danh mục chi tiêu.
 * @param int $month    Tháng giao dịch.
 * @param int $year     Năm giao dịch.
 * @return float Tổng tiền đã chi của nhóm (0.0 nếu chưa có giao dịch).
 */
function getFamilyExpenseTotalByCategoryPeriod($pdo, $familyId, $categoryId, $month, $year)
{
    $sql = 'SELECT COALESCE(SUM(t.amount), 0) AS total_spent
            FROM transactions t
            WHERE t.category_id = :category_id
              AND t.type = \'expense\'
              AND MONTH(t.transaction_date) = :txn_month
              AND YEAR(t.transaction_date) = :txn_year
              AND (t.family_id = :family_id
                   OR (t.family_id IS NULL
                       AND t.user_id IN (SELECT fm.user_id
                                         FROM family_members fm
                                         WHERE fm.family_id = :member_family_id)))';


    $stmt = $pdo->prepare($sql);
    $stmt->bindValue(':category_id', (int) $categoryId, PDO::PARAM_INT);
    $stmt->bindValue(':txn_month', (int) $month, PDO::PARAM_INT);
    $stmt->bindValue(':txn_year', (int) $year, PDO::PARAM_INT);
    $stmt->bindValue(':family_id', (int) $familyId, PDO::PARAM_INT);
    $stmt->bindValue(':member_family_id', (int) $familyId, PDO::PARAM_INT);
    $stmt->execute();


    return (float) $stmt->fetchColumn();
}




